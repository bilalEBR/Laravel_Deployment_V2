#!/bin/bash

# Exit immediately if a command exits with a non-zero status
set -e

# 1. Cache configuration for speed
echo "Caching config..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 2. Run Database Migrations
# This connects to your Railway DB and updates the schema
echo "Running migrations..."
php artisan migrate --force

# 3. Start PHP and Nginx
echo "Starting PHP-FPM..."
php-fpm -D

echo "Starting Nginx..."
nginx -g "daemon off;"