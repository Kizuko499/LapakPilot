# LapakPilot Admin

Aplikasi terpisah untuk administrator LapakPilot, Raka Pengelola Utama.
Remote shell langsung ke https://lapakpilot.my.id/admin/masuk, tanpa salinan UI.
Web admin berubah, aplikasi ikut berubah tanpa update aplikasi.

## Android
- Paket id.my.lapakpilot.admin, nama LapakPilot Admin, ikon Raka perisai.
- APK dan AAB 1.0.0 di folder rilis, signing debug yang sama dengan aplikasi utama.
- Deep link lapakpilotadmin:// dan https://lapakpilot.my.id/admin/...
- Navigasi di dalam aplikasi dibatasi jalur /admin dan /api/admin, tautan lain dibuka sistem.

## Desktop
- Electron LapakPilot Admin 1.0.0 untuk Windows, macOS, Linux.
- Belum code signing Windows, belum Developer ID dan notarisasi macOS.
- Izin mic, kamera, notifikasi hanya asal lapakpilot.my.id.

## Keamanan
- Login, 2FA TOTP, recovery code, izin tab, dan audit tetap ditegakkan server web admin.
- Aplikasi tidak menyimpan kata sandi, token, atau data administrator di berkas aplikasi.
- Offline menampilkan halaman jujur, bukan data lama.
