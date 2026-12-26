<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#070b16">
    <title>@yield('title', '安装向导') · Starisle</title>
    {{-- 使用根相对路径：避免 APP_URL 未带端口时静态资源 404 --}}
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/css/app.css?v={{ $starisleVersion ?? '1.0.0' }}">
</head>
<body class="install-page">
<main class="install-wrap">
    <header class="install-head">
        <div class="install-brand">
            <div class="logo" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 2.6l2.63 5.55 6.07.83-4.44 4.24 1.1 6.05L12 16.4l-5.36 2.87 1.1-6.05L3.3 8.98l6.07-.83L12 2.6z"
                          fill="currentColor" fill-opacity="0.95"/>
                </svg>
            </div>
            <div class="brand-text">
                <strong>Starisle</strong>
                <span>Setup Wizard</span>
            </div>
        </div>
        <h1>@yield('title', '安装向导')</h1>
        <p>星屿 · 在星与海之间，记录生活</p>
    </header>

    @php
        $steps = [
            1 => '环境检测',
            2 => '数据库',
            3 => '管理员',
            4 => '站点信息',
            5 => '完成',
        ];
        $current = $step ?? 1;
    @endphp

    <ol class="steps">
        @foreach ($steps as $index => $label)
            <li class="step {{ $index === $current ? 'is-active' : ($index < $current ? 'is-done' : '') }}">
                <span class="num">{{ $index < $current ? '✓' : $index }}</span>
                <span class="label">{{ $label }}</span>
            </li>
        @endforeach
    </ol>

    @if ($errors->any())
        <div class="alert alert-error">
            <strong>请检查以下问题：</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <div class="install-body">
        @yield('content')
    </div>

    <p class="install-foot">
        Starisle v{{ $starisleVersion ?? '1.0.0' }}<span class="dot-sep">·</span>安装期间请勿关闭浏览器
    </p>
</main>
</body>
</html>