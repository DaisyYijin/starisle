#!/bin/sh
#
# Starisle 容器启动脚本
# - 首次启动自动准备 .env 与 APP_KEY
# - 可选：STARISLE_AUTO_INSTALL=true 时自动执行建库迁移与创建管理员
#
set -e

cd /app

log() { echo "[starisle] $*"; }

# ---------------------------------------------------------------------------
# 1. 准备 .env
# ---------------------------------------------------------------------------
if [ ! -f .env ]; then
    if [ -f .env.example ]; then
        cp .env.example .env
        log ".env 不存在，已从 .env.example 复制"
    else
        log "警告：缺少 .env 与 .env.example，容器可能无法启动"
    fi
fi

# 把容器环境变量里显式传入的数据库配置写回 .env（compose 的 environment 优先）
apply_env() {
    key="$1"
    value="$(printenv "$key" 2>/dev/null || true)"
    [ -z "$value" ] && return 0
    if grep -q "^${key}=" .env; then
        # 用 | 作分隔符，避免密码里的 / 与 & 破坏 sed
        sed -i "s|^${key}=.*|${key}=${value}|" .env
    else
        printf '%s=%s\n' "$key" "$value" >> .env
    fi
}

for key in APP_ENV APP_DEBUG APP_URL DB_CONNECTION DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD \
           CACHE_STORE SESSION_DRIVER QUEUE_CONNECTION LOG_CHANNEL MAIL_MAILER; do
    apply_env "$key"
done

# ---------------------------------------------------------------------------
# 2. APP_KEY
# ---------------------------------------------------------------------------
if ! grep -qE '^APP_KEY=base64:.+' .env; then
    log "生成 APP_KEY"
    php artisan key:generate --force --no-interaction || true
fi

# ---------------------------------------------------------------------------
# 3. 目录权限
# ---------------------------------------------------------------------------
mkdir -p storage/app/public/uploads \
         storage/framework/cache/data \
         storage/framework/sessions \
         storage/framework/views \
         storage/logs \
         bootstrap/cache
# .env 收进 storage 卷：
#   1. php-fpm 以 www-data 运行，根目录 .env 属 root 时安装向导会报「.env 不可写」；
#   2. .env 留在容器层，docker compose down 再起会连同 APP_KEY 一起丢失。
# 真实文件放 storage/app/.env（随 storage 卷持久化），根目录用软链指过去。
ENV_STORE=/app/storage/app/.env
if [ ! -L .env ]; then
    if [ -f "$ENV_STORE" ]; then
        rm -f .env
        ln -s "$ENV_STORE" .env
        log "已复用 storage 卷中的 .env"
    elif [ -f .env ]; then
        mv .env "$ENV_STORE"
        ln -s "$ENV_STORE" .env
        log ".env 已迁移到 storage 卷并建立软链"
    fi
fi

chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
chmod -R ug+rwX storage bootstrap/cache 2>/dev/null || true

# ---------------------------------------------------------------------------
# 3.1 上传目录软链：public/storage -> storage/app/public
# ---------------------------------------------------------------------------
# 镜像内无法预设软链（public/storage 在 .dockerignore 中），必须在容器启动时创建；
# nginx 与 php-fpm 同容器，软链在容器内解析，映射端口即可访问上传文件
if [ ! -e public/storage ]; then
    if php artisan storage:link --no-interaction >/dev/null 2>&1; then
        log "已创建上传目录软链 public/storage"
    else
        ln -sfn /app/storage/app/public public/storage 2>/dev/null && \
            log "已创建上传目录软链 public/storage（ln 兜底）"
    fi
fi

