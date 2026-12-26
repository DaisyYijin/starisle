<?php

return [

    /*
    |--------------------------------------------------------------------------
    | 版本与安装锁
    |--------------------------------------------------------------------------
    */
    'version' => '1.0.0',

    'install' => [
        // 安装完成后写入该文件，用于锁定安装向导
        'lock_file' => storage_path('app/installed.lock'),
        // 安装向导允许的最小 PHP 版本
        'min_php' => '8.2.0',
        // 安装向导检测的扩展
        'required_extensions' => [
            'pdo', 'pdo_mysql', 'mbstring', 'openssl', 'tokenizer',
            'ctype', 'json', 'fileinfo', 'curl', 'xml',
        ],
        'optional_extensions' => [
            'gd' => '相册缩略图处理',
            'zip' => '批量导入与备份打包',
            'bcmath' => '站点天数等精确时间计算',
        ],
        // 需要可写的目录 / 文件
        'writable_paths' => [
            '.env',
            'storage',
            'storage/app',
            'storage/app/public',
            'storage/framework',
            'storage/framework/cache',
            'storage/framework/sessions',
            'storage/framework/views',
            'storage/logs',
            'bootstrap/cache',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | 功能模块清单
    |--------------------------------------------------------------------------
    | key      唯一标识，写入 modules 表
    | group    后台分组：content / interaction / couple / footprint / experience
    | default  首次安装时的默认开关
    */
    'modules' => [

        'articles' => [
            'name' => '文章系统',
            'group' => 'content',
            'description' => 'Markdown 写作、草稿/发布、置顶、阅读量统计。',
            'default' => true,
            'locked' => true,
        ],
        'categories' => [
            'name' => '分类',
            'group' => 'content',
            'description' => '文章分类目录与归档页。',
            'default' => true,
        ],
        'tags' => [
            'name' => '标签',
            'group' => 'content',
            'description' => '文章标签云与标签页。',
            'default' => true,
        ],
        'pages' => [
            'name' => '独立页面',
            'group' => 'content',
            'description' => '关于、隐私政策等静态页面。',
            'default' => true,
        ],
        'comments' => [
            'name' => '评论',
            'group' => 'interaction',
            'description' => '文章评论、楼中楼回复、审核队列。',
            'default' => true,
        ],
        'rss' => [
            'name' => 'RSS / Atom 订阅',
            'group' => 'content',
            'description' => '全站与分类的 feed 输出。',
            'default' => true,
        ],
        'gallery' => [
            'name' => '相册',
            'group' => 'content',
            'description' => '相册分组、批量上传、EXIF、瀑布流与灯箱。',
            'default' => true,
        ],
        'bgm' => [
            'name' => '网易云 BGM',
            'group' => 'experience',
            'description' => '悬浮播放器、歌单配置、版权失效置灰。',
            'default' => true,
        ],
        'couple' => [
            'name' => '情侣空间',
            'group' => 'couple',
            'description' => '情侣绑定、在一起天数、纪念日、共享相册。',
            'default' => false,
        ],
        'footprints' => [
            'name' => '足迹地图',
            'group' => 'footprint',
            'description' => '城市点亮、轨迹连线、省份覆盖、城市详情。',
            'default' => false,
        ],
        'wall' => [
            'name' => '留言墙',
            'group' => 'interaction',
            'description' => '访客短留言，审核后展示。',
            'default' => true,
        ],
        'friend_links' => [
            'name' => '友情链接',
            'group' => 'interaction',
            'description' => '友链申请、审核、上墙展示。',
            'default' => true,
        ],
        'weather' => [
            'name' => '天气挂件',
            'group' => 'experience',
            'description' => '首页实时天气与穿衣指数。',
            'default' => false,
        ],
        'reading_progress' => [
            'name' => '阅读进度条',
            'group' => 'experience',
            'description' => '文章页顶部阅读进度提示。',
            'default' => true,
        ],
        'toc' => [
            'name' => '文章目录',
            'group' => 'experience',
            'description' => '自动提取标题生成锚点目录。',
            'default' => true,
        ],
        'code_highlight' => [
            'name' => '代码高亮',
            'group' => 'experience',
            'description' => 'Prism.js 多主题代码高亮。',
            'default' => true,
        ],
        'dark_mode' => [
            'name' => '深色模式',
            'group' => 'experience',
            'description' => '深浅色切换与时间主题。',
            'default' => true,
        ],
        'custom_cursor' => [
            'name' => '自定义光标',
            'group' => 'experience',
            'description' => '自定义光标与尾迹光效。',
            'default' => false,
        ],
        'easter_egg' => [
            'name' => '暗藏彩蛋',
            'group' => 'experience',
            'description' => '关键词组合触发的隐藏动画与私密留言。',
            'default' => false,
        ],
        'visitor_stats' => [
            'name' => '访问量可视化',
            'group' => 'experience',
            'description' => 'PV/UV 统计与趋势折线图。',
            'default' => false,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | 审核与互动默认设置
    |--------------------------------------------------------------------------
    */
    'review' => [
        'comment_audit' => 'pending',
        'comment_guest_allowed' => '1',
        'comment_nested_enabled' => '1',
        'comment_max_depth' => '3',
        'comment_rate_limit' => '5',
        'comment_notify_admin' => '1',
        'comment_notify_reply' => '1',
        'wall_enabled' => '1',
        'wall_audit' => 'pending',
        'wall_rate_limit' => '3',
        'wall_sensitive_words' => '',
        'friend_link_audit' => 'pending',
        'friend_link_enabled' => '1',
        'guestbook_notice' => '慢慢写，都会被看到。',
    ],

    /*
    |--------------------------------------------------------------------------
    | 上传限制
    |--------------------------------------------------------------------------
    */
    'upload' => [
        'max_kb' => 20480,
        'image_mimes' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif'],
        'thumb_small_width' => 480,
        'thumb_large_width' => 1600,
    ],

    /*
    |--------------------------------------------------------------------------
    | 门户导航（后续批次接入前台视图时使用）
    |--------------------------------------------------------------------------
    */
    'nav' => [
        ['label' => '首页', 'route' => 'home'],
        ['label' => '文章', 'route' => 'home', 'module' => 'articles'],
        ['label' => '相册', 'route' => 'home', 'module' => 'gallery'],
        ['label' => '足迹', 'route' => 'home', 'module' => 'footprints'],
        ['label' => '留言墙', 'route' => 'home', 'module' => 'wall'],
        ['label' => '友链', 'route' => 'home', 'module' => 'friend_links'],
    ],

];
