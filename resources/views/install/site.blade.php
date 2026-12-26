@extends('layouts.install')

@section('title', '站点信息')

@section('content')
    <form class="card" method="post" action="{{ route('install.site.store') }}">
        @csrf
        <div class="card-title">
            <h2>第 4 步 · 站点信息</h2>
            <span class="badge">安装完成后可在后台修改</span>
        </div>

        @php $dbSummary = session('install.database', []); @endphp
        @if (! empty($dbSummary))
            <div class="alert alert-success">
                即将写入数据库：<span class="mono">{{ ($dbSummary['username'] ?? '') . '@' . ($dbSummary['host'] ?? '') . ':' . ($dbSummary['port'] ?? '') . '/' . ($dbSummary['database'] ?? '') }}</span>
            </div>
        @endif

        <div class="form-grid">
            <div class="form-row">
                <label class="form-label" for="name">站点名称<span class="req">*</span></label>
                <input class="form-input" id="name" name="name" type="text" maxlength="64"
                       value="{{ old('name', $values['name'] ?? 'Starisle') }}" required>
            </div>

            <div class="form-row">
                <label class="form-label" for="url">站点地址<span class="req">*</span></label>
                <input class="form-input" id="url" name="url" type="url" maxlength="191"
                       value="{{ old('url', $values['url'] ?? url('/')) }}" required>
                <div class="form-help">带协议前缀，例如 https://starisle.com，末尾不要加斜杠。</div>
            </div>

            <div class="form-row">
                <label class="form-label" for="tagline">站点副标题</label>
                <input class="form-input" id="tagline" name="tagline" type="text" maxlength="191"
                       value="{{ old('tagline', $values['tagline'] ?? '在星与海之间，记录生活') }}">
                <div class="form-help">用于首页副标题与站点描述，也支持一句话简介。</div>
            </div>

            <div class="form-row">
                <label class="form-label" for="start_date">上线日期</label>
                <input class="form-input" id="start_date" name="start_date" type="date"
                       value="{{ old('start_date', $values['start_date'] ?? now()->toDateString()) }}">
                <div class="form-help">用于计算「本站已运行 N 天」。</div>
            </div>

            <div class="form-row">
                <label class="form-label" for="icp">备案号</label>
                <input class="form-input" id="icp" name="icp" type="text" maxlength="64"
                       value="{{ old('icp', $values['icp'] ?? '') }}">
                <div class="form-help">如：京 ICP 备 00000000 号，留空则不显示。</div>
            </div>
        </div>

        <div class="alert alert-warn" style="margin-top:6px;">
            点击「开始安装」后将执行数据表迁移、写入站点配置并生成锁文件，过程约 10-60 秒，请勿中断。
        </div>

        <div class="form-actions">
            <a class="btn btn-ghost" href="{{ route('install.admin') }}">上一步</a>
            <button class="btn btn-primary" type="submit">开始安装</button>
        </div>
    </form>
@endsection
