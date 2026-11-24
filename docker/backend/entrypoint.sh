#!/bin/sh

# Create necessary directories
mkdir -p /var/www/html/storage/framework/cache/data \
         /var/www/html/storage/framework/sessions \
         /var/www/html/storage/framework/views \
         /var/www/html/storage/logs \
         /var/www/html/storage/app/public \
         /var/www/html/bootstrap/cache \
         /var/log/supervisor \
         /var/log/nginx \
         /var/lib/nginx/tmp/fastcgi \
         /var/lib/nginx/tmp/client_body \
         /var/lib/nginx/tmp/proxy \
         /var/lib/nginx/tmp/uwsgi \
         /var/lib/nginx/tmp/scgi \
         /run/nginx

# Ensure laravel.log exists
touch /var/www/html/storage/logs/laravel.log

# Set permissions
chown -R www-data:www-data /var/lib/nginx /var/log/nginx /run/nginx 2>/dev/null || true
chmod -R 775 /var/lib/nginx /run/nginx 2>/dev/null || true
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache 2>/dev/null || true
chmod -R 777 /var/www/html/storage /var/www/html/bootstrap/cache 2>/dev/null || true

# Ensure frontend public directories exist and have proper permissions for 2-way image sync
mkdir -p /var/www/frontend/public/images /var/www/frontend/public/storage 2>/dev/null || true
if [ -d "/var/www/frontend" ]; then
    chown -R www-data:www-data /var/www/frontend 2>/dev/null || true
    chmod -R 777 /var/www/frontend 2>/dev/null || true
fi

# Ensure .env exists and is writable by PHP (www-data)
if [ ! -f "/var/www/html/.env" ]; then
    if [ -f "/var/www/html/.env.example" ]; then
        cp /var/www/html/.env.example /var/www/html/.env
    fi
fi
if [ -f "/var/www/html/.env" ]; then
    chown www-data:www-data /var/www/html/.env 2>/dev/null || true
    chmod 666 /var/www/html/.env 2>/dev/null || true
fi

# Normalize Docker MySQL & CMS settings
if [ -f "/var/www/html/.env" ]; then
    sed -i 's/^DB_HOST=.*/DB_HOST=mysql/' /var/www/html/.env
    sed -i 's/^DB_PORT=.*/DB_PORT=3306/' /var/www/html/.env
    sed -i 's/^DB_DATABASE=.*/DB_DATABASE='"${MYSQL_DATABASE:-weconstruction_db}"'/' /var/www/html/.env
    sed -i 's/^DB_USERNAME=.*/DB_USERNAME='"${MYSQL_USER:-we_user}"'/' /var/www/html/.env
    sed -i 's/^DB_PASSWORD=.*/DB_PASSWORD='"${MYSQL_PASSWORD:-we_pass_mysql_2026!}"'/' /var/www/html/.env
    sed -i 's|^APP_URL=.*|APP_URL='"${APP_URL:-https://admin.wecons.vn}"'|' /var/www/html/.env
    grep -q "^CMS_DISABLE_FRONT_THEME=" /var/www/html/.env && sed -i 's/^CMS_DISABLE_FRONT_THEME=.*/CMS_DISABLE_FRONT_THEME=true/' /var/www/html/.env || echo "CMS_DISABLE_FRONT_THEME=true" >> /var/www/html/.env
    grep -q "^CMS_ENABLE_INSTALLER=" /var/www/html/.env && sed -i 's/^CMS_ENABLE_INSTALLER=.*/CMS_ENABLE_INSTALLER=false/' /var/www/html/.env || echo "CMS_ENABLE_INSTALLER=false" >> /var/www/html/.env
    grep -q "^CMS_ENABLE_SYSTEM_UPDATER=" /var/www/html/.env && sed -i 's/^CMS_ENABLE_SYSTEM_UPDATER=.*/CMS_ENABLE_SYSTEM_UPDATER=false/' /var/www/html/.env || echo "CMS_ENABLE_SYSTEM_UPDATER=false" >> /var/www/html/.env
    grep -q "^ADMIN_DIR=" /var/www/html/.env && sed -i 's/^ADMIN_DIR=.*/ADMIN_DIR=/' /var/www/html/.env || echo "ADMIN_DIR=" >> /var/www/html/.env
    grep -q "^APP_DEBUG=" /var/www/html/.env && sed -i 's/^APP_DEBUG=.*/APP_DEBUG='"${APP_DEBUG:-false}"'/' /var/www/html/.env || echo "APP_DEBUG=${APP_DEBUG:-false}" >> /var/www/html/.env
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
    rm -rf /var/www/html/public/storage 2>/dev/null || true
    php artisan storage:link 2>/dev/null || true
