# ThreatScope backend: Laravel 13 API on PHP 8.4 + Apache

# ---- Stage 1: install PHP dependencies with the official Composer image ----
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-progress --no-scripts --no-autoloader --prefer-dist
COPY . .
RUN composer dump-autoload --optimize

# ---- Stage 2: the runtime image ----
FROM php:8.4-apache

# PHP extension for MySQL, and Apache's URL rewriting for Laravel routes
RUN docker-php-ext-install pdo_mysql \
    && a2enmod rewrite \
    && echo 'ServerName localhost' > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername

# Serve Laravel's public/ folder instead of /var/www/html
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' \
        /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf

WORKDIR /var/www/html

# Copy the app (with its vendor/ folder) from stage 1
COPY --from=vendor /app /var/www/html
# An empty .env: real settings come from environment variables
RUN touch .env \
    && chown -R www-data:www-data storage bootstrap/cache .env

# Startup script: runs migrations, then starts Apache
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 80
ENTRYPOINT ["entrypoint.sh"]
CMD ["apache2-foreground"]
