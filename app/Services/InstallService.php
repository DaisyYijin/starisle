<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PDO;
use RuntimeException;
use Throwable;

/**
 * 首装逻辑：环境检测、数据库连通性、.env 写入、迁移、建管理员、加锁。
 *
 * 两条入口：
 *  - install()（write_env = true）  网页安装向导：校验并写入 .env，再迁移建号；
 *  - install()（write_env = false） 命令行 / Docker：复用容器注入的环境变量，不改 .env。
 */
class InstallService
{
    public function lockPath(): string
    {
        return (string) config('starisle.install.lock_file', storage_path('app/installed.lock'));
    }

    public function isInstalled(): bool
    {
        return File::exists($this->lockPath());
    }

    /**
     * @return array<string, mixed>
     */
    public function lockInfo(): array
    {
        if (! $this->isInstalled()) {
            return [];
        }

        $raw = File::get($this->lockPath());
        $data = json_decode($raw, true);

        return is_array($data) ? $data : ['raw' => $raw];
    }

    /**
     * 环境检测。
     *
     * @return array{items: array<int, array<string, mixed>>, passed: bool, warnings: array<int, string>}
     */
    public function checkRequirements(): array
    {
        $items = [];
        $minPhp = (string) config('starisle.install.min_php', '8.2.0');

        $items[] = [
            'group' => '运行环境',
            'label' => 'PHP 版本',
            'required' => '>= '.$minPhp,
            'current' => PHP_VERSION,
            'passed' => version_compare(PHP_VERSION, $minPhp, '>='),
            'optional' => false,
        ];

        foreach ((array) config('starisle.install.required_extensions', []) as $extension) {
            $items[] = [
                'group' => '运行环境',
                'label' => $extension.' 扩展',
                'required' => '必须启用',
                'current' => extension_loaded($extension) ? '已启用' : '未启用',
                'passed' => extension_loaded($extension),
                'optional' => false,
            ];
        }

        foreach ((array) config('starisle.install.optional_extensions', []) as $extension => $purpose) {
            $items[] = [
                'group' => '运行环境（可选）',
                'label' => $extension.' 扩展',
                'required' => $purpose,
                'current' => extension_loaded($extension) ? '已启用' : '未启用',
                'passed' => extension_loaded($extension),
                'optional' => true,
            ];
        }

        foreach ((array) config('starisle.install.writable_paths', []) as $relative) {
            $writable = $this->isWritable($relative);

            $items[] = [
                'group' => '目录权限',
                'label' => $relative,
                'required' => '可写',
                'current' => $writable ? '可写' : '不可写',
                'passed' => $writable,
                'optional' => false,
            ];
        }

        $passed = collect($items)->where('optional', false)->every(fn ($item) => $item['passed'] === true);

        $warnings = [];

        if (! function_exists('proc_open')) {
            $warnings[] = 'proc_open 被禁用，队列工作进程与图片处理可能受影响。';
        }

        if (! $this->isWritable('.env') && File::exists(base_path('.env.example'))) {
            $warnings[] = '根目录不可写，无法自动生成 .env，请手动复制 .env.example 并按向导填写。';
        }

        return ['items' => $items, 'passed' => $passed, 'warnings' => $warnings];
    }

    public function isWritable(string $relative): bool
    {
        $path = base_path($relative);

        if (is_file($path) || is_dir($path)) {
            return is_writable($path);
        }

        $parent = dirname($path);

        return is_dir($parent) && is_writable($parent);
    }

