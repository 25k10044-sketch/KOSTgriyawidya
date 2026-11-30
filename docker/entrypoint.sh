#!/bin/bash
set -e

# Link storage if not linked
php artisan storage:link || true

# Production caches
php artisan config:cache || true
php artisan route:cache || true
php artisan view:cache || true

# Start Nginx service in background
service nginx start

# Run PHP-FPM in foreground
exec php-fpm
