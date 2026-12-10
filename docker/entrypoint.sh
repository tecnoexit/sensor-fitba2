#!/bin/sh
set -e

cd /var/www/html

if [ -z "$APP_KEY" ]; then
    echo "ERROR: falta la variable de entorno APP_KEY."
    echo "Generala con: php artisan key:generate --show"
    exit 1
fi

# Limpiar cachés viejas antes de leer el entorno actual.
php artisan config:clear || true
php artisan route:clear || true
php artisan view:clear || true

# Genera bootstrap/cache/packages.php (se saltó en el build por --no-scripts).
php artisan package:discover --ansi || true

echo "Aplicando migraciones..."
php artisan migrate --force

echo "Optimizando configuración, rutas y vistas..."
php artisan config:cache
php artisan route:cache
php artisan view:cache || true

echo "Iniciando php-fpm, nginx y el scheduler..."
exec "$@"
