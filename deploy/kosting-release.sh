#!/bin/sh
set -e
mkdir -p storage/framework/views storage/framework/sessions storage/framework/cache/data storage/logs storage/app/private/db-backups bootstrap/cache
php artisan lapakpilot:db-pulihkan-jika-kosong
php artisan lapakpilot:db-audit --backup --repair
php artisan migrate --force
php artisan tinker --execute="if (\Illuminate\Support\Facades\DB::table('catatans')->where('judul', 'SOP Packing Pesanan Harian')->count() >= 4) { echo 'SAMPEL_CATATAN_SUDAH_ADA'; } else { \Illuminate\Support\Facades\DB::unprepared(file_get_contents(base_path('deploy/sampel-catatan.sql'))); echo 'SAMPEL_CATATAN_DIPASANG'; }"
php artisan admin-platform:buat --dari-env || true
php artisan admin-akses-sementara:buat
php artisan tinker --execute="if (\App\Models\Store::count() === 0) { \Illuminate\Support\Facades\Artisan::call('db:seed', ['--force' => true]); echo 'SEED_DEMO_OK'; } else { echo 'SEED_DEMO_DILEWATI'; }"
php artisan tinker --execute="\$h = \App\Support\GambarProdukSampel::pasang(); echo 'GAMBAR_PRODUK_DIPASANG=' . \$h['gambar'] . ' VIDEO_PRODUK_DIPASANG=' . \$h['video'];"
php artisan storage:link || true
php artisan lapakpilot:db-audit --optimize
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart || true
