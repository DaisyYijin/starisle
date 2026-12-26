<?php

return [

    /*
    |--------------------------------------------------------------------------
    | 应用名称
    |--------------------------------------------------------------------------
    */
    'name' => env('APP_NAME', 'Starisle'),

    'env' => env('APP_ENV', 'production'),

    'debug' => (bool) env('APP_DEBUG', false),

    'url' => env('APP_URL', 'http://localhost'),

    'timezone' => env('APP_TIMEZONE', 'Asia/Shanghai'),

    'locale' => env('APP_LOCALE', 'zh_CN'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'zh_CN'),

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

    /*
    |--------------------------------------------------------------------------
    | 服务提供者
    |--------------------------------------------------------------------------
    | 注意：Laravel 11 起不要再在 config/app.php 里声明 providers。
    | 一旦这里出现 providers 键，框架会用它替换默认 provider 清单，
    | 导致 View / Session / Database / Encryption 等核心服务全部不注册，
    | 启动即报 Target class [view] does not exist。
    | 应用自己的 provider 请写在 bootstrap/providers.php。
    */

];
