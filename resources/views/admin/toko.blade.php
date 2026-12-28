@extends('layouts.admin')
@section('judul', 'Toko')
@section('isi')
<div class="kepala-atas">
  <div>
    <span class="eyebrow">Toko</span>
    <h1>Semua toko</h1>
    <p class="subjudul">Verifikasi, bekukan, atau cairkan toko. Harga dan stok tetap milik penjual.</p>
  </div>
  <form class="cari" method="get" action="/admin/toko">
    <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama atau kota toko" aria-label="Cari toko">
    <button type="submit">Cari</button>
  </form>
</div>
<section class="kartu">
  @forelse($daftar as $toko)
    <article class="laporan">
      <div class="laporan-atas">
        @if($toko->terverifikasi_pada)
          <span class="badge hijau">Terverifikasi</span>
        @endif
        @if($toko->dibekukan_pada)
          <span class="badge kuat">Dibekukan</span>
        @elseif($toko->is_active)
          <span class="badge">Aktif</span>
        @else
          <span class="badge">Nonaktif</span>
        @endif
        <span class="waktu">{{ $toko->created_at?->diffForHumans() }}</span>
      </div>
      <div class="isi">{{ $toko->name }}</div>
      <p class="ket">
        {{ $toko->city }} · {{ $toko->category }} · {{ $toko->produk_tayang }} produk tayang
        @if($toko->alasan_beku)
          <br>Alasan beku: {{ $toko->alasan_beku }}
        @endif
        @if($toko->catatan_verifikasi)
          <br>Catatan verifikasi: {{ $toko->catatan_verifikasi }}
        @endif
      </p>
      @if($toko->terverifikasi_pada)
        @include('admin._form-aksi', ['label' => 'Cabut verifikasi', 'url' => '/admin/toko/' . $toko->id . '/cabut-verifikasi'])
      @else
        @include('admin._form-aksi', ['label' => 'Verifikasi toko', 'url' => '/admin/toko/' . $toko->id . '/verifikasi', 'bahaya' => false])
      @endif
      @if($toko->dibekukan_pada)
        @include('admin._form-aksi', ['label' => 'Cairkan toko', 'url' => '/admin/toko/' . $toko->id . '/cairkan', 'bahaya' => false])
      @else
        @include('admin._form-aksi', ['label' => 'Bekukan toko', 'url' => '/admin/toko/' . $toko->id . '/bekukan'])
      @endif
    </article>
  @empty
    <p class="kosong">Tidak ada toko yang cocok.</p>
  @endforelse
  {{ $daftar->links() }}
</section>
@endsection