fi
chmod -R 775 /var/www/html/storage/app/public 2>/dev/null || true

# Ensure fallback images directory exists for posts/news
mkdir -p /var/www/html/public/storage/baiviet 2>/dev/null || true
if [ -d "/var/www/html/public/storage/news" ] && [ -z "$(ls -A /var/www/html/public/storage/baiviet 2>/dev/null)" ]; then
    cp -rn /var/www/html/public/storage/news/* /var/www/html/public/storage/baiviet/ 2>/dev/null || true
fi

# Tự động nạp database.sql nếu hệ thống chưa cài đặt (chưa có tables)
if [ -f "/var/www/html/database.sql" ]; then
    echo "========================================================"
    echo "→ Kiểm tra trạng thái cơ sở dữ liệu MySQL..."
    echo "========================================================"
    RETRIES=15
    while [ $RETRIES -gt 0 ]; do
        if mysqladmin ping -h mysql -u "${MYSQL_USER:-we_user}" -p"${MYSQL_PASSWORD:-we_pass_mysql_2026!}" --silent 2>/dev/null || \
           mysqladmin ping -h mysql -u root -p"${MYSQL_ROOT_PASSWORD:-we_root_mysql_2026!}" --silent 2>/dev/null; then
            break
        fi
        sleep 2
        RETRIES=$((RETRIES - 1))
    done

    if [ $RETRIES -gt 0 ]; then
        TABLE_COUNT=$(mysql -h mysql -u "${MYSQL_USER:-we_user}" -p"${MYSQL_PASSWORD:-we_pass_mysql_2026!}" -N -B -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '${MYSQL_DATABASE:-weconstruction_db}';" 2>/dev/null || \
                      mysql -h mysql -u root -p"${MYSQL_ROOT_PASSWORD:-we_root_mysql_2026!}" -N -B -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '${MYSQL_DATABASE:-weconstruction_db}';" 2>/dev/null || echo "0")
        
        TABLE_COUNT="${TABLE_COUNT:-0}"
        if [ "$TABLE_COUNT" -lt 5 ]; then
            echo "========================================================"
            echo "⚠️ Database trống (${TABLE_COUNT} tables). Đang tự động import /var/www/html/database.sql..."
            echo "========================================================"
            mysql -h mysql -u root -p"${MYSQL_ROOT_PASSWORD:-we_root_mysql_2026!}" -e "CREATE DATABASE IF NOT EXISTS \`${MYSQL_DATABASE:-weconstruction_db}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" 2>/dev/null || true
            mysql -h mysql -u root -p"${MYSQL_ROOT_PASSWORD:-we_root_mysql_2026!}" -e "GRANT ALL PRIVILEGES ON \`${MYSQL_DATABASE:-weconstruction_db}\`.* TO '${MYSQL_USER:-we_user}'@'%'; FLUSH PRIVILEGES;" 2>/dev/null || true
            mysql -h mysql -u "${MYSQL_USER:-we_user}" -p"${MYSQL_PASSWORD:-we_pass_mysql_2026!}" "${MYSQL_DATABASE:-weconstruction_db}" < /var/www/html/database.sql 2>/dev/null || \
            mysql -h mysql -u root -p"${MYSQL_ROOT_PASSWORD:-we_root_mysql_2026!}" "${MYSQL_DATABASE:-weconstruction_db}" < /var/www/html/database.sql 2>/dev/null || true
            echo "✔ Đã nạp thành công database.sql."
        else
            echo "✔ Cơ sở dữ liệu đã sẵn sàng (${TABLE_COUNT} tables)."
        fi
    else
        echo "ℹ️ MySQL chưa sẵn sàng ngay lập tức. Sẽ đồng bộ qua manage.sh."
    fi
fi

echo "========================================================"
echo "✔ WE Construction Backend CMS is ready."
echo "========================================================"

exec "$@"
