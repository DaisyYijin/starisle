@extends('layouts.install')

@section('title', '环境检测')

@section('content')
    @php
        $items = collect($report['items']);
        $total = $items->count();
        $passedCount = $items->where('passed', true)->count();
        $percent = $total > 0 ? (int) round($passedCount / $total * 100) : 0;
        $groups = $items->groupBy('group');
    @endphp

    <div class="card">
        <div class="card-title">
            <h2>第 1 步 · 环境检测</h2>
            <span class="badge {{ $report['passed'] ? 'badge-ok' : 'badge-fail' }}">
                {{ $report['passed'] ? '检测通过' : '存在未通过项' }}
            </span>
        </div>

        <div class="req-summary {{ $report['passed'] ? '' : 'is-fail' }}">
            <div class="score">
                <b>{{ $passedCount }}</b><span>/ {{ $total }} 项通过</span>
            </div>
            <div class="bar"><i style="width: {{ $percent }}%"></i></div>
            <span class="badge {{ $report['passed'] ? 'badge-ok' : 'badge-warn' }}">{{ $percent }}%</span>
        </div>

        @foreach ($groups as $group => $groupItems)
            <div class="req-group-title">{{ $group }}</div>
            <div class="req-grid">
                @foreach ($groupItems as $item)
                    @php
                        $state = $item['passed'] ? 'is-ok' : ($item['optional'] ? 'is-warn' : 'is-fail');
                        $mark = $item['passed'] ? '✓' : ($item['optional'] ? '!' : '✕');
                        $statusText = $item['passed'] ? '通过' : ($item['optional'] ? '可选' : '未通过');
                    @endphp
                    <div class="req-item {{ $state }}">
                        <span class="mark" aria-hidden="true">{{ $mark }}</span>
                        <div class="body">
                            <div class="name">{{ $item['label'] }}</div>
                            <div class="meta">要求 {{ $item['required'] }} · 当前 {{ $item['current'] }}</div>
                        </div>
                        <span class="badge badge-{{ $item['passed'] ? 'ok' : ($item['optional'] ? 'warn' : 'fail') }}">{{ $statusText }}</span>
                    </div>
                @endforeach
            </div>
        @endforeach

        @if (! empty($report['warnings']))
            <div class="alert alert-warn" style="margin-top:20px;">
                <strong>提示：</strong>
                <ul>
                    @foreach ($report['warnings'] as $warning)
                        <li>{{ $warning }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="form-actions">
            <a class="btn btn-ghost btn-sm" href="{{ route('install.requirements') }}">重新检测</a>
            @if ($report['passed'])
                <a class="btn btn-primary" href="{{ route('install.database') }}">下一步：配置数据库</a>
            @else
                <span class="btn btn-primary" aria-disabled="true">请先解决未通过项</span>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-title"><h3>安装说明</h3></div>
        <p class="text-sm muted">
            1. 需要 PHP {{ config('starisle.install.min_php') }} 及以上版本，扩展 mysqli/pdo_mysql、mbstring、openssl、tokenizer、xml、ctype、json、bcmath、fileinfo 必须启用。<br>
            2. 建议 <code>storage</code>、<code>bootstrap/cache</code> 与项目根目录可写，用于日志、缓存与写入 <code>.env</code>。<br>
            3. 数据库需要 MySQL 8.0 及以上，字符集 utf8mb4。安装程序会执行迁移并创建全部业务表。<br>
            4. 安装完成后会在 <code class="mono">{{ $lockPath }}</code> 生成锁文件，向导随即对外关闭。
        </p>
    </div>
@endsection
