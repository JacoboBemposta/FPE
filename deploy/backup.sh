#!/usr/bin/env bash
# Backup diario: BD + pdfs + storage/app. Guarda 14 días en local y, si hay remoto rclone, lo sube.
# Remoto externo (recomendado): configura `rclone config` con un remoto llamado "backup"
# (Backblaze B2, Google Drive, etc.). Si no existe, solo se queda en local.
set -euo pipefail

APP=/var/www/redfpe
DEST="$HOME/backups"
STAMP=$(date +%F)
mkdir -p "$DEST"

DB_PASS=$(grep -E '^DB_PASSWORD=' "$APP/.env" | cut -d= -f2- | tr -d '"')
MYSQL_PWD="$DB_PASS" mysqldump -u redfpe --single-transaction --no-tablespaces redfpe | gzip > "$DEST/db-$STAMP.sql.gz"

tar -czf "$DEST/files-$STAMP.tar.gz" -C "$APP" public/pdfs storage/app 2>/dev/null || true

find "$DEST" -type f -mtime +14 -delete

if rclone listremotes 2>/dev/null | grep -q '^backup:'; then
  rclone copy "$DEST" backup:redfpe-backups --max-age 2d
fi
echo "Backup $STAMP OK"
