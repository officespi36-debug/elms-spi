#!/bin/sh
set -e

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
php artisan cache:clear || true

# Run database migrations with retry (handles transient DB connection limits on rolling deploy), seeding, and storage link
for attempt in 1 2 3 4 5; do
    php artisan migrate --force && break
    echo "Migration attempt $attempt failed; retrying in 3s..."
    sleep 3
done
php artisan db:seed --force || true
php artisan storage:link || true

# Cache fresh config, routes, views, and events
php artisan config:cache || true
php artisan route:cache || true
php artisan view:cache || true
php artisan event:cache || true

# Re-ensure proper permissions for www-data after root artisan commands
mkdir -p /var/www/html/storage/logs /var/www/html/storage/framework/sessions /var/www/html/storage/framework/views /var/www/html/storage/framework/cache /var/www/html/database /var/www/html/public/uploads/avatars /var/www/html/public/uploads/assignments
touch /var/www/html/storage/logs/laravel.log || true
chown -R www-data:www-data /var/www/html/database /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/public/uploads
chmod -R 775 /var/www/html/database /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/public/uploads
chmod 666 /var/www/html/storage/logs/laravel.log || true

# Start php-fpm in background and nginx in foreground
php-fpm -D
exec nginx -g "daemon off;"

