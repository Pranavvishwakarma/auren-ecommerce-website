# ── Stage 1: Node — build frontend assets ────────────────────────────────────
FROM node:22-alpine AS frontend

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm install --frozen-lockfile || npm install

COPY resources ./resources
COPY vite.config.js ./
COPY public ./public

RUN npm run build

# ── Stage 2: PHP — production image ──────────────────────────────────────────
FROM php:8.3-fpm-alpine AS base

# System dependencies
RUN apk add --no-cache \
    nginx \
    curl \
    unzip \
    git \
    libpng-dev \
    libjpeg-turbo-dev \
    libwebp-dev \
    freetype-dev \
    oniguruma-dev \
    libxml2-dev \
    zip \
    libzip-dev \
    icu-dev \
    postgresql-dev \
    supervisor

# PHP extensions
RUN docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
 && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        pdo_pgsql \
        pgsql \
        mbstring \
        exif \
        pcntl \
        bcmath \
        gd \
        zip \
        intl \
        opcache

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# ── Composer dependencies (production only) ───────────────────────────────────
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-scripts \
    --optimize-autoloader \
    --prefer-dist

# ── Application source ────────────────────────────────────────────────────────
# Cache bust: force re-copy on every deploy
ARG CACHE_BUST=1
COPY . .

# Copy pre-built frontend assets from stage 1
COPY --from=frontend /app/public/build ./public/build

# ── Laravel bootstrap ─────────────────────────────────────────────────────────
RUN php artisan config:clear \
 && php artisan route:clear \
 && php artisan view:clear \
 && php artisan event:clear

# Storage & cache permissions
RUN mkdir -p storage/framework/{cache,sessions,views} \
             storage/logs \
             bootstrap/cache \
 && chown -R www-data:www-data storage bootstrap/cache \
 && chmod -R 775 storage bootstrap/cache

# ── Nginx config ──────────────────────────────────────────────────────────────
COPY docker/nginx.conf /etc/nginx/nginx.conf

# ── Supervisor config ─────────────────────────────────────────────────────────
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf

# ── PHP-FPM opcache ───────────────────────────────────────────────────────────
COPY docker/opcache.ini /usr/local/etc/php/conf.d/opcache.ini

# ── Start script ──────────────────────────────────────────────────────────────
COPY docker/start.sh /start.sh
RUN chmod +x /start.sh && mkdir -p /var/log/supervisor

EXPOSE 80

CMD ["/start.sh"]
