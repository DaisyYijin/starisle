# syntax=docker/dockerfile:1
#
# Starisle 生产镜像：PHP 8.3 FPM + Nginx + 必需扩展
# 容器内同时运行 nginx(80) 与 php-fpm(9000)，只需映射一个端口即可通过 IP:端口访问
# 构建：docker build -t starisle:latest .
#
FROM php:8.3-fpm-bookworm AS base

ENV DEBIAN_FRONTEND=noninteractive \
    COMPOSER_ALLOW_SUPERUSER=1 \
    TZ=Asia/Shanghai

RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
        libonig-dev libxml2-dev libicu-dev default-mysql-client tzdata nginx \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql bcmath gd zip exif intl opcache pcntl mbstring \
    && rm -rf /var/lib/apt/lists/*

# 内置 nginx：删掉 Debian 自带站点（避免与我们的 server 冲突），并把访问/错误日志接到容器 stdout/stderr
RUN rm -f /etc/nginx/sites-enabled/default \
    && ln -sf /dev/stdout /var/log/nginx/access.log \
    && ln -sf /dev/stderr /var/log/nginx/error.log

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-starisle.ini

# nginx 站点配置随镜像分发：fastcgi_pass 指向同容器的 127.0.0.1:9000
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf

# 容器内工作目录统一为 /app（挂载路径更短，与 emlog 镜像用法一致）
WORKDIR /app

# 先装依赖以利用构建缓存；仓库未提交 lock 文件时由 Composer 解析最新兼容版本
COPY composer.json ./
# Composer 2.9+ 默认会在依赖命中安全公告（PKSA-*）时直接终止安装（exit 2）。
# Laravel 11 已过安全支持期，11.x 全系被标记，且仓库未提交 composer.lock，解析必被阻断。
# 这里只关闭“阻断安装”开关（审计信息仍会打印），保证镜像可构建；根治方案是升级到 Laravel 12。
RUN composer config --global audit.block-insecure false \
    && composer install --no-dev --no-interaction --prefer-dist --no-progress --no-scripts --no-autoloader \
    && composer clear-cache

COPY . .

RUN composer dump-autoload --optimize --no-dev --no-interaction --no-scripts \
    && mkdir -p storage/app/public/uploads storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache \
    && chmod +x docker/entrypoint.sh

COPY docker/entrypoint.sh /usr/local/bin/starisle-entrypoint
RUN chmod +x /usr/local/bin/starisle-entrypoint

# 80 = 内置 nginx（对外 HTTP，映射 -p 180:80 即可用 IP:180 访问）
# 9000 = php-fpm，仅在需要用外部 nginx 接管时映射
EXPOSE 80 9000

ENTRYPOINT ["starisle-entrypoint"]
CMD ["php-fpm"]
