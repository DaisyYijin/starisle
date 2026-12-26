<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * 站点设置读写。所有值走缓存，写入后立即失效，避免每次请求打库。
 */
class SettingService
{
    public const CACHE_KEY = 'starisle.settings';

    /** @var array<string, string>|null */
    protected ?array $memo = null;

    /**
     * @return array<string, string>
     */
    public function all(): array
    {
        if ($this->memo !== null) {
            return $this->memo;
        }

        $this->memo = Cache::rememberForever(self::CACHE_KEY, function () {
            try {
                return Setting::query()->pluck('value', 'key')->all();
            } catch (Throwable) {
                // 安装前数据表不存在，静默降级为空
                return [];
            }
        });

        return $this->memo;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        return array_key_exists($key, $all) && $all[$key] !== null && $all[$key] !== ''
            ? $all[$key]
            : $default;
    }

    public function bool(string $key, bool $default = false): bool
    {
        $value = $this->get($key);

        if ($value === null) {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    public function int(string $key, int $default = 0): int
    {
        $value = $this->get($key);

        return $value === null ? $default : (int) $value;
    }

    public function set(string $key, mixed $value, array $meta = []): void
    {
        Setting::query()->updateOrCreate(
            ['key' => $key],
            [
                'value' => $this->normalize($value),
                'group' => $meta['group'] ?? 'site',
                'type' => $meta['type'] ?? $this->guessType($value),
                'remark' => $meta['remark'] ?? null,
            ]
        );

        $this->flush();
    }

    /**
     * @param array<string, mixed> $map 允许 ['key' => 'value'] 或 ['key' => ['value' => '', 'type' => 'int', 'remark' => '']]
     */
    public function setMany(array $map, string $group = 'site'): void
    {
        foreach ($map as $key => $item) {
            $value = is_array($item) && array_key_exists('value', $item) ? $item['value'] : $item;
            $type = is_array($item) && isset($item['type']) ? $item['type'] : $this->guessType($value);
            $remark = is_array($item) ? ($item['remark'] ?? null) : null;

            Setting::query()->updateOrCreate(
                ['key' => $key],
                [
                    'value' => $this->normalize($value),
                    'group' => is_array($item) && isset($item['group']) ? $item['group'] : $group,
                    'type' => $type,
                    'remark' => $remark,
                ]
            );
        }

        $this->flush();
    }

    /**
     * @return array<string, string>
     */
    public function group(string $group): array
    {
        try {
            return Setting::query()->where('group', $group)->pluck('value', 'key')->all();
        } catch (Throwable) {
            return [];
        }
    }

    public function flush(): void
    {
        $this->memo = null;
        Cache::forget(self::CACHE_KEY);
    }

    protected function normalize(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_array($value)) {
            return (string) json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        return (string) $value;
    }

    protected function guessType(mixed $value): string
    {
        return match (true) {
            is_bool($value) => 'bool',
            is_int($value) => 'int',
            is_array($value) => 'json',
            default => 'string',
        };
    }
}
