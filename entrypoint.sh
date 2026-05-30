#!/bin/bash
set -e

# Create a directory owned by www-data so only Apache/PHP can access the secrets
mkdir -p /run/app
chown www-data:www-data /run/app
chmod 700 /run/app

# Write env vars as root (root ignores dir permissions), then lock down the file
php -r "
  \$vars = ['RECAPTCHA_SITE_KEY','RECAPTCHA_SECRET_KEY','APP_HOST','RECAPTCHA_DISABLE'];
  \$data = [];
  foreach (\$vars as \$v) \$data[\$v] = getenv(\$v) ?: '';
  file_put_contents('/run/app/env.json', json_encode(\$data));
"
chown www-data:www-data /run/app/env.json
chmod 600 /run/app/env.json

# Fix Apache port
rm -f /etc/apache2/mods-enabled/mpm_event.load \
      /etc/apache2/mods-enabled/mpm_event.conf \
      /etc/apache2/mods-enabled/mpm_prefork.conf

sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/:80>/:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

exec apache2-foreground
