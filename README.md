# LapakPilot

**Agen AI untuk toko online UMKM: melayani chat pembeli, bernegosiasi di dalam pagar harga yang dipasang pemilik, membuat pesanan, dan menaikkan hal sensitif ke manusia.**

LapakPilot dibangun untuk Tech League 2026, Software Development Competition, GDGoC IPB University, tema "Agentic Era: Human-AI Collaboration in the Digital Economy". Tim Perkedel Enag, MAN 2 Rembang.

## Key Features

- **Pagar Agen.** Pemilik memasang sekali: harga lantai per produk, diskon maksimum, batas nilai pesanan mandiri, jam kerja, nada bicara, dan izin per kemampuan. Agen tidak bisa melewatinya, termasuk dibujuk lewat chat.
- **Tool calling sungguhan.** Semua aksi agen berjalan lewat tool di server: `cari_produk`, `hitung_tawaran`, `buat_pesanan`, `eskalasi`, `usul_pesanan_ulang`, `audit_margin`, `rapikan_katalog`. Angka final selalu dihitung kode server dari pagar, bukan oleh model bahasa.
- **Negosiasi bertahap.** Agen menawar turun secara bertahap, berhenti tepat di harga lantai, lalu membekukan chat dan meminta keputusan pemilik.
- **Human-in-the-loop.** Tawaran di bawah lantai, pesanan besar, refund, dan komplain masuk Antrean Persetujuan. Pemilik bisa Setujui, Tolak, atau Ambil alih chat. Izin menyetujui refund terkunci permanen untuk manusia.
- **Jejak Agen.** Setiap panggilan tool tercatat dengan alasan dan hasilnya, dan tampil di samping chat. Transparan untuk pemilik dan untuk penilai.
- **Penjaga bujukan.** Percobaan prompt injection seperti mengaku membawa izin pemilik atau menyuruh mengabaikan pagar ditolak dan tercatat.
- **Mode Rencana.** Perintah satu kalimat dari pemilik dipecah agen menjadi langkah yang tampil: ubah harga, cek stok, susun promo, audit margin.
- **Otonomi terjadwal.** Rekap harian jam 21.00 tersusun otomatis, lengkap dengan usul pesanan ulang dari kecepatan jual dan stok kritis.
- **Audit Margin.** Tool `audit_margin` menghitung margin bersih tiap produk sesudah biaya platform, menandai yang di bawah ambang Pagar, dan mengusulkan harga pemulih beserta simulasi dampak rupiahnya. Harga hanya berubah sesudah pemilik menyetujui.
- **Pesan ulang cerdas.** Usul pesanan ulang membandingkan pemasok (harga satuan, MOQ, waktu kirim) dan memilih total termurah. Persetujuan pemilik membuat Purchase Order tercatat.
- **Rapikan katalog.** Tool `rapikan_katalog` menyusun deskripsi terstruktur dari fakta katalog agar mudah dibaca pembeli dan agen belanja AI, dengan perbandingan sebelum dan sesudah di Antrean Persetujuan.
- **Laba kotor.** Rekap menampilkan laba kotor 30 hari: omzet dikurangi harga modal dan biaya platform.
- **Etalase pembeli.** Satu katalog, dua wajah: konsol penjual dan etalase pembeli dengan chat agen yang sama.
- **Ekspor rekap.** Rekap 30 hari dapat diunduh sebagai CSV dan PDF dari halaman Rekap.
- **API publik baca-saja.** Katalog marketplace terbuka lewat `GET /api/v1/toko`, `/api/v1/toko/{slug}`, dan `/api/v1/produk/{id}`, didokumentasikan di `/developers`. Harga lantai, harga modal, dan data pribadi tidak pernah keluar.
- **Linimasa pesanan.** Status pesanan tampil sebagai garis langkah Dibuat, Dibayar, Dikemas, Dikirim, Selesai di konsol penjual dan Pesanan Saya pembeli, dari satu sumber label yang sama.
- **Digest mingguan.** Ringkasan otomatis tiap Senin pagi: pesanan, omzet, porsi kerja agen, eskalasi, dan sisa keputusan yang menunggu, tersusun dari data nyata toko.
- **PWA.** LapakPilot dapat dipasang di layar utama HP, dengan halaman offline yang sopan saat koneksi putus. Data akun dan pesanan tidak disimpan di cache perangkat.

## Tech Stack

