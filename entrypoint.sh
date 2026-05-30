#!/bin/bash
set -e

# Write env vars to a PHP file outside the web root so Apache/mod_php can read
# them reliably (container env vars aren't always visible to PHP via getenv())
mkdir -p /run/app
cat > /run/app/env.php << PHPEOF
<?php
putenv('RECAPTCHA_SITE_KEY=${RECAPTCHA_SITE_KEY}');
putenv('RECAPTCHA_SECRET_KEY=${RECAPTCHA_SECRET_KEY}');
putenv('APP_HOST=${APP_HOST}');
putenv('RECAPTCHA_DISABLE=${RECAPTCHA_DISABLE}');
PHPEOF

# Fix Apache port
rm -f /etc/apache2/mods-enabled/mpm_event.load \
      /etc/apache2/mods-enabled/mpm_event.conf \
      /etc/apache2/mods-enabled/mpm_prefork.conf

sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/:80>/:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

exec apache2-foreground
