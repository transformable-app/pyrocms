#!/bin/sh
set -eu

mkdir -p \
    /var/www/html/addons \
    /var/www/html/bootstrap/cache \
    /var/www/html/public/app \
    /var/www/html/storage/app \
    /var/www/html/storage/debugbar \
    /var/www/html/storage/framework/cache \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/httpcache \
    /var/www/html/storage/logs \
    /var/www/html/storage/streams \
    /var/www/html/storage/views/twig

# Existing addon volumes can hide themes added by a newer image.
if [ -d /usr/local/share/pyrocms/foundation-theme ] && [ ! -e /var/www/html/addons/shared/threetwentynine/foundation-theme ]; then
    mkdir -p /var/www/html/addons/shared/threetwentynine
    cp -R /usr/local/share/pyrocms/foundation-theme /var/www/html/addons/shared/threetwentynine/foundation-theme
fi

chown -R www-data:www-data /var/www/html/bootstrap/cache /var/www/html/public/app /var/www/html/storage

exec "$@"
