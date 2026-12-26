<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(protected SettingService $settings)
    {
    }

    public function edit(): View
    {
        return view('admin.settings.site', [
            'values' => $this->settings->all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:64'],
            'site_tagline' => ['nullable', 'string', 'max:191'],
            'site_start_date' => ['nullable', 'date'],
            'icp_number' => ['nullable', 'string', 'max:64'],
            'site_footer' => ['nullable', 'string', 'max:255'],
        ], [], [
            'site_name' => '站点名称',
            'site_tagline' => '站点副标题',
            'site_start_date' => '上线日期',
            'icp_number' => '备案号',
            'site_footer' => '页脚文案',
        ]);

        $map = [];

        foreach ($data as $key => $value) {
            $map[$key] = [
                'value' => (string) ($value ?? ''),
                'type' => 'string',
                'group' => 'site',
            ];
        }

        $this->settings->setMany($map);

        return redirect()->route('admin.settings.site')->with('status', '站点信息已保存。');
    }
}
