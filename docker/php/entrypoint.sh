#!/usr/bin/env sh
set -e

cd /var/www/html

if [ -f artisan ]; then
    mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache
    chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
    chmod -R ug+rwx storage bootstrap/cache 2>/dev/null || true
fi

exec docker-php-entrypoint "$@"
