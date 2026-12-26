@extends('layouts.install')

@section('title', '数据库配置')

@section('content')
    <form class="card" method="post" action="{{ route('install.database.store') }}">
        @csrf
        <div class="card-title">
            <h2>填写 MySQL 连接信息</h2>
            <span class="badge">仅支持 MySQL 8.0+</span>
        </div>

        @if (session('install.db_probe'))
            <div class="alert alert-success">
                {{ session('install.db_probe.message') }}
                （MySQL {{ session('install.db_probe.version') }}）
            </div>
        @endif

        <div class="form-grid">
            <div class="form-row">
                <label class="form-label" for="host">数据库地址<span class="req">*</span></label>
                <input class="form-input" id="host" name="host" type="text"
                       value="{{ old('host', $values['host'] ?? '127.0.0.1') }}" required>
                <div class="form-help">本机数据库填 127.0.0.1；Docker 内填服务名，如 mysql。</div>
            </div>

            <div class="form-row">
                <label class="form-label" for="port">端口<span class="req">*</span></label>
                <input class="form-input" id="port" name="port" type="number" min="1" max="65535"
                       value="{{ old('port', $values['port'] ?? '3306') }}" required>
            </div>

            <div class="form-row">
                <label class="form-label" for="database">数据库名<span class="req">*</span></label>
                <input class="form-input" id="database" name="database" type="text"
                       value="{{ old('database', $values['database'] ?? 'starisle') }}" required>
                <div class="form-help">仅允许字母、数字和下划线。</div>
            </div>

            <div class="form-row">
                <label class="form-label" for="username">用户名<span class="req">*</span></label>
                <input class="form-input" id="username" name="username" type="text"
                       value="{{ old('username', $values['username'] ?? 'root') }}" required>
            </div>

            <div class="form-row">
                <label class="form-label" for="password">密码</label>
                <input class="form-input" id="password" name="password" type="password"
                       value="{{ old('password', $values['password'] ?? '') }}" autocomplete="new-password">
                <div class="form-help">密码会以明文写入服务器上的 .env 文件，请确保该文件不可被公网访问。</div>
            </div>

            <div class="form-row" style="display:flex;align-items:flex-end;padding-bottom:22px;">
                <label class="form-check">
                    <input type="checkbox" name="auto_create" value="1"
                        {{ old('auto_create', $values['auto_create'] ?? true) ? 'checked' : '' }}>
                    <span>数据库不存在时自动创建（utf8mb4_unicode_ci）</span>
                </label>
            </div>
        </div>

        <div class="alert alert-warn">
            提交后会先建立连接并检查版本，通过后才会继续下一步。
        </div>

        <div class="form-actions">
            <a class="btn btn-ghost" href="{{ route('install.requirements') }}">上一步</a>
            <button class="btn btn-primary" type="submit">测试连接并继续</button>
        </div>
    </form>
@endsection
