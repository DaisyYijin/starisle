# Starisle Docker 部署指南

`app` 镜像内已内置 **Nginx + PHP-FPM**，容器内 80 端口直接对外提供 HTTP，
所以只要映射一个端口（`-p 180:80`）就能用 `http://服务器IP:180` 访问，用法与 emlog 官方镜像一致。

`docker-compose.yml` 内置 4 个服务：`app`（Nginx + PHP-FPM）、`mysql`、`queue`、`scheduler`。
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
- 安装向导：`http://<服务器IP>:8080`（未安装时首页即部署页面）
- 后台：`http://<服务器IP>:8080/admin`

首次启动时 `entrypoint.sh` 会自动：复制 `.env` → 生成 `APP_KEY` → 创建 `public/storage` 软链 →
等待 MySQL 就绪 → 执行 `package:discover` → 检测是否已安装 → 缓存配置与路由 →
后台拉起 nginx（前台保留 php-fpm 作为 1 号进程）。

> `public/` 不再绑定挂载，静态文件随镜像分发；容器内 nginx 与 php-fpm 共享同一份代码，
> 因此不存在「nginx 看不到 public → 502」的问题。

### 端口与访问地址

| `.env` 配置 | 映射 | 访问地址 |
|---|---|---|
| `HTTP_PORT=8080`（默认） | `8080:80` | `http://服务器IP:8080` |
| `HTTP_PORT=180` | `180:80` | `http://服务器IP:180` |

映射的右侧必须是容器内的 **80**（nginx）；9000 是 php-fpm，只在你改回外部 nginx 模式时才需要映射。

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

以仓库 `DaisyYijin/starisle` 为例即 `ghcr.io/daisyyijin/starisle:latest`。

```bash
git clone <你的仓库地址> starisle     # 仍需克隆源码：.env.example、public/、docker/ 等需要它
cd starisle
cp .env.example .env
# 在 .env 中追加镜像地址
echo 'STARISLE_IMAGE=ghcr.io/daisyyijin/starisle:latest' >> .env

# 首次拉取私有镜像前先登录（公开镜像可跳过）
echo <你的PAT> | docker login ghcr.io -u <GitHub用户名> --password-stdin

docker compose pull               # 只拉镜像，不构建
docker compose up -d
```

说明：

- `docker-compose.yml` 中 `app` 与 `queue` 的 `image` 均为 `${STARISLE_IMAGE:-starisle:latest}`。
  **不设 `STARISLE_IMAGE` 时仍是本地构建**（`docker compose up -d --build`），设了则走拉取。
- 应用代码与 nginx 配置都在镜像里，`public/` 不需要宿主机文件；但 `.env.example` 与 compose 文件仍在仓库中，
  所以完整版仍建议在克隆目录内执行。
- 只想「一个 compose 文件跑起来」时用精简版 `docker-compose.simple.yml`（`app` + `mysql` 两服务）：
  把 `docker-compose.simple.yml` 和 `.env` 拷到服务器任意目录即可，无需克隆整个仓库。
- GHCR 包默认继承仓库可见性：仓库 Public，包通常也是 Public，可匿名拉取；
  若首次 push 后包变为 Private，到 GitHub → 个人主页 → Packages → 该包 → Settings → Change visibility 改为 Public。
- 想拉指定版本就换成 `:v1.0.0` 或 `:sha-xxxxxxx`（Actions 构建输出里会列出全部 tags）。
- 默认只构建 `linux/amd64`。ARM 服务器（Oracle 云 ARM 实例、树莓派、Apple 芯片本机）需把
  `docker-publish.yml` 中环境变量 `PLATFORMS` 改为 `linux/amd64,linux/arm64` 后重新触发一次；
  QEMU 模拟编译 PHP 扩展耗时较长（单次 30 分钟以上），属正常现象。

---

## 三、两种安装方式

### A. 图形化安装向导（默认）

