FROM php:8.2-apache

# Force exactly one Apache MPM. mod_php requires mpm_prefork (not thread-safe).
# "More than one MPM loaded" can come from a stray LoadModule directive that lives
# OUTSIDE mods-enabled (so a2dismod alone is a no-op), so strip event/worker MPM
# load lines from the entire config tree, then enable only prefork and validate.
RUN set -eux; \
    rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*; \
    a2dismod mpm_event mpm_worker 2>/dev/null || true; \
    grep -rlE '^[[:space:]]*LoadModule[[:space:]]+mpm_(event|worker)_module' /etc/apache2 2>/dev/null \
      | xargs -r sed -ri '/^[[:space:]]*LoadModule[[:space:]]+mpm_(event|worker)_module/d'; \
    a2enmod mpm_prefork; \
    apache2ctl -t

RUN docker-php-ext-install pdo pdo_mysql mysqli

COPY . /var/www/html/

RUN chown -R www-data:www-data /var/www/html

# Railway injects the port to listen on via $PORT; default to 80 for local Docker.
ENV PORT=80
EXPOSE 80

# Rewrite Apache's listen port to the real $PORT at container start, then run Apache.
CMD ["bash", "-c", "sed -i \"s/Listen 80/Listen ${PORT}/g\" /etc/apache2/ports.conf && sed -i \"s/:80>/:${PORT}>/g\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]
