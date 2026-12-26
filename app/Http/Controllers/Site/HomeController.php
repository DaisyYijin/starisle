<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Services\InstallService;
use App\Services\ModuleService;
use Illuminate\View\View;
use Throwable;

class HomeController extends Controller
{
    public function index(InstallService $installer, ModuleService $modules): View
    {
        $stats = [
            'posts' => 0,
            'comments' => 0,
            'photos' => 0,
            'cities' => 0,
        ];

        if ($installer->isInstalled()) {
            try {
                $stats = [
                    'posts' => Post::query()->published()->publiclyVisible()->count(),
                    'comments' => \App\Models\Comment::query()->approved()->count(),
                    'photos' => \App\Models\Photo::query()->count(),
                    'cities' => \App\Models\Footprint::query()->publiclyVisible()->count(),
                ];
            } catch (Throwable) {
                // 数据库不可用时保持 0，页面仍可访问
            }
        }

        return view('site.home', [
            'stats' => $stats,
            'enabledModules' => $modules->enabledKeys(),
        ]);
    }
}
