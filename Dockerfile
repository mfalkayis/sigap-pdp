# ==============================================================================
# SiGAP-PDP Multi-Stage Production Dockerfile
# Stage 1: PHP Dependencies (Composer --no-dev)
# ==============================================================================
FROM composer:2 AS vendor

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-scripts \
    --prefer-dist \
    --ignore-platform-reqs

# ==============================================================================
# Stage 2: Frontend Assets (Vite + Vue 3 + Tailwind CSS)
# ==============================================================================
FROM node:22-alpine AS assets

WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci

COPY vite.config.js ./
COPY resources ./resources
COPY public ./public
COPY --from=vendor /app/vendor ./vendor

RUN npm run build

# ==============================================================================
# Stage 3: Production PHP 8.4-FPM Runtime
# ==============================================================================
FROM php:8.4-fpm

RUN apt-get update && apt-get install -y --no-install-recommends \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    zip \
    unzip \
    && docker-php-ext-install \
        pdo_mysql \
        mbstring \
        exif \
        pcntl \
        bcmath \
        gd \
        zip \
        opcache \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# PHP2Shell Hardening + OPcache + 10MB Upload Limit + Production Zero-Stat OPcache
COPY docker/php/security.ini /usr/local/etc/php/conf.d/security.ini
RUN printf "opcache.validate_timestamps=0\nopcache.revalidate_freq=0\n" > /usr/local/etc/php/conf.d/opcache-prod.ini

WORKDIR /var/www

# Copy application source
COPY . .

# Copy production vendor & compiled Vite assets
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/public/build ./public/build

# Keep a clean copy of compiled assets so entrypoint can sync into shared Nginx volume
RUN cp -r /var/www/public/build /usr/local/share/sigap-build \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache public/build \
    && chmod -R 775 storage bootstrap/cache

# Production entrypoint
COPY docker/production/entrypoint.sh /usr/local/bin/sigap-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/sigap-entrypoint.sh && chmod +x /usr/local/bin/sigap-entrypoint.sh

EXPOSE 9000
ENTRYPOINT ["/usr/local/bin/sigap-entrypoint.sh"]
CMD ["php-fpm"]
