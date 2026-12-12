@extends('layouts.shop')
@section('content')
<a href="/toko/pengaturan" class="text-sm font-medium text-lp-primary">← Pengaturan</a>
<p class="font-display mt-2 text-xl font-semibold text-slate-900">Syarat dan Ketentuan</p>
<div class="teks-baca mt-3 space-y-4 text-sm leading-relaxed text-slate-600">
    <p>LapakPilot adalah marketplace tempat setiap toko dilayani agen AI-nya sendiri. Dengan memakai LapakPilot kamu menyetujui ketentuan berikut.</p>
    <div>
        <p class="font-display font-semibold text-slate-900">Agen dan pagar pemilik</p>
        <p class="mt-1">Agen toko bernegosiasi dan membuat pesanan hanya di dalam pagar yang dipasang pemilik toko, termasuk batas harga terendah dan batas diskon. Angka final selalu dihitung server, bukan model bahasa. Tawaran di bawah batas, refund, dan komplain selalu menunggu keputusan pemilik toko.</p>
    </div>
    <div>
        <p class="font-display font-semibold text-slate-900">Pesanan dan pembayaran</p>
        <p class="mt-1">Harga deal dari nego dan harga checkout langsung sama-sama mengikat sesudah pesanan dibuat. Pembayaran tersedia COD dan transfer sesuai pilihan saat checkout. Ongkir dihitung per toko dari kota tujuan.</p>
    </div>
    <div>
        <p class="font-display font-semibold text-slate-900">Akun</p>
        <p class="mt-1">Satu akun bisa menjadi pembeli sekaligus pemilik satu toko. Kamu bertanggung jawab atas kata sandi akunmu. Akun demo disediakan untuk penjurian dan datanya bisa diatur ulang sewaktu-waktu.</p>
    </div>
    <div>
        <p class="font-display font-semibold text-slate-900">Hak kekayaan intelektual</p>
        <p class="mt-1">Nama, logo, dan isi LapakPilot adalah karya tim Perkedel Enag untuk Liga GDGoC. Foto dan nama produk adalah milik toko masing-masing. Dilarang menyalin katalog toko lain untuk dijual ulang tanpa izin pemiliknya.</p>
    </div>
    <div>
        <p class="font-display font-semibold text-slate-900">Batasan demo</p>
        <p class="mt-1">LapakPilot saat ini adalah produk lomba dengan data demo. Transaksi di dalamnya adalah simulasi dan tidak memindahkan uang sungguhan.</p>
    </div>
</div>
@endsection
