#!/usr/bin/env bash
# Endurecimiento de la VM de RedFPE. Idempotente: se puede ejecutar varias veces.
# Uso: sudo bash deploy/harden-server.sh
# Los cambios de SSH se deshacen solos a los 3 minutos salvo que se confirmen con:
#   sudo systemctl stop ssh-hardening-revert.timer
set -euo pipefail
[ "$(id -u)" -eq 0 ] || { echo "Ejecutar con sudo"; exit 1; }

echo "==> SSH"
SSHD=/etc/ssh/sshd_config.d/10-redfpe-hardening.conf
cat > "$SSHD" <<'EOF'
# Se carga antes que 60-cloudimg-settings.conf: en sshd gana el primer valor.
PermitRootLogin no
PasswordAuthentication no
KbdInteractiveAuthentication no
AllowUsers ubuntu
MaxAuthTries 3
LoginGraceTime 30
X11Forwarding no
AllowAgentForwarding no
ClientAliveInterval 300
ClientAliveCountMax 2
EOF
sshd -t
systemctl stop ssh-hardening-revert.timer 2>/dev/null || true
systemd-run --quiet --unit=ssh-hardening-revert --on-active=180 \
  /bin/sh -c "rm -f $SSHD && systemctl reload ssh"
systemctl reload ssh
echo "    Aplicado. Se revierte en 3 min si no se confirma (probar un ssh nuevo antes)."

echo "==> fail2ban"
cat > /etc/fail2ban/jail.d/redfpe.conf <<'EOF'
[DEFAULT]
bantime = 1h
findtime = 10m
maxretry = 3
bantime.increment = true
bantime.maxtime = 1w

[sshd]
enabled = true

[nginx-http-auth]
enabled = true
port = http,https
maxretry = 5

[phpmyadmin-syslog]
enabled = true
port = http,https
maxretry = 5
EOF
rm -f /etc/fail2ban/jail.d/nginx-http-auth.conf
fail2ban-client -t >/dev/null
systemctl restart fail2ban

echo "==> Servicios innecesarios"
for s in rpcbind.socket rpcbind.service ModemManager.service; do
  systemctl disable --now "$s" 2>/dev/null || true
done

echo "==> sysctl de red"
cat > /etc/sysctl.d/99-redfpe-hardening.conf <<'EOF'
net.ipv4.conf.all.accept_redirects = 0
net.ipv4.conf.default.accept_redirects = 0
net.ipv6.conf.all.accept_redirects = 0
net.ipv6.conf.default.accept_redirects = 0
net.ipv4.conf.all.send_redirects = 0
net.ipv4.conf.default.send_redirects = 0
net.ipv4.conf.all.accept_source_route = 0
net.ipv6.conf.all.accept_source_route = 0
net.ipv4.conf.all.log_martians = 1
net.ipv4.icmp_echo_ignore_broadcasts = 1
net.ipv4.tcp_syncookies = 1
kernel.kptr_restrict = 2
kernel.dmesg_restrict = 1
EOF
sysctl -q --system

echo "==> Cortafuegos IPv6 (igual que IPv4)"
ip6tables -F INPUT
ip6tables -A INPUT -m state --state RELATED,ESTABLISHED -j ACCEPT
ip6tables -A INPUT -i lo -j ACCEPT
ip6tables -A INPUT -p ipv6-icmp -j ACCEPT
ip6tables -A INPUT -p tcp -m state --state NEW --dport 22 -j ACCEPT
ip6tables -A INPUT -p tcp --dport 80 -j ACCEPT
ip6tables -A INPUT -p tcp --dport 443 -j ACCEPT
ip6tables -A INPUT -j REJECT
netfilter-persistent save >/dev/null 2>&1

echo "==> nginx"
cat > /etc/nginx/conf.d/redfpe-security.conf <<'EOF'
server_tokens off;
# Límite por IP solo para peticiones PHP (los estáticos no cuentan)
limit_req_zone $binary_remote_addr zone=redfpe_php:10m rate=10r/s;
limit_req_status 429;
EOF
sed -i -E 's/^(\s*)ssl_protocols TLSv1 TLSv1\.1 TLSv1\.2 TLSv1\.3;/\1ssl_protocols TLSv1.2 TLSv1.3;/' /etc/nginx/nginx.conf
# limit_req en los bloques PHP del sitio y de los extras locales (phpMyAdmin)
for f in /etc/nginx/sites-available/redfpe /etc/nginx/snippets/redfpe-local-*.conf; do
  [ -f "$f" ] || continue
  grep -q 'zone=redfpe_php' "$f" && continue
  sed -i -E 's/^(\s*)(location ~ .*php.*\{)\s*$/\1\2\n\1    limit_req zone=redfpe_php burst=50 nodelay;/' "$f"
done
nginx -t
systemctl reload nginx

echo "==> phpMyAdmin: registrar logins fallidos para fail2ban"
PMA=/opt/phpmyadmin/config.inc.php
if [ -f "$PMA" ] && ! grep -q "AuthLog" "$PMA"; then
  echo "\$cfg['AuthLog'] = 'syslog';" >> "$PMA"
fi

echo "==> Hecho"
