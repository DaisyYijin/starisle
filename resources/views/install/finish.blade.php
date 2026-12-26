@extends('layouts.install')

@section('title', '安装完成')

@section('content')
    <div class="card">
        <div class="card-title">
            <h2>安装完成</h2>
            <span class="badge badge-ok">已锁定指引</span>
        </div>

        <p>Starisle 已初始化完毕，可以开始使用了。</p>

        <dl class="kv" style="margin:18px 0 8px;">
            <dt>管理员账号</dt>
            <dd>{{ $result['admin'] ?? ($lock['admin'] ?? 'admin') }}</dd>
            <dt>站点地址</dt>
            <dd>{{ $lock['site_url'] ?? url('/') }}</dd>
            <dt>安装时间</dt>
            <dd>{{ $lock['installed_at'] ?? now()->toDateTimeString() }}</dd>
            <dt>锁文件</dt>
            <dd class="mono">storage/app/installed.lock</dd>
        </dl>

        @if (! empty($result['warnings']))
            <div class="alert alert-warn">
                <strong>安装过程中有以下提醒：</strong>
                <ul>
                    @foreach ($result['warnings'] as $warning)
                        <li>{{ $warning }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="form-actions" style="justify-content:flex-start;gap:12px;">
            <a class="btn btn-primary" href="{{ route('admin.login') }}">进入后台登录</a>
            <a class="btn btn-ghost" href="{{ route('home') }}">访问首页</a>
        </div>
    </div>

    <div class="card">
        <div class="card-title"><h3>接下来建议做的三件事</h3></div>
        <p class="text-sm muted">1. 登录后台，在「功能开关」中打开需要的模块（相册、BGM、情侣空间、足迹地图等）。<br>
            2. 在「审核设置」中确认评论、留言墙、友链的审核策略。<br>
            3. 如需启用队列（图片处理、评论邮件通知），按 README 配置 supervisor 或 Docker 中的 queue 容器。</p>
    </div>
@endsection
