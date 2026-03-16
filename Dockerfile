FROM php:8.2-apache

# Install PDO MySQL extension and enable Apache mod_rewrite
RUN docker-php-ext-install pdo pdo_mysql \
    && a2enmod rewrite

# Set the working directory
WORKDIR /var/www/html
