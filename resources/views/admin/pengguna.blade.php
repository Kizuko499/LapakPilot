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
<div class="saring"><a href="/admin/pengguna?saring=semua" class="{{ ($saring ?? 'semua') === 'semua' ? 'aktif' : '' }}">Semua pengguna</a><a href="/admin/pengguna?saring=buyer" class="{{ ($saring ?? 'semua') === 'buyer' ? 'aktif' : '' }}">Pembeli</a><a href="/admin/pengguna?saring=seller" class="{{ ($saring ?? 'semua') === 'seller' ? 'aktif' : '' }}">Penjual</a><a href="/admin/pengguna?saring=staff" class="{{ ($saring ?? 'semua') === 'staff' ? 'aktif' : '' }}">Staf</a><a href="/admin/pengguna?saring=admin_platform" class="{{ ($saring ?? 'semua') === 'admin_platform' ? 'aktif' : '' }}">Admin platform</a><a href="/admin/pengguna?saring=dibatasi" class="{{ ($saring ?? 'semua') === 'dibatasi' ? 'aktif' : '' }}">Dibatasi</a><a href="/admin/pengguna?urut=nama" class="{{ ($urut ?? 'baru') === 'nama' ? 'aktif' : '' }}">Urut nama</a></div>
<section class="kartu">
  @forelse($daftar as $pengguna)
    <article class="laporan">
      <div class="laporan-atas">
        <span class="badge">{{ $pengguna->adminPlatform() ? $pengguna->tingkatAdminLabel() : ($pengguna->role === 'seller' ? 'Penjual' : ($pengguna->role === 'staff' ? 'Staf toko' : 'Pembeli')) }}</span>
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
      <details class="rincian">
        <summary>Detail pengguna</summary>
        <div class="rincian-isi"><dl class="rincian-grid">
          <div><dt>Nomor pengguna</dt><dd>#{{ $pengguna->id }}</dd></div>
          <div><dt>Email</dt><dd>{{ $pengguna->email }}</dd></div>
          <div><dt>Kota</dt><dd>{{ $pengguna->city ?: 'Belum diisi' }}</dd></div>
          <div><dt>Toko terkait</dt><dd>{{ $pengguna->store?->name ?: 'Tidak ada' }}</dd></div>
          <div><dt>Bergabung</dt><dd>{{ $pengguna->created_at?->format('d M Y') }}</dd></div>
          <div><dt>Keadaan akun</dt><dd>{{ $pengguna->dibatasi_pada ? 'Dibatasi sejak ' . $pengguna->dibatasi_pada->format('d M Y') : 'Aktif' }}</dd></div>
        </dl></div>
      </details>
      @if($pengguna->adminPlatform())
        @if($pengguna->pengelolaUtama())
          <p class="kunci-akses">Pengelola Utama. Akses penuh semua tab dan tindakan admin platform.</p>
        @endif
        @if(auth()->user()?->pengelolaUtama())
          <div class="aksi-baris"><a class="tombol primer" href="/admin/kelola-admin">Atur akses di Kelola Admin</a></div>
        @elseif(! $pengguna->pengelolaUtama())
          <p class="kunci-akses">Akun admin platform. Aksesnya hanya diatur Pengelola Utama di Kelola Admin.</p>
        @endif
      @endif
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
