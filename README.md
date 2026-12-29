# LapakPilot

**Agen AI untuk operasi toko online UMKM: melayani chat pembeli, bernegosiasi di dalam pagar harga pemilik, membuat pesanan, dan menaikkan hal sensitif ke manusia.**

LapakPilot dibangun untuk Tech League 2026, Software Development Competition, GDGoC IPB University, tema "Agentic Era: Human-AI Collaboration in the Digital Economy". Tim Perkedel Enag.

Demo live: https://lapakpilot.my.id

## Cara Login Tiap Sisi

### Pembeli

1. Buka https://lapakpilot.my.id lalu pilih masuk atau daftar sebagai pembeli.
2. Daftar memakai email yang wajib diisi dan kata sandi. Nomor telepon opsional.
3. Sesudah masuk, pembeli bisa belanja, nego dengan Bila, checkout, dan melihat pesanan.
4. Akun demo pembeli tersedia lewat tombol masuk demo di halaman login pembeli, tanpa perlu mengetik kata sandi. Jangan memakai akun demo untuk data sungguhan.

### Penjual

1. Buka https://lapakpilot.my.id lalu pilih masuk atau daftar sebagai penjual.
2. Daftar memakai email yang wajib diisi dan kata sandi. Nomor telepon opsional.
3. Sesudah masuk dan membuka toko, penjual mengelola katalog, pesanan, kupon, catatan, dan agen Nara dari konsol penjual.
4. Akun demo penjual tersedia lewat tombol masuk demo di halaman login penjual, tanpa perlu mengetik kata sandi. Jangan memakai akun demo untuk data toko sungguhan.

### Administrator

Panitia dan penilai dapat melihat opsi login administrator platform di:

- **Web administrator:** https://lapakpilot.my.id/admin/masuk
- **Aplikasi LapakPilot Admin:** https://github.com/Kizuko499/LapakPilot/releases/tag/lapakpilot-admin-v1.0.0
- **Tukar kode undangan:** https://lapakpilot.my.id/admin/kode-undangan
- **Email Administrator demo:** demo-panitia@lapakpilot.my.id
- **Password Administrator demo:** emo-48IYTQvS2m6KUBWx

Halaman tersebut khusus Pengelola Utama dan Admin platform yang sudah diundang. Login admin wajib verifikasi dua langkah (2FA) sesudah kata sandi benar. Admin baru menukar kode undangan sekali pakai di halaman tukar kode undangan dengan nama dan email terpisah, lalu mengatur 2FA. Tutorial Google Authenticator tersedia langsung di halaman Atur verifikasi dua langkah, termasuk langkah salin kunci manual, Enter manually, Account name LapakPilot Admin, Type of key Time based, dan menyimpan recovery code di tempat aman.

Kode undangan, kata sandi, email admin asli, dan kredensial administrator tidak diterbitkan di repo ini.

## Project Overview

Pemilik toko online kecil menghabiskan banyak waktu membalas chat, menawar harga, dan mencatat pesanan, tetapi menyerahkan semua itu ke chatbot bebas berisiko: harga bisa jatuh di bawah modal dan janji bisa dibuat tanpa izin. LapakPilot memasang agen AI di dalam pagar yang ditetapkan pemilik. Di dalam pagar agen bekerja sendiri, di luar pagar keputusan selalu kembali ke manusia.

Ada dua sisi agen. Agen pembeli melayani etalase: mencari produk, menjawab pertanyaan, bernegosiasi bertahap sampai batas harga terendah, lalu mengunci harga deal untuk checkout. Agen penjual, Nara, adalah satu pintu kendali pemilik: membaca keadaan toko, mengusulkan tindakan, dan menjalankan perintah yang diizinkan pemilik, tetap di dalam pagar yang sama.

## Key Features

