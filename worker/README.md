# Worker WhatsApp perangkat tertaut

Worker ini menghubungkan nomor tumbal sebagai perangkat tertaut seperti
WhatsApp Web. Jalurnya tidak resmi. WhatsApp bisa membatasi atau memblokir
nomor, sesi bisa putus, dan QR bisa perlu dipindai lagi. Jangan memakai
nomor utama atau nomor penting. Business API resmi tetap pilihan aman.

Library yang dipakai:

- `@whiskeysockets/baileys` 7.3.1, lisensi MIT, WebSocket langsung tanpa
  Chromium atau Puppeteer.
- `qrcode` 1.5.4, lisensi MIT.
- Dependency turunan yang terpasang berlisensi MIT, BSD-3-Clause,
  Apache-2.0, ISC, 0BSD, atau BlueOak-1.0.0.

Keamanan:

- QR, auth state, JID, tujuan, isi pesan, dan berkas antrean terenkripsi
  di database Laravel.
- Worker tidak menulis QR, nomor, auth state, atau isi pesan ke log.
- Endpoint internal worker memakai HMAC turunan `APP_KEY`, timestamp lima
  menit, dan fail-closed.
- Command hanya dari chat sendiri nomor tumbal atau nomor pribadi pemilik
  yang memasangkan kode sekali pakai. Grup, broadcast, channel, dan
  pengirim asing ditolak.
- Kirim keluar diberi jeda dan batas antrean untuk mengurangi pola spam.

Menjalankan lokal sesudah `npm ci` dan migrasi Laravel:

```powershell
npm run whatsapp:taut
```

`APP_KEY` worker harus sama dengan Laravel. `WHATSAPP_TAUT_BASE_URL` boleh
kosong bila `APP_URL` sudah menunjuk web LapakPilot. Di hosting, jalankan
sebagai worker permanen kedua:

```text
node worker/whatsapp-taut.mjs
```

Worker queue Laravel tetap berjalan terpisah.
