FROM php:8.4-apache

RUN docker-php-ext-install pdo pdo_mysql mysqli

RUN sed -i 's/Listen 80/Listen 8080/' /etc/apache2/ports.conf \
    && sed -i 's/:80>/:8080>/' /etc/apache2/sites-available/000-default.conf

COPY . /var/www/html/

EXPOSE 8080