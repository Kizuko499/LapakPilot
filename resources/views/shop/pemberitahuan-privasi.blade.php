@extends('layouts.shop')
@section('content')
<a href="/toko/pengaturan" class="text-sm font-medium text-lp-primary">← Pengaturan</a>
<p class="font-display mt-2 text-xl font-semibold text-slate-900">Pemberitahuan Privasi</p>
<div class="teks-baca mt-3 space-y-4 text-sm leading-relaxed text-slate-600">
    <p>Pemberitahuan ini menjelaskan data apa yang dipakai LapakPilot dan untuk apa.</p>
    <div>
        <p class="font-display font-semibold text-slate-900">Data yang kami simpan</p>
        <p class="mt-1">Nama, email, nomor WhatsApp, kota, dan alamat pengiriman dari profilmu. Riwayat pesanan, chat nego dengan agen toko, dan preferensi Pengaturanmu. Sebagai tamu, yang tersimpan hanya nama di sesi perangkatmu.</p>
    </div>
    <div>
        <p class="font-display font-semibold text-slate-900">Untuk apa data dipakai</p>
        <p class="mt-1">Mengisi checkout otomatis, mendeteksi ongkir dalam atau luar kota, menampilkan pesanan dan notifikasimu, dan menyusun rekomendasi bila kamu mengizinkannya di Privasi akun.</p>
    </div>
    <div>
        <p class="font-display font-semibold text-slate-900">Yang tidak kami bagikan</p>
        <p class="mt-1">Batas harga terendah, harga modal, dan margin toko tidak pernah dibuka ke pembeli maupun API publik. Isi chat hanya terlihat kamu dan toko terkait. Data pribadi tidak dijual ke pihak ketiga.</p>
    </div>
    <div>
        <p class="font-display font-semibold text-slate-900">Kendali di tanganmu</p>
        <p class="mt-1">Kamu bisa mengubah profil dan alamat kapan saja, mematikan rekomendasi berdasarkan kota dan personalisasi di Privasi akun, serta mengatur notifikasi di Pengaturan. Menghapus akun demo dilakukan lewat pengaturan ulang data demo oleh pemilik toko demo.</p>
    </div>
</div>
@endsection
