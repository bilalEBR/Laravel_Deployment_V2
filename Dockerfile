FROM php:8.2-fpm

# 1. Install system dependencies and Nginx
# We include 'libpq-dev' specifically for your Railway PostgreSQL connection
RUN apt-get update && apt-get install -y \
    nginx \
    libpq-dev \
    libpng-dev \
    libonig-dev \
    libzip-dev \
    zip \
    unzip \
    curl \
    && docker-php-ext-install pdo pdo_pgsql mbstring zip opcache gd

# 2. Get Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# 3. Set working directory
WORKDIR /var/www

# 4. Copy application code
COPY . .

# 5. Install PHP dependencies
RUN composer install --no-dev --optimize-autoloader

# 6. Set permissions (Crucial for Laravel logs/cache)
RUN chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache

# 7. Copy configuration files (We create these next)
COPY ./nginx.conf /etc/nginx/sites-available/default
COPY ./docker-entrypoint.sh /usr/local/bin/start

# 8. Make the start script executable
RUN chmod +x /usr/local/bin/start

# 9. Expose Port 80
EXPOSE 80

# 10. Run the start script
CMD ["/usr/local/bin/start"]