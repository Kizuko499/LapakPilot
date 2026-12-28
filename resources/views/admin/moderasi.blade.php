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
<section class="kartu">
  @forelse($antrean as $laporan)
    @include('admin._kartu-laporan', ['laporan' => $laporan])
  @empty
    <div style="text-align:center;padding:18px 10px 6px">
      <img src="/images/raka/raka-full.jpg" alt="Raka, AI admin LapakPilot" style="width:min(300px,80%);border-radius:22px" onerror="this.style.display='none'">
      <p class="kosong">Tidak ada laporan menunggu. Platform bersih, kata Raka.</p>
    </div>
  @endforelse
</section>
@endsection