# ---------------------------------------------------------------------------
# 4. 等待数据库（最多 60 秒）
# ---------------------------------------------------------------------------
wait_for_db() {
    [ "${DB_CONNECTION:-mysql}" = "mysql" ] || return 0

    # 站点还没安装、也没给数据库地址：说明用户要走 /install 向导填写，跳过无谓等待
    if [ ! -f storage/app/installed.lock ] && [ -z "${DB_HOST:-}" ]; then
        log "站点未安装且未配置 DB_HOST，跳过数据库等待（进入 /install 向导填写）"
        return 0
    fi

    host="${DB_HOST:-mysql}"
    port="${DB_PORT:-3306}"
    i=0
    while [ "$i" -lt 30 ]; do
        if php -r '
            $host = getenv("DB_HOST") ?: "mysql";
            $port = getenv("DB_PORT") ?: "3306";
            $dsn = "mysql:host={$host};port={$port}";
            try { new PDO($dsn, getenv("DB_USERNAME") ?: "root", getenv("DB_PASSWORD") ?: "", [PDO::ATTR_TIMEOUT => 3]); exit(0); }
            catch (Throwable $e) { exit(1); }
        ' 2>/dev/null; then
            log "数据库 ${host}:${port} 已就绪"
            return 0
        fi
        i=$((i + 1))
        log "等待数据库 ${host}:${port} ... (${i}/30)"
        sleep 2
    done

    log "警告：数据库在 60 秒内未就绪，继续启动应用"
}

wait_for_db

# ---------------------------------------------------------------------------
# 5. 包发现（构建时跳过了 composer scripts）
# ---------------------------------------------------------------------------
php artisan package:discover --ansi || true

# ---------------------------------------------------------------------------
# 6. 自动安装（可选）
# ---------------------------------------------------------------------------
if [ ! -f storage/app/installed.lock ]; then
    if [ "${STARISLE_AUTO_INSTALL:-false}" = "true" ]; then
        log "检测到站点未安装，执行非交互安装"
        php artisan starisle:setup --force || log "自动安装失败，请访问 /install 手动安装"
    else
        log "站点尚未安装，请访问 http://<你的域名>/install 完成配置向导"
        log "如需自动安装，设置环境变量 STARISLE_AUTO_INSTALL=true 并配置 STARISLE_ADMIN_* "
    fi
fi

# ---------------------------------------------------------------------------
# 7. 缓存
# ---------------------------------------------------------------------------
if [ "${STARISLE_OPTIMIZE:-true}" = "true" ]; then
    php artisan config:cache || true
    php artisan route:cache || true
    php artisan view:cache || true
fi

# ---------------------------------------------------------------------------
# 8. 启动进程
# ---------------------------------------------------------------------------
# 默认命令是 php-fpm：此时一并拉起镜像内置的 nginx，容器 80 端口直接对外提供 HTTP，
# 只需 -p 180:80 就能用 IP:180 访问（与 emlog 镜像的用法一致）。
# queue / scheduler 等附带容器会传入 php artisan 命令，走下面的 exec，不会启动 Web 服务。
# 想改回「外部 nginx + 纯 FPM」的老结构时，设置 STARISLE_INLINE_NGINX=false 并映射 9000。
start_nginx() {
    if ! command -v nginx >/dev/null 2>&1; then
        log "镜像内未安装 nginx，仅启动 php-fpm"
        return 0
    fi

    if ! nginx -t 2>/dev/null; then
        log "警告：nginx 配置校验失败，仅启动 php-fpm（执行 nginx -t 查看详情）"
        return 0
    fi

    # 后台运行 nginx（daemon off 保证进程常驻），php-fpm 留在前台当 1 号进程接收停止信号
    nginx -g 'daemon off;' &
    nginx_pid=$!
    sleep 1
    if kill -0 "$nginx_pid" 2>/dev/null; then
        log "nginx 已启动，监听容器内 80 端口"
    else
        log "警告：nginx 启动失败，仅启动 php-fpm"
    fi
}

case "$1" in
    php-fpm*)
        if [ "${STARISLE_INLINE_NGINX:-true}" = "true" ]; then
            start_nginx
        fi
        ;;
esac

log "启动：$*"
exec "$@"
