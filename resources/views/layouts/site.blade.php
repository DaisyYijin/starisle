<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', $siteName ?? 'Starisle')</title>
    <meta name="description" content="{{ $siteTagline ?? '' }}">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('head')
</head>
<body>
<header class="site-nav">
    <a class="brand" href="{{ route('home') }}">
        <span class="mark">S</span>
        <span>{{ $siteName ?? 'Starisle' }}</span>
    </a>

    <nav class="links">
        <a href="{{ route('home') }}">首页</a>
        @if ($moduleEnabled('articles'))
            <a href="{{ url('posts') }}">文章</a>
        @endif
        @if ($moduleEnabled('gallery'))
            <a href="{{ url('gallery') }}">相册</a>
        @endif
        @if ($moduleEnabled('footprints'))
            <a href="{{ url('footprints') }}">足迹</a>
        @endif
        @if ($moduleEnabled('wall'))
            <a href="{{ url('wall') }}">留言墙</a>
        @endif
        @if ($moduleEnabled('friend_links'))
            <a href="{{ url('links') }}">友链</a>
        @endif
        <a href="{{ route('admin.login') }}">后台</a>
    </nav>
</header>

<main class="site-main">
    @yield('content')
</main>

<footer class="site-footer">
    <p style="margin:0 0 6px;">
        © {{ now()->year }} {{ $siteName ?? 'Starisle' }}
        @if (! empty($siteIcp))
            · <a href="https://beian.miit.gov.cn" target="_blank" rel="noopener">{{ $siteIcp }}</a>
        @endif
        · Powered by Starisle v{{ $starisleVersion ?? '1.0.0' }}
    </p>
    <p style="margin:0;">
        RSS：
        @if ($moduleEnabled('rss'))
            <a href="{{ url('feed') }}">Atom</a> · <a href="{{ url('feed/rss') }}">RSS 2.0</a>
        @else
            <span class="muted">未开启</span>
        @endif
    </p>
</footer>
@stack('scripts')
</body>
</html>
