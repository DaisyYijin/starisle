# Starisle Docker 部署指南

`docker-compose.yml` 内置 5 个服务：`app`（PHP-FPM）、`nginx`、`mysql`、`queue`、`scheduler`。
一条命令拉起完整站点，无需在宿主机安装 PHP / MySQL / Nginx。

---

## 一、前置条件

- Docker Engine 24+ 与 Docker Compose v2（`docker compose version` 可验证）
- 宿主机可访问 Docker Hub（国内可配置镜像加速）
- 至少 1GB 内存、2GB 磁盘

---

## 二、快速开始

```bash
git clone <你的仓库地址> starisle
cd starisle

# 1. 环境文件（compose 会读取其中的变量做插值）
cp .env.example .env
# 建议修改：DB_PASSWORD、MYSQL_ROOT_PASSWORD、APP_URL、HTTP_PORT

# 2. 构建并启动
docker compose up -d --build

# 3. 查看状态与日志
docker compose ps
docker compose logs -f app
```

启动完成后：

- 站点：`http://<服务器IP>:8080`（端口由 `.env` 的 `HTTP_PORT` 决定）
- 安装向导：`http://<服务器IP>:8080/install`
- 后台：`http://<服务器IP>:8080/admin`

首次启动时 `entrypoint.sh` 会自动：复制 `.env` → 生成 `APP_KEY` → 创建 `public/storage` 软链 →
等待 MySQL 就绪 → 执行 `package:discover` → 检测是否已安装 → 缓存配置与路由。

> **必须在 `git clone` 出来的完整项目目录里执行 `docker compose`。**
> `public/` 采用宿主机绑定挂载，只拷 `docker-compose.yml` 会挂到空目录，nginx 直接 502。

### 方式一：服务器本地构建（默认）

### 固化依赖版本（建议首次构建后立即执行）

仓库暂未提交 `composer.lock`，此时 `composer install` 会按 `composer.json` 解析当期最新兼容版本，
每次重建可能装到不同的小版本。首次构建成功后把锁文件导出并提交，之后构建即可复现：

```bash
docker compose run --rm --no-deps --entrypoint sh app -c "cat composer.lock" > composer.lock
git add composer.lock
git commit -m "chore: 固化 composer 依赖锁"
```

### 方式二：拉取 GitHub 已构建好的镜像（不在服务器构建）

仓库内置 `.github/workflows/docker-publish.yml`：每次推送到 `main`（或打 `v*` tag）都会自动
构建镜像并推送到 GitHub Container Registry（GHCR）。服务器上无需编译 PHP 扩展，直接拉取即可。

镜像地址格式：

```
ghcr.io/<GitHub用户名小写>/<仓库名小写>:latest        # 默认分支最新
ghcr.io/<GitHub用户名小写>/<仓库名小写>:v1.0.0        # 打 tag 时生成
```

以仓库 `DaisyYijin/starisle` 为例即 `ghcr.io/daisyijin/starisle:latest`。

```bash
git clone <你的仓库地址> starisle     # 仍需克隆源码：.env.example、public/、docker/ 等需要它
cd starisle
cp .env.example .env
# 在 .env 中追加镜像地址
echo 'STARISLE_IMAGE=ghcr.io/daisyijin/starisle:latest' >> .env

# 首次拉取私有镜像前先登录（公开镜像可跳过）
echo <你的PAT> | docker login ghcr.io -u <GitHub用户名> --password-stdin

docker compose pull               # 只拉镜像，不构建
docker compose up -d
```

说明：

- `docker-compose.yml` 中 `app` 与 `queue` 的 `image` 均为 `${STARISLE_IMAGE:-starisle:latest}`。
  **不设 `STARISLE_IMAGE` 时仍是本地构建**（`docker compose up -d --build`），设了则走拉取。
- `public/` 依旧是宿主机绑定挂载，所以源码目录必须在位；拉取的镜像只替换 PHP 应用层。
- GHCR 包默认继承仓库可见性：仓库 Public，包通常也是 Public，可匿名拉取；
  若首次 push 后包变为 Private，到 GitHub → 个人主页 → Packages → 该包 → Settings → Change visibility 改为 Public。
- 想拉指定版本就换成 `:v1.0.0` 或 `:sha-xxxxxxx`（Actions 构建输出里会列出全部 tags）。
- 默认只构建 `linux/amd64`。ARM 服务器（Oracle 云 ARM 实例、树莓派、Apple 芯片本机）需把
  `docker-publish.yml` 中环境变量 `PLATFORMS` 改为 `linux/amd64,linux/arm64` 后重新触发一次；
  QEMU 模拟编译 PHP 扩展耗时较长（单次 30 分钟以上），属正常现象。

---

## 三、两种安装方式

### A. 图形化安装向导（默认）

直接访问 `/install` 完成四步配置。数据库信息填写：

| 项目 | 值 |
|---|---|
| 主机 | `mysql`（容器服务名，**不是** 127.0.0.1） |
| 端口 | `3306` |
| 数据库名 | `.env` 中的 `DB_DATABASE` |
| 用户名 / 密码 | `.env` 中的 `DB_USERNAME` / `DB_PASSWORD` |

> 容器内 `.env` 的数据库配置由 compose 的 `environment` 覆盖，
> 安装向导写入的配置也会被 `entrypoint.sh` 的 `apply_env` 同步，两者保持一致。

