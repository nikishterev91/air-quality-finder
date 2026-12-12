# syntax=docker/dockerfile:1

FROM php:8.5-fpm-bookworm AS extensions
# PCNTL lets the Messenger worker handle termination signals.
RUN apt-get update && apt-get install -y --no-install-recommends \
        libicu-dev libpq-dev libzip-dev \
    && docker-php-ext-install -j"$(nproc)" intl pdo_pgsql zip pcntl \
    && rm -rf /var/lib/apt/lists/*

FROM php:8.5-fpm-bookworm AS php-base
ARG TARGETARCH
RUN apt-get update && apt-get install -y --no-install-recommends \
        ca-certificates curl libicu72 libpq5 libzip4 libfcgi-bin util-linux \
    && rm -rf /var/lib/apt/lists/*
COPY --from=extensions /usr/local/lib/php/extensions/ /usr/local/lib/php/extensions/
COPY --from=extensions /usr/local/etc/php/conf.d/docker-php-ext-*.ini /usr/local/etc/php/conf.d/

# Pinned DuckDB download for both development Macs and x86 VPS hosts.
RUN set -eux; \
    case "$TARGETARCH" in \
        amd64) \
            duckdb_sha=b676268be4d39e4e41a904442c9796c9914e645cc085c7505f048f2c992b5eca ;; \
        arm64) \
            duckdb_sha=84e37891fcc45c887e30220f51a4914995cd8174139e87f8efd311ac83c956a7 ;; \
        *) echo "Unsupported architecture: $TARGETARCH" >&2; exit 1 ;; \
    esac; \
    curl -fsSL --retry 3 "https://github.com/duckdb/duckdb/releases/download/v2.0.1/duckdb-cli-linux-${TARGETARCH}.tar.gz" -o /tmp/duckdb.tar.gz; \
    echo "$duckdb_sha  /tmp/duckdb.tar.gz" | sha256sum -c -; \
    tar -xzf /tmp/duckdb.tar.gz -C /usr/local/bin duckdb; \
    chmod +x /usr/local/bin/duckdb; \
    rm /tmp/duckdb.tar.gz

# Install the archive adapter at build time; LOAD postgres then works offline.
ENV HOME=/opt/duckdb
RUN mkdir -p "$HOME" && duckdb :memory: "INSTALL postgres;"
WORKDIR /app

FROM php-base AS development
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
RUN cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"
CMD ["php", "-S", "0.0.0.0:8000", "-t", "public", "public/router.php"]

FROM php-base AS build
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
ENV APP_ENV=prod APP_DEBUG=0 COMPOSER_ALLOW_SUPERUSER=1
COPY composer.json composer.lock symfony.lock ./
RUN --mount=type=cache,id=air-quality-composer,target=/tmp/composer-cache \
    COMPOSER_CACHE_DIR=/tmp/composer-cache \
    composer install --no-dev --prefer-dist --no-interaction --no-progress --no-scripts --no-autoloader
COPY . .
RUN composer dump-autoload --no-dev --classmap-authoritative --no-scripts \
    && composer check-platform-reqs --no-dev

FROM php-base AS production
ENV APP_ENV=prod APP_DEBUG=0 PHP_MEMORY_LIMIT=256M
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/php-fpm.conf /usr/local/etc/php-fpm.d/www.conf
COPY --chmod=755 docker/entrypoint.sh /usr/local/bin/app-entrypoint
COPY --chmod=755 docker/healthcheck.sh /usr/local/bin/app-healthcheck
COPY --chmod=755 docker/import-context.sh /usr/local/bin/import-context
COPY --from=build /app /app
RUN mkdir -p var/cache var/share var/data var/log var/archive \
    && chown -R www-data:www-data var
USER www-data
ENTRYPOINT ["app-entrypoint"]
CMD ["php-fpm", "-F"]

FROM caddy:2-alpine AS web
COPY docker/Caddyfile /etc/caddy/Caddyfile
COPY --from=build /app/public /app/public
