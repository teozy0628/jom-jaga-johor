#!/usr/bin/env bash
set -e

PORT="${PORT:-80}"

# Dynamically bind Apache to Railway/container PORT
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Ensure runtime directories exist (especially when a fresh volume is mounted)
mkdir -p storage/app/public/evidence \
         storage/framework/cache/data \
         storage/framework/sessions \
         storage/framework/views \
         storage/logs \
         bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwx storage bootstrap/cache

# Ensure public/storage symlink points to storage/app/public
rm -rf public/storage
php artisan storage:link

# Wait for MySQL database to accept connections (up to 30s)
if [ "${DB_CONNECTION:-mysql}" = "mysql" ]; then
    echo "Waiting for MySQL (${DB_HOST:-127.0.0.1}:${DB_PORT:-3306})..."
    for i in $(seq 1 30); do
        if php -r "new PDO('mysql:host=' . getenv('DB_HOST') . ';port=' . (getenv('DB_PORT') ?: '3306') . ';dbname=' . getenv('DB_DATABASE'), getenv('DB_USERNAME'), getenv('DB_PASSWORD'));" 2>/dev/null; then
            echo "MySQL is ready!"
            break
        fi
        sleep 1
    done
fi

# Run pending database migrations
php artisan migrate --force

# Seed Johor reference data automatically on an empty database
if [ "${AUTO_SEED_ON_EMPTY:-true}" = "true" ]; then
    DISTRICT_COUNT=$(php -r "require 'vendor/autoload.php'; \$app = require 'bootstrap/app.php'; \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo \Illuminate\Support\Facades\DB::table('districts')->count();" 2>/dev/null || echo "0")
    if [ "${DISTRICT_COUNT}" = "0" ]; then
        echo "Empty database detected — seeding initial Johor districts, councils, attractions & demo accounts..."
        php artisan db:seed --force
    fi
fi

# Optimize Laravel caches for production
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec apache2-foreground
