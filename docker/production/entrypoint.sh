#!/bin/sh
set -e

# Pastikan direktori storage & cache Laravel tersedia dan dimiliki www-data
mkdir -p \
    /var/www/storage/app/private \
    /var/www/storage/app/public \
    /var/www/storage/framework/cache/data \
    /var/www/storage/framework/sessions \
    /var/www/storage/framework/views \
    /var/www/storage/logs \
    /var/www/bootstrap/cache

chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache

# Sinkronkan aset Vite produksi terbaru ke volume bersama Nginx
if [ -d /usr/local/share/sigap-build ] && [ -d /var/www/public/build ]; then
    rm -rf /var/www/public/build/*
    cp -r /usr/local/share/sigap-build/. /var/www/public/build/
fi

exec "$@"
