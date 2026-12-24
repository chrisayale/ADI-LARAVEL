#!/bin/sh
set -e
cd /var/www

# The storage volume is empty on the first start.
mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions \
    storage/framework/views storage/logs
chown -R www-data:www-data storage

if [ "$1" = "php-fpm" ]; then
    # Read the configuration from the container environment.
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
    chown -R www-data:www-data storage/framework bootstrap/cache
fi

exec "$@"
