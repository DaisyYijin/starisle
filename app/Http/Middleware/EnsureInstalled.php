<?php

namespace App\Http\Middleware;

use App\Services\InstallService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 未安装时把整站引导到安装向导；已安装时封闭向导入口。
 */
class EnsureInstalled
{
    public function __construct(protected InstallService $installer)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $installed = $this->installer->isInstalled();
        $isInstallRoute = $request->is('install') || $request->is('install/*');

        // 安装完成页在写入锁文件之后仍需可访问一次，否则用户看不到完成结果
        $isFinishPage = $request->routeIs('install.finish');

        if (! $installed && ! $isInstallRoute) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Starisle 尚未安装，请先访问 /install 完成配置。',
                ], 503);
            }

            return redirect()->route('install.requirements');
        }

        if ($installed && $isInstallRoute && ! $isFinishPage) {
            return redirect()->route('admin.dashboard');
        }

        return $next($request);
    }
}
