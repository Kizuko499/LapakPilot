# LapakPilot, konteks proyek

Agen AI operasi toko online UMKM (Liga GDGoC, tim Perkedel Enag). Laravel 13 + Blade + Tailwind v4, database SQLite lokal dan produksi.

## Aturan terkunci dari pemilik
- Palet: Putih, Biru Muda #7DD3FC, Biru Tua #1E40AF, sidebar #172554, tombol #1D4ED8, Hijau Muda #4ADE80 hanya status positif. Status bahaya memakai biru tua dan label teks, BUKAN merah. Pengecualian: omzet memakai ungu #7C3AED.
- UI sudah dirombak mengikuti skill unslop (font Plus Jakarta Sans self-hosted, hairline, sentence case). Jangan mengembalikan gaya lama.
- Angka final selalu diputuskan tool server (hitung_tawaran menegakkan harga lantai dan pagar diskon). Gemini hanya memilih niat lewat function calling; tanpa kunci, jatuh ke aturan lokal.
- Izin menyetujui refund terkunci permanen untuk manusia.
- Hosting resmi: Railway (keputusan pemilik 9 Des 2026, tetap di Railway). Repo GitHub publik Kizuko499/LapakPilot.

## Cara kerja
- Jalankan test: php artisan test (target semua hijau, saat ini 55 test).
- Sesudah mengubah view: npm run build, lalu screenshot untuk verifikasi.
- Data demo: Toko Berkah Sneakers Semarang, 8 produk, seeder deterministik 66 pesanan 30 hari.
- Menu konsol: Ringkasan, Kotak Masuk, Persetujuan, Pesanan, Katalog & Stok, Audit Margin, Pemasok, Pagar Agen, Rekap, Cara Pakai. Etalase pembeli di /toko dengan menu bawah 5 item.
