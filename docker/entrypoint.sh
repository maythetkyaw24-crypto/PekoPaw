#!/bin/sh
set -eu
cd /var/www/html

if [ -z "${APP_KEY:-}" ]; then
  echo "ERROR: APP_KEY is missing. Generate a Laravel key and add it to Render Environment Variables."
  exit 1
fi

# Render routes traffic to the port in PORT (normally 10000).
PORT="${PORT:-10000}"
sed -ri "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \\*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Cache configuration only after Render has injected environment variables.
php artisan config:cache
exec "$@"
