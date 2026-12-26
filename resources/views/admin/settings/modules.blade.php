@extends('layouts.admin')

@section('title', '功能开关')
@section('heading', '功能开关')

@section('content')
    <form method="post" action="{{ route('admin.settings.modules.update') }}">
        @csrf

        <div class="card">
            <div class="card-title">
                <h3>模块总览</h3>
                <span class="badge badge-ok">{{ count($enabled) }} 个已启用</span>
            </div>
            <p class="text-sm muted" style="margin:0;">
                关闭某模块后，前台对应入口与路由将不再展示；核心模块（文章）不可关闭。修改后立即生效。
            </p>
        </div>

        @foreach ($groups as $groupKey => $groupLabel)
            @php $items = $modules->get($groupKey, collect()); @endphp
            @if ($items->isEmpty())
                @continue
            @endif

            <div class="card">
                <div class="card-title"><h3>{{ $groupLabel }}</h3></div>
                <div class="module-grid">
                    @foreach ($items as $module)
                        <div class="module-item">
                            <div>
                                <div class="name">
                                    {{ $module->name }}
                                    @if ($module->is_locked)
                                        <span class="badge badge-muted">核心 · 不可关闭</span>
                                    @endif
                                </div>
                                <div class="desc">{{ $module->description }}</div>
                                <div class="key">{{ $module->key }}</div>
                            </div>
                            <label class="switch" title="{{ $module->is_locked ? '核心模块固定开启' : '点击切换' }}">
                                <input type="checkbox"
                                       name="modules[{{ $module->key }}]"
                                       value="1"
                                       {{ $module->is_enabled ? 'checked' : '' }}
                                       {{ $module->is_locked ? 'disabled' : '' }}>
                                <span class="slider"></span>
                            </label>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach

        <div class="form-actions" style="border-top:none;">
            <span class="text-sm muted">关闭模块不会删除数据，重新开启后内容仍在。</span>
            <button class="btn btn-primary" type="submit">保存开关</button>
        </div>
    </form>
@endsection
