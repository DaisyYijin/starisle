@extends('layouts.admin')

@section('title', '仪表盘')
@section('heading', '仪表盘')

@section('content')
    <div class="stat-grid">
        <div class="stat">
            <div class="value">{{ $counts['posts'] }}</div>
            <div class="label">文章总数（已发布 {{ $counts['published'] }} / 草稿 {{ $counts['drafts'] }}）</div>
        </div>
        <div class="stat">
            <div class="value {{ $counts['comments_pending'] > 0 ? 'warn' : '' }}">{{ $counts['comments'] }}</div>
            <div class="label">评论总数（待审核 {{ $counts['comments_pending'] }}）</div>
        </div>
        <div class="stat">
            <div class="value {{ $counts['wall_pending'] > 0 ? 'warn' : '' }}">{{ $counts['wall_pending'] }}</div>
            <div class="label">留言墙待审核</div>
        </div>
        <div class="stat">
            <div class="value {{ $counts['links_pending'] > 0 ? 'warn' : '' }}">{{ $counts['links_pending'] }}</div>
            <div class="label">友链待审核</div>
        </div>
        <div class="stat">
            <div class="value accent">{{ $counts['modules_enabled'] }}/{{ $counts['modules_total'] }}</div>
            <div class="label">已启用功能模块</div>
        </div>
    </div>

    <div class="card" style="margin-top:18px;">
        <div class="card-title">
            <h3>待处理事项</h3>
            <a class="btn btn-sm btn-ghost" href="{{ route('admin.settings.review') }}">去审核设置</a>
        </div>
        @if ($counts['comments_pending'] + $counts['wall_pending'] + $counts['links_pending'] > 0)
            <p class="text-sm">
                有 <strong>{{ $counts['comments_pending'] }}</strong> 条评论、<strong>{{ $counts['wall_pending'] }}</strong> 条留言、
                <strong>{{ $counts['links_pending'] }}</strong> 条友链等待审核。内容管理模块将在后续批次上线，可先在数据库中处理或等待后台页面接入。
            </p>
        @else
            <p class="text-sm muted" style="margin:0;">暂无待审核内容。</p>
        @endif
    </div>

    <div class="card">
        <div class="card-title"><h3>运行环境</h3></div>
        <table class="data-table">
            <tbody>
            <tr><th style="width:180px;">PHP</th><td class="mono">{{ $environment['php'] }}</td></tr>
            <tr><th>Laravel</th><td class="mono">{{ $environment['laravel'] }}</td></tr>
            <tr><th>MySQL</th><td class="mono">{{ $environment['mysql'] }}</td></tr>
            <tr><th>时区</th><td class="mono">{{ $environment['timezone'] }}</td></tr>
            <tr><th>Debug 模式</th><td>{{ $environment['debug'] }}</td></tr>
            <tr><th>队列驱动</th><td class="mono">{{ $environment['queue'] }}</td></tr>
            <tr><th>缓存驱动</th><td class="mono">{{ $environment['cache'] }}</td></tr>
            <tr><th>安装时间</th><td>{{ $lock['installed_at'] ?? '未知' }}</td></tr>
            </tbody>
        </table>
    </div>

    <div class="card">
        <div class="card-title"><h3>安全提醒</h3></div>
        <p class="text-sm muted" style="margin:0;">
            生产环境请保持 <code>APP_DEBUG=false</code>；<code>.env</code> 不应出现在 Web 根目录；安装锁文件位于
            <code>storage/app/installed.lock</code>，删除它会导致安装向导重新暴露，请勿随意删除。
        </p>
    </div>
@endsection
