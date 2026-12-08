# Deployment LapakPilot

Satu kontainer Docker (PHP 8.3 + SQLite) cukup untuk demo publik.

## Variabel lingkungan wajib

- APP_KEY: hasil `php artisan key:generate --show`
- APP_URL: URL publik aplikasi
- APP_TIMEZONE: Asia/Jakarta
- ALLOW_DEMO_RESET: true (tombol atur ulang data demo untuk penguji)
- GEMINI_API_KEY: opsional; tanpa kunci ini agen memakai mesin niat lokal di atas lapisan tool yang sama

## Railway

1. Push repo ini ke GitHub (publik).
2. Railway: New Project, Deploy from GitHub repo, pilih repo ini. Dockerfile terdeteksi otomatis.
3. Isi variabel lingkungan di atas pada tab Variables.
4. Generate domain publik. Aplikasi jalan di port dari variabel PORT bawaan Railway.

## Render

1. New Web Service, hubungkan repo, pilih Docker.
2. Isi variabel lingkungan yang sama.
3. Deploy. URL publik dari Render aktif selama layanan menyala.

## Catatan

- Basis data SQLite berada di dalam kontainer dan kembali ke data contoh setiap deploy ulang. Untuk demo lomba ini disengaja: tombol Atur Ulang Data Demo di halaman Cara Pakai mengembalikan kondisi awal Berkah Sneakers kapan pun.
- Jadwal rekap harian jam 21.00 butuh proses `php artisan schedule:work` bila ingin berjalan terus; tanpa itu rekap tetap bisa dijalankan manual dari halaman Rekap dan perintah `php artisan lapakpilot:rekap-harian`.
