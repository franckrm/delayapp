#!/bin/sh
set -e

# Caches dependem do ambiente, por isso são gerados ao subir e não no build.
if [ "$1" = "php-fpm" ]; then
    php artisan optimize
    php artisan migrate --force
fi

exec "$@"
