<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * 后台鉴权：必须登录且角色为 admin / editor。
 */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $this->reject($request, '请先登录后台。');
        }

        $user = Auth::user();

        if ($user->status !== 'active') {
            Auth::logout();

            return $this->reject($request, '账号已被停用，请联系站点管理员。');
        }

        if (! $user->isAdmin()) {
            Auth::logout();

            return $this->reject($request, '当前账号没有后台访问权限。');
        }

        return $next($request);
    }

    protected function reject(Request $request, string $message): Response
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 403);
        }

        return redirect()->route('admin.login')->withErrors(['username' => $message]);
    }
}
