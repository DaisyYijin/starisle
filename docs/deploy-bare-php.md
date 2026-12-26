# Starisle 裸 PHP 部署指南

适用于已有 PHP 环境（宝塔 / 阿里云 / 腾讯云 / 自建 LNMP）的服务器，
全程不需要 Docker。安装向导与命令行安装两种方式任选其一。

---

## 一、环境准备

### 1. PHP（>= 8.2，推荐 8.3）

必装扩展：

```bash
# Debian / Ubuntu
sudo apt-get install -y php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring \
    php8.3-xml php8.3-curl php8.3-gd php8.3-zip php8.3-intl php8.3-bcmath

# CentOS / Rocky / Alma（需先启用 remi 源）
sudo dnf install -y php83-php-fpm php83-php-cli php83-php-mysqlnd php83-php-mbstring \
    php83-php-xml php83-php-curl php83-php-gd php83-php-zip php83-php-intl php83-php-bcmath
```

检查：

```bash
php -v
php -m | grep -E 'pdo_mysql|mbstring|openssl|curl|xml|gd|zip'
```

### 2. MySQL 8.0

```sql
CREATE DATABASE starisle DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'starisle'@'localhost' IDENTIFIED BY '换成强密码';
GRANT ALL PRIVILEGES ON starisle.* TO 'starisle'@'localhost';
FLUSH PRIVILEGES;
```

> 若希望安装向导自动建库，账号需具备 `CREATE DATABASE` 权限；
> 否则请先手动建库，并在向导中取消勾选「自动创建数据库」。

### 3. Composer 2

```bash
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
```

国内网络可切换镜像：`composer config -g repo.packagist composer https://mirrors.aliyun.com/composer/`

---

## 二、部署代码

```bash
# 1. 拉取代码到站点目录（示例：/var/www/starisle）
cd /var/www
git clone <你的仓库地址> starisle
cd starisle

# 2. 安装生产依赖
composer install --no-dev --optimize-autoloader --no-interaction

# 3. 环境文件
cp .env.example .env

# 4. 目录权限（Web 运行用户以 www-data 为例）
mkdir -p storage/app/public/uploads \
         storage/framework/cache/data \
         storage/framework/sessions \
         storage/framework/views \
         storage/logs \
         bootstrap/cache
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
```

> `.env` 可以在向导中自动生成；这一步提前复制是为了让目录权限检测通过。

---

## 三、Web 服务器配置

### Nginx（推荐）

```nginx
server {
    listen 80;
    server_name blog.example.com;

    # 关键：根目录必须指向 public
    root /var/www/starisle/public;
    index index.php;

    charset utf-8;
    client_max_body_size 64m;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;   # CentOS: /run/php-fpm/www.sock
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT $realpath_root;
    }

    # 屏蔽隐藏文件与敏感目录
    location ~ /\.(?!well-known).* { deny all; }
    location ~ ^/(storage|bootstrap|database|vendor|tests|docker)/ { deny all; }

    # 上传目录禁止执行 PHP
    location ~* ^/storage/.*\.(php|phtml|phar)$ { deny all; }

    location ~* \.(css|js|jpg|jpeg|png|gif|webp|svg|ico|woff2?|ttf|mp3|mp4)$ {
        expires 30d;
        access_log off;
    }
}
```

启用 HTTPS（Let's Encrypt）：

```bash
sudo apt-get install -y certbot python3-certbot-nginx
sudo certbot --nginx -d blog.example.com
```

启用 HTTPS 后请把 `.env` 中的 `APP_URL` 改为 `https://blog.example.com`（应用会自动强制 https 链接）。

### Apache

```apache
<VirtualHost *:80>
    ServerName blog.example.com
    DocumentRoot /var/www/starisle/public

    <Directory /var/www/starisle/public>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog  ${APACHE_LOG_DIR}/starisle-error.log
    CustomLog ${APACHE_LOG_DIR}/starisle-access.log combined
</VirtualHost>
```

并启用重写模块：`sudo a2enmod rewrite && sudo systemctl restart apache2`。
仓库自带 `public/.htaccess`，无需额外配置。

### 宝塔面板

1. 新建 PHP 站点，**运行目录选择 `/public`**
2. PHP 版本选 8.3，安装扩展：`fileinfo`、`opcache`、`redis`（可选）
3. 伪静态选择 `laravel5`（或手动粘贴上面的 `location /` 规则）
4. 站点目录权限：`storage`、`bootstrap/cache` 设为 www 可写

---

## 四、完成安装

浏览器访问 `http://blog.example.com/`，未安装时首页直接显示部署页面（不跳转）：

