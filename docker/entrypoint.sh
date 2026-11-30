#!/bin/bash

# Link storage if not linked
php artisan storage:link --force || true

# Production caches (non-fatal)
php artisan config:cache || true
php artisan route:cache || true
php artisan view:cache || true

# Start Nginx in background
nginx -g "daemon off;" &

# Run PHP-FPM in foreground
exec php-fpm -F
