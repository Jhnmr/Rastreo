#!/usr/bin/env sh
# Arranque de la demo pública: base nueva, datos de muestra y servidor.
set -e
cd /app

# Render da la dirección pública en RENDER_EXTERNAL_URL.
export APP_URL="${RENDER_EXTERNAL_URL:-${APP_URL:-http://localhost:8080}}"
mkdir -p storage/app/public storage/app/private storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache

[ -n "$APP_KEY" ] || php artisan key:generate --force --no-interaction
rm -f "$DB_DATABASE" && touch "$DB_DATABASE"
php artisan migrate --force --no-interaction
php artisan rastreo:demo --no-interaction
php artisan storage:link --force >/dev/null 2>&1 || true
php artisan config:cache && php artisan route:cache && php artisan view:cache

exec frankenphp php-server --root public/ --listen ":${PORT:-8080}"
