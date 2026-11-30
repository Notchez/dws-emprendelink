# syntax=docker/dockerfile:1
FROM node:24-bookworm-slim AS assets
WORKDIR /build
COPY package.json package-lock.json ./
RUN npm ci --include=dev
COPY vite.config.js ./
COPY resources/ resources/
RUN npm run build

FROM composer:2 AS composer-bin

FROM php:8.5.13-apache-bookworm AS php-base
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libfreetype6 libjpeg62-turbo libpng16-16 libwebp7 libzip4 \
        libfreetype6-dev libjpeg62-turbo-dev libpng-dev libwebp-dev libzip-dev unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" gd pdo_mysql zip \
    && apt-get purge -y --auto-remove \
        libfreetype6-dev libjpeg62-turbo-dev libpng-dev libwebp-dev libzip-dev \
    && rm -rf /var/lib/apt/lists/*
WORKDIR /var/www/html

FROM php-base AS dependencies
COPY --from=composer-bin /usr/bin/composer /usr/local/bin/composer
COPY composer.json composer.lock ./
COPY app/ app/
COPY database/ database/
RUN composer install --no-dev --prefer-dist --no-interaction --no-progress --no-scripts --optimize-autoloader \
    && composer check-platform-reqs --no-dev

FROM php-base AS runtime
ENV APP_ENV=production \
    APP_DEBUG=false \
    PORT=8080 \
    SESSION_DRIVER=database \
    SESSION_ENCRYPT=true \
    SESSION_SECURE_COOKIE=true \
    SESSION_HTTP_ONLY=true \
    SESSION_SAME_SITE=lax \
    LOG_CHANNEL=stderr \
    LOG_LEVEL=warning \
    FILESYSTEM_LOCAL_SERVE=false \
    EVALUATION_DATA_ENABLED=false

COPY artisan composer.json composer.lock ./
COPY app/ app/
COPY bootstrap/ bootstrap/
COPY config/ config/
COPY database/ database/
COPY public/ public/
COPY resources/ resources/
COPY routes/ routes/
COPY --from=dependencies /var/www/html/vendor vendor/
COPY --from=assets /build/public/build public/build/
COPY docker/apache/ports.conf /etc/apache2/ports.conf
COPY docker/apache/emprendelink.conf /etc/apache2/sites-available/emprendelink.conf
COPY docker/php-production.ini /usr/local/etc/php/conf.d/emprendelink.ini
COPY --chmod=755 docker/entrypoint.sh /usr/local/bin/emprendelink-entrypoint

RUN a2enmod rewrite \
    && a2dissite 000-default \
    && a2ensite emprendelink \
    && mkdir -p storage/app/public storage/app/private storage/framework/cache/data \
        storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && ln -s /var/www/html/storage/app/public public/storage \
    && chown -R www-data:www-data storage bootstrap/cache \
    && apache2ctl configtest

EXPOSE 8080
ENTRYPOINT ["emprendelink-entrypoint"]
CMD ["apache2-foreground"]
