#!/bin/sh
set -e

mkdir -p /var/www/html/storage/framework/cache/data \
         /var/www/html/storage/framework/sessions \
         /var/www/html/storage/framework/views \
         /var/www/html/storage/logs \
         /var/www/html/storage/app/public \
         /var/www/html/bootstrap/cache \
         /var/log/supervisor \
         /var/log/nginx

# Ensure laravel.log exists
touch /var/www/html/storage/logs/laravel.log

# Ensure Nginx tmp directories exist with proper www-data permissions
mkdir -p /var/lib/nginx/tmp/fastcgi \
         /var/lib/nginx/tmp/client_body \
         /var/lib/nginx/tmp/proxy \
         /var/lib/nginx/tmp/uwsgi \
         /var/lib/nginx/tmp/scgi
chown -R www-data:www-data /var/lib/nginx /var/log/nginx
chmod -R 775 /var/lib/nginx

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache 2>/dev/null || true
chmod -R 777 /var/www/html/storage /var/www/html/bootstrap/cache 2>/dev/null || true

# Ensure .env exists
if [ ! -f "/var/www/html/.env" ]; then
    if [ -f "/var/www/html/.env.example" ]; then
        cp /var/www/html/.env.example /var/www/html/.env
    fi
fi

# Normalize Docker MySQL & Headless Botble settings
if [ -f "/var/www/html/.env" ]; then
    sed -i 's/^DB_HOST=.*/DB_HOST=mysql/' /var/www/html/.env
    sed -i 's/^DB_PORT=.*/DB_PORT=3306/' /var/www/html/.env
    sed -i 's/^DB_DATABASE=.*/DB_DATABASE='"${MYSQL_DATABASE:-weconstruction_db}"'/' /var/www/html/.env
    sed -i 's/^DB_USERNAME=.*/DB_USERNAME='"${MYSQL_USER:-we_user}"'/' /var/www/html/.env
    sed -i 's/^DB_PASSWORD=.*/DB_PASSWORD='"${MYSQL_PASSWORD:-we_pass_mysql_2026!}"'/' /var/www/html/.env
    sed -i 's|^APP_URL=.*|APP_URL='"${APP_URL:-https://admin.xaydungwecons.com}"'|' /var/www/html/.env
    grep -q "^CMS_DISABLE_FRONT_THEME=" /var/www/html/.env && sed -i 's/^CMS_DISABLE_FRONT_THEME=.*/CMS_DISABLE_FRONT_THEME=true/' /var/www/html/.env || echo "CMS_DISABLE_FRONT_THEME=true" >> /var/www/html/.env
    grep -q "^CMS_ENABLE_INSTALLER=" /var/www/html/.env && sed -i 's/^CMS_ENABLE_INSTALLER=.*/CMS_ENABLE_INSTALLER=false/' /var/www/html/.env || echo "CMS_ENABLE_INSTALLER=false" >> /var/www/html/.env
    grep -q "^CMS_ENABLE_SYSTEM_UPDATER=" /var/www/html/.env && sed -i 's/^CMS_ENABLE_SYSTEM_UPDATER=.*/CMS_ENABLE_SYSTEM_UPDATER=false/' /var/www/html/.env || echo "CMS_ENABLE_SYSTEM_UPDATER=false" >> /var/www/html/.env
fi

# Run composer install if vendor autoload does not exist
if [ ! -f "/var/www/html/vendor/autoload.php" ]; then
    echo "========================================================"
    echo "→ Vendor autoload not found. Running composer install..."
    echo "========================================================"
    cd /var/www/html
    COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_MEMORY_LIMIT=-1 composer install --no-interaction --prefer-dist --optimize-autoloader --no-scripts || true
    COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_MEMORY_LIMIT=-1 composer dump-autoload --optimize || true
fi

# Clear stale caches
rm -f /var/www/html/bootstrap/cache/config.php \
      /var/www/html/bootstrap/cache/routes-v7.php \
      /var/www/html/bootstrap/cache/services.php \
      /var/www/html/bootstrap/cache/packages.php 2>/dev/null || true

# Generate APP_KEY if not set
cd /var/www/html
if grep -q "^APP_KEY=$" /var/www/html/.env 2>/dev/null || ! grep -q "^APP_KEY=" /var/www/html/.env 2>/dev/null; then
    php artisan key:generate --force 2>/dev/null || true
fi

# Create symlink storage
if [ ! -L "/var/www/html/public/storage" ]; then
    php artisan storage:link 2>/dev/null || true
fi

# Tự động nạp database.sql nếu hệ thống chưa cài đặt (chưa có tables)
if [ -f "/var/www/html/database.sql" ]; then
    echo "========================================================"
    echo "→ Kiểm tra trạng thái cơ sở dữ liệu MySQL..."
    echo "========================================================"
    RETRIES=20
    until mysqladmin ping -h mysql -u "${MYSQL_USER:-we_user}" -p"${MYSQL_PASSWORD:-we_pass_mysql_2026!}" --silent 2>/dev/null || [ $RETRIES -eq 0 ]; do
        sleep 2
        RETRIES=$((RETRIES - 1))
    done

    TABLE_COUNT=$(mysql -h mysql -u "${MYSQL_USER:-we_user}" -p"${MYSQL_PASSWORD:-we_pass_mysql_2026!}" -N -B -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '${MYSQL_DATABASE:-weconstruction_db}';" 2>/dev/null || echo "0")

    if [ "$TABLE_COUNT" = "0" ] || [ -z "$TABLE_COUNT" ]; then
        echo "========================================================"
        echo "⚠️ Database trống. Đang tự động import /var/www/html/database.sql..."
        echo "========================================================"
        mysql -h mysql -u "${MYSQL_USER:-we_user}" -p"${MYSQL_PASSWORD:-we_pass_mysql_2026!}" "${MYSQL_DATABASE:-weconstruction_db}" < /var/www/html/database.sql 2>/dev/null || \
        mysql -h mysql -u root -p"${MYSQL_ROOT_PASSWORD:-we_root_mysql_2026!}" "${MYSQL_DATABASE:-weconstruction_db}" < /var/www/html/database.sql 2>/dev/null || true
        echo "✔ Đã nạp thành công database.sql."
    else
        echo "✔ Cơ sở dữ liệu đã sẵn sàng (${TABLE_COUNT} tables)."
    fi
fi

echo "========================================================"
echo "✔ WE Construction Botble Backend is ready."
echo "========================================================"

exec "$@"
