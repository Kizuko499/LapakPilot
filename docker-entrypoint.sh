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
# Cache produksi dan beberapa worker: server bawaan satu pekerja membuat
# halaman lambat dan mudah 502 di Cloudflare saat ada permintaan bersamaan.
php artisan config:cache
php artisan route:cache
php artisan view:cache
export PHP_CLI_SERVER_WORKERS=${PHP_CLI_SERVER_WORKERS:-4}
exec php artisan serve --host=0.0.0.0 --port=${PORT:-8000}