- PHP 8.3, Laravel 13, Blade, Tailwind CSS v4
- MariaDB atau MySQL untuk produksi, SQLite untuk demo satu kontainer
- Antrean database Laravel untuk pekerjaan latar
- Lapisan tool agen dengan mesin niat lokal; Gemini function calling (`gemini-2.5-flash`) memilih niat dan nominal lewat deklarasi fungsi bila `GEMINI_API_KEY` dipasang, dengan fallback otomatis ke mesin lokal
- Docker untuk deployment

## System Prerequisites

- PHP 8.3 atau lebih baru dengan ekstensi mbstring, xml, curl, zip, bcmath, pdo_sqlite atau pdo_mysql
- Composer 2
- Node.js 20 atau lebih baru dan npm, untuk membangun aset Tailwind
- MariaDB 10.11 atau MySQL 8, atau SQLite untuk demo

## Environment Variables

Lihat `.env.example`. Yang penting:

- `APP_KEY`: kunci aplikasi Laravel, buat dengan `php artisan key:generate`
- `APP_TIMEZONE`: `Asia/Jakarta`
- `DB_CONNECTION`, `DB_DATABASE`, dan kredensial database bila memakai MySQL
- `QUEUE_CONNECTION`: `database`
- `GEMINI_API_KEY`: opsional, untuk jalur Gemini function calling
- `ALLOW_DEMO_RESET`: `true` mengaktifkan tombol atur ulang data demo di halaman Cara Pakai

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

Konsol penjual terbuka di `http://127.0.0.1:8000`, etalase pembeli di `http://127.0.0.1:8000/toko`.

Menjalankan test:

```bash
php artisan test
```

Deployment satu kontainer: lihat `DEPLOY.md` dan `Dockerfile`.

## Usage Example

Skenario demo utama, juga tersedia sebagai panduan terpandu di halaman Cara Pakai aplikasi:

1. Pembeli membuka beranda marketplace `/`, masuk ke toko KicksHub Semarang, memilih Sepatu Runner X (harga Rp250.000, lantai Rp200.000), dan chat agen.
2. Pembeli menawar Rp180.000. Tool `hitung_tawaran` membalas counter Rp215.000.
3. Pembeli menekan Rp190.000. Agen berhenti di lantai, membekukan chat, dan membuat kartu di Antrean Persetujuan.
4. Pemilik menekan Setujui. Agen melanjutkan chat dengan harga Rp200.000 plus gratis ongkir, tool `buat_pesanan` mencatat pesanan, stok berkurang dari 14 menjadi 13.
5. Semua langkah di atas terlihat di panel Jejak Agen dan tercatat di jurnal.

Contoh Mode Rencana dari pemilik: "Naikkan harga Kaos Polos Premium 5000 dan cek stok kritis". Agen menampilkan langkahnya satu per satu dan menjalankannya.

## Demo Credentials

LapakPilot adalah marketplace multi-toko dengan sistem akun terpisah. Konsol penjual terkunci di balik login penjual, etalase pembeli terbuka untuk tamu. Akun demo hasil seeder, keduanya berkata sandi `password`:

- **Penjual demo:** `pemilik@berkahsneakers.id` / `password`, pemilik toko contoh KicksHub Semarang (8 produk, riwayat pesanan sintetis 30 hari). Ada juga tombol **Masuk sebagai Demo Pemilik** 1 klik di `/konsol/login`.
- **Pembeli demo:** `pembeli@contoh.id` / `password`, atas nama Rani dengan profil lengkap (WhatsApp, kota Semarang, alamat) dan riwayat pesanan serta chat yang terikat ke akunnya. Ada juga tombol **Masuk Demo Pembeli** 1 klik di `/toko/masuk`.

Pembeli baru mendaftar di `/toko/daftar` (bisa masuk lagi memakai email atau nomor WhatsApp), lalu dapat membuka tokonya sendiri lewat `/buka-toko`. Tombol Atur Ulang Data Demo di halaman Cara Pakai mengembalikan kondisi awal kapan pun, selama `ALLOW_DEMO_RESET=true`.

## License & Acknowledgments

Kode proyek ini dirilis dengan lisensi MIT, lihat berkas `LICENSE`.

Terima kasih kepada:

- GDGoC IPB University, penyelenggara Tech League 2026
- Laravel, Tailwind CSS, dan komunitas open source di baliknya
- Google Gemini, untuk jalur function calling opsional
- Para pelaku UMKM yang menjadi inspirasi masalahnya

Penggunaan alat bantu AI selama pengembangan dideklarasikan pada Surat Pernyataan Orisinalitas tim, sesuai ketentuan lomba.
