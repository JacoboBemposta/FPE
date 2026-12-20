#!/usr/bin/env bash
# Actualiza la web en el servidor: bash deploy/deploy.sh
set -euo pipefail
cd /var/www/redfpe

php artisan down --retry=30 || true
git pull --ff-only
composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan storage:link 2>/dev/null || true
sudo chown -R ubuntu:www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
sudo systemctl restart redfpe-queue || true
sudo systemctl reload php8.3-fpm
php artisan up
echo "Despliegue completado."
