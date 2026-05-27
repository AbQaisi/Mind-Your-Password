FROM php:8.2-apache

RUN apt-get update && apt-get install -y apache2 && \
    docker-php-ext-install pdo pdo_mysql mysqli && \
    a2dismod mpm_event && \
    a2enmod mpm_prefork php8.2

COPY . /var/www/html/

RUN chown -R www-data:www-data /var/www/html

ENV PORT=80
EXPOSE 80

CMD ["bash", "-c", "sed -i \"s/Listen 80/Listen ${PORT}/g\" /etc/apache2/ports.conf && sed -i \"s/:80>/:${PORT}>/g\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]