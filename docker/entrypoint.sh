#!/usr/bin/env bash
set -e

PORT="${PORT:-7860}"

# Bind Apache dynamically to $PORT (7860 on Hugging Face Spaces, 10000 on Render)
if [ "${PORT}" != "7860" ]; then
    sed -ri "s/Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf || true
    sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf || true
fi

# Ensure storage symlink exists
php artisan storage:link || true

# Clear old caches before warming up with runtime env vars
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Run database migrations against Neon PostgreSQL
php artisan migrate --force

# Optional: seed initial demo data once when SEED_DATABASE=true
if [ "${SEED_DATABASE}" = "true" ]; then
    php artisan db:seed --force || true
fi

# Cache configuration, routes, and views for production performance
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec apache2-foreground
