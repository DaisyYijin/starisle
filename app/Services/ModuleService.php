<?php

namespace App\Services;

use App\Models\Module;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * 功能模块开关。后台可随时启停，前台按 key 判断是否渲染入口。
 */
class ModuleService
{
    public const CACHE_KEY = 'starisle.modules';

    /** @var Collection<int, Module>|null */
    protected ?Collection $memo = null;

    /**
     * @return Collection<int, Module>
     */
    public function all(): Collection
    {
        if ($this->memo !== null) {
            return $this->memo;
        }

        $this->memo = Cache::rememberForever(self::CACHE_KEY, function () {
            try {
                return Module::query()->orderBy('sort')->orderBy('id')->get();
            } catch (Throwable) {
                return collect();
            }
        });

        return $this->memo;
    }

    public function isEnabled(string $key): bool
    {
        $module = $this->all()->firstWhere('key', $key);

        if ($module === null) {
            // 数据表尚未初始化时回退到配置文件默认值
            return (bool) data_get(config('starisle.modules'), $key.'.default', false);
        }

        return (bool) $module->is_enabled;
    }

    /**
     * 已启用模块的 key 列表。
     *
     * @return array<int, string>
     */
    public function enabledKeys(): array
    {
        return $this->all()->where('is_enabled', true)->pluck('key')->all();
    }

    /**
     * @return array<string, string>
     */
    public function groups(): array
    {
        return [
            'content' => '内容',
            'interaction' => '互动',
            'couple' => '情侣空间',
            'footprint' => '足迹地图',
            'experience' => '体验增强',
        ];
    }

    public function setMany(array $states): int
    {
        $states = array_map(function ($value) {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN);
        }, $states);

        $changed = 0;

        foreach ($this->all() as $module) {
            $enabled = $module->is_locked ? true : (bool) ($states[$module->key] ?? false);

            if ($module->is_enabled === $enabled) {
                continue;
            }

            $module->forceFill(['is_enabled' => $enabled])->save();
            $changed++;
        }

        $this->flush();

        return $changed;
    }

    public function flush(): void
    {
        $this->memo = null;
        Cache::forget(self::CACHE_KEY);
    }
}
