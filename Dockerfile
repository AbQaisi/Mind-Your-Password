FROM php:8.2-apache

RUN docker-php-ext-install pdo pdo_mysql mysqli

COPY . /var/www/html/

RUN chown -R www-data:www-data /var/www/html

# Railway injects the port to listen on via $PORT; default to 80 for local Docker.
ENV PORT=80
EXPOSE 80

# Rewrite Apache's listen port to the real $PORT at container start, then run Apache.
CMD ["bash", "-c", "sed -i \"s/Listen 80/Listen ${PORT}/g\" /etc/apache2/ports.conf && sed -i \"s/:80>/:${PORT}>/g\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]
