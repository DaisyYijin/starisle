# Starisle 数据表结构

数据库：MySQL 8.0 / InnoDB / `utf8mb4` / `utf8mb4_unicode_ci`。
全部迁移位于 `database/migrations/`，执行 `php artisan migrate` 即可建库。

---

## 一、账户与系统

| 表 | 关键字段 | 说明 |
|---|---|---|
| `users` | `username`(唯一)、`email`、`password`、`role`(`admin`/`editor`/`user`)、`status`(`active`/`disabled`)、`avatar_path`、`last_login_at` | 管理员与普通用户共用 |
| `password_reset_tokens` | `email`、`token` | 密码找回 |
| `sessions` | `id`、`user_id`、`payload` | 数据库会话（可用 file 驱动） |
| `cache` / `cache_locks` | `key`、`value`、`expiration` | 缓存与原子锁 |
| `jobs` / `job_batches` / `failed_jobs` | — | 队列（邮件通知、图片处理） |

## 二、站点配置

| 表 | 关键字段 | 说明 |
|---|---|---|
| `settings` | `key`(主键)、`value`、`group`、`type`(`string`/`bool`/`int`/`json`)、`remark` | 键值配置，含站点信息与审核策略 |
| `modules` | `key`(唯一)、`name`、`group`、`description`、`is_enabled`、`is_locked`、`sort` | 功能模块开关，`is_locked` 模块不可关闭 |

## 三、内容

| 表 | 关键字段 | 说明 |
|---|---|---|
| `posts` | `user_id`、`category_id`、`couple_id`、`slug`(唯一)、`title`、`excerpt`、`content_md`、`content_html`、`cover_path`、`status`(`draft`/`published`/`scheduled`)、`visibility`(`public`/`private`/`couple`)、`is_pinned`、`allow_comments`、`views`、`word_count`、`reading_time`、`published_at`、`deleted_at` | 文章；`title`/`excerpt` 建全文索引 |
| `categories` | `parent_id`、`slug`(唯一)、`name`、`description`、`cover_path`、`sort` | 支持二级分类 |
| `tags` | `slug`(唯一)、`name`、`color`、`sort` | 标签 |
| `post_tag` | `post_id`、`tag_id`（复合主键） | 文章-标签多对多 |
| `pages` | `slug`(唯一)、`title`、`content_md`、`content_html`、`status`、`template`、`show_in_nav`、`sort`、`seo_title`、`seo_description` | 独立页面 |
| `comments` | `post_id`、`page_id`、`parent_id`、`user_id`、`author_name`、`author_email`、`author_url`、`content`、`mood`、`status`(`pending`/`approved`/`spam`)、`is_admin`、`depth`、`ip`、`user_agent` | 评论与楼中楼 |

## 四、相册与 BGM

| 表 | 关键字段 | 说明 |
|---|---|---|
| `albums` | `slug`(唯一)、`title`、`description`、`cover_path`、`visibility`、`couple_id`、`photo_count`、`sort` | 相册；`couple_id` 非空即情侣共享相册 |
| `photos` | `album_id`、`file_hash`(唯一)、`path`、`thumb_small`、`thumb_large`、`webp_path`、`width`、`height`、`size`、`mime`、`taken_at`、`camera`、`latitude`、`longitude`(WGS-84)、`place`、`caption`、`sort` | 照片；EXIF 拍摄时间与坐标 |
| `bgm_tracks` | `netease_id`、`source_type`(`0` 歌单 / `1` 单曲)、`name`、`artist`、`cover_path`、`cover_url`、`duration`、`available`、`sort`、`is_active`、`synced_at` | 网易云 BGM 曲目缓存 |

## 五、情侣空间

| 表 | 关键字段 | 说明 |
|---|---|---|
| `couples` | `invite_code`(唯一)、`user_a_id`、`user_b_id`、`status`(`pending`/`active`/`ended`)、`start_date`、`bgm_track_id`、`title`、`bound_at` | 情侣关系（单向绑定两账号） |
| `couple_events` | `couple_id`、`title`、`event_date`、`repeat_type`(`none`/`yearly`/`monthly`)、`icon`、`remind_days`、`note` | 纪念日与倒计时 |
| `love_notes` | `couple_id`、`author_id`、`content`、`mood`、`is_public`、`deleted_at` | 情侣留言 |
| `couple_wishes` | `couple_id`、`title`、`note`、`done`、`done_at`、`created_by` | 愿望清单 |

## 六、足迹地图

| 表 | 关键字段 | 说明 |
|---|---|---|
| `geo_cities` | `adcode`(唯一)、`name`、`province`、`country`、`latitude`、`longitude`（GCJ-02）、`is_hot` | 城市字典 |
| `footprints` | `city_id`(唯一)、`status`(`visited`/`lived`/`wishlist`)、`first_visit_at`、`last_visit_at`、`visit_count`、`note`、`cover_photo_id`、`is_public`、`sort` | 一个城市一条足迹 |
| `footprint_visits` | `footprint_id`、`visited_at`、`note` | 到访流水 |
| `footprint_links` | `footprint_id`、`linkable_type`(`post`/`album`/`photo`)、`linkable_id` | 足迹与内容的关联 |

> 坐标说明：`geo_cities` 存 GCJ-02（高德坐标系），`photos` 存原始 WGS-84（EXIF）。
> 展示时需做 WGS-84 → GCJ-02 转换，避免地图偏移。

## 七、社交

| 表 | 关键字段 | 说明 |
|---|---|---|
| `friend_links` | `name`、`url`、`logo_path`、`description`、`email`、`status`(`pending`/`approved`/`rejected`)、`is_visible`、`sort`、`remark`、`ip` | 友链申请与展示 |
| `wall_messages` | `user_id`、`nickname`、`email`、`avatar_path`、`content`、`mood`、`color`、`status`、`is_pinned`、`reply`、`ip`、`user_agent`、`deleted_at` | 留言墙 |

---

## 八、约定

- 所有时间字段使用 `DATETIME`，时区统一 `Asia/Shanghai`
- 软删除（`deleted_at`）用于 `posts`、`pages`、`comments`、`love_notes`、`wall_messages`
- 金额/计数类字段使用无符号整数，计数由 `starisle:tick` 定期校正
- 敏感字段（邮箱、IP、坐标）在模型层 `$hidden` 隐藏，仅后台可见
