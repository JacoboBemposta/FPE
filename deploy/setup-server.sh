#!/usr/bin/env bash
# Preparación de un Ubuntu 22.04/24.04 limpio (Oracle Cloud) para RedFPE.
# Uso (como usuario ubuntu):
#   REPO=https://github.com/JacoboBemposta/FPE.git DOMAIN=redfpe.es bash setup-server.sh
# Es re-ejecutable. La contraseña de MySQL se genera y se guarda en ~/redfpe-db-password.txt
set -euo pipefail

REPO="${REPO:-https://github.com/JacoboBemposta/FPE.git}"
DOMAIN="${DOMAIN:-redfpe.es}"
APP_DIR=/var/www/redfpe
PHPV=8.3

echo "==> Paquetes base"
sudo apt-get update -y
sudo DEBIAN_FRONTEND=noninteractive apt-get upgrade -y
sudo apt-get install -y software-properties-common nginx mysql-server git unzip curl \
  fail2ban unattended-upgrades certbot python3-certbot-nginx iptables-persistent rclone
sudo add-apt-repository -y ppa:ondrej/php
sudo apt-get update -y
sudo apt-get install -y php$PHPV-fpm php$PHPV-cli php$PHPV-mysql php$PHPV-mbstring php$PHPV-xml \
  php$PHPV-curl php$PHPV-zip php$PHPV-gd php$PHPV-intl php$PHPV-bcmath

echo "==> Composer"
if ! command -v composer >/dev/null; then
  curl -sS https://getcomposer.org/installer | php
  sudo mv composer.phar /usr/local/bin/composer
fi

echo "==> Zona horaria y firewall local (Oracle trae iptables restrictivo)"
sudo timedatectl set-timezone Europe/Madrid
# Las reglas deben ir ANTES del REJECT final (su posición cambia según la imagen)
for p in 80 443; do
  sudo iptables -D INPUT -p tcp --dport $p -j ACCEPT 2>/dev/null || true
  POS=$(sudo iptables -L INPUT -n --line-numbers | awk '$2=="REJECT"{print $1; exit}')
  sudo iptables -I INPUT "${POS:-1}" -p tcp --dport $p -j ACCEPT
done
sudo netfilter-persistent save

echo "==> Base de datos"
PASS_FILE="$HOME/redfpe-db-password.txt"
if [ ! -f "$PASS_FILE" ]; then
  openssl rand -base64 24 | tr -d '=+/' > "$PASS_FILE"
  chmod 600 "$PASS_FILE"
fi
DB_PASS="$(cat "$PASS_FILE")"
sudo mysql <<SQL
CREATE DATABASE IF NOT EXISTS redfpe CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'redfpe'@'localhost' IDENTIFIED BY '${DB_PASS}';
ALTER USER 'redfpe'@'localhost' IDENTIFIED BY '${DB_PASS}';
GRANT ALL ON redfpe.* TO 'redfpe'@'localhost';
FLUSH PRIVILEGES;
SQL

echo "==> Código"
sudo mkdir -p "$APP_DIR"
sudo chown ubuntu:www-data "$APP_DIR"
if [ ! -d "$APP_DIR/.git" ]; then
  git clone "$REPO" "$APP_DIR"
fi
cd "$APP_DIR"
# bootstrap/cache no está en git y composer lo necesita (package:discover)
mkdir -p bootstrap/cache storage/framework/{cache/data,sessions,views} storage/logs
sudo chown -R ubuntu:www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
[ -f .env ] || cp .env.example .env
composer install --no-dev --optimize-autoloader --no-interaction

echo "==> Nginx"
sed "s/__DOMAIN__/${DOMAIN}/g" deploy/nginx-redfpe.conf | sudo tee /etc/nginx/sites-available/redfpe >/dev/null
sudo ln -sf /etc/nginx/sites-available/redfpe /etc/nginx/sites-enabled/redfpe
sudo rm -f /etc/nginx/sites-enabled/default
sed "s/__DOMAIN__/${DOMAIN}/g" deploy/nginx-default.conf | sudo tee /etc/nginx/sites-available/redfpe-default >/dev/null
sudo ln -sf /etc/nginx/sites-available/redfpe-default /etc/nginx/sites-enabled/redfpe-default
sudo nginx -t && sudo systemctl reload nginx

echo "==> Cola y scheduler"
sudo cp deploy/redfpe-queue.service /etc/systemd/system/redfpe-queue.service
sudo systemctl daemon-reload
sudo systemctl enable redfpe-queue
( { sudo crontab -u www-data -l 2>/dev/null | grep -v 'artisan schedule:run'; } || true ; \
  echo "* * * * * cd $APP_DIR && php artisan schedule:run >> /dev/null 2>&1" ) | sudo crontab -u www-data -

echo "==> Backup diario (03:30)"
chmod +x deploy/*.sh
( { crontab -l 2>/dev/null | grep -v 'deploy/backup.sh'; } || true ; \
  echo "30 3 * * * $APP_DIR/deploy/backup.sh >> \$HOME/backup.log 2>&1" ) | crontab -

cat <<EOF

============================================================
Servidor listo. Pendiente (manual):
  1. Edita $APP_DIR/.env  (DB_PASSWORD está en $PASS_FILE,
     APP_KEY de producción, MAIL_*, GOOGLE_*, STRIPE_*).
  2. Importa la BD:   mysql -u redfpe -p redfpe < volcado.sql
     y copia pdfs/ y storage/app/.
  3. bash $APP_DIR/deploy/deploy.sh
  4. Cuando el DNS apunte aquí:
     sudo certbot --nginx -d $DOMAIN -d www.$DOMAIN
  5. sudo systemctl start redfpe-queue
  6. sudo bash $APP_DIR/deploy/harden-server.sh  (y confirmar SSH)
============================================================
EOF
