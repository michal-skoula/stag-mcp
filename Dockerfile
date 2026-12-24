# Stagsistent: web server, queue worker and scheduler in one container.
# Everything that must survive an update lives in /data.

FROM dunglas/frankenphp:1-php8.4-bookworm AS base

RUN apt-get update \
    && apt-get install -y --no-install-recommends supervisor \
    && rm -rf /var/lib/apt/lists/* \
    && install-php-extensions intl opcache pcntl pdo_mysql pdo_pgsql zip \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

WORKDIR /app


FROM base AS vendor

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist
COPY . .
RUN composer dump-autoload --optimize --no-dev


# The built files are the same on every platform, so build them on the runner's own.
FROM --platform=$BUILDPLATFORM node:24-bookworm-slim AS assets

WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
# Tailwind reads the framework's pagination views, and the fonts are downloaded here.
COPY --from=vendor /app/vendor ./vendor
RUN npm run build


FROM base

COPY --from=vendor /app /app
COPY --from=assets /app/public/build /app/public/build
COPY docker/Caddyfile /etc/caddy/Caddyfile
COPY docker/supervisord.conf /etc/supervisor/stagsistent.conf
COPY --chmod=755 docker/entrypoint.sh /usr/local/bin/stagsistent

RUN mkdir -p /data /config \
    && chown -R www-data:www-data /data /config /app/storage /app/bootstrap/cache

ENV APP_NAME=Stagsistent \
    APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    LOG_LEVEL=info \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/data/database.sqlite \
    TRUSTED_PROXIES=*

USER www-data
VOLUME /data
EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=40s \
    CMD curl -fsS http://127.0.0.1:8080/up || exit 1

ENTRYPOINT ["stagsistent"]
CMD ["serve"]
