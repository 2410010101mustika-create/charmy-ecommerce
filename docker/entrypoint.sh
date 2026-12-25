#!/bin/sh
set -e
PORT="${PORT:-10000}"
# Apache harus mendengarkan port yang diberikan Render
sed -ri "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Opsional: jalankan migrasi otomatis saat start (set CHARMY_AUTO_MIGRATE=true). Aman diulang (idempoten).
if [ "${CHARMY_AUTO_MIGRATE}" = "true" ]; then
  echo "[charmy] menjalankan migrasi database..."
  php /var/www/html/backend/tools/migrate.php ${CHARMY_MIGRATE_ARGS:-} || echo "[charmy] migrasi gagal, periksa koneksi database"
fi
exec "$@"
