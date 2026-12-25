---
name: ui-ux
description: Aturan UI/UX anti AI-slop untuk web Blade dan Tailwind. Muat saat merancang atau mengubah tampilan, komponen, warna, tipografi, atau gerak.
---
# UI/UX

- Satu momen kaya warna per halaman, sisanya netral tenang. Tanpa gradasi ungu biru, tanpa glow, tanpa kaca berlebihan.
- Label sentence case, bukan uppercase. Bobot font maksimal 600 untuk judul kartu.
- Angka harga dan statistik selalu tabular (font-variant-numeric: tabular-nums).
- Border hairline satu tingkat di atas latar, bukan bayangan tebal. Kartu putih di atas latar netral bertinta.
- Font utama satu keluarga, self-hosted bila bisa, dengan cadangan sistem.
- Gerak hanya yang menjelaskan: kartu masuk berjenjang halus, tombol memberi efek tertekan, kartu terangkat saat hover. Selalu hormati prefers-reduced-motion.
- Pola dari React Bits, Magic UI, dan Aceternity boleh ditiru, tetapi ditulis ulang ke CSS dan Tailwind karena proyek ini Blade, bukan React.
- Setiap perubahan UI wajib dirender dan diperiksa screenshot-nya sebelum dinyatakan selesai.
- Palet warna proyek ada di knowledge.md proyek. Palet terkunci tidak boleh diganti tanpa keputusan pemilik.