    /**
     * 数据库连通性检测，可选自动建库。
     *
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    public function testDatabase(array $config, bool $autoCreate = false): array
    {
        $host = (string) ($config['host'] ?? '127.0.0.1');
        $port = (string) ($config['port'] ?? '3306');
        $database = (string) ($config['database'] ?? '');
        $username = (string) ($config['username'] ?? '');
        $password = (string) ($config['password'] ?? '');

        if ($database === '' || preg_match('/[^A-Za-z0-9_]/', $database)) {
            return ['ok' => false, 'message' => '数据库名只能包含字母、数字和下划线。'];
        }

        try {
            $pdo = new PDO(
                "mysql:host={$host};port={$port};charset=utf8mb4",
                $username,
                $password,
                [PDO::ATTR_TIMEOUT => 5, PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => '无法连接 MySQL：'.$e->getMessage()];
        }

        try {
            $version = (string) $pdo->query('SELECT VERSION()')->fetchColumn();

            if (! version_compare($version, '8.0.0', '>=')) {
                return [
                    'ok' => false,
                    'version' => $version,
                    'message' => '需要 MySQL 8.0 及以上版本，当前为 '.$version.'。',
                ];
            }

            $exists = (bool) $pdo->query('SHOW DATABASES LIKE '.$pdo->quote($database))->fetchColumn();

            if (! $exists) {
                if (! $autoCreate) {
                    return [
                        'ok' => false,
                        'version' => $version,
                        'message' => '数据库 '.$database.' 不存在。请先在 MySQL 中创建，或勾选“自动创建数据库”。',
                    ];
                }

                $pdo->exec(sprintf(
                    'CREATE DATABASE IF NOT EXISTS `%s` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
                    $database
                ));
            }

            $pdo->exec(sprintf('USE `%s`', $database));
            $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

            return [
                'ok' => true,
                'version' => $version,
                'database' => $database,
                'tables' => count($tables),
                'message' => $tables === []
                    ? '连接成功，数据库为空，可以继续安装。'
                    : '连接成功，检测到已有 '.count($tables).' 张表，安装将在此基础上执行迁移。',
            ];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => '数据库操作失败：'.$e->getMessage()];
        }
    }

    /**
     * 写入 .env（保留未知键，只覆盖目标键）。
     *
     * @param  array<string, string>  $values
     */
    public function writeEnv(array $values): void
    {
        $path = base_path('.env');
        $example = base_path('.env.example');

        $content = File::exists($path)
            ? File::get($path)
            : (File::exists($example) ? File::get($example) : '');

        foreach ($values as $key => $value) {
            $content = $this->replaceEnvLine($content, $key, $this->prepareEnvValue($value));
        }

        File::put($path, $content);
    }

    /**
     * 执行安装。
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function install(array $payload): array
    {
        @set_time_limit(300);

        if ($this->isInstalled()) {
            return [
                'ok' => false,
                'message' => '站点已完成安装。如需重装，请先删除 '.$this->lockPath().' 并清空数据库。',
            ];
        }

        $writeEnv = (bool) ($payload['write_env'] ?? true);

        if ($writeEnv) {
            $probe = $this->testDatabase(
                (array) ($payload['database'] ?? []),
                (bool) ($payload['auto_create_database'] ?? false)
            );

            if (! $probe['ok']) {
                return $probe;
            }

            $this->bootstrapEnvironment($payload);
        } else {
            // 命令行 / 容器场景：环境变量已生效，这里只做连通性校验与可选建库
            $probe = $this->testDatabase(
                (array) ($payload['database'] ?? []),
                (bool) ($payload['auto_create_database'] ?? false)
            );

            if (! $probe['ok']) {
                return $probe;
            }
        }

        return $this->provision($payload);
    }

    /**
     * 写入 .env 并把数据库配置同步到当前进程，后续 Artisan 才能连上新库。
     *
     * @param  array<string, mixed>  $payload
     */
    protected function bootstrapEnvironment(array $payload): void
    {
        $db = (array) ($payload['database'] ?? []);
        $site = (array) ($payload['site'] ?? []);

        $appKey = 'base64:'.base64_encode(random_bytes(32));
        $appUrl = rtrim((string) ($site['url'] ?? url('/')), '/');

        $this->writeEnv([
            'APP_NAME' => (string) ($site['name'] ?? 'Starisle'),
            'APP_ENV' => 'production',
            'APP_KEY' => $appKey,
            'APP_DEBUG' => 'false',
            'APP_URL' => $appUrl,
            'APP_TIMEZONE' => 'Asia/Shanghai',
            'APP_LOCALE' => 'zh_CN',
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => (string) ($db['host'] ?? '127.0.0.1'),
            'DB_PORT' => (string) ($db['port'] ?? '3306'),
            'DB_DATABASE' => (string) ($db['database'] ?? ''),
            'DB_USERNAME' => (string) ($db['username'] ?? ''),
            'DB_PASSWORD' => (string) ($db['password'] ?? ''),
            'SESSION_DRIVER' => 'file',
            'CACHE_STORE' => 'file',
            'QUEUE_CONNECTION' => 'database',
            'LOG_CHANNEL' => 'daily',
        ]);

        config([
            'app.name' => (string) ($site['name'] ?? 'Starisle'),
            'app.key' => $appKey,
            'app.url' => $appUrl,
            'app.debug' => false,
            'app.env' => 'production',
            'database.default' => 'mysql',
            'database.connections.mysql.host' => (string) ($db['host'] ?? '127.0.0.1'),
            'database.connections.mysql.port' => (string) ($db['port'] ?? '3306'),
            'database.connections.mysql.database' => (string) ($db['database'] ?? ''),
            'database.connections.mysql.username' => (string) ($db['username'] ?? ''),
            'database.connections.mysql.password' => (string) ($db['password'] ?? ''),
        ]);

        DB::purge('mysql');
    }

