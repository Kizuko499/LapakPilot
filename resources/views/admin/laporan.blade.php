@extends('layouts.admin')
@section('judul', 'Laporan')
@section('isi')
<span class="eyebrow">Laporan</span>
<h1>Semua laporan</h1>
<p class="subjudul">Riwayat laporan pembeli dan hasil tinjauannya.</p>
<div class="saring">
  <a href="/admin/laporan" class="{{ $status === 'semua' ? 'aktif' : '' }}">Semua</a>
  <a href="/admin/laporan?status=menunggu" class="{{ $status === 'menunggu' ? 'aktif' : '' }}">Menunggu</a>
  <a href="/admin/laporan?status=selesai" class="{{ $status === 'selesai' ? 'aktif' : '' }}">Selesai</a>
  <a href="/admin/laporan?status=diabaikan" class="{{ $status === 'diabaikan' ? 'aktif' : '' }}">Diabaikan</a>
</div>
<section class="kartu">
  @forelse($daftar as $laporan)
    @include('admin._kartu-laporan', ['laporan' => $laporan])
  @empty
    <p class="kosong">Belum ada laporan pada saringan ini.</p>
  @endforelse
  @if(method_exists($daftar, 'links'))
    {{ $daftar->links() }}
  @endif
</section>
@endsection
