---
name: backend
description: Aturan backend Laravel. Muat saat menulis controller, service, migrasi, tool agen, atau test.
---
# Backend

- Angka dan keputusan final ditentukan kode server lewat tool atau service, bukan oleh model bahasa. Model hanya memilih niat dan mengisi parameter.
- Setiap fitur akun baru wajib disertai saklar izin on/off di registri izin proyek, supaya akses per akun bisa diatur.
- Batas dan pagar (harga lantai, diskon maksimum, batas mandiri) ditegakkan di server dan diuji, tidak cukup ditulis di prompt.
- Tulis test PHPUnit untuk logika uang, stok, dan status. Bekukan waktu di TestCase bila ada aturan jam kerja.
- Transisi status hanya satu langkah maju atau batal. Stok selalu diperiksa sebelum pesanan ditulis. Persetujuan yang sudah diputuskan tidak bisa diputuskan dua kali.
- Tanpa kredensial di repo. .env.example selalu bersih. Kunci API diisi pemilik di .env miliknya.
- Migrasi aman: jangan mengubah enum menjadi masalah produksi, longgarkan kolom lewat migrasi baru.
