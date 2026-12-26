<?php

return [

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // 高德地图（足迹地图）：Key 只用于服务端下发配置，避免前端硬编码
    'amap' => [
        'key' => env('STARISLE_AMAP_KEY'),
        'security_code' => env('STARISLE_AMAP_SECURITY_CODE'),
    ],

    // 和风天气（首页挂件）
    'qweather' => [
        'key' => env('STARISLE_WEATHER_KEY'),
    ],

    // 网易云代理（Meting 兼容接口）
    'netease' => [
        'api' => env('STARISLE_NETEASE_API'),
    ],

];
