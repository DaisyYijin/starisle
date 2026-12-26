<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ModuleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ModuleController extends Controller
{
    public function __construct(protected ModuleService $modules)
    {
    }

    public function index(): View
    {
        return view('admin.settings.modules', [
            'modules' => $this->modules->all()->groupBy('group'),
            'groups' => $this->modules->groups(),
            'enabled' => $this->modules->enabledKeys(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $states = (array) $request->input('modules', []);

        $changed = $this->modules->setMany($states);

        return back()->with('status', $changed === 0 ? '功能开关没有变化。' : '已更新 '.$changed.' 个功能模块的开关状态。');
    }
}
