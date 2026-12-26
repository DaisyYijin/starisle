@extends('layouts.site')

@section('title', $siteName ?? 'Starisle')

@section('content')
    @php
        $startDate = \App\Models\Setting::query()->where('key', 'site_start_date')->value('value');
        $days = $startDate ? (int) \Carbon\Carbon::parse($startDate)->startOfDay()->diffInDays(now()->startOfDay()) : 0;
    @endphp

    <section class="site-hero">
        <h1>{{ $siteName ?? 'Starisle' }}</h1>
        <p>{{ $siteTagline ?: '在星与海之间，记录生活' }}</p>
        @if ($days > 0)
            <p class="text-sm muted">本站已运行 {{ $days }} 天</p>
        @endif
    </section>

    <div class="stat-grid">
        <div class="stat">
            <div class="value">{{ $stats['posts'] }}</div>
            <div class="label">篇文章</div>
        </div>
        <div class="stat">
            <div class="value">{{ $stats['comments'] }}</div>
            <div class="label">条评论</div>
        </div>
        <div class="stat">
            <div class="value">{{ $stats['photos'] }}</div>
            <div class="label">张照片</div>
        </div>
        <div class="stat">
            <div class="value">{{ $stats['cities'] }}</div>
            <div class="label">座到访城市</div>
        </div>
    </div>

    <div class="card" style="margin-top:18px;">
        <div class="card-title">
            <h3>站点功能</h3>
            <span class="badge badge-ok">{{ count($enabledModules) }} 个模块已启用</span>
        </div>

        @php
            $entries = [
                'articles' => ['文章', 'url' => 'posts', 'desc' => '按时间与分类浏览全部文章'],
                'gallery' => ['相册', 'url' => 'gallery', 'desc' => '照片墙与相册集'],
                'bgm' => ['背景音乐', 'url' => 'bgm', 'desc' => '网易云歌单，一进站就有音乐'],
                'couple' => ['情侣空间', 'url' => 'couple', 'desc' => '纪念日、愿望清单与悄悄话'],
                'footprints' => ['足迹地图', 'url' => 'footprints', 'desc' => '去过的城市点亮在星图上'],
                'wall' => ['留言墙', 'url' => 'wall', 'desc' => '想说点什么就写下来'],
                'friend_links' => ['友链', 'url' => 'links', 'desc' => '同行者的网站'],
            ];
            $visible = array_filter($entries, fn ($key) => in_array($key, $enabledModules, true), ARRAY_FILTER_USE_KEY);
        @endphp

        @if ($visible === [])
            <p class="text-sm muted" style="margin:0;">暂未开启任何前台模块，请登录后台在「功能开关」中启用。</p>
        @else
            <table class="data-table">
                <tbody>
                @foreach ($visible as $key => $entry)
                    <tr>
                        <th style="width:150px;"><a href="{{ url($entry['url']) }}">{{ $entry[0] }}</a></th>
                        <td class="muted">{{ $entry['desc'] }}</td>
                        <td style="width:120px;text-align:right;"><span class="badge mono">{{ $key }}</span></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <p class="text-sm muted" style="margin:14px 0 0;">
                第一批代码已提供地基与后台配置能力，文章、相册、足迹等前台页面将在后续批次接入。
            </p>
        @endif
    </div>
@endsection