直接访问站点根地址完成四步配置（未安装时首页即部署页面）。数据库信息填写：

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
| `app` | 本地构建 `starisle:latest` | 内置 nginx(80) + php-fpm(9000)，对外 HTTP | `starisle-storage` → `/app/storage`（日志/上传/缓存） |
| `mysql` | `mysql:8.0` | 数据库（utf8mb4） | `starisle-mysql` |
| `queue` | `starisle:latest` | `queue:work`，处理邮件与图片任务 | `starisle-storage` → `/app/storage` |
| `scheduler` | `starisle:latest` | `schedule:work`，驱动 `starisle:tick` | `starisle-storage` → `/app/storage` |

> `queue` / `scheduler` 复用同一个镜像，但启动命令不是 `php-fpm`，`entrypoint.sh` 不会为它们启动 nginx。

### 精简版（`docker-compose.simple.yml`）

| 服务 | 镜像 | 说明 |
|---|---|---|
| `app` | `ghcr.io/daisyyijin/starisle:latest` | 内置 nginx + php-fpm，映射 `${HTTP_PORT:-8080}:80` |
| `mysql` | `mysql:8.0` | 数据库 |

精简版不含 `queue` / `scheduler`：图片异步处理、评论邮件通知、定时发布与计数校正不会自动执行
（图片会退回同步处理，站点其余功能正常）。需要这些能力时改用完整版。

### 内置 nginx 与「外部 nginx」两种模式

| 模式 | 做法 | 端口映射 |
|---|---|---|
| 内置 nginx（默认） | 不改配置 | `8080:80` |
| 外部 nginx 接管 | `.env` 设 `STARISLE_INLINE_NGINX=false` | `9000:9000`，外部 nginx `fastcgi_pass app:9000` |

内置模式下 nginx 站点配置在镜像的 `/etc/nginx/conf.d/default.conf`（源文件 `docker/nginx/default.conf`），
`fastcgi_pass` 指向同容器的 `127.0.0.1:9000`；访问日志与错误日志分别接到容器 stdout / stderr，
`docker compose logs app` 能同时看到 nginx 访问日志与 PHP 报错。

### 容器内路径与「整站挂载」

容器内工作目录统一为 **`/app`**（`Dockerfile` 的 `WORKDIR /app`），因此：

| 项目 | 容器内路径 |
|---|---|
| 站点根目录（nginx `root`） | `/app/public` |
| 配置、日志、缓存、上传文件 | `/app/storage` |
| 上传文件软链 `public/storage` | `/app/storage/app/public` |
| 安装锁 | `/app/storage/app/installed.lock` |

所以 compose 里的挂载目标都非常短（与 emlog 镜像一致）：

```yaml
    volumes:
      - starisle-storage:/app/storage     # 默认：命名卷
```

#### 整站挂载（把宿主机目录直接挂到 `/app`）

想把代码、配置、上传文件全部放在宿主机目录里管理时，可以不使用命名卷，直接把宿主机目录挂到 `/app`：

```yaml
services:
  app:
    image: ${STARISLE_IMAGE:-ghcr.io/daisyyijin/starisle:latest}
    restart: unless-stopped
    ports:
      - "${HTTP_PORT:-8080}:80"
    environment:
      APP_ENV: production
      APP_DEBUG: "false"
      APP_URL: ${APP_URL:-http://localhost:8080}
      DB_CONNECTION: mysql
      DB_HOST: mysql
      DB_PORT: 3306
      DB_DATABASE: starisle
      DB_USERNAME: starisle
      DB_PASSWORD: ${DB_PASSWORD:-starisle}
      CACHE_STORE: file
      SESSION_DRIVER: file
      QUEUE_CONNECTION: database
      LOG_CHANNEL: daily
      STARISLE_OPTIMIZE: "true"
      STARISLE_INLINE_NGINX: "true"
    volumes:
      # 整站挂载：宿主机目录 ⇄ 容器 /app
      # 前提：目录里必须已有完整项目文件（含 public/index.php、app/、vendor/ 等）
      - /vol1/1000/Docker/starisle:/app
    depends_on:
      mysql:
        condition: service_healthy

  mysql:
    image: mysql:8.0
    restart: unless-stopped
    environment:
      MYSQL_ROOT_PASSWORD: ${MYSQL_ROOT_PASSWORD:-root-change-me}
      MYSQL_DATABASE: starisle
      MYSQL_USER: starisle
      MYSQL_PASSWORD: ${DB_PASSWORD:-starisle}
      TZ: Asia/Shanghai
    volumes:
      - mysql:/var/lib/mysql

volumes:
  mysql:
```

