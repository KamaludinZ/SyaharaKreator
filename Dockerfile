# syntax=docker/dockerfile:1
#
# Image production SYAHARA KREATOR (dipakai Coolify lewat compose.yaml).
# - Semua proses (nginx, php-fpm, worker, scheduler) berjalan sebagai user biasa "www-data", bukan root.
# - Kode aplikasi milik root dan hanya-baca; yang bisa ditulis hanya storage/ dan bootstrap/cache/.

ARG PHP_VERSION=8.4

# ---- 1. Build aset front-end (Tailwind/Vite) ----
FROM node:26-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci --no-audit --no-fund
COPY vite.config.js ./
COPY resources ./resources
COPY app ./app
RUN npm run build

# ---- 2. Dependency PHP (tanpa paket dev) ----
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative

# ---- 3. Image aplikasi: PHP-FPM + Nginx dalam satu container ----
FROM php:${PHP_VERSION}-fpm-alpine AS app

# "apk upgrade" mengambil tambalan keamanan terbaru paket Alpine setiap kali image dibangun ulang.
RUN apk upgrade --no-cache \
    && apk add --no-cache nginx supervisor postgresql-libs icu-libs libzip libpng freetype \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS postgresql-dev icu-dev libzip-dev libpng-dev zlib-dev freetype-dev \
    && docker-php-ext-configure gd --with-freetype \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql intl bcmath opcache zip pcntl gd \
    && pecl install redis && docker-php-ext-enable redis \
    && apk del .build-deps \
    && rm -rf /tmp/pear /var/cache/apk/*

COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-syahara.ini
COPY docker/php/fpm-pool.conf /usr/local/etc/php-fpm.d/zz-syahara.conf
COPY docker/nginx/nginx.conf /etc/nginx/nginx.conf
COPY docker/nginx/default.conf /etc/nginx/http.d/default.conf
COPY docker/supervisord.conf /etc/supervisord.conf
COPY --chmod=0755 docker/entrypoint.sh /usr/local/bin/entrypoint

WORKDIR /var/www/html
COPY --from=vendor /app ./
COPY --from=assets /app/public/build ./public/build

RUN mkdir -p storage/app/public storage/app/private storage/framework/cache storage/framework/sessions \
        storage/framework/views storage/logs bootstrap/cache /tmp/nginx \
    && ln -sfn ../storage/app/public public/storage \
    && chown -R www-data:www-data storage bootstrap/cache /tmp/nginx \
    && chmod -R ug+rwX,o-rwx storage bootstrap/cache

USER www-data

EXPOSE 8080
HEALTHCHECK --interval=30s --timeout=5s --start-period=60s --retries=3 \
    CMD wget -qO- http://127.0.0.1:8080/up >/dev/null || exit 1

ENTRYPOINT ["entrypoint"]
CMD ["supervisord", "-c", "/etc/supervisord.conf"]
