FROM php:8.2-apache

RUN docker-php-ext-install pdo pdo_mysql mysqli

# Railway (and most PaaS) inject the port to listen on via $PORT.
# Make Apache listen on it; default to 80 for local Docker.
ENV PORT=80
RUN sed -ri 's/^Listen 80$/Listen ${PORT}/' /etc/apache2/ports.conf \
 && sed -ri 's/:80>/:${PORT}>/' /etc/apache2/sites-available/000-default.conf

COPY . /var/www/html/

RUN chown -R www-data:www-data /var/www/html

EXPOSE 80
