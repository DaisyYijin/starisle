@extends('layouts.admin')

@section('title', '站点信息')
@section('heading', '站点信息')

@section('content')
    <form method="post" action="{{ route('admin.settings.site.update') }}">
        @csrf

        <div class="card">
            <div class="card-title"><h3>基本信息</h3></div>

            <div class="form-grid">
                <div class="form-row">
                    <label class="form-label" for="site_name">站点名称<span class="req">*</span></label>
                    <input class="form-input" id="site_name" name="site_name" type="text" maxlength="64" required
                           value="{{ old('site_name', $values['site_name'] ?? 'Starisle') }}">
                </div>

                <div class="form-row">
                    <label class="form-label" for="site_tagline">站点副标题</label>
                    <input class="form-input" id="site_tagline" name="site_tagline" type="text" maxlength="191"
                           value="{{ old('site_tagline', $values['site_tagline'] ?? '') }}">
                </div>

                <div class="form-row">
                    <label class="form-label" for="site_start_date">上线日期</label>
                    <input class="form-input" id="site_start_date" name="site_start_date" type="date"
                           value="{{ old('site_start_date', $values['site_start_date'] ?? '') }}">
                    <div class="form-help">用于计算「本站已运行 N 天」。</div>
                </div>

                <div class="form-row">
                    <label class="form-label" for="icp_number">备案号</label>
                    <input class="form-input" id="icp_number" name="icp_number" type="text" maxlength="64"
                           value="{{ old('icp_number', $values['icp_number'] ?? '') }}">
                </div>

                <div class="form-row">
                    <label class="form-label" for="site_footer">页脚文案</label>
                    <input class="form-input" id="site_footer" name="site_footer" type="text" maxlength="255"
                           value="{{ old('site_footer', $values['site_footer'] ?? '') }}">
                </div>
            </div>

            <div class="alert alert-warn" style="margin:4px 0 0;">
                站点地址（APP_URL）通过 .env 配置，修改后需同步更新 <code>APP_URL</code> 并执行 <code>php artisan config:clear</code>。
                当前值：<span class="mono">{{ config('app.url') }}</span>
            </div>
        </div>

        <div class="form-actions" style="border-top:none;">
            <span class="text-sm muted">保存后立即生效。</span>
            <button class="btn btn-primary" type="submit">保存站点信息</button>
        </div>
    </form>
@endsection
