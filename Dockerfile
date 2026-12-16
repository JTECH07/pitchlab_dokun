# ─── Stage 1: compile front-end assets (Node 22 required by Vite 8) ───
FROM node:22-bookworm-slim AS assets

WORKDIR /app

COPY . .

# Use the lockfile when present for reproducible installs, fall back otherwise.
RUN (npm ci --ignore-scripts || npm install --ignore-scripts) && npm run build


# ─── Stage 2: PHP runtime ─────────────────────────────────────────────
FROM php:8.4-cli

RUN apt-get update && apt-get install -y --no-install-recommends \
        git curl zip unzip libpq-dev libzip-dev libonig-dev libxml2-dev \
        libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo pdo_pgsql pgsql mbstring zip bcmath opcache gd \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Install PHP dependencies first (Docker layer cache)
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist

# Copy the application (vendor/node_modules/.env are excluded via .dockerignore)
COPY . .

# Reuse the assets compiled in stage 1
COPY --from=assets /app/public/build ./public/build

# Upload limits / OPcache for production (moments videos, photos, audio).
COPY docker/php-production.ini /usr/local/etc/php/conf.d/zz-dokun.ini

# Finish autoloading without running artisan during build (no APP_KEY / DB yet).
# Package discovery, config and route caching run at container startup.
RUN composer dump-autoload --optimize --no-dev --no-scripts \
    && mkdir -p \
        storage/app/public \
        storage/framework/sessions \
        storage/framework/views \
        storage/framework/cache \
        storage/logs \
        bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

EXPOSE 8080

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
