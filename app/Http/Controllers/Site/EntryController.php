<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Install\InstallController;
use App\Services\InstallService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * 站点根入口分派。
 *
 * 未配置数据库与管理员（无 installed.lock）时，根地址直接渲染首装向导页面，
 * 不做重定向，地址栏保持为站点根地址；安装完成后根地址才渲染博客主页。
 */
class EntryController extends Controller
{
    public function __invoke(InstallService $installer): View|RedirectResponse
    {
        if (! $installer->isInstalled()) {
            return app(InstallController::class)->requirements();
        }

        return app()->call([HomeController::class, 'index']);
    }
}