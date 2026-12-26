@extends('layouts.admin')

@section('title', '审核设置')
@section('heading', '审核设置')

@section('content')
    <form method="post" action="{{ route('admin.settings.review.update') }}">
        @csrf

        <div class="card">
            <div class="card-title"><h3>评论审核</h3></div>

            <div class="form-grid">
                <div class="form-row">
                    <label class="form-label" for="comment_audit">评论审核策略</label>
                    <select class="form-select" id="comment_audit" name="comment_audit">
                        @foreach ($fields['comment_audit']['options'] as $value => $label)
                            <option value="{{ $value }}" @selected(($values['comment_audit'] ?? 'pending') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <div class="form-help">「先审后发」时，新评论需在后台通过后才会展示。</div>
                </div>

                <div class="form-row">
                    <label class="form-label" for="comment_max_depth">最大嵌套层级</label>
                    <input class="form-input" id="comment_max_depth" name="comment_max_depth" type="number" min="0" max="5"
                           value="{{ old('comment_max_depth', $values['comment_max_depth'] ?? 3) }}">
                    <div class="form-help">0 表示关闭楼中楼（仅一层平铺）。</div>
                </div>

                <div class="form-row">
                    <label class="form-label" for="comment_rate_limit">评论频率上限（次/分钟/IP）</label>
                    <input class="form-input" id="comment_rate_limit" name="comment_rate_limit" type="number" min="0" max="120"
                           value="{{ old('comment_rate_limit', $values['comment_rate_limit'] ?? 5) }}">
                </div>
            </div>

            <div class="form-row">
                <label class="form-check">
                    <input type="checkbox" name="comment_guest_allowed" value="1"
                        {{ old('comment_guest_allowed', filter_var($values['comment_guest_allowed'] ?? '0', FILTER_VALIDATE_BOOLEAN)) ? 'checked' : '' }}>
                    <span>允许未登录访客评论（需填写昵称与邮箱）</span>
                </label>
            </div>

            <div class="form-row">
                <label class="form-check">
                    <input type="checkbox" name="comment_nested_enabled" value="1"
                        {{ old('comment_nested_enabled', filter_var($values['comment_nested_enabled'] ?? '1', FILTER_VALIDATE_BOOLEAN)) ? 'checked' : '' }}>
                    <span>开启楼中楼回复</span>
                </label>
            </div>

            <div class="form-row">
                <label class="form-check">
                    <input type="checkbox" name="comment_notify_admin" value="1"
                        {{ old('comment_notify_admin', filter_var($values['comment_notify_admin'] ?? '1', FILTER_VALIDATE_BOOLEAN)) ? 'checked' : '' }}>
                    <span>有新评论时邮件通知站长</span>
                </label>
            </div>

            <div class="form-row">
                <label class="form-check">
                    <input type="checkbox" name="comment_notify_reply" value="1"
                        {{ old('comment_notify_reply', filter_var($values['comment_notify_reply'] ?? '1', FILTER_VALIDATE_BOOLEAN)) ? 'checked' : '' }}>
                    <span>被回复时邮件通知评论者</span>
                </label>
            </div>
        </div>

        <div class="card">
            <div class="card-title"><h3>留言墙</h3></div>

            <div class="form-row">
                <label class="form-check">
                    <input type="checkbox" name="wall_enabled" value="1"
                        {{ old('wall_enabled', filter_var($values['wall_enabled'] ?? '1', FILTER_VALIDATE_BOOLEAN)) ? 'checked' : '' }}>
                    <span>开启留言墙</span>
                </label>
            </div>

            <div class="form-grid">
                <div class="form-row">
                    <label class="form-label" for="wall_audit">留言审核策略</label>
                    <select class="form-select" id="wall_audit" name="wall_audit">
                        @foreach ($fields['wall_audit']['options'] as $value => $label)
                            <option value="{{ $value }}" @selected(($values['wall_audit'] ?? 'pending') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-row">
                    <label class="form-label" for="wall_rate_limit">留言频率上限（条/分钟/IP）</label>
                    <input class="form-input" id="wall_rate_limit" name="wall_rate_limit" type="number" min="0" max="60"
                           value="{{ old('wall_rate_limit', $values['wall_rate_limit'] ?? 3) }}">
                </div>
            </div>

            <div class="form-row">
                <label class="form-label" for="wall_sensitive_words">敏感词过滤</label>
                <input class="form-input" id="wall_sensitive_words" name="wall_sensitive_words" type="text"
                       value="{{ old('wall_sensitive_words', $values['wall_sensitive_words'] ?? '') }}"
                       placeholder="广告,加微信,代购">
                <div class="form-help">英文逗号分隔，命中后留言进入待审核队列。</div>
            </div>

            <div class="form-row">
                <label class="form-label" for="guestbook_notice">留言墙提示语</label>
                <input class="form-input" id="guestbook_notice" name="guestbook_notice" type="text" maxlength="191"
                       value="{{ old('guestbook_notice', $values['guestbook_notice'] ?? '写下你想说的话，我会看到。') }}">
            </div>
        </div>

        <div class="card">
            <div class="card-title"><h3>友链申请</h3></div>

            <div class="form-row">
                <label class="form-check">
                    <input type="checkbox" name="friend_link_enabled" value="1"
                        {{ old('friend_link_enabled', filter_var($values['friend_link_enabled'] ?? '1', FILTER_VALIDATE_BOOLEAN)) ? 'checked' : '' }}>
                    <span>开启友链申请入口</span>
                </label>
            </div>

            <div class="form-row">
                <label class="form-label" for="friend_link_audit">友链审核策略</label>
                <select class="form-select" id="friend_link_audit" name="friend_link_audit">
                    @foreach ($fields['friend_link_audit']['options'] as $value => $label)
                        <option value="{{ $value }}" @selected(($values['friend_link_audit'] ?? 'pending') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="form-actions" style="border-top:none;">
            <span class="text-sm muted">审核策略对所有新提交内容生效，历史内容状态不受影响。</span>
            <button class="btn btn-primary" type="submit">保存审核设置</button>
        </div>
    </form>
@endsection
