# LapakPilot Admin v1.1.0

Aplikasi terpisah administrator LapakPilot, Raka Penjaga Platform.
Remote shell langsung ke https://lapakpilot.my.id/admin/masuk, tanpa salinan UI.
Isi panel mengikuti admin live terbaru, seq 262 per 29 Desember 2026.

Baru di sisi live yang dibuka aplikasi ini:
- Panel administrator rapi, bagian bisa dibuka tutup, tata letak HP dan desktop.
- Audit administrator dan keamanan lanjutan, sesi terenkripsi, header keamanan.
- Tutorial Google Authenticator di halaman Atur verifikasi dua langkah dan halaman kode undangan.
- Demo administrator sementara semua tab hanya baca, tidak bisa memberi atau mengubah akses.
- Cara login tiap sisi, pembeli, penjual, admin, tertulis di README repo.

Cara login:
- Pembeli dan penjual: https://lapakpilot.my.id, masuk atau daftar, email wajib, nomor opsional.
- Admin: aplikasi ini atau https://lapakpilot.my.id/admin/masuk, wajib verifikasi dua langkah.
- Kode undangan admin ditukar di https://lapakpilot.my.id/admin/kode-undangan.
Kode undangan, kata sandi, dan secret tidak ditulis di release ini.

Aset: Android APK dan AAB, Windows x64 zip, macOS x64 dan arm64 zip,
Linux x86_64 AppImage, Linux x64 dan arm64 tar.gz.

Signing jujur: Android debug signing. Windows belum code signing.
macOS belum Developer ID dan notarisasi. OS bisa menampilkan peringatan
aplikasi tidak dikenal. Verifikasi SHA256 sebelum memasang.
