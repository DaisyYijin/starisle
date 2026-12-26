@extends('layouts.install')

@section('title', '创建管理员')

@section('content')
    <form class="card" method="post" action="{{ route('install.admin.store') }}">
        @csrf
        <div class="card-title">
            <h2>第 3 步 · 创建管理员</h2>
            <span class="badge">该账号拥有后台全部权限</span>
        </div>

        <div class="form-grid">
            <div class="form-row">
                <label class="form-label" for="username">登录名<span class="req">*</span></label>
                <input class="form-input" id="username" name="username" type="text"
                       value="{{ old('username', $values['username'] ?? 'admin') }}" required>
                <div class="form-help">3-32 位，支持字母、数字、下划线、短横线与中文。</div>
            </div>

            <div class="form-row">
                <label class="form-label" for="display_name">昵称</label>
                <input class="form-input" id="display_name" name="display_name" type="text"
                       value="{{ old('display_name', $values['display_name'] ?? '') }}">
                <div class="form-help">前台显示的名称，留空则与登录名一致。</div>
            </div>

            <div class="form-row">
                <label class="form-label" for="email">邮箱</label>
                <input class="form-input" id="email" name="email" type="email"
                       value="{{ old('email', $values['email'] ?? '') }}">
                <div class="form-help">用于接收评论通知与找回密码，可留空。</div>
            </div>

            <div class="form-row">
                <label class="form-label" for="password">密码<span class="req">*</span></label>
                <input class="form-input" id="password" name="password" type="password" required autocomplete="new-password">
                <div class="form-help">至少 8 位，建议混合大小写、数字与符号。</div>
            </div>

            <div class="form-row">
                <label class="form-label" for="password_confirmation">确认密码<span class="req">*</span></label>
                <input class="form-input" id="password_confirmation" name="password_confirmation" type="password" required
                       autocomplete="new-password">
            </div>
        </div>

        <div class="form-actions">
            <a class="btn btn-ghost" href="{{ route('install.database') }}">上一步</a>
            <button class="btn btn-primary" type="submit">下一步：站点信息</button>
        </div>
    </form>
@endsection
