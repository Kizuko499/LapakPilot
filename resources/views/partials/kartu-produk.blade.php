@php
    $tokoSendiri = auth()->user()?->pemilikToko($p->store_id) ?? false;
    $akunPenjual = auth()->user()?->akunPenjual() ?? false;
@endphp
<article class="lp-kartu-produk rise" data-kartu-produk="{{ $p->id }}">
    @if (! $akunPenjual)
    <label title="Ketuk untuk membandingkan {{ $p->name }} dengan produk lain" aria-label="Bandingkan {{ $p->name }}" class="label-bandingkan absolute z-20 cursor-pointer items-center rounded-full shadow-sm ring-1 ring-slate-200" style="display:none;top:.45rem;right:.45rem;height:1.5rem;gap:.3rem;padding:0 .55rem;background:rgba(255,255,255,.95);color:#1E40AF;font-size:11px;font-weight:600;line-height:1">
        <input type="checkbox" name="ids[]" value="{{ $p->id }}" form="form-bandingkan" class="cek-bandingkan accent-lp-primary" style="height:.85rem;width:.85rem;margin:0" aria-label="Pilih {{ $p->name }} untuk dibandingkan">
        <span class="teks-bandingkan">Bandingkan</span>
    </label>
    @endif
    <span class="absolute left-2 top-2 z-20">@include('partials.tombol-bagikan', ['p' => $p, 'class' => 'btn-press inline-flex h-8 w-8 items-center justify-center rounded-full bg-white/95 text-lp-deep shadow-sm ring-1 ring-slate-200 [&_span]:sr-only'])</span>
    <a href="/toko/produk/{{ $p->id }}" class="lp-kartu-produk-tautan">
        <span class="lp-kartu-produk-foto">
            @if ($p->image && \App\Support\MediaProduk::tampil($p->image))
                <img src="{{ $p->image }}" alt="{{ $p->name }}" loading="lazy">
            @else
                <span class="lp-kartu-produk-kosong" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10v10h16V10M3 6l1.5-3h15L21 6a3 3 0 0 1-6 0 3 3 0 0 1-6 0 3 3 0 0 1-6 0z"/></svg></span>
            @endif
            <span class="lp-kartu-produk-badge {{ $p->negotiable ? '' : 'pas' }}">{{ $p->negotiable ? 'Bisa Nego' : 'Harga Pas' }}</span>
            @if (($p->hemat_nego ?? 0) > 0)
                <span class="lp-kartu-produk-hemat tnum">Rata-rata hemat Rp{{ number_format($p->hemat_nego, 0, ',', '.') }}</span>
            @endif
        </span>
        <span class="lp-kartu-produk-isi">
            <span class="lp-kartu-produk-nama">{{ $p->name }}</span>
            <span class="lp-kartu-produk-harga tnum">Rp{{ number_format($p->price, 0, ',', '.') }}</span>
            <span class="lp-kartu-produk-sub tnum">
                @if ($p->stock > 0 && $p->stock <= 3)
                    Sisa {{ $p->stock }} stok
                @elseif ($p->stock > 0)
                    Stok {{ $p->stock }}
                @else
                    Stok habis
                @endif
            </span>
            <span class="lp-kartu-produk-jual tnum">
                @if (($p->rating_rata ?? null))
                    <span class="lp-bintang" aria-hidden="true">★</span> {{ number_format($p->rating_rata, 1, ',', '.') }} ({{ $p->jumlah_ulasan }}) ·
                @endif
                Terjual {{ number_format($p->sold_count, 0, ',', '.') }}
                @if (($tampilToko ?? false) && $p->store)
                    · {{ $p->store->city }}
                @endif
            </span>
            <span class="lp-kartu-produk-toko">
                @if (($tampilToko ?? false) && $p->store)
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10v10h16V10M3 6l1.5-3h15L21 6a3 3 0 0 1-6 0 3 3 0 0 1-6 0 3 3 0 0 1-6 0z"/></svg>
                    <span>{{ $p->store->name }}</span>
                @endif
            </span>
        </span>
    </a>
    <div class="lp-kartu-produk-aksi">
        @if ($tokoSendiri)
            <a href="/katalog/{{ $p->id }}/ubah" class="btn-press lp-tombol-nego flex-1" aria-label="Edit produk {{ $p->name }}">Edit produk</a>
            <a href="/toko/produk/{{ $p->id }}" class="btn-press lp-tombol-keranjang flex-1" aria-label="Lihat detail {{ $p->name }}">Lihat detail</a>
        @elseif ($akunPenjual)
            <span class="btn-press lp-tombol-nego flex-1" aria-label="Pratinjau penjual">Pratinjau</span>
            <a href="/toko/produk/{{ $p->id }}" class="btn-press lp-tombol-keranjang flex-1" aria-label="Lihat detail {{ $p->name }}">Lihat detail</a>
        @elseif ($p->stock > 0)
            @if ($p->negotiable)
                <form method="POST" action="/toko/chat">@csrf
                    <input type="hidden" name="buyer_name" value="{{ auth()->user()->name ?? 'Pembeli' }}">
                    <input type="hidden" name="product_id" value="{{ $p->id }}">
                    <button class="btn-press lp-tombol-nego" aria-label="Nego {{ $p->name }} dengan agen AI">@include('partials.ikon-menu', ['nama' => 'nego', 'class' => 'h-5 w-5 shrink-0'])<span class="lp-tombol-nego-teks">Nego</span></button>
                </form>
            @endif
            <form method="POST" action="/toko/keranjang/{{ $p->id }}" data-keranjang class="lp-form-keranjang">@csrf
                <button class="btn-press lp-tombol-keranjang {{ $p->negotiable ? '' : 'penuh' }}" aria-label="Tambah {{ $p->name }} ke keranjang">+ Keranjang</button>
            </form>
        @else
            <p class="lp-stok-habis">Stok habis</p>
        @endif
    </div>
</article>