| 步骤 | 内容 | 常见问题 |
|---|---|---|
| 1 环境检测 | PHP 版本、扩展、目录可写 | 目录不可写 → 回到第二步重新赋权 |
| 2 数据库配置 | 主机 / 端口 / 库名 / 账号密码 | 提示连接失败 → 检查 `bind-address`、用户权限、防火墙 |
| 3 管理员账号 | 登录名 / 昵称 / 邮箱 / 密码 | 密码至少 8 位 |
| 4 站点信息 | 名称 / 地址 / 副标题 / 上线日期 / 备案号 | 「站点地址」请填最终访问域名（含 https） |

点击「开始安装」后会依次执行：写入 `.env` → 生成 `APP_KEY` → 建表迁移 → 写入站点设置 → 创建管理员 → 建立存储软链接 → 写入安装锁。

安装完成页会显示管理员账号与后台入口 `/admin`，同时提示删除或保留 `storage/app/installed.lock`
（**保留**，删除会重新开放安装向导）。

### 命令行安装（可选）

```bash
vi .env      # 填 DB_* 与 STARISLE_ADMIN_USERNAME/PASSWORD/EMAIL
php artisan starisle:setup --force
```

---

## 五、上线后必做的三件事

### 1. 定时任务

```bash
crontab -e
# 追加：
* * * * * cd /var/www/starisle && php artisan schedule:run >> /dev/null 2>&1
```

负责：定时发布文章、校正相册/足迹计数（`starisle:tick`，每小时）。

### 2. 队列（评论邮件通知、图片处理）

简单方案（crontab 每分钟拉起一次）：

```cron
* * * * * cd /var/www/starisle && php artisan queue:work --stop-when-empty --tries=3 >> /dev/null 2>&1
```

推荐方案（Supervisor 常驻）：

```ini
[program:starisle-queue]
command=php /var/www/starisle/artisan queue:work --sleep=3 --tries=3 --max-time=3600
directory=/var/www/starisle
user=www-data
autostart=true
autorestart=true
numprocs=1
stdout_logfile=/var/www/starisle/storage/logs/queue.log
```

```bash
sudo supervisorctl reread && sudo supervisorctl update
```

> 若暂时不使用邮件/图片处理，可保持 `QUEUE_CONNECTION=database`，任务会在队列中等待，不影响站点运行。

### 3. 缓存与优化

```bash
php artisan optimize:clear      # 部署后先清一次
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

修改 `.env` 或配置文件后，务必再次执行 `php artisan optimize:clear`。

---

## 六、升级流程

```bash
cd /var/www/starisle
php artisan down --retry=60          # 维护模式
tar -czf backup-$(date +%F).tar.gz storage .env   # 备份上传文件与配置
mysqldump -u starisle -p starisle > starisle-$(date +%F).sql

git pull
composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
php artisan storage:link
php artisan optimize:clear && php artisan config:cache && php artisan route:cache
php artisan up
```

---

## 七、故障排查

| 现象 | 排查方向 |
|---|---|
| 访问显示目录列表 / 源码 | DocumentRoot 未指向 `public`，或 PHP-FPM 未生效 |
| 500 错误，页面空白 | 看 `storage/logs/laravel.log`；多为 `storage`、`bootstrap/cache` 不可写 |
| `No application encryption key` | 执行 `php artisan key:generate`，或重新走安装向导 |
| 安装向导一直跳回第 1 步 | 会话写入失败：检查 `storage/framework/sessions` 权限与 `SESSION_DRIVER` |
| 数据库连接拒绝 | 核对 `.env` 的 `DB_HOST`（远程需 `mysql` 用户授权 `'user'@'%'`）与云服务器安全组 |
| 图片 404 | 未执行 `php artisan storage:link`，或 `public/storage` 软链接被覆盖 |
| 后台登录跳回登录页 | Cookie 域/HTTPS 不匹配：检查 `APP_URL`、`SESSION_DOMAIN`、`SESSION_SECURE_COOKIE` |
| 修改配置不生效 | 执行 `php artisan optimize:clear`（配置已被缓存） |

---

## 八、安全清单

- [ ] `APP_ENV=production`、`APP_DEBUG=false`
- [ ] `.env` 权限 640，且不被 Web 直接访问（Nginx 已 deny）
- [ ] 数据库使用独立账号与强密码，禁止 root 远程登录
- [ ] 全站 HTTPS，并在 `.env` 中设置正确 `APP_URL`
- [ ] 上传目录禁止 PHP 执行（配置已内置）
- [ ] `storage/app/installed.lock` 与 `storage` 一并纳入备份
- [ ] 定期备份：`mysqldump` + `storage/app/public/uploads`
