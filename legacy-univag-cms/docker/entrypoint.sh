#!/bin/bash
set -e

# Fix ownership of writable directories that may be mounted as host volumes.
# This solves "Permission denied" errors on Azure DevOps and any environment
# where the bind-mounted files are owned by a different UID than www-data (33).
echo "[entrypoint] Fixing file permissions..."
chown -R www-data:www-data /var/www/html/data  2>/dev/null || true
chown -R www-data:www-data /var/www/html/media 2>/dev/null || true
chmod -R 775 /var/www/html/data  2>/dev/null || true
chmod -R 775 /var/www/html/media 2>/dev/null || true
echo "[entrypoint] Permissions OK."

exec "$@"
