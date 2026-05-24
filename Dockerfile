FROM php:8.2-apache

# mod_php requires mpm_prefork (it is not thread-safe). The base image ships with
# mpm_event; if the event module's .load is dropped but mpm_event.conf remains,
# Apache dies with "Invalid command 'MinSpareThreads'". Switch to prefork and
# delete the event/worker enabled symlinks (both .load and .conf) outright.
RUN a2dismod mpm_event mpm_worker 2>/dev/null || true; \
    a2enmod mpm_prefork; \
    rm -f /etc/apache2/mods-enabled/mpm_event.load \
          /etc/apache2/mods-enabled/mpm_event.conf \
          /etc/apache2/mods-enabled/mpm_worker.load \
          /etc/apache2/mods-enabled/mpm_worker.conf

RUN docker-php-ext-install pdo pdo_mysql mysqli

COPY . /var/www/html/

RUN chown -R www-data:www-data /var/www/html

# Railway injects the port via $PORT; default to 80 for local Docker.
ENV PORT=80
EXPOSE 80

# Bind Apache to the real $PORT at container start, then run it.
CMD ["bash", "-c", "sed -i \"s/Listen 80/Listen ${PORT}/g\" /etc/apache2/ports.conf && sed -i \"s/:80>/:${PORT}>/g\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]
