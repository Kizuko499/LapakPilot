@extends('layouts.shop')
@section('content')
@include('partials.tombol-kembali', ['href' => '/toko/pengaturan', 'label' => 'Pengaturan'])
<p class="font-display mt-2 text-xl font-semibold text-lp-ink">Syarat dan Ketentuan</p>
<div class="teks-baca mt-3 space-y-4 text-sm leading-relaxed text-slate-600">
    <p>LapakPilot adalah marketplace tempat setiap toko dilayani agen AI-nya sendiri. Dengan memakai LapakPilot kamu menyetujui ketentuan berikut.</p>
    <div>
        <p class="font-display font-semibold text-lp-ink">Agen dan pagar pemilik</p>
        <p class="mt-1">Agen toko bernegosiasi dan membuat pesanan hanya di dalam pagar yang dipasang pemilik toko, termasuk batas harga terendah dan batas diskon. Angka final selalu dihitung server, bukan model bahasa. Tawaran di bawah batas, refund, dan komplain selalu menunggu keputusan pemilik toko.</p>
    </div>
    <div>
        <p class="font-display font-semibold text-lp-ink">Pesanan dan pembayaran</p>
        <p class="mt-1">Harga deal dari nego dan harga checkout langsung sama-sama mengikat sesudah pesanan dibuat. Pembayaran tersedia COD dan transfer sesuai pilihan saat checkout. Ongkir dihitung per toko dari kota tujuan.</p>
    </div>
    <div>
        <p class="font-display font-semibold text-lp-ink">Akun</p>
        <p class="mt-1">Satu akun bisa menjadi pembeli sekaligus pemilik satu toko. Kamu bertanggung jawab atas kata sandi akunmu. Akun demo disediakan untuk penjurian dan datanya bisa diatur ulang sewaktu-waktu.</p>
    </div>
    <div>
        <p class="font-display font-semibold text-lp-ink">Hak kekayaan intelektual</p>
        <p class="mt-1">Nama, logo, dan isi LapakPilot adalah karya tim Perkedel Enag untuk Liga GDGoC. Foto dan nama produk adalah milik toko masing-masing. Dilarang menyalin katalog toko lain untuk dijual ulang tanpa izin pemiliknya.</p>
    </div>
    <div>
        <p class="font-display font-semibold text-lp-ink">Sambungan Google Drive</p>
        <p class="mt-1">Pemilik toko yang menghubungkan Google Drive memberi LapakPilot akses terbatas drive.file hanya ke berkas yang dibuat LapakPilot atau dibuka lewat LapakPilot. LapakPilot tidak meminta akses seluruh Drive. Tulis, ubah, dan hapus berkas memerlukan persetujuan pemilik toko. Folder bersama yang ditempel ke Nara dipakai atas risiko pemilik, terutama link siapa pun bisa edit. Pemilik toko bertanggung jawab atas berkas yang dipilih dan dapat mencabut akses kapan saja di Pusat Sambungan atau pengaturan akun Google.</p>
    </div>
    <div>
        <p class="font-display font-semibold text-lp-ink">Batasan demo</p>
        <p class="mt-1">LapakPilot saat ini adalah produk lomba dengan data demo. Transaksi di dalamnya adalah simulasi dan tidak memindahkan uang sungguhan.</p>
    </div>
</div>
@endsection
