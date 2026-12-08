#!/bin/sh
set -e
if [ -z "$APP_KEY" ]; then
  export APP_KEY=$(php artisan key:generate --show)
  echo "APP_KEY dibuat otomatis untuk kontainer ini."
fi
php artisan migrate --force
if php -r '$db=new PDO("sqlite:".getenv("DB_DATABASE")); $n=(int)$db->query("SELECT COUNT(*) FROM stores")->fetchColumn(); exit($n>0?1:0);'; then
  php artisan db:seed --force || true
fi
exec php artisan serve --host=0.0.0.0 --port=${PORT:-8000}
