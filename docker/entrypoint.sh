#!/usr/bin/env sh
set -eu

PORT_NUM="${PORT:-8080}"

cat > /etc/nginx/conf.d/default.conf <<EOF
server {
    listen ${PORT_NUM} default_server;
    listen [::]:${PORT_NUM} default_server;
    server_name _;
    root /var/www/html/public;
    index index.php index.html;
    client_max_body_size 30M;

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass 127.0.0.1:9000;
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
EOF

# Bridge Railway MySQL environment variables to Laravel DB_* automatically
if [ -n "${MYSQLHOST:-}" ] && [ -z "${DB_HOST:-}" ]; then
    export DB_CONNECTION="${DB_CONNECTION:-mysql}"
    export DB_HOST="${MYSQLHOST}"
    export DB_PORT="${MYSQLPORT:-3306}"
    export DB_DATABASE="${MYSQLDATABASE:-railway}"
    export DB_USERNAME="${MYSQLUSER:-root}"
    export DB_PASSWORD="${MYSQLPASSWORD:-}"
fi

if [ ! -f /var/www/html/.env ]; then
    cp /var/www/html/.env.example /var/www/html/.env || touch /var/www/html/.env
fi

if [ -z "${APP_KEY:-}" ]; then
    export APP_KEY="base64:46/ghY9/pPSx2Cw3U9KXK1eZVZ7+B4/t4NuQREM4LIc="
fi

mkdir -p /var/www/html/storage/app/public/evidence \
         /var/www/html/storage/framework/cache \
         /var/www/html/storage/framework/sessions \
         /var/www/html/storage/framework/views \
         /var/www/html/storage/logs \
         /var/www/html/bootstrap/cache

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

php /var/www/html/artisan storage:link --force || true

# Wait for MySQL readiness (up to 30s) then migrate & seed once if empty
php -r '
$host = getenv("DB_HOST") ?: "127.0.0.1";
$port = getenv("DB_PORT") ?: "3306";
$db   = getenv("DB_DATABASE") ?: "railway";
$user = getenv("DB_USERNAME") ?: "root";
$pass = getenv("DB_PASSWORD") ?: "";
for ($i = 0; $i < 15; $i++) {
    try {
        new PDO("mysql:host=$host;port=$port;dbname=$db", $user, $pass, [PDO::ATTR_TIMEOUT => 2]);
        exit(0);
    } catch (Throwable $e) {
        sleep(2);
    }
}
fwrite(STDERR, "Warning: MySQL not immediately reachable at $host:$port\n");
'

php /var/www/html/artisan migrate --force --no-interaction

USER_COUNT=$(php /var/www/html/artisan tinker --execute="echo \App\Models\User::count();" 2>/dev/null | tr -dc '0-9' || echo "0")
if [ "${USER_COUNT:-0}" = "0" ]; then
    echo "Seeding initial Johor districts, 15 authorities, attractions, categories, users & sample complaints..."
    php /var/www/html/artisan db:seed --force --no-interaction
fi

php /var/www/html/docker/import_snapshot.php || true
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

php /var/www/html/artisan config:clear
php /var/www/html/artisan config:cache
php /var/www/html/artisan route:cache
php /var/www/html/artisan view:cache

php-fpm -D
exec nginx -g "daemon off;"
