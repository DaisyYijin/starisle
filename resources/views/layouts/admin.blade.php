<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', '后台') · {{ $siteName ?? 'Starisle' }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="admin-shell">
    <aside class="admin-side">
        <div class="admin-brand">
            <div class="mark">S</div>
            <div>
                <strong>{{ $siteName ?? 'Starisle' }}</strong>
                <span>管理后台</span>
            </div>
        </div>

        <nav class="admin-nav">
            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">仪表盘</a>

            <div class="nav-group">外观与内容</div>
            <a href="{{ url('admin/settings/site') }}" class="{{ request()->routeIs('admin.settings.site*') ? 'is-active' : '' }}">站点信息</a>

            <div class="nav-group">系统设置</div>
            <a href="{{ route('admin.settings.modules') }}" class="{{ request()->routeIs('admin.settings.modules*') ? 'is-active' : '' }}">功能开关</a>
            <a href="{{ route('admin.settings.review') }}" class="{{ request()->routeIs('admin.settings.review*') ? 'is-active' : '' }}">审核设置</a>

            <div class="nav-group">快捷入口</div>
            <a href="{{ route('home') }}" target="_blank" rel="noopener">查看站点</a>
        </nav>
    </aside>

    <div class="admin-main">
        <header class="admin-top">
            <h1>@yield('heading', '仪表盘')</h1>
            <div class="who">
                <span>{{ auth()->user()->displayName() }}</span>
                <span class="badge">{{ auth()->user()->role }}</span>
                <form method="post" action="{{ route('admin.logout') }}" style="margin:0;">
                    @csrf
                    <button class="btn btn-sm btn-ghost" type="submit">退出登录</button>
                </form>
            </div>
        </header>

        <main class="admin-content">
            @if (session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert alert-error">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
