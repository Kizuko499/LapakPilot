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
<section class="kartu">
  @forelse($daftar as $produk)
    <article class="laporan">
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
      @if($produk->disembunyikan_admin_pada)
        @include('admin._form-aksi', ['label' => 'Pulihkan produk', 'url' => '/admin/produk/' . $produk->id . '/pulihkan', 'bahaya' => false])
      @else
        @include('admin._form-aksi', ['label' => 'Sembunyikan produk', 'url' => '/admin/produk/' . $produk->id . '/sembunyikan'])
      @endif
    </article>
  @empty
    <p class="kosong">Tidak ada produk yang cocok.</p>
  @endforelse
  {{ $daftar->links() }}
</section>
@endsection
