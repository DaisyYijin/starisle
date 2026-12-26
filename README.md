# Starisle · 星屿

> 在星与海之间，记录生活。
>
> 一个面向个人与情侣的轻量博客系统：Laravel 11 + MySQL 8.0，裸 PHP 与 Docker 双部署，
> 首次部署自带图形化安装向导，后台可随时开关功能模块与审核策略。

---

## 一、当前进度

本仓库为**第一批代码（地基批次）**，已完成可直接运行的最小可运行系统：

| 交付项 | 状态 | 说明 |
|---|---|---|
| Laravel 11 项目骨架 | 已完成 | `composer.json` / `bootstrap` / `config` / `routes` / `app` / `public` / `.env.example` |
| 全量数据库迁移 | 已完成 | 24 个迁移文件，覆盖 20 张业务表 + Laravel 系统表 |
| 首次安装向导 | 已完成 | 环境检测 → 数据库 → 管理员 → 站点信息 → 完成，安装后锁定向导 |
| 后台登录与基础框架 | 已完成 | 登录 / 仪表盘 / 站点信息 / 功能开关 / 审核设置 |
| Docker 部署 | 已完成 | `Dockerfile`（内置 Nginx + PHP-FPM）+ `docker-compose.yml` + 自动安装脚本 |
| 裸 PHP 部署文档 | 已完成 | 见 [docs/deploy-bare-php.md](docs/deploy-bare-php.md) |
| 文章 / 相册 / BGM / 情侣空间 / 足迹地图 / RSS / 留言墙 / 友链 前台页面 | 后续批次 | 数据表、模型、路由骨架与模块开关已就绪 |

