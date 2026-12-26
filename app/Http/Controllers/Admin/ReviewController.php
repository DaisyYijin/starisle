<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    /**
     * 审核相关设置项：类型用于写库时标记字段，bool 项未勾选即关闭。
     */
    protected const FIELDS = [
        'comment_audit' => ['label' => '评论审核策略', 'type' => 'select', 'options' => ['none' => '不需要审核', 'pending' => '先审后发', 'guest_only' => '仅游客需审核'], 'group' => 'comment'],
        'comment_guest_allowed' => ['label' => '允许游客评论', 'type' => 'bool', 'group' => 'comment'],
        'comment_nested_enabled' => ['label' => '开启楼中楼回复', 'type' => 'bool', 'group' => 'comment'],
        'comment_max_depth' => ['label' => '最大嵌套层级', 'type' => 'int', 'group' => 'comment'],
        'comment_rate_limit' => ['label' => '评论频率上限（次/分钟）', 'type' => 'int', 'group' => 'comment'],
        'comment_notify_admin' => ['label' => '有新评论时邮件通知我', 'type' => 'bool', 'group' => 'comment'],
        'comment_notify_reply' => ['label' => '被回复时通知评论者', 'type' => 'bool', 'group' => 'comment'],
        'wall_enabled' => ['label' => '开启留言墙', 'type' => 'bool', 'group' => 'review'],
        'wall_audit' => ['label' => '留言审核策略', 'type' => 'select', 'options' => ['none' => '不需要审核', 'pending' => '先审后发'], 'group' => 'review'],
        'wall_rate_limit' => ['label' => '留言频率上限（条/分钟）', 'type' => 'int', 'group' => 'review'],
        'wall_sensitive_words' => ['label' => '敏感词（英文逗号分隔）', 'type' => 'string', 'group' => 'review'],
        'friend_link_enabled' => ['label' => '开启友链申请', 'type' => 'bool', 'group' => 'review'],
        'friend_link_audit' => ['label' => '友链审核策略', 'type' => 'select', 'options' => ['none' => '直接通过', 'pending' => '人工审核'], 'group' => 'review'],
        'guestbook_notice' => ['label' => '留言墙提示语', 'type' => 'string', 'group' => 'review'],
    ];

    public function __construct(protected SettingService $settings)
    {
    }

    public function edit(): View
    {
        return view('admin.settings.review', [
            'fields' => self::FIELDS,
            'values' => $this->settings->all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $map = [];

        foreach (self::FIELDS as $key => $field) {
            switch ($field['type']) {
                case 'bool':
                    $map[$key] = [
                        'value' => $request->boolean($key) ? '1' : '0',
                        'type' => 'bool',
                        'group' => $field['group'],
                    ];
                    break;

                case 'int':
                    $value = (int) $request->input($key, 0);
                    $map[$key] = [
                        'value' => (string) max(0, $value),
                        'type' => 'int',
                        'group' => $field['group'],
                    ];
                    break;

                case 'select':
                    $value = (string) $request->input($key, '');
                    if (! array_key_exists($value, $field['options'])) {
                        $value = array_key_first($field['options']);
                    }
                    $map[$key] = [
                        'value' => $value,
                        'type' => 'string',
                        'group' => $field['group'],
                    ];
                    break;

                default:
                    $map[$key] = [
                        'value' => (string) $request->input($key, ''),
                        'type' => 'string',
                        'group' => $field['group'],
                    ];
            }
        }

        $this->settings->setMany($map);

        return redirect()->route('admin.settings.review')->with('status', '审核与互动设置已保存。');
    }
}
