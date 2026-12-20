# Base PHP image with Apache
FROM php:8.1-apache

# Enable Apache rewrite module
RUN a2enmod rewrite

# Install system dependencies (pdo_pgsql for Neon Postgres via
# DATABASE_URL, pdo_sqlite for the ephemeral fallback database)
RUN apt-get update && apt-get install -y \
    git curl zip unzip libpng-dev libonig-dev libxml2-dev libzip-dev \
    libpq-dev libsqlite3-dev \
    && docker-php-ext-install pdo_mysql pdo_pgsql pdo_sqlite mbstring zip exif pcntl gd

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Production defaults: debug must never be on in the deployed image.
# Real environment variables set on Render override these at runtime.
ENV APP_ENV=production \
    APP_DEBUG=false

# Set working directory
WORKDIR /var/www/html

# Copy Laravel project files
COPY . .

# Set permissions for Laravel
RUN chown -R www-data:www-data \
    storage bootstrap/cache && \
    chmod -R 775 storage bootstrap/cache

# Install Laravel dependencies
RUN composer install --no-dev --optimize-autoloader

# 🔧 Fix: Change Apache DocumentRoot to Laravel's /public directory
# Update DocumentRoot in default site
RUN sed -i 's|DocumentRoot /var/www/html|DocumentRoot /var/www/html/public|' /etc/apache2/sites-available/000-default.conf

# Append a correct <Directory> block for Laravel's /public directory
RUN echo '<Directory /var/www/html/public>\n\
    Options Indexes FollowSymLinks\n\
    AllowOverride All\n\
    Require all granted\n\
</Directory>' >> /etc/apache2/apache2.conf

# Expose port 80 for Apache
EXPOSE 80

# Entrypoint: create .env, pick Postgres (DATABASE_URL) or SQLite,
# run migrations, then start Apache
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

CMD ["docker-entrypoint.sh"]
