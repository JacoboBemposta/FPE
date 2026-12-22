#!/usr/bin/env bash
# Backup diario: BD + pdfs + storage/app. Guarda 14 días en local y, si hay remoto rclone, lo sube.
# Remoto externo: "redfpe-crypt" (rclone crypt sobre Google Drive, carpeta REDFPE),
# 30 días de retención. Si no existe, solo se queda en local.
set -euo pipefail

APP=/var/www/redfpe
DEST="$HOME/backups"
STAMP=$(date +%F)
mkdir -p "$DEST"

DB_PASS=$(grep -E '^DB_PASSWORD=' "$APP/.env" | cut -d= -f2- | tr -d '"')
MYSQL_PWD="$DB_PASS" mysqldump -u redfpe --single-transaction --no-tablespaces redfpe | gzip > "$DEST/db-$STAMP.sql.gz"

tar -czf "$DEST/files-$STAMP.tar.gz" -C "$APP" public/pdfs storage/app 2>/dev/null || true

find "$DEST" -type f -mtime +14 -delete

if rclone listremotes 2>/dev/null | grep -q '^redfpe-crypt:'; then
  rclone copy "$DEST" redfpe-crypt: --max-age 2d
  # Retención en Drive: 30 días (lo borrado pasa a la papelera de Drive).
  rclone delete redfpe-crypt: --min-age 30d
fi
echo "Backup $STAMP OK"
