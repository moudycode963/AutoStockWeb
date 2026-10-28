FROM php:8.5.12-apache

# PDO-Treiber für MySQL/MariaDB
RUN docker-php-ext-install pdo_mysql

# Apache soll nur /public ausliefern, nicht /src
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
 && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

COPY . /var/www/html