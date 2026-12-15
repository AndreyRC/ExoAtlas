# ExoAtlas - PHP application image (local development)
#
# The project source is NOT copied into this image. It is bind-mounted
# at /var/www/html by Docker Compose. See docs/docker.md.

FROM php:8.4-cli-alpine

# UID/GID of the non-root user that runs the application.
ARG APP_UID=1000
ARG APP_GID=1000

# PHP extensions required by ExoAtlas:
# pdo_pgsql, intl, zip, bcmath, pcntl, opcache.
# Build-only packages are installed as a virtual group and removed afterwards;
# only the runtime libraries stay in the image.
RUN set -eux; \
    apk add --no-cache \
        icu-libs \
        libpq \
        libzip; \
    apk add --no-cache --virtual .build-deps \
        icu-dev \
        libpq-dev \
        libzip-dev; \
    docker-php-ext-install -j"$(nproc)" \
        bcmath \
        intl \
        opcache \
        pcntl \
        pdo_pgsql \
        zip; \
    apk del --no-network .build-deps

# Development php.ini defaults plus project overrides.
RUN cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"
COPY docker/php/conf.d/opcache.ini "$PHP_INI_DIR/conf.d/zz-opcache.ini"

# Composer 2 from the official image.
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Non-root user.
RUN addgroup -g "${APP_GID}" app \
    && adduser -D -u "${APP_UID}" -G app -h /home/app app

WORKDIR /var/www/html

USER app

EXPOSE 8000

CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