后续批次计划见文末 [路线图](#十路线图)。

---

## 二、技术栈

- **后端**：PHP >= 8.2、Laravel 11.x
- **数据库**：MySQL 8.0（InnoDB、`utf8mb4_unicode_ci`），不支持 SQLite/PostgreSQL
- **模板与前端**：Blade + 原生 CSS（`public/css/app.css`），后续接入 Alpine.js / GSAP / Vite
- **部署**：裸 PHP（Nginx/Apache + PHP-FPM）与 Docker Compose（app 内置 nginx + php-fpm / mysql / queue / scheduler）
- **依赖组件**：`league/commonmark`（Markdown）、`ezyang/htmlpurifier`（HTML 净化）、`intervention/image`（图片处理）、`spatie/laravel-feed`（RSS）

---

## 三、目录结构

```
starisle/
├── app/
│   ├── Console/Commands/          # starisle:tick（定时任务）、starisle:setup（命令行安装）
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/             # 后台：登录、仪表盘、站点信息、模块开关、审核设置
│   │   │   ├── Install/           # 安装向导控制器
│   │   │   └── Site/              # 前台控制器
│   │   └── Middleware/            # EnsureInstalled（安装锁定）、EnsureAdmin（后台鉴权）
│   ├── Models/                    # 20 个业务模型
│   ├── Providers/AppServiceProvider.php
│   └── Services/                  # SettingService / ModuleService / InstallService
├── bootstrap/                     # 应用引导（路由、中间件别名、异常处理）
├── config/                        # Laravel 配置 + starisle.php（模块清单、安装要求）
├── database/migrations/           # 全量业务表迁移
├── docker/
│   ├── entrypoint.sh              # 容器启动：.env / APP_KEY / 等待数据库 / 可选自动安装
│   ├── nginx/default.conf         # Nginx 站点配置（构建进 app 镜像，fastcgi 走 127.0.0.1:9000）
│   └── php/php.ini                # PHP 运行时参数
├── docs/                          # 部署文档（裸 PHP / Docker / 数据库结构）
├── public/                        # 唯一 Web 根目录（index.php、css、favicon）
├── resources/views/               # Blade 视图：layouts / install / admin / site
├── routes/                        # web.php、console.php
├── storage/                       # 日志、缓存、上传（需可写）
├── .env.example
├── Dockerfile
├── docker-compose.yml
├── docker-compose.simple.yml      # 精简版：app + mysql 两服务，直拉 GHCR 镜像
└── README.md
```

---

## 四、环境要求

| 组件 | 版本 | 说明 |
|---|---|---|
| PHP | >= 8.2（推荐 8.3） | 扩展：pdo、pdo_mysql、mbstring、openssl、tokenizer、ctype、json、fileinfo、curl、xml；建议 gd、zip、intl、bcmath |
| MySQL | 8.0+ | 字符集 `utf8mb4`，排序 `utf8mb4_unicode_ci` |
| Web 服务器 | Nginx 1.20+ / Apache 2.4+ | **DocumentRoot 必须指向 `public/`** |
| Composer | 2.x | 仅在部署阶段安装依赖时需要 |
| 磁盘 | >= 500MB | 相册与上传文件按需扩展 |

---

## 五、快速开始

### 方式 A：裸 PHP + 安装向导（推荐个人服务器）

```bash
# 1. 获取代码
git clone <你的仓库地址> starisle && cd starisle

# 2. 安装依赖
composer install --no-dev --optimize-autoloader

# 3. 准备目录与环境文件
cp .env.example .env
mkdir -p storage/app/public/uploads storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

# 4. 配置 Web 服务器（Nginx 示例见 docs/deploy-bare-php.md），
#    浏览器访问站点首页，未安装时首页即部署页面
```

安装向导共 4 步：

1. **环境检测**：PHP 版本、扩展、目录可写性、MySQL 版本要求
2. **数据库配置**：主机、端口、库名、账号、密码，可选「自动创建数据库」
3. **管理员账号**：登录名、昵称、邮箱、密码
4. **站点信息**：站点名称、站点地址、副标题、上线日期、备案号

完成后写入 `storage/app/installed.lock`，向导自动封闭（再次访问 `/install` 会跳转后台）。

### 方式 B：命令行安装（CI / 自动化）

```bash
cp .env.example .env
# 编辑 .env：填写 DB_* 与 STARISLE_ADMIN_*
php artisan starisle:setup        # 加 --force 可跳过「默认密码」提示
```

### 方式 C：Docker Compose

```bash
cp .env.example .env             # 按需修改 DB_PASSWORD / MYSQL_ROOT_PASSWORD / APP_URL / HTTP_PORT
docker compose up -d --build     # 首次构建约 3-5 分钟
# 访问 http://localhost:8080 完成向导（未安装时首页即部署页面）
```

`app` 容器内已内置 Nginx + PHP-FPM，只映射一个端口即可通过 `IP:端口` 访问
（`HTTP_PORT=180` → `http://服务器IP:180`），与 emlog 官方镜像的用法一致。
容器内工作目录统一为 `/app`（站点根 `/app/public`，数据在 `/app/storage`），
需要把宿主机目录整站挂到 `/app` 时可参考文档里的「整站挂载」一节。
只想跑最小组合时用精简版：

```bash
docker compose -f docker-compose.simple.yml pull
docker compose -f docker-compose.simple.yml up -d
```

全自动安装（跳过向导）：

```dotenv
STARISLE_AUTO_INSTALL=true
STARISLE_ADMIN_USERNAME=admin
STARISLE_ADMIN_PASSWORD=请改成强密码
STARISLE_ADMIN_EMAIL=you@example.com
```

详见 [docs/deploy-docker.md](docs/deploy-docker.md)。

### 方式 D：拉取 GitHub 预构建镜像（不在服务器编译）

推送到 `main` 或打 `v*` tag 后，GitHub Actions 自动构建镜像并推送到 GHCR（默认 x86_64）：

```bash
cp .env.example .env
echo 'STARISLE_IMAGE=ghcr.io/daisyyijin/starisle:latest' >> .env
docker compose pull && docker compose up -d
```

镜像地址：`ghcr.io/daisyyijin/starisle:latest`（也提供 `:v1.0.0`、`:sha-xxxxxxx`）。
流程说明见 [`.github/workflows/docker-publish.yml`](.github/workflows/docker-publish.yml)，
部署细节见 [docs/deploy-docker.md](docs/deploy-docker.md)。

---

## 六、功能模块与开关

后台 **设置 → 功能开关** 可随时启停以下模块（数据存 `modules` 表，`articles` 为核心模块不可关闭）：

| 分组 | 模块 | 说明 |
|---|---|---|
| 内容 | 文章系统、分类、标签、独立页面、RSS/Atom | Markdown 写作、目录归档、Feed 订阅 |
| 互动 | 评论、留言墙、友链 | 审核队列、楼中楼、申请表单 |
| 情侣空间 | 情侣空间 | 情侣绑定、纪念日、留言、愿望清单、共享相册 |
| 足迹地图 | 足迹地图 | 高德地图（GCJ-02）、到访流水、内容关联 |
| 体验增强 | 相册、BGM、天气、阅读进度、目录、代码高亮、深色模式、自定义光标、彩蛋、访问统计 | 视觉与阅读体验增强 |

审核相关选项集中在 **设置 → 审核设置**：

- 评论：审核策略（不需要审核 / 先审后发 / 仅游客需审核）、是否允许游客评论、楼中楼开关与层级、频率上限、邮件通知
- 留言墙：开关、审核策略、频率上限、敏感词
- 友链：开关、审核策略
- 通用：留言墙提示语

---

## 七、数据表一览

| 分组 | 表 |
|---|---|
| 账户与系统 | `users`、`password_reset_tokens`、`sessions`、`cache`、`cache_locks`、`jobs`、`job_batches`、`failed_jobs` |
| 站点配置 | `settings`、`modules` |
| 内容 | `posts`、`categories`、`tags`、`post_tag`、`pages`、`comments` |
| 相册 | `albums`、`photos` |
| BGM | `bgm_tracks` |
| 情侣空间 | `couples`、`couple_events`、`love_notes`、`couple_wishes` |
| 足迹地图 | `geo_cities`、`footprints`、`footprint_visits`、`footprint_links` |
| 社交 | `friend_links`、`wall_messages` |

字段说明见 [docs/database.md](docs/database.md)。

---

## 八、常用命令

```bash
php artisan starisle:tick        # 定时任务：发布到期文章、校正计数（建议每小时）
php artisan starisle:setup       # 非交互安装（未安装时可用）
php artisan migrate --force      # 升级时执行迁移
php artisan storage:link         # 建立 public/storage 软链接（图片访问必需）
php artisan queue:work           # 队列消费（图片处理、邮件通知）
php artisan optimize:clear       # 清理配置/路由/视图缓存
```

**必须配置的定时任务**（裸 PHP 环境）：

```cron
* * * * * cd /var/www/starisle && php artisan schedule:run >> /dev/null 2>&1
```

---

## 九、安全说明

- 安装向导在 `storage/app/installed.lock` 存在后自动封闭，无法重复安装
- 后台登录使用 `throttle:10,1` 限流，登录失败不泄露账号是否存在
- `public/.htaccess` 与 Nginx 配置均禁止执行上传目录中的 PHP 文件
- `.env`、`storage`、`vendor`、`database` 等目录已在 Web 层与 `.gitignore` 中屏蔽
- 部署后请务必：`APP_DEBUG=false`、使用强数据库密码、开启 HTTPS、定期备份 `storage` 与数据库

---

## 十、路线图

| 批次 | 内容 |
|---|---|
| **第一批（本仓库）** | 项目骨架、全量迁移、安装向导、后台登录与设置（含模块开关、审核设置）、Docker 与裸 PHP 部署 |
| 第二批 | 文章 / 分类 / 标签 / 页面 的完整 CRUD 与前台展示、Markdown 渲染、目录、代码高亮、阅读进度 |
| 第三批 | 评论（楼中楼与审核）、留言墙、友链墙、RSS 输出、评论邮件通知 |
| 第四批 | 相册（上传、缩略图、WebP）、BGM（网易云歌单/单曲）、情侣空间、足迹地图、天气、彩蛋等体验增强 |

---

## 十一、许可

个人项目，默认保留所有权利。如需开源请自行补充 LICENSE。
