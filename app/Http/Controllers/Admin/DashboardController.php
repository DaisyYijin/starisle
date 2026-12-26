<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\FriendLink;
use App\Models\Module;
use App\Models\Post;
use App\Models\WallMessage;
use App\Services\InstallService;
use App\Services\SettingService;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class DashboardController extends Controller
{
    public function index(InstallService $installer, SettingService $settings): View
    {
        $counts = [
            'posts' => Post::query()->count(),
            'published' => Post::query()->where('status', 'published')->count(),
            'drafts' => Post::query()->where('status', 'draft')->count(),
            'comments' => Comment::query()->count(),
            'comments_pending' => Comment::query()->where('status', 'pending')->count(),
            'wall_pending' => WallMessage::query()->where('status', 'pending')->count(),
            'links_pending' => FriendLink::query()->where('status', 'pending')->count(),
            'modules_enabled' => Module::query()->where('is_enabled', true)->count(),
            'modules_total' => Module::query()->count(),
        ];

        $environment = [
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
            'mysql' => $this->mysqlVersion(),
            'timezone' => config('app.timezone'),
            'debug' => config('app.debug') ? '开启' : '关闭',
            'queue' => (string) config('queue.default'),
            'cache' => (string) config('cache.default'),
        ];

        return view('admin.dashboard', [
            'counts' => $counts,
            'environment' => $environment,
            'lock' => $installer->lockInfo(),
            'siteName' => $settings->get('site_name', config('app.name')),
        ]);
    }

    protected function mysqlVersion(): string
    {
        try {
            return (string) DB::selectOne('SELECT VERSION() AS version')->version;
        } catch (Throwable) {
            return '未知';
        }
    }
}
