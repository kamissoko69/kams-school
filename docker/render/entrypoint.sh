#!/bin/sh
set -eu

export PORT="${PORT:-10000}"
export APP_ENV="${APP_ENV:-production}"
export APP_DEBUG="${APP_DEBUG:-false}"
export LOG_CHANNEL="${LOG_CHANNEL:-stderr}"
export LOG_LEVEL="${LOG_LEVEL:-warning}"

cd /var/www/html

echo "[KAMSTECH] Starting Render container (APP_ENV=${APP_ENV}, APP_DEBUG=${APP_DEBUG}, PORT=${PORT})..."

# Ensure APP_KEY is set in production (do not silently regenerate on every restart)
if [ -z "${APP_KEY:-}" ]; then
    echo "[KAMSTECH] ERROR: APP_KEY is not set! Configure APP_KEY in Render Environment Variables." >&2
    echo "[KAMSTECH] Generate one with: php artisan key:generate --show" >&2
    exit 1
fi

# Ensure writable Laravel directories exist with correct ownership
mkdir -p \
    storage/app/public \
    storage/app/private \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

# Ensure public/storage symlink points to storage/app/public
if [ -e public/storage ] && [ ! -L public/storage ]; then
    rm -f public/storage
fi
if [ ! -L public/storage ]; then
    php artisan storage:link --no-interaction || true
fi

# Configure Nginx to listen on 0.0.0.0:${PORT}
envsubst '${PORT}' < /etc/nginx/templates/render.conf.template > /etc/nginx/conf.d/default.conf
rm -f /etc/nginx/sites-enabled/default /etc/nginx/conf.d/zz-*.conf
nginx -t

# Rebuild Laravel caches with runtime environment variables
php artisan optimize:clear --no-interaction || true
if [ "${APP_ENV}" = "production" ]; then
    php artisan config:cache --no-interaction
    php artisan route:cache --no-interaction
    php artisan view:cache --no-interaction
    php artisan event:cache --no-interaction
fi

# Optional automatic migrations (opt-in via RUN_MIGRATIONS=true)
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    echo "[KAMSTECH] Running database migrations..."
    php artisan migrate --force --no-interaction
fi

# Ensure www-data owns anything written during artisan commands
chown -R www-data:www-data storage bootstrap/cache

echo "[KAMSTECH] Starting PHP-FPM and Nginx on 0.0.0.0:${PORT}..."
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
