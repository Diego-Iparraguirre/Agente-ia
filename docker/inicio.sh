#!/bin/sh
set -e

# Railway provides PORT; plain HTTP, because its proxy terminates HTTPS.
export SERVER_NAME=":${PORT:-8080}"
export FRANKENPHP_CONFIG="num_threads 8"

php artisan migrate --force --no-interaction
php artisan config:cache
php artisan view:cache

if [ -n "$DEMO_CLAVE_ADMIN" ]; then
    php docker/datos.php
fi

exec frankenphp run --config /etc/frankenphp/Caddyfile
