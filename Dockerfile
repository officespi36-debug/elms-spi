# Production Dockerfile for Laravel with Pre-built Assets
FROM php:8.3-fpm-alpine

# Install system dependencies & build requirements with parallel compilation
RUN apk add --no-cache \
    nginx \
    supervisor \
    curl \
    git \
    libpng-dev \
    libzip-dev \
    zip \
    unzip \
    icu-dev \
    oniguruma-dev \
    sqlite-dev \
    libpq-dev \
    && docker-php-ext-install -j$(nproc) pdo_mysql pdo_pgsql pdo_sqlite mbstring gd zip bcmath intl opcache pcntl posix

# Get Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Configure Composer environment
ARG GITHUB_TOKEN
ENV GITHUB_TOKEN=$GITHUB_TOKEN \
    COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_NO_INTERACTION=1 \
    COMPOSER_PROCESS_TIMEOUT=600 \
    COMPOSER_MEMORY_LIMIT=-1

WORKDIR /var/www/html

# Copy composer files first for optimal Docker layer caching
COPY composer.json composer.lock ./

# Install composer dependencies with parallel dist download
RUN if [ -n "$GITHUB_TOKEN" ]; then composer config -g github-oauth.github.com "$GITHUB_TOKEN"; fi \
    && composer install --no-dev --optimize-autoloader --no-interaction --ignore-platform-reqs --prefer-dist --no-scripts --no-progress

# Copy remaining application code
COPY . .

# Generate optimized classmap & autoloader
RUN composer dump-autoload --optimize --no-dev --classmap-authoritative --no-scripts

# Set directory permissions
RUN mkdir -p /var/www/html/database /var/www/html/public/uploads/avatars /var/www/html/public/uploads/assignments \
    && touch /var/www/html/database/database.sqlite \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/database /var/www/html/public/uploads \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/database /var/www/html/public/uploads

# Copy PHP and OPcache performance configurations
COPY .docker/opcache.ini /usr/local/etc/php/conf.d/opcache.ini
COPY .docker/php.ini /usr/local/etc/php/conf.d/custom.ini

# Copy Nginx configuration
COPY .docker/nginx.conf /etc/nginx/http.d/default.conf
RUN printf '[www]\nlisten = 127.0.0.1:9000\n' > /usr/local/etc/php-fpm.d/zzz-local.conf

# Copy entrypoint script
COPY .docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]

