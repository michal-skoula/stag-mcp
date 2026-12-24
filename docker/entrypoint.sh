#!/bin/sh
# Prepares /data and the caches, then serves. Any other command runs after the
# same preparation: docker run ... <image> php artisan about
set -eu

cd /app

if [ -z "${APP_URL:-}" ]; then
    echo "APP_URL is not set. Set it to the public https address of this server." >&2
    exit 1
fi

umask 077
mkdir -p /data

# The encryption key protects the stored STAG tickets, so it lives with the data.
if [ -z "${APP_KEY:-}" ]; then
    if [ ! -s /data/app.key ]; then
        echo "base64:$(php -r 'echo base64_encode(random_bytes(32));')" > /data/app.key
        echo "Generated a new encryption key in /data/app.key. Back up the volume."
    fi
    APP_KEY="$(cat /data/app.key)"
    export APP_KEY
fi

[ -f "${DB_DATABASE:-}" ] || [ "${DB_CONNECTION:-sqlite}" != "sqlite" ] || touch "$DB_DATABASE"

# OAuth signing keys, unless given through PASSPORT_PRIVATE_KEY and PASSPORT_PUBLIC_KEY.
if [ -z "${PASSPORT_PRIVATE_KEY:-}" ]; then
    if [ ! -s /data/oauth-private.key ]; then
        php artisan passport:keys --force --no-interaction
        mv storage/oauth-private.key storage/oauth-public.key /data/
    fi
    ln -sf /data/oauth-private.key storage/oauth-private.key
    ln -sf /data/oauth-public.key storage/oauth-public.key
fi

umask 022

php artisan migrate --force --no-interaction
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

if [ "${1:-serve}" = "serve" ]; then
    exec /usr/bin/supervisord -c /etc/supervisor/stagsistent.conf
fi

exec "$@"