    /**
     * 迁移 + 站点设置 + 管理员 + 软链 + 加锁。
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function provision(array $payload): array
    {
        $admin = (array) ($payload['admin'] ?? []);
        $site = (array) ($payload['site'] ?? []);

        try {
            Artisan::call('migrate', ['--force' => true]);
            $migrateOutput = trim(Artisan::output());
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'message' => '数据表迁移失败：'.$e->getMessage(),
                'hint' => '请确认数据库账号具备 CREATE / ALTER / INDEX 权限，修正后重新提交；已写入的 .env 会自动复用。',
            ];
        }

        $warnings = [];

        try {
            $this->applySiteSettings($site);
        } catch (Throwable $e) {
            $warnings[] = '站点信息写入失败：'.$e->getMessage();
        }

        try {
            $user = $this->createAdmin($admin);
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => '管理员账号创建失败：'.$e->getMessage()];
        }

        try {
            if (! File::exists(public_path('storage'))) {
                Artisan::call('storage:link');
            }
        } catch (Throwable $e) {
            $warnings[] = 'storage 软链接创建失败，请手动执行 php artisan storage:link（'.$e->getMessage().'）';
        }

        File::ensureDirectoryExists(storage_path('app/public/uploads'));

        $this->writeLock([
            'installed_at' => now()->toDateTimeString(),
            'version' => (string) config('starisle.version', '1.0.0'),
            'site_url' => (string) config('app.url'),
            'site_name' => (string) ($site['name'] ?? config('app.name')),
            'admin' => $user->username,
            'php_version' => PHP_VERSION,
        ]);

        try {
            Artisan::call('optimize:clear');
        } catch (Throwable) {
            // 缓存清理失败不影响安装结果
        }

        app(SettingService::class)->flush();
        app(ModuleService::class)->flush();

        return [
            'ok' => true,
            'admin' => $user->username,
            'message' => '安装完成',
            'migrate' => $migrateOutput,
            'warnings' => $warnings,
        ];
    }

    /**
     * @param  array<string, mixed>  $site
     */
    protected function applySiteSettings(array $site): void
    {
        $map = [
            'site_name' => ['value' => (string) ($site['name'] ?? 'Starisle'), 'remark' => '站点名称'],
            'site_tagline' => ['value' => (string) ($site['tagline'] ?? '在星与海之间，记录生活'), 'remark' => '站点副标题'],
            'site_start_date' => ['value' => (string) ($site['start_date'] ?? now()->toDateString()), 'remark' => '站点上线日期，用于运行天数'],
            'site_url' => ['value' => rtrim((string) ($site['url'] ?? config('app.url')), '/'), 'remark' => '站点地址'],
            'icp_number' => ['value' => (string) ($site['icp'] ?? ''), 'remark' => '备案号'],
            'installed_at' => ['value' => now()->toDateTimeString(), 'remark' => '安装时间'],
        ];

        foreach ($map as $key => $item) {
            Setting::query()->updateOrCreate(['key' => $key], [
                'value' => $item['value'],
                'group' => 'site',
                'type' => 'string',
                'remark' => $item['remark'],
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $admin
     */
    protected function createAdmin(array $admin): User
    {
        $username = trim((string) ($admin['username'] ?? ''));
        $password = (string) ($admin['password'] ?? '');
        $displayName = trim((string) ($admin['display_name'] ?? ''));
        $email = trim((string) ($admin['email'] ?? ''));

        if ($username === '') {
            throw new RuntimeException('管理员用户名不能为空。');
        }

        if ($password === '') {
            throw new RuntimeException('管理员密码不能为空。');
        }

        if (User::query()->where('username', $username)->exists()) {
            throw new RuntimeException('用户名 '.$username.' 已存在，请更换。');
        }

        return User::query()->create([
            'username' => $username,
            'display_name' => $displayName !== '' ? $displayName : $username,
            'email' => $email !== '' ? $email : null,
            'password' => $password,
            'role' => 'admin',
            'status' => 'active',
        ]);
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    protected function writeLock(array $meta): void
    {
        File::ensureDirectoryExists(dirname($this->lockPath()));

        File::put(
            $this->lockPath(),
            json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );
    }

    protected function prepareEnvValue(string $value): string
    {
        if ($value === '') {
            return '""';
        }

        if (preg_match('/\s|#|"|\'/', $value)) {
            return '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $value).'"';
        }

        return $value;
    }

    protected function replaceEnvLine(string $content, string $key, string $value): string
    {
        $pattern = '/^'.preg_quote($key, '/').'=.*$/m';

        if (preg_match($pattern, $content) === 1) {
            return (string) preg_replace($pattern, $key.'='.$value, $content, 1);
        }

        return rtrim($content, "\r\n").PHP_EOL.$key.'='.$value.PHP_EOL;
    }
}
