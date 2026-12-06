# syntax=docker/dockerfile:1.7
# SymfoStore – PHP-FPM application image (dev + prod) and Caddy web server image.

ARG PHP_VERSION=8.3
ARG CADDY_VERSION=2.10

#############################################
# Base: PHP-FPM with all required extensions
#############################################
FROM php:${PHP_VERSION}-fpm-alpine AS php_base

WORKDIR /app

ADD --chmod=0755 https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/
RUN set -eux; \
    apk add --no-cache acl fcgi file gettext git mariadb-client tzdata; \
    install-php-extensions intl pdo_mysql gd zip sodium opcache apcu redis exif bcmath

COPY --from=composer/composer:2-bin /composer /usr/bin/composer

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    PHP_INI_SCAN_DIR=":/usr/local/etc/php/app.conf.d"

COPY docker/php/conf.d/10-app.ini /usr/local/etc/php/app.conf.d/
COPY docker/php/zz-fpm.conf /usr/local/etc/php-fpm.d/zz-fpm.conf
COPY --chmod=0755 docker/php/docker-entrypoint.sh /usr/local/bin/docker-entrypoint

HEALTHCHECK --interval=10s --timeout=3s --retries=10 --start-period=60s \
    CMD SCRIPT_NAME=/ping SCRIPT_FILENAME=/ping REQUEST_METHOD=GET cgi-fcgi -bind -connect 127.0.0.1:9000 || exit 1

ENTRYPOINT ["docker-entrypoint"]
CMD ["php-fpm"]

#############################################
# Dev image: sources are bind-mounted
#############################################
FROM php_base AS php_dev

ENV APP_ENV=dev
RUN mv "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"
COPY docker/php/conf.d/20-app.dev.ini /usr/local/etc/php/app.conf.d/

#############################################
# Prod image: sources, vendor and compiled assets baked in
#############################################
FROM php_base AS php_prod

ENV APP_ENV=prod
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php/conf.d/20-app.prod.ini /usr/local/etc/php/app.conf.d/

COPY composer.json composer.lock symfony.lock ./
RUN set -eux; composer install --no-cache --prefer-dist --no-dev --no-autoloader --no-scripts --no-progress

COPY . ./
# The class map is not authoritative: merchant code in custom/ is mounted at runtime.
RUN set -eux; \
    rm -rf var/cache var/log; \
    mkdir -p var/cache var/log var/storage/private public/media/uploads custom; \
    composer dump-autoload --optimize --no-dev; \
    composer dump-env prod; \
    APP_SECRET=build php bin/console tailwind:build --minify; \
    APP_SECRET=build php bin/console importmap:install; \
    APP_SECRET=build php bin/console asset-map:compile; \
    APP_SECRET=build php bin/console assets:install public; \
    chmod +x bin/console; sync

#############################################
# Caddy: serves public/ and proxies PHP to php-fpm
#############################################
FROM caddy:${CADDY_VERSION}-alpine AS caddy_prod
COPY docker/caddy/Caddyfile /etc/caddy/Caddyfile
COPY --from=php_prod /app/public /app/public

FROM caddy:${CADDY_VERSION}-alpine AS caddy_dev
COPY docker/caddy/Caddyfile /etc/caddy/Caddyfile
