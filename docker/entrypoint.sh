#!/bin/sh
set -e

cd /var/www/html

# Hanya container utama (CONTAINER_ROLE=app) yang menjalankan migrasi.
if [ "${CONTAINER_ROLE:-app}" = "app" ] && [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    php artisan migrate --force
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

exec "$@"
