# syntax=docker/dockerfile:1
#
# Starisle 生产镜像：PHP 8.3 FPM + 必需扩展
# 构建：docker build -t starisle:latest .
#
FROM php:8.3-fpm-bookworm AS base

ENV DEBIAN_FRONTEND=noninteractive \
    COMPOSER_ALLOW_SUPERUSER=1 \
    TZ=Asia/Shanghai

RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
        libonig-dev libxml2-dev libicu-dev default-mysql-client tzdata \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql bcmath gd zip exif intl opcache pcntl mbstring \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-starisle.ini

WORKDIR /var/www/html

# 先装依赖以利用构建缓存；仓库未提交 lock 文件时由 Composer 解析最新兼容版本
COPY composer.json ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-progress --no-scripts --no-autoloader \
    && composer clear-cache

COPY . .

RUN composer dump-autoload --optimize --no-dev --no-interaction --no-scripts \
    && mkdir -p storage/app/public/uploads storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache \
    && chmod +x docker/entrypoint.sh

COPY docker/entrypoint.sh /usr/local/bin/starisle-entrypoint
RUN chmod +x /usr/local/bin/starisle-entrypoint

EXPOSE 9000

ENTRYPOINT ["starisle-entrypoint"]
CMD ["php-fpm"]