- **Pagar agen.** Harga lantai per produk, batas nilai pesanan mandiri, jam kerja, dan izin per kemampuan dipasang pemilik. Tawaran di bawah lantai, pesanan di atas Rp500.000, refund, dan komplain wajib konfirmasi manusia. Harga lantai tidak pernah dibuka ke pembeli.
- **Angka dari server.** Harga, stok, nomor pesanan, dan angka final selalu dihitung kode server. Model bahasa memahami maksud dan menyusun balasan, tidak mengubah angka server. Urutan chat: pagar dicek dulu, Gemini memahami maksud, database dicari hanya untuk barang terkait, lalu Gemini menyusun balasan dari keputusan server.
- **Negosiasi bertahap.** Penurunan proporsional menuju lantai, maksimum 3 ronde. Deal yang disepakati mengunci harga checkout selama 24 jam.
- **Nara, agen penjual satu pintu.** Akses per halaman, perintah kustom, jadwal per sambungan, suara perempuan Bahasa Indonesia, dan kendali penuh yang berpagar konfirmasi. Nara juga membuat berkas Excel, Word, PDF, CSV, dan Markdown dari data toko.
- **Etalase dan checkout pembeli.** Katalog multi toko, pencarian, keranjang dengan checklist, Asisten Belanja, kupon checkout, status pesanan Menunggu pembayaran sampai Selesai, ulasan sesudah Selesai, dan panel bagikan produk ke WhatsApp, Telegram, Instagram, Facebook, X, SMS, dan Email.
- **Sambungan kanal.** Telegram dan Discord masing masing 24 command slash untuk pemilik, kanal luar hanya bisa membaca dan mengusulkan lewat DM pemilik. WhatsApp menyediakan dua opsi, perangkat tertaut dan Business API resmi. Email otomatis dan sambungan lain hanya dinyatakan terhubung sesudah uji berhasil di web.
- **Jejak dan audit.** Tindakan agen tercatat dengan label manusia yang bisa dibaca pemilik, tanpa membuka harga lantai, modal, atau data pembeli lain.
- **Performa skala.** Pagination etalase, agregasi SQL, index, dan cache aset. Beranda live terukur turun dari sekitar 1,29 MB ke 0,40 MB.
- **Aplikasi semua platform.** Android, Windows, macOS, dan Linux memuat web live langsung, jadi perbaikan web ikut tanpa update aplikasi kecuali perubahan native. iPhone dan iPad memakai PWA Safari.

## Tech Stack

- PHP 8.3, Laravel, Blade, Tailwind CSS
- MySQL untuk produksi, SQLite untuk demo lokal
- Google Gemini `gemini-3.5-flash-lite` untuk memahami maksud dan menyusun balasan, dengan template cadangan bila Gemini gagal atau kunci kosong
- Antrean database Laravel untuk pekerjaan latar
- Hosting produksi di Kosting, domain lapakpilot.my.id dengan SSL

## System Prerequisites

- PHP 8.3 atau lebih baru dengan ekstensi mbstring, xml, curl, zip, bcmath, pdo_sqlite atau pdo_mysql
- Composer 2
- Node.js 20 atau lebih baru dan npm
- MySQL 8 atau MariaDB 10.11 untuk produksi, atau SQLite untuk demo

## Environment Variables

Lihat `.env.example`. Yang penting:

- `APP_KEY`: kunci aplikasi Laravel, buat dengan `php artisan key:generate`
- `APP_TIMEZONE`: `Asia/Jakarta`
- `DB_CONNECTION`, `DB_DATABASE`, dan kredensial database bila memakai MySQL
- `QUEUE_CONNECTION`: `database`
- `GEMINI_API_KEY`: untuk jalur Gemini, diisi pemilik di dashboard hosting, tidak pernah ditulis di repo

## Getting Started

```bash
git clone https://github.com/Kizuko499/LapakPilot.git
cd LapakPilot
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm run build
php artisan serve
```

Menjalankan test:

```bash
php artisan test
```

## Usage Example

1. Pembeli membuka etalase, memilih produk, lalu menawar lewat chat agen.
2. Agen membalas counter bertahap di dalam pagar, tidak pernah di bawah harga lantai.
3. Bila tawaran menembus lantai, chat dibekukan dan kartu keputusan masuk ke pemilik.
4. Pemilik menyetujui, harga deal terkunci 24 jam, pembeli checkout dengan harga itu, stok berkurang, status pesanan bergerak sampai Selesai.
5. Pemilik membuka Nara dan meminta rekap atau perintah toko, Nara mengusulkan tindakan dan menjalankannya sesudah izin yang berlaku.

## Demo Credentials

Demo live terbuka di https://lapakpilot.my.id. Akun demo hasil seeder untuk instalasi lokal tersedia lewat tombol masuk demo di halaman login penjual dan pembeli, tanpa perlu mengetik kata sandi. Jangan memakai akun demo untuk data toko sungguhan.

## License & Acknowledgments

Kode proyek ini dirilis dengan lisensi MIT, lihat berkas `LICENSE`.

Terima kasih kepada GDGoC IPB University selaku penyelenggara Tech League 2026, Laravel dan Tailwind CSS beserta komunitas open source di baliknya, Google Gemini, dan para pelaku UMKM yang menjadi inspirasi masalahnya.

Penggunaan alat bantu AI selama pengembangan dideklarasikan pada Surat Pernyataan Orisinalitas tim, sesuai ketentuan lomba.
