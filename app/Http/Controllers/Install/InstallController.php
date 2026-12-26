<?php

namespace App\Http\Controllers\Install;

use App\Http\Controllers\Controller;
use App\Services\InstallService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * 四步安装向导：环境检测 → 数据库 → 管理员 → 站点信息 → 完成。
 * 状态保存在 session，安装完成后写入 storage/app/installed.lock 并锁定向导。
 */
class InstallController extends Controller
{
    public function __construct(protected InstallService $installer)
    {
    }

    public function requirements(): View|RedirectResponse
    {
        if ($this->installer->isInstalled()) {
            return redirect()->route('home');
        }

        return view('install.requirements', [
            'step' => 1,
            'report' => $this->installer->checkRequirements(),
            'lockPath' => $this->installer->lockPath(),
        ]);
    }

    public function database(Request $request): View|RedirectResponse
    {
        if ($this->installer->isInstalled()) {
            return redirect()->route('home');
        }

        return view('install.database', [
            'step' => 2,
            'values' => (array) $request->session()->get('install.database', [
                'host' => '127.0.0.1',
                'port' => '3306',
                'database' => 'starisle',
                'username' => 'root',
                'password' => '',
                'auto_create' => true,
            ]),
        ]);
    }

    public function storeDatabase(Request $request): RedirectResponse
    {
        if ($this->installer->isInstalled()) {
            return redirect()->route('home');
        }

        $data = $request->validate([
            'host' => ['required', 'string', 'max:191'],
            'port' => ['required', 'integer', 'between:1,65535'],
            'database' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9_]+$/'],
            'username' => ['required', 'string', 'max:64'],
            'password' => ['nullable', 'string', 'max:255'],
            'auto_create' => ['nullable', 'boolean'],
        ], [], [
            'host' => '数据库地址',
            'port' => '端口',
            'database' => '数据库名',
            'username' => '用户名',
            'password' => '密码',
        ]);

        $probe = $this->installer->testDatabase($data, $request->boolean('auto_create'));

        if (! $probe['ok']) {
            return back()->withErrors(['database' => $probe['message']])->withInput();
        }

        $data['auto_create'] = $request->boolean('auto_create');

        $request->session()->put('install.database', $data);
        $request->session()->put('install.db_probe', $probe);

        return redirect()->route('install.admin')->with('status', $probe['message']);
    }

    public function admin(Request $request): View|RedirectResponse
    {
        if ($this->installer->isInstalled()) {
            return redirect()->route('home');
        }

        if (! $request->session()->has('install.database')) {
            return redirect()->route('install.database')->withErrors(['database' => '请先完成数据库配置。']);
        }

        return view('install.admin', [
            'step' => 3,
            'values' => (array) $request->session()->get('install.admin', [
                'username' => 'admin',
                'display_name' => '',
                'email' => '',
            ]),
        ]);
    }

    public function storeAdmin(Request $request): RedirectResponse
    {
        if ($this->installer->isInstalled()) {
            return redirect()->route('home');
        }

        $data = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:32', 'regex:/^[A-Za-z0-9_\-\x{4e00}-\x{9fa5}]+$/u'],
            'display_name' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:191'],
            'password' => ['required', 'string', 'min:8', 'max:64', 'confirmed'],
        ], [], [
            'username' => '登录名',
            'display_name' => '昵称',
            'email' => '邮箱',
            'password' => '密码',
        ]);

        $request->session()->put('install.admin', $data);

        return redirect()->route('install.site');
    }

    public function site(Request $request): View|RedirectResponse
    {
        if ($this->installer->isInstalled()) {
            return redirect()->route('home');
        }

        if (! $request->session()->has('install.admin')) {
            return redirect()->route('install.admin')->withErrors(['username' => '请先创建管理员账号。']);
        }

        return view('install.site', [
            'step' => 4,
            'values' => (array) $request->session()->get('install.site', [
                'name' => 'Starisle',
                'url' => url('/'),
                'tagline' => '在星与海之间，记录生活',
                'start_date' => now()->toDateString(),
                'icp' => '',
            ]),
        ]);
    }

    public function storeSite(Request $request): RedirectResponse
    {
        if ($this->installer->isInstalled()) {
            return redirect()->route('home');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:64'],
            'url' => ['required', 'url', 'max:191'],
            'tagline' => ['nullable', 'string', 'max:191'],
            'start_date' => ['nullable', 'date'],
            'icp' => ['nullable', 'string', 'max:64'],
        ], [], [
            'name' => '站点名称',
            'url' => '站点地址',
            'tagline' => '站点副标题',
            'start_date' => '上线日期',
            'icp' => '备案号',
        ]);

        $database = (array) $request->session()->get('install.database', []);
        $admin = (array) $request->session()->get('install.admin', []);

        if ($database === [] || $admin === []) {
            return redirect()->route('install.database')->withErrors(['database' => '安装信息已失效，请从数据库配置重新开始。']);
        }

        $result = $this->installer->install([
            'database' => $database,
            'auto_create_database' => (bool) ($database['auto_create'] ?? false),
            'admin' => $admin,
            'site' => $data,
        ]);

        if (! $result['ok']) {
            return back()
                ->withErrors(['install' => $result['message']])
                ->withInput();
        }

        $request->session()->forget(['install.database', 'install.admin', 'install.site', 'install.db_probe']);
        $request->session()->put('install.result', $result);

        return redirect()->route('install.finish');
    }

    public function finish(Request $request): View|RedirectResponse
    {
        if (! $this->installer->isInstalled()) {
            return redirect()->route('install.requirements');
        }

        return view('install.finish', [
            'step' => 5,
            'result' => (array) $request->session()->get('install.result', []),
            'lock' => $this->installer->lockInfo(),
        ]);
    }
}
