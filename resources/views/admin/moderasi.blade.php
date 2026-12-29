@extends('layouts.admin')
@section('judul', 'Moderasi')
@section('isi')
<span class="eyebrow">Moderasi</span>
<h1>Antrean prioritas laporan</h1>
<p class="subjudul">Urutan prioritas memakai skor risiko dari aturan server: jenis target, target berulang, umur laporan, kata berbahaya, dan kata terlarang. Setiap tindakan wajib alasan dan centang konfirmasi, lalu tercatat di audit log.</p>
<div class="saring">
  <a href="/admin/moderasi?urut=prioritas" class="{{ $urut !== 'lama' ? 'aktif' : '' }}">Prioritas risiko</a>
  <a href="/admin/moderasi?urut=lama" class="{{ $urut === 'lama' ? 'aktif' : '' }}">Paling lama menunggu</a>
</div>
<form class="cari" method="get" action="/admin/moderasi" style="margin:12px 0;flex-wrap:wrap">
  <input type="hidden" name="urut" value="{{ $urut }}">
  <label>Jenis
    <select name="jenis" aria-label="Jenis laporan">
      <option value="semua" {{ ($jenis ?? 'semua') === 'semua' ? 'selected' : '' }}>Semua jenis</option>
      <option value="produk" {{ ($jenis ?? '') === 'produk' ? 'selected' : '' }}>Produk</option>
      <option value="toko" {{ ($jenis ?? '') === 'toko' ? 'selected' : '' }}>Toko</option>
      <option value="pengguna" {{ ($jenis ?? '') === 'pengguna' ? 'selected' : '' }}>Pengguna</option>
    </select>
  </label>
  <label>Petugas
    <select name="petugas" aria-label="Petugas laporan">
      <option value="semua" {{ ($petugas ?? 'semua') === 'semua' ? 'selected' : '' }}>Semua petugas</option>
      <option value="saya" {{ ($petugas ?? '') === 'saya' ? 'selected' : '' }}>Ditugaskan ke saya</option>
      <option value="belum" {{ ($petugas ?? '') === 'belum' ? 'selected' : '' }}>Belum ditugaskan</option>
    </select>
  </label>
  <input type="search" name="q" value="{{ $q ?? '' }}" placeholder="Cari alasan laporan" aria-label="Cari laporan">
  <button type="submit">Saring</button>
</form>
<section class="kartu">
  @forelse($antrean as $laporan)
    @include('admin._kartu-laporan', ['laporan' => $laporan])
  @empty
    <div style="text-align:center;padding:18px 10px 6px">
      <img src="/images/raka/raka-full.jpg" alt="Raka, AI admin LapakPilot" style="width:min(300px,80%);border-radius:22px" onerror="this.style.display='none'">
      <p class="kosong">Tidak ada laporan menunggu. Platform bersih, kata Raka.</p>
    </div>
  @endforelse
  @if(method_exists($antrean, 'links')){{ $antrean->links() }}@endif
</section>
@endsection
