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
# La config cacheada contiene secretos (APP_KEY, BD, Stripe): solo lectura para www-data.
sudo chmod 640 bootstrap/cache/config.php
sudo systemctl restart redfpe-queue || true
# Agentes de material didáctico: solo si están instalados. Al reiniciar, siguen por donde iban.
if [ -x /opt/redfpe-agentes/.venv/bin/pip ]; then
    rsync -a --exclude datos --exclude materiales --exclude herramientas --exclude .venv --exclude __pycache__ agentes/ /opt/redfpe-agentes/
    /opt/redfpe-agentes/.venv/bin/pip install -q -r agentes/requirements.txt
fi
sudo systemctl try-restart redfpe-agentes || true
sudo systemctl reload php8.3-fpm
php artisan up
echo "Despliegue completado."
