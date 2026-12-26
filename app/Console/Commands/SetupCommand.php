<?php

namespace App\Console\Commands;

use App\Services\InstallService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

/**
 * 无交互安装：Docker 首次启动或服务器上直接跑 artisan 时使用。
 * 读取 .env / 容器环境变量中的 STARISLE_ADMIN_* 配置，不重写 .env。
 */
class SetupCommand extends Command
{
    protected $signature = 'starisle:setup {--force : 即使已安装也重新执行迁移}';

    protected $description = 'Starisle 无交互安装（读取环境变量，适用于 Docker 与自动化部署）';

    public function handle(InstallService $installer): int
    {
        if ($installer->isInstalled()) {
            if (! $this->option('force')) {
                $this->info('站点已安装，跳过初始化。');
                Artisan::call('migrate', ['--force' => true]);

                return self::SUCCESS;
            }

            Artisan::call('migrate', ['--force' => true]);
            $this->info('已按 --force 执行增量迁移。');

            return self::SUCCESS;
        }

        $result = $installer->install([
            'write_env' => false,
            'auto_create_database' => true,
            'database' => [
                'host' => env('DB_HOST') ?: '127.0.0.1',
                'port' => env('DB_PORT') ?: '3306',
                'database' => env('DB_DATABASE') ?: 'starisle',
                'username' => env('DB_USERNAME') ?: 'starisle',
                'password' => (string) env('DB_PASSWORD', ''),
            ],
            'admin' => [
                'username' => env('STARISLE_ADMIN_USERNAME') ?: 'admin',
                'display_name' => env('STARISLE_ADMIN_DISPLAY_NAME') ?: '站长',
                'email' => env('STARISLE_ADMIN_EMAIL') ?: null,
                'password' => env('STARISLE_ADMIN_PASSWORD') ?: 'starisle-admin',
            ],
            'site' => [
                'name' => env('APP_NAME') ?: 'Starisle',
                'url' => env('APP_URL') ?: 'http://localhost',
                'tagline' => env('STARISLE_SITE_TAGLINE') ?: '在星与海之间，记录生活',
                'start_date' => env('STARISLE_SITE_START_DATE') ?: now()->toDateString(),
                'icp' => env('STARISLE_ICP') ?: '',
            ],
        ]);

        if (! $result['ok']) {
            $this->error('安装失败：'.$result['message']);

            return self::FAILURE;
        }

        $this->info('安装完成，管理员账号：'.$result['admin']);

        foreach ((array) ($result['warnings'] ?? []) as $warning) {
            $this->warn($warning);
        }

        if (env('STARISLE_ADMIN_PASSWORD') === null) {
            $this->warn('未设置 STARISLE_ADMIN_PASSWORD，已使用默认密码 starisle-admin，请登录后立即修改。');
        }

        return self::SUCCESS;
    }
}
