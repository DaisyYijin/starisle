<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>后台登录 · {{ $siteName ?? 'Starisle' }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="login-wrap">
    <form class="card login-card" method="post" action="{{ route('admin.login.attempt') }}">
        @csrf
        <div style="text-align:center;margin-bottom:22px;">
            <div style="width:48px;height:48px;margin:0 auto 12px;border-radius:14px;display:grid;place-items:center;font-weight:700;color:#fff;background:linear-gradient(135deg,var(--sl-primary-deep),#7b61ff);">S</div>
            <h1 style="font-size:19px;margin-bottom:4px;">{{ $siteName ?? 'Starisle' }}</h1>
            <p class="text-sm muted" style="margin:0;">请登录后管理站点</p>
        </div>

        @if ($errors->any())
            <div class="alert alert-error">
                <ul style="margin:0;padding-left:18px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="form-row">
            <label class="form-label" for="username">用户名</label>
            <input class="form-input" id="username" name="username" type="text" required autofocus
                   value="{{ old('username') }}" autocomplete="username">
        </div>

        <div class="form-row">
            <label class="form-label" for="password">密码</label>
            <input class="form-input" id="password" name="password" type="password" required autocomplete="current-password">
        </div>

        <div class="form-row">
            <label class="form-check">
                <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                <span>保持登录状态</span>
            </label>
        </div>

        <button class="btn btn-primary" type="submit" style="width:100%;">登录</button>

        <p class="text-sm muted" style="text-align:center;margin:16px 0 0;">
            <a href="{{ route('home') }}">返回首页</a>
        </p>
    </form>
</div>
</body>
</html>
