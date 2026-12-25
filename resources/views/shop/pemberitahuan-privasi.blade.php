@extends('layouts.shop')
@section('content')
@include('partials.tombol-kembali', ['href' => '/toko/pengaturan', 'label' => 'Pengaturan'])
<p class="font-display mt-2 text-xl font-semibold text-lp-ink">Pemberitahuan Privasi</p>
<div class="teks-baca mt-3 space-y-4 text-sm leading-relaxed text-slate-600">
    <p>Pemberitahuan ini menjelaskan data apa yang dipakai LapakPilot dan untuk apa.</p>
    <div>
        <p class="font-display font-semibold text-lp-ink">Data yang kami simpan</p>
        <p class="mt-1">Nama, email, nomor WhatsApp, kota, dan alamat pengiriman dari profilmu. Riwayat pesanan, chat nego dengan agen toko, dan preferensi Pengaturanmu. Sebagai tamu, yang tersimpan hanya nama di sesi perangkatmu.</p>
    </div>
    <div>
        <p class="font-display font-semibold text-lp-ink">Untuk apa data dipakai</p>
        <p class="mt-1">Mengisi checkout otomatis, mendeteksi ongkir dalam atau luar kota, menampilkan pesanan dan notifikasimu, dan menyusun rekomendasi bila kamu mengizinkannya di Privasi akun.</p>
    </div>
    <div>
        <p class="font-display font-semibold text-lp-ink">Yang tidak kami bagikan</p>
        <p class="mt-1">Batas harga terendah, harga modal, dan margin toko tidak pernah dibuka ke pembeli maupun API publik. Isi chat hanya terlihat kamu dan toko terkait. Data pribadi tidak dijual ke pihak ketiga.</p>
    </div>
    <div>
        <p class="font-display font-semibold text-lp-ink">Google Drive</p>
        <p class="mt-1">Bila pemilik toko menghubungkan Google Drive, LapakPilot hanya meminta scope drive.file. Scope ini membatasi akses ke berkas yang dibuat LapakPilot atau yang dibuka pengguna lewat LapakPilot, bukan seluruh isi Drive. Data Drive dipakai hanya untuk fitur yang diaktifkan pemilik toko, misalnya ekspor rekap atau invoice dan membaca berkas katalog yang dipilih. Token OAuth disimpan terenkripsi di server, tidak ditampilkan, tidak dijual, dan tidak dipakai untuk iklan. Pemilik toko dapat mencabut sambungan di Pusat Sambungan atau mencabut akses LapakPilot dari pengaturan akun Google. Sesudah dicabut, token di LapakPilot dihapus dan akses berhenti. Bila pemilik menempel link folder bersama ke Nara, folder itu disimpan per toko. Link siapa pun bisa edit berisiko karena pemegang link dapat mengubah isi folder, dan file lama orang lain tidak otomatis terlihat oleh drive.file.</p>
    </div>
    <div>
        <p class="font-display font-semibold text-lp-ink">Kendali di tanganmu</p>
        <p class="mt-1">Kamu bisa mengubah profil dan alamat kapan saja, mematikan rekomendasi berdasarkan kota dan personalisasi di Privasi akun, serta mengatur notifikasi di Pengaturan. Menghapus akun demo dilakukan lewat pengaturan ulang data demo oleh pemilik toko demo.</p>
    </div>
</div>
@endsection
