FROM php:8.3-apache

RUN docker-php-ext-install pdo pdo_mysql \
    && a2enmod rewrite

# Enable .htaccess rules (including storage/cvs/ Deny rules)
RUN sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

WORKDIR /var/www/html
COPY . /var/www/html

RUN mkdir -p /var/www/html/storage/cvs \
    && chown -R www-data:www-data /var/www/html/storage

EXPOSE 80
