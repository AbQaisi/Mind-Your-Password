FROM php:8.2-apache

RUN docker-php-ext-install pdo pdo_mysql mysqli && \
    echo "ServerName localhost" >> /etc/apache2/apache2.conf

COPY . /var/www/html/

RUN chown -R www-data:www-data /var/www/html && \
    sed -i 's/\r$//' /var/www/html/entrypoint.sh && \
    chmod +x /var/www/html/entrypoint.sh

ENV PORT=80
EXPOSE 80

ENTRYPOINT ["/var/www/html/entrypoint.sh"]