> `/vol1/1000/Docker/starisle` 换成你自己的宿主机目录（群晖 / 威联通常见为 `/volume1/docker/starisle`）。

**前提与注意事项（务必先读）**

1. **宿主机目录里必须已经有完整项目文件**。整站挂载会用宿主机目录**覆盖**镜像内的 `/app`，
   镜像自带的代码不再生效；若目录为空或缺少 `public/index.php`，nginx 的 `root /app/public`
   找不到入口文件，访问会直接返回 **403**（目录不存在）或 404。
   准备目录的二选一：

   ```bash
   # 方式一：从镜像里把整套代码导出到宿主机目录（推荐，版本与镜像一致）
   mkdir -p /vol1/1000/Docker/starisle
   docker create --name starisle-tmp ghcr.io/daisyyijin/starisle:latest
   docker cp starisle-tmp:/app/. /vol1/1000/Docker/starisle/
   docker rm starisle-tmp

   # 方式二：克隆仓库后在目录内装依赖
   git clone <你的仓库地址> /vol1/1000/Docker/starisle
   cd /vol1/1000/Docker/starisle && composer install --no-dev --optimize-autoloader
   ```

2. **不要再额外挂 `- storage:/app/storage`**。整站挂载已包含 `/app/storage`，再挂命名卷会把
   宿主机目录里的 `storage` 子目录整个盖掉，上传文件与安装锁会跑到卷里，两边不一致。

3. **`.env` 放在挂载目录根下**（即 `/vol1/1000/Docker/starisle/.env`），首次启动由 `entrypoint.sh`
   从 `.env.example` 复制生成，compose `environment` 中的数据库配置会写回该文件。

4. **权限**：容器默认以 root 启动，`entrypoint.sh` 会自动 `chown -R www-data:www-data storage bootstrap/cache`；
   若宿主机目录挂载到只读文件系统（`:ro`），会因无法写入而启动失败。

5. **升级方式不同**：整站挂载后镜像更新不会更新代码，升级需自行更新宿主机目录内的源码，再
   `docker compose exec app php artisan migrate --force`。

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
| 502 Bad Gateway | 内置 nginx 已能看到 php-fpm，502 一般是 php-fpm 未起或崩溃：`docker compose logs app` 查看；`docker compose exec app nginx -t` 校验配置 |
| 数据库连接失败 | 数据库主机必须是服务名 `mysql`；确认 `DB_USERNAME` 与 `MYSQL_USER` 一致 |
| 上传图片 404 | 确认 `public/storage` 软链存在：`docker compose exec app ls -l public/storage`；缺失时执行 `docker compose exec app php artisan storage:link`，并确认 nginx 已放行 `/storage/` 前缀 |
| 改了 `public/` 静态资源但页面没变 | `public/` 已随镜像分发、不再绑定挂载：重新构建镜像 `docker compose up -d --build`（拉取模式则等 CI 新镜像后 `docker compose pull`） |
| 访问 IP:端口 报「无法访问」 | 确认映射的是容器 80：`docker compose ps` 的 PORTS 列应为 `0.0.0.0:8080->80/tcp`；映射到 9000 是 FastCGI，浏览器直接访问不通 |
| 只想要一个 compose 文件 | 用 `docker-compose.simple.yml`：`docker compose -f docker-compose.simple.yml up -d`，无需克隆仓库 |
| 修改 `.env` 不生效 | `docker compose up -d` 重建容器；再执行 `php artisan config:cache` |
| 端口被占用 | 修改 `.env` 的 `HTTP_PORT`（如 8081）后 `docker compose up -d` |
| 整站挂载后访问 403 / 404 | 宿主机目录里缺少 `public/index.php`（或目录为空），nginx 的 `root /app/public` 找不到入口；按「整站挂载」一节先把完整项目文件放进宿主机目录 |
| 旧版本升级后上传文件看不到 | 容器内路径已由 `/var/www/html` 改为 `/app`：命名卷（`starisle-storage`）数据不受影响，重新挂到 `/app/storage` 即可；若原来是宿主机 bind mount，请把 compose 里的容器侧目标改成 `/app/storage` |
