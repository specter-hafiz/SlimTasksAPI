# PHP + Apache for Slim app
FROM php:8.2-apache

# Enable Apache rewrite
RUN a2enmod rewrite

# Environment for Composer and noninteractive apt
ENV DEBIAN_FRONTEND=noninteractive \
    COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_MEMORY_LIMIT=-1

# Tools, CA certs (for Atlas TLS), and PHP build deps for pecl
# $PHPIZE_DEPS is provided by the base PHP image
RUN apt-get update && apt-get install -y \
      git unzip ca-certificates libssl-dev pkg-config $PHPIZE_DEPS \
  && rm -rf /var/lib/apt/lists/*

# IMPORTANT: Pin MongoDB PHP extension to 1.18.x to match mongodb/mongodb 1.19.1 (lock file)
RUN pecl install mongodb-1.18.1 \
  && docker-php-ext-enable mongodb

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Workdir
WORKDIR /var/www/html

# Leverage build cache: copy only composer files first
COPY composer.json composer.lock ./

# Install PHP deps from lock
RUN composer install --no-interaction --no-dev --prefer-dist --no-progress --no-scripts

# Copy the rest of the app
COPY . .

# Set Apache DocumentRoot to public/
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/000-default.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf

# Optimize autoloader
RUN composer dump-autoload --optimize

# Permissions (optional)
RUN chown -R www-data:www-data /var/www/html