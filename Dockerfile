# syntax=docker/dockerfile:1
###############################################################################
# aibus relay — Laravel 13 on PHP 8.4, served by php-fpm.
#
# Everything is built from this one file: no private base image or packages, so
# no build secrets. The image runs php-fpm ONLY, listening on 9000; put a web
# server in front of it (nginx, Caddy, ...) that passes PHP requests to it and
# serves the static files from public/ (or a copy of them: /var/www/html/public).
#
#   docker build -t aibus-relay .
#
# Configure it with environment variables (APP_KEY, APP_URL, DB_*, MAIL_*,
# RELAY_SETUP_CODE, ...; see .env.example). The database is not migrated on
# start: run `php artisan migrate --force` in the container when you deploy.
# The style guide (/styleguide) is left out of this image.
###############################################################################

ARG PHP_VERSION=8.4

## ---- base: php-fpm + the extensions the relay uses ------------------------
FROM php:${PHP_VERSION}-fpm AS base

# pdo_sqlite and mbstring are built into the official image. Build the rest with
# their -dev headers, then drop the headers but keep the runtime libraries they
# link against (the same approach as the official images). libfcgi-bin gives
# cgi-fcgi for the healthcheck.
RUN set -eux; \
    savedAptMark="$(apt-mark showmanual)"; \
    apt-get update; \
    apt-get install -y --no-install-recommends libpq-dev; \
    docker-php-ext-install -j"$(nproc)" pdo_mysql pdo_pgsql bcmath pcntl; \
    if ! php -m | grep -qx 'Zend OPcache'; then docker-php-ext-enable opcache; fi; \
    apt-mark auto '.*' > /dev/null; \
    apt-mark manual $savedAptMark; \
    find /usr/local -type f -executable -exec ldd '{}' ';' \
        | awk '/=>/ { so = $(NF-1); if (index(so, "/usr/local/") == 1) { next }; gsub("^/(usr/)?", "", so); print so }' \
        | sort -u \
        | xargs -r dpkg-query --search \
        | grep -v '^diversion by' | cut -d: -f1 | sort -u \
        | xargs -r apt-mark manual; \
    apt-get install -y --no-install-recommends libfcgi-bin; \
    apt-get purge -y --auto-remove -o APT::AutoRemove::RecommendsImportant=false; \
    rm -rf /var/lib/apt/lists/*

COPY docker/php/www.conf /usr/local/etc/php-fpm.d/zz-www.conf
COPY docker/php/production.ini /usr/local/etc/php/conf.d/zz-production.ini

WORKDIR /var/www/html

## ---- vendor: Composer packages, without the dev ones -----------------------
FROM base AS vendor

RUN apt-get update && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./
RUN composer install \
        --no-dev \
        --no-interaction \
        --no-progress \
        --no-scripts \
        --no-autoloader \
        --prefer-dist

COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative --no-scripts

## ---- assets: the Vite build (Tailwind, fonts, passkeys) ---------------------
FROM node:24-alpine AS assets
WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY . .
# Tailwind also reads Laravel's pagination views from vendor/.
COPY --from=vendor /var/www/html/vendor ./vendor
RUN npm run build

## ---- runtime ---------------------------------------------------------------
FROM base AS runtime

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr

COPY --from=vendor /var/www/html /var/www/html
COPY --from=assets /app/public/build ./public/build

# Laravel writes to storage/ and bootstrap/cache/. With DB_CONNECTION=sqlite, put
# the file in storage/app and mount a volume there. Not on database/: that also
# holds the migrations, and the volume would hide those of a new version.
RUN php artisan package:discover --ansi \
    && chown -R www-data:www-data storage bootstrap/cache database \
    && chmod -R ug+rwx storage bootstrap/cache database

USER www-data
EXPOSE 9000

HEALTHCHECK --interval=30s --timeout=3s --start-period=10s \
  CMD SCRIPT_NAME=/ping SCRIPT_FILENAME=/ping REQUEST_METHOD=GET \
      cgi-fcgi -bind -connect 127.0.0.1:9000 || exit 1

CMD ["php-fpm"]
