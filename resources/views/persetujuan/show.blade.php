@extends('layouts.console')
@section('content')
<div class="rise rounded-2xl bg-white p-5 shadow-sm sm:p-6">
    <a href="/persetujuan" class="text-sm font-semibold text-lp-deep">Kembali ke antrean</a>
    <p class="mt-2 font-display text-lg font-bold text-lp-deep">Detail persetujuan #{{ $a->id }}</p>
    <p class="mt-1 text-sm text-slate-500">Semua angka dihitung server dari data toko sendiri. Harga lantai hanya tampil di sini untuk penjual.</p>
</div>
<div class="mt-4">
    @include('persetujuan._kartu', ['a' => $a, 'pola' => $pola, 'alasanCepat' => $alasanCepat, 'fokusMode' => false])
</div>
@endsection
