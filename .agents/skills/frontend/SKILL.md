---
name: frontend
description: Aturan frontend Laravel Blade dan Tailwind CSS v4. Muat saat menulis view, CSS, atau aset frontend.
---
# Frontend

- Stack: Laravel Blade + Tailwind CSS v4 + Vite. Sesudah mengubah view atau CSS, jalankan npm run build sebelum screenshot atau menyerahkan hasil.
- Jebakan Tailwind v4: CSS lama tanpa layer mengalahkan utilitas ber-layer. Bila utilitas kalah, pakai penanda penting seperlunya dan buktikan lewat screenshot.
- Jangan mencampur @php(...) sebaris dengan blok @php ... @endphp dalam satu berkas Blade. Pisahkan direktif penutup bersarang seperti @endif @endif dengan newline. Verifikasi view dengan kompilasi penuh dan render utuh, bukan fragmen.
- CSS yang harus tampil di halaman peta ditanam sebagai style literal di berkas itu, karena @push styles pernah tidak tersaji live.
- Mobile lebih dulu untuk etalase pembeli. Konsol penjual: sidebar di layar besar, bilah atas dan nav gulir di HP.
- Satu tombol aksi utama per tampilan. Status selalu punya label teks, tidak hanya warna.
