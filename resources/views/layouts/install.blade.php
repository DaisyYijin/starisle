<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', '安装向导') · Starisle</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="install-wrap">
    <div class="install-head">
        <div class="logo">S</div>
        <h1>Starisle 安装向导</h1>
        <p>星屿 · 在星与海之间，记录生活</p>
    </div>

    <div class="steps">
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
        @foreach ($steps as $index => $label)
            <div class="step {{ $index === $current ? 'is-active' : ($index < $current ? 'is-done' : '') }}">
                <span class="num">{{ $index < $current ? '✓' : $index }}</span>
                <span>{{ $label }}</span>
            </div>
        @endforeach
    </div>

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

    @yield('content')

    <p class="text-sm muted" style="text-align:center;margin-top:26px;">
        Starisle v{{ $starisleVersion ?? '1.0.0' }} · 安装期间请勿关闭浏览器
    </p>
</div>
</body>
</html>
