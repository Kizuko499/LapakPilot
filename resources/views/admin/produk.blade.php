@extends('layouts.admin')
@section('judul', 'Produk')
@section('isi')
<div class="kepala-atas">
  <div>
    <span class="eyebrow">Produk</span>
    <h1>Semua produk</h1>
    <p class="subjudul">Sembunyikan produk bermasalah dari pembeli. Penjual tidak bisa mengaktifkannya lagi sebelum admin memulihkan.</p>
  </div>
  <form class="cari" method="get" action="/admin/produk">
    <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama produk" aria-label="Cari produk">
    <button type="submit">Cari</button>
  </form>
</div>
<div class="saring"><a href="/admin/produk?saring=semua" class="{{ ($saring ?? 'semua') === 'semua' ? 'aktif' : '' }}">Semua produk</a><a href="/admin/produk?saring=tayang" class="{{ ($saring ?? 'semua') === 'tayang' ? 'aktif' : '' }}">Tayang</a><a href="/admin/produk?saring=sembunyi" class="{{ ($saring ?? 'semua') === 'sembunyi' ? 'aktif' : '' }}">Disembunyikan admin</a><a href="/admin/produk?saring=nonaktif" class="{{ ($saring ?? 'semua') === 'nonaktif' ? 'aktif' : '' }}">Nonaktif</a><a href="/admin/produk?urut=nama" class="{{ ($urut ?? 'baru') === 'nama' ? 'aktif' : '' }}">Urut nama</a></div>
<section class="kartu">
  @forelse($daftar as $produk)
    <article class="laporan">
      @if($produk->image)<img class="produk-foto" src="{{ $produk->image }}" alt="Foto {{ $produk->name }}" loading="lazy" onerror="this.remove()">@endif
      <div class="laporan-atas">
        @if($produk->disembunyikan_admin_pada)
          <span class="badge kuat">Disembunyikan admin</span>
        @elseif($produk->archived_at)
          <span class="badge">Diarsipkan penjual</span>
        @elseif($produk->is_active)
          <span class="badge hijau">Tayang</span>
        @else
          <span class="badge">Nonaktif</span>
        @endif
        <span class="waktu">{{ $produk->created_at?->diffForHumans() }}</span>
      </div>
      <div class="isi">{{ $produk->name }}</div>
      <p class="ket">
        {{ $produk->store?->name }} · Rp{{ number_format($produk->price, 0, ',', '.') }} · stok {{ $produk->stock }}
        @if($produk->alasan_sembunyi_admin)
          <br>Alasan sembunyi: {{ $produk->alasan_sembunyi_admin }}
        @endif
      </p>
      <div class="produk-aksi">
      <details class="rincian">
        <summary>Detail produk</summary>
        <div class="rincian-isi"><dl class="rincian-grid">
          <div><dt>Nomor produk</dt><dd>#{{ $produk->id }}</dd></div>
          <div><dt>Toko</dt><dd>{{ $produk->store?->name ?: 'Toko tidak ditemukan' }}</dd></div>
          <div><dt>Kategori</dt><dd>{{ $produk->category ?: 'Belum diisi' }}</dd></div>
          <div><dt>Harga publik</dt><dd>Rp{{ number_format($produk->price, 0, ',', '.') }}</dd></div>
          <div><dt>Stok</dt><dd>{{ $produk->stock }}</dd></div>
          <div><dt>Terjual</dt><dd>{{ $produk->sold_count ?? 0 }}</dd></div>
          <div><dt>Bisa nego</dt><dd>{{ $produk->negotiable ? 'Ya, dalam batas pemilik' : 'Harga pas' }}</dd></div>
          <div><dt>Diperbarui</dt><dd>{{ $produk->updated_at?->format('d M Y H:i') }}</dd></div>
        </dl></div>
      </details>
      @if($produk->disembunyikan_admin_pada)
        @include('admin._form-aksi', ['label' => 'Pulihkan produk', 'url' => '/admin/produk/' . $produk->id . '/pulihkan', 'bahaya' => false])
      @else
        @include('admin._form-aksi', ['label' => 'Sembunyikan produk', 'url' => '/admin/produk/' . $produk->id . '/sembunyikan'])
      @endif
      </div>
    </article>
  @empty
    <p class="kosong">Tidak ada produk yang cocok.</p>
  @endforelse
  {{ $daftar->links() }}
</section>
@endsection
