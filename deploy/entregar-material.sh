#!/usr/bin/env bash
# Entrega al PC los documentos generados. Es lo único que puede ejecutar la clave del túnel (authorized_keys, command=).
# Solo lee, y solo la carpeta de materiales. De fuera acepta una única cosa: una fecha en segundos, para enviar lo posterior.
set -euo pipefail
DESDE="${SSH_ORIGINAL_COMMAND:-}"
[[ "$DESDE" =~ ^[0-9]{1,12}$ ]] || exit 1
cd "${MATERIALES:-/opt/redfpe-agentes/materiales}"
find . -type f -newermt "@$DESDE" ! -name '*.tmp' ! -name '~$*' -print0 | tar --null -cf - --no-recursion --files-from=-