### B. 全自动安装（推荐用于 CI/一键部署）

在 `.env` 中追加：

```dotenv
STARISLE_AUTO_INSTALL=true
STARISLE_ADMIN_USERNAME=admin
STARISLE_ADMIN_PASSWORD=换成强密码
STARISLE_ADMIN_EMAIL=you@example.com
```

然后：

```bash
docker compose up -d --build
docker compose logs -f app | grep starisle
```

看到 `检测到站点未安装，执行非交互安装` 即表示迁移与管理员创建完成。
首次登录后请立即在后台修改密码。

---

## 四、服务说明

| 服务 | 镜像 | 作用 | 数据卷 |
|---|---|---|---|
| `app` | 本地构建 `starisle:latest` | PHP-FPM 运行 Laravel | `./public`（绑定挂载）、`starisle-storage`（日志/上传/缓存） |
| `nginx` | `nginx:1.27-alpine` | 反向代理 + 静态资源 | 只读挂载 `./public` 与 `starisle-storage` |
| `mysql` | `mysql:8.0` | 数据库（utf8mb4） | `starisle-mysql` |
| `queue` | `starisle:latest` | `queue:work`，处理邮件与图片任务 | `starisle-storage` |
| `scheduler` | `starisle:latest` | `schedule:work`，驱动 `starisle:tick` | `starisle-storage` |

---

## 五、常用运维命令

```bash
# 迁移（升级后）
docker compose exec app php artisan migrate --force

# 进入应用容器
docker compose exec app sh

# 重建缓存
docker compose exec app php artisan optimize:clear

# 查看队列状态
docker compose logs -f queue

# 停止 / 重启 / 销毁（保留数据卷）
docker compose stop
docker compose restart app
docker compose down

# 彻底清除（含数据库，慎用）
docker compose down -v
```

---

## 六、备份与恢复

```bash
# 备份数据库
docker compose exec -T mysql mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" starisle > starisle-$(date +%F).sql

# 备份上传文件与配置
docker run --rm -v starisle_starisle-storage:/data -v "$PWD":/backup alpine \
    tar czf /backup/storage-$(date +%F).tar.gz -C /data .

# 恢复数据库
cat starisle-2026-12-26.sql | docker compose exec -T mysql mysql -uroot -p"$MYSQL_ROOT_PASSWORD" starisle
```

> 数据卷名前缀取决于 compose 项目名（默认 `starisle_`），可用 `docker volume ls` 确认。

---

## 七、反向代理与 HTTPS

生产环境通常在前面再放一层 Nginx / Caddy 并终结 TLS：

```nginx
server {
    listen 443 ssl http2;
    server_name blog.example.com;

    ssl_certificate     /etc/ssl/blog.example.com.pem;
    ssl_certificate_key /etc/ssl/blog.example.com.key;

    location / {
        proxy_pass http://127.0.0.1:8080;
        proxy_set_header Host              $host;
        proxy_set_header X-Real-IP         $remote_addr;
        proxy_set_header X-Forwarded-For   $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }

    client_max_body_size 64m;
}
```

同时把 `.env` 的 `APP_URL` 改为 `https://blog.example.com`，
应用会自动对生成链接强制 https（`AppServiceProvider::configureUrl`），
`bootstrap/app.php` 已信任代理头，`X-Forwarded-Proto` 可正确透传。

---

## 八、升级

本地构建模式：

```bash
git pull
docker compose build app          # 重新构建镜像
docker compose up -d
docker compose exec app php artisan migrate --force
docker compose exec app php artisan optimize:clear
```

拉取镜像模式（`.env` 中已设 `STARISLE_IMAGE`）：

```bash
git pull
docker compose pull               # 拉取 GitHub Actions 新构建的镜像
docker compose up -d
docker compose exec app php artisan migrate --force
docker compose exec app php artisan optimize:clear
```

---

## 九、常见问题

| 现象 | 处理 |
|---|---|
| `app` 容器反复重启 | `docker compose logs app` 查看；多为 `.env` 缺失或 `storage` 权限异常 |
| 502 Bad Gateway | `app` 未就绪：确认 `docker compose ps` 中 app 为 running，等待 MySQL healthy |
| 数据库连接失败 | 数据库主机必须是服务名 `mysql`；确认 `DB_USERNAME` 与 `MYSQL_USER` 一致 |
| 上传图片 404 | 确认 `./public/storage` 软链存在：`docker compose exec app ls -l public/storage`；缺失时执行 `docker compose exec app php artisan storage:link`，并确认 nginx 已放行 `/storage/` 前缀 |
| 改了 `public/` 静态资源但页面没变 | `public` 为绑定挂载，宿主机文件变了即生效；若仍为旧内容说明浏览器缓存，`Ctrl+F5` 强制刷新 |
| `public/` 为空导致 502 | 必须在 `git clone` 出来的项目目录内执行 `docker compose`，`public` 为绑定挂载，缺源码会挂到空目录 |
| 修改 `.env` 不生效 | `docker compose up -d` 重建容器；再执行 `php artisan config:cache` |
| 端口被占用 | 修改 `.env` 的 `HTTP_PORT`（如 8081）后 `docker compose up -d` |
