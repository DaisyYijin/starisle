@extends('layouts.install')

@section('title', '环境检测')

@section('content')
    <div class="card">
        <div class="card-title">
            <h2>第 1 步 · 环境检测</h2>
            <span class="badge {{ $report['passed'] ? 'badge-ok' : 'badge-fail' }}">
                {{ $report['passed'] ? '检测通过' : '存在未通过项' }}
            </span>
        </div>

        @php $groups = collect($report['items'])->groupBy('group'); @endphp

        @foreach ($groups as $group => $items)
            <div class="req-group-title">{{ $group }}</div>
            <table class="req-table">
                <thead>
                <tr>
                    <th style="width:32%">检测项</th>
                    <th style="width:26%">要求</th>
                    <th style="width:28%">当前</th>
                    <th style="width:14%">状态</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($items as $item)
                    <tr>
                        <td>{{ $item['label'] }}</td>
                        <td class="muted">{{ $item['required'] }}</td>
                        <td class="mono">{{ $item['current'] }}</td>
                        <td>
                            @if ($item['passed'])
                                <span class="badge badge-ok">通过</span>
                            @elseif ($item['optional'])
                                <span class="badge badge-warn">可选未满足</span>
                            @else
                                <span class="badge badge-fail">未通过</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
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
