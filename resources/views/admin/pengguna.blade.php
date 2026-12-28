@extends('layouts.admin')
@section('judul', 'Pengguna')
@section('isi')
<div class="kepala-atas">
  <div>
    <span class="eyebrow">Pengguna</span>
    <h1>Semua pengguna</h1>
    <p class="subjudul">Batasi akun yang terbukti melanggar. Akun admin platform dikelola di menu Kelola Admin.</p>
  </div>
  <form class="cari" method="get" action="/admin/pengguna">
    <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama atau email" aria-label="Cari pengguna">
    <button type="submit">Cari</button>
  </form>
</div>
<section class="kartu">
  @forelse($daftar as $pengguna)
    <article class="laporan">
      <div class="laporan-atas">
        <span class="badge">{{ $pengguna->role }}</span>
        @if($pengguna->dibatasi_pada)
          <span class="badge kuat">Dibatasi</span>
        @endif
        <span class="waktu">{{ $pengguna->created_at?->diffForHumans() }}</span>
      </div>
      <div class="isi">{{ $pengguna->name }}</div>
      <p class="ket">
        {{ $pengguna->email }}
        @if($pengguna->store)
          · {{ $pengguna->store->name }}
        @endif
        @if($pengguna->alasan_dibatasi)
          <br>Alasan dibatasi: {{ $pengguna->alasan_dibatasi }}
        @endif
      </p>
      @if(! $pengguna->adminPlatform())
        @if($pengguna->dibatasi_pada)
          @include('admin._form-aksi', ['label' => 'Buka batasan akun', 'url' => '/admin/pengguna/' . $pengguna->id . '/buka', 'bahaya' => false])
        @else
          @include('admin._form-aksi', ['label' => 'Batasi akun', 'url' => '/admin/pengguna/' . $pengguna->id . '/batasi'])
        @endif
      @endif
    </article>
  @empty
    <p class="kosong">Tidak ada pengguna yang cocok.</p>
  @endforelse
  {{ $daftar->links() }}
</section>
@endsection
