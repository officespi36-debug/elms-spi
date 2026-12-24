#!/bin/sh
set -e

# Expose only HTTP to Render. FastCGI stays on loopback.
PORT=${PORT:-10000}
case "$PORT" in
    *[!0-9]*|9000) echo "Invalid HTTP port" >&2; exit 1 ;;
esac
sed -i "s/__HTTP_PORT__/$PORT/g" /etc/nginx/http.d/default.conf
nginx -t

# Ensure SQLite database exists with proper permissions
mkdir -p /var/www/html/database
if [ ! -f /var/www/html/database/database.sqlite ]; then
    touch /var/www/html/database/database.sqlite
fi
chown -R www-data:www-data /var/www/html/database /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/database /var/www/html/storage /var/www/html/bootstrap/cache

# Discover packages & clear stale cached files on startup
php artisan package:discover --ansi || true
php artisan config:clear || true
php artisan route:clear || true
php artisan view:clear || true

# The server still running holds database connections; ask it to release them, and give it time to
# (see app/Support/DatabaseHandover.php). A deploy goes on without it.
HANDOVER=/var/www/html/storage/framework/db-handover
rm -f "$HANDOVER"
if php artisan db:handover; then sleep 4; fi

# Run database migrations with retry (handles transient DB connection limits on rolling deploy), seeding, and storage link
for attempt in 1 2 3 4 5; do
    php artisan migrate --force && break
    echo "Migration attempt $attempt failed; retrying in 3s..."
    sleep 3
done
# Persistent databases already contain student data. Full seeding can take
# longer than Render's port scan and must be explicitly requested.
if [ "${RUN_DB_SEED:-false}" = true ]; then
    php artisan db:seed --force
fi
php artisan storage:link || true

# Cache fresh config, routes, views, and events
php artisan config:cache || true
php artisan route:cache || true
php artisan event:cache || true

# Re-ensure proper permissions for www-data after root artisan commands
mkdir -p /var/www/html/storage/logs /var/www/html/storage/framework/sessions /var/www/html/storage/framework/views /var/www/html/storage/framework/cache /var/www/html/database /var/www/html/public/uploads/avatars /var/www/html/public/uploads/assignments
touch /var/www/html/storage/logs/laravel.log || true
chown -R www-data:www-data /var/www/html/database /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/public/uploads
chmod -R 775 /var/www/html/database /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/public/uploads
chmod 666 /var/www/html/storage/logs/laravel.log || true

# Start php-fpm in background and nginx in foreground
echo "Starting HTTP on port $PORT"
php-fpm -D

# The other side of the handover: when the next server asks, restart the PHP workers so their open
# database connections close. SIGQUIT lets a worker finish its page first. The second round catches
# pages that were still running. If this server is still here after 10 minutes, go back to normal.
(
    while :; do
        if [ -f "$HANDOVER" ]; then
            echo "Database handover: releasing connections"
            pkill -QUIT -f 'php-fpm: pool' || true
            sleep 5
            pkill -QUIT -f 'php-fpm: pool' || true
            sleep 600
            rm -f "$HANDOVER"
        fi
        sleep 1
    done
) &

exec nginx -g "daemon off;"

