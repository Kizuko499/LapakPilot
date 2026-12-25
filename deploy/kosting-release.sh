#!/bin/sh
set -e
mkdir -p storage/framework/views storage/framework/sessions storage/framework/cache/data storage/logs storage/app/private/db-backups bootstrap/cache
php artisan lapakpilot:db-audit --backup --repair
php artisan migrate --force
php artisan tinker --execute="if (\App\Models\Store::count() === 0) { \Illuminate\Support\Facades\Artisan::call('db:seed', ['--force' => true]); echo 'SEED_DEMO_OK'; } else { echo 'SEED_DEMO_DILEWATI'; }"
php artisan storage:link || true
php artisan lapakpilot:db-audit --optimize
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart || true
