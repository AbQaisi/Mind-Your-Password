#!/bin/bash
set -e

# Use PHP to safely write env vars — avoids shell injection from unescaped values
mkdir -p /run/app
php -r "
  \$vars = ['RECAPTCHA_SITE_KEY','RECAPTCHA_SECRET_KEY','APP_HOST','RECAPTCHA_DISABLE'];
  \$data = [];
  foreach (\$vars as \$v) \$data[\$v] = getenv(\$v) ?: '';
  file_put_contents('/run/app/env.json', json_encode(\$data));
  chmod('/run/app/env.json', 0600);
"

# Fix Apache port
rm -f /etc/apache2/mods-enabled/mpm_event.load \
      /etc/apache2/mods-enabled/mpm_event.conf \
      /etc/apache2/mods-enabled/mpm_prefork.conf

sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/:80>/:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

exec apache2-foreground
