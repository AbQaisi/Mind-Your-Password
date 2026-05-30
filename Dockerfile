FROM php:8.2-apache

RUN docker-php-ext-install pdo pdo_mysql mysqli && \
    echo "ServerName localhost" >> /etc/apache2/apache2.conf

COPY . /var/www/html/

RUN chown -R www-data:www-data /var/www/html

ENV PORT=80
EXPOSE 80

CMD ["bash", "-c", "\
  rm -f /etc/apache2/mods-enabled/mpm_event.load \
        /etc/apache2/mods-enabled/mpm_event.conf \
        /etc/apache2/mods-enabled/mpm_prefork.conf && \
  sed -i \"s/Listen 80/Listen ${PORT}/g\" /etc/apache2/ports.conf && \
  sed -i \"s/:80>/:${PORT}>/g\" /etc/apache2/sites-available/000-default.conf && \
  printenv | grep -E '^(RECAPTCHA_SITE_KEY|RECAPTCHA_SECRET_KEY|RECAPTCHA_DISABLE|APP_HOST)=' \
    | sed 's/^/export /' >> /etc/apache2/envvars && \
  exec apache2-foreground"]
