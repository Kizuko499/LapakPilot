@extends('layouts.shop')
@section('meta')
<meta property="og:type" content="product">
<meta property="og:title" content="{{ $product->name }} · {{ $store->name }} · LapakPilot">
<meta property="og:description" content="{{ $product->name }} Rp{{ number_format($product->price, 0, ',', '.') }}{{ $product->negotiable ? ', bisa nego ke agen AI toko.' : ', harga pas.' }} Dikirim dari {{ $store->city }}.">
<meta property="og:url" content="{{ url('/toko/produk/' . $product->id) }}">
@if ($product->image)<meta property="og:image" content="{{ url($product->image) }}">@endif
<meta name="twitter:card" content="summary_large_image">
@endsection
@section('content')
@include('partials.tombol-kembali', ['href' => '/', 'label' => 'Semua produk'])
<div class="md:mt-3 md:grid md:grid-cols-2 md:items-start md:gap-6 lg:grid-cols-12">
<div class="lg:col-span-4">
{{-- Galeri produk: carousel foto dan video --}}
@include('partials.carousel-produk', ['product' => $product])
</div>
<div class="lg:col-span-5">
{{-- Blok harga pola detail marketplace --}}
<p class="tnum font-display mt-4 text-2xl font-bold text-lp-ink">Rp{{ number_format($product->price, 0, ',', '.') }}</p>
@if ($akunPenjual ?? false)
<div class="mt-3 rounded-2xl border border-lp-sky bg-lp-sky/10 p-3" aria-label="Panel pemilik produk">
    <p class="text-xs font-bold uppercase tracking-wide text-lp-deep">{{ ($tokoSendiri ?? false) ? 'Produk toko kamu' : 'Pratinjau penjual' }}</p>
    <div class="mt-2 flex flex-wrap gap-2">
        @if ($tokoSendiri ?? false)
        <a href="/katalog/{{ $product->id }}/ubah" class="btn-press rounded-full bg-lp-primary px-4 py-2 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">Edit produk</a>
        <a href="/katalog?q={{ urlencode($product->name) }}" class="btn-press rounded-full border border-lp-primary bg-white px-4 py-2 text-sm font-semibold text-lp-deep">Lihat di katalog</a>
        <a href="/katalog/{{ $product->id }}/pratinjau" class="btn-press rounded-full border border-lp-primary bg-white px-4 py-2 text-sm font-semibold text-lp-deep">Pratinjau pembeli</a>
        @else
        <a href="/" class="btn-press rounded-full bg-lp-primary px-4 py-2 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">Kembali ke beranda</a>
        <a href="/toko/{{ $store->slug }}" class="btn-press rounded-full border border-lp-primary bg-white px-4 py-2 text-sm font-semibold text-lp-deep">Lihat toko</a>
        <a href="/konsol" class="btn-press rounded-full border border-lp-primary bg-white px-4 py-2 text-sm font-semibold text-lp-deep">Buka konsol</a>
        @endif
        @include('partials.tombol-bagikan', ['p' => $product])
    </div>
</div>
@else
<div class="mt-3 flex flex-wrap gap-2">
    @auth
    <form method="POST" action="/toko/produk/{{ $product->id }}/wishlist">@csrf
        <button class="btn-press flex items-center gap-1.5 rounded-full border {{ ($diWishlist ?? false) ? 'border-lp-primary bg-lp-sky/20 text-lp-deep' : 'border-slate-300 bg-white text-slate-600' }} px-3.5 py-2 text-sm font-semibold">
            <svg class="h-4 w-4" fill="{{ ($diWishlist ?? false) ? 'currentColor' : 'none' }}" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-7.5-4.6-9.8-9C.7 8.9 2.6 5 6.1 5c2 0 3.4 1.1 4.2 2.4h3.4C14.5 6.1 15.9 5 17.9 5c3.5 0 5.4 3.9 3.9 7-2.3 4.4-9.8 9-9.8 9z" transform="scale(0.92) translate(1 0)"/></svg>
            {{ ($diWishlist ?? false) ? 'Di wishlist' : 'Wishlist' }}</button></form>
    @if ($product->stock < 1)
    <form method="POST" action="/toko/produk/{{ $product->id }}/kabari">@csrf
        <button class="btn-press rounded-full border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-600">Kabari saya saat stok kembali</button></form>
    @else
    <a href="#pantau-harga-produk-{{ $product->id }}" class="btn-press rounded-full border {{ ($pantauHarga?->pantauHargaAktif() ?? false) ? 'border-lp-primary bg-lp-sky/20 text-lp-deep' : 'border-slate-300 bg-white text-slate-600' }} px-3.5 py-2 text-sm font-semibold">
        {{ ($pantauHarga?->pantauHargaAktif() ?? false) ? 'Pantauan aktif' : 'Pantau Harga' }}</a>
    @endif
    @else
    <a href="/toko/masuk" class="rounded-full border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-600">Masuk untuk wishlist dan kabari saya</a>
    @endauth
    @include('partials.tombol-bagikan', ['p' => $product])
    @auth
    <form method="POST" action="/toko/produk/{{ $product->id }}/chat-penjual">@csrf
        <button class="btn-press rounded-full border border-lp-primary bg-white px-3.5 py-2 text-sm font-semibold text-lp-deep">Chat Penjual</button></form>
    @else
    <a href="/toko/masuk" class="rounded-full border border-lp-primary bg-white px-3.5 py-2 text-sm font-semibold text-lp-deep">Masuk untuk chat penjual</a>
    @endauth
</div>
@endif
@if (! ($akunPenjual ?? false))
    @auth
        @include('partials.pantau-harga', ['product' => $product, 'pantauHarga' => $pantauHarga ?? null, 'konteks' => 'produk'])
    @endauth
@endif
@include('partials.lapor-moderasi', ['jenis' => 'produk', 'targetId' => $product->id])
<h1 class="mt-1 text-base leading-snug text-slate-800">{{ $product->name }}</h1>
<p class="tnum mt-1.5 text-xs text-slate-500">Terjual {{ $product->sold_count }} · {{ $product->stock > 0 ? 'Stok ' . $product->stock . ' pcs' : 'Stok habis' }} · Dikirim dari {{ $store->city }}</p>
<div class="mt-2 flex flex-wrap gap-1.5">
    @if ($product->negotiable)
        <span class="lp-chip-produk">Bisa Nego ke Agen</span>
    @else
        <span class="lp-chip-produk">Harga Pas</span>
    @endif
    <span class="lp-chip-produk">COD tersedia</span>
    @if (($store->shipping_mode ?? 'flat') === 'berat')
        <span class="rounded-md bg-lp-bg px-2 py-1 text-[11px] font-semibold text-lp-deep">Ongkir dari berat {{ number_format($product->weight_gram ?? 1000, 0, ',', '.') }} gram dan zona tujuan</span>
    @else
        <span class="rounded-md bg-lp-bg px-2 py-1 text-[11px] font-semibold text-lp-deep">Ongkir dalam kota Rp{{ number_format($store->shipping_local_fee, 0, ',', '.') }}</span>
    @endif
</div>
{{-- Kartu keunggulan nego, pembeda LapakPilot dari marketplace biasa --}}
@if ($akunPenjual ?? false)
<div class="mt-4 rounded-2xl border border-lp-sky bg-lp-sky/10 p-4">
    <p class="font-display text-sm font-semibold text-lp-sidebar">{{ ($tokoSendiri ?? false) ? 'Kamu sedang melihat produk toko sendiri.' : 'Kamu sedang pratinjau sebagai penjual.' }}</p>
    <p class="mt-1 text-[13px] leading-snug text-slate-600">Akun penjual tidak bisa nego, chat pembeli, wishlist, follow, keranjang, atau checkout. Masuk akun pembeli untuk belanja.</p>
</div>
@elseif ($product->negotiable)
<div id="nego" class="lp-kartu-agen mt-4">
    <p class="font-display text-sm font-semibold text-lp-sidebar">Harga ini bisa turun. Tawar ke agen toko.</p>
    <p class="mt-1 text-[13px] leading-snug text-slate-600">Agen membalas langsung dan menurunkan harga bertahap sampai batas terendah yang diizinkan pemilik. Di bawah batas itu agen berhenti dan meminta keputusan pemilik, jadi tidak ada harga yang dijanjikan sepihak.</p>
    <form method="POST" action="/toko/chat" class="mt-3 flex gap-2">
        @csrf
        <input type="hidden" name="product_id" value="{{ $product->id }}">
        <input type="hidden" name="buyer_name" value="{{ auth()->user()->name ?? session('buyer_name') ?? 'Pembeli' }}">
        <button class="btn-press shrink-0 rounded-xl bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-4 py-2.5 text-sm font-semibold text-white">Chat Nara</button>
    </form>
    @if ($product->stock > 0)
    <p class="mt-3 text-xs font-semibold text-slate-500">TAWAR CEPAT</p>
    <div class="mt-1.5 grid grid-cols-3 gap-2">
        @foreach ([10, 15, 20] as $persen)
            @php $tawaran = (int) round($product->price * (100 - $persen) / 100, -3); @endphp
            <form method="POST" action="/toko/chat">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <input type="hidden" name="buyer_name" value="{{ auth()->user()->name ?? session('buyer_name') ?? 'Pembeli' }}">
                <input type="hidden" name="pesan_awal" value="{{ number_format($tawaran, 0, ',', '.') }} bisa?">
                <button class="btn-press tnum w-full rounded-xl border border-lp-primary bg-white px-2 py-2 text-sm font-semibold text-lp-deep">Rp{{ number_format($tawaran, 0, ',', '.') }}</button>
            </form>
        @endforeach
    </div>
    <p class="mt-1.5 text-[11px] text-slate-400">Chat dan tawar langsung membuka halaman chat agen produk ini.</p>
    @endif
</div>
@else
<div id="nego" class="lp-kartu-agen mt-4">
    <p class="font-display text-sm font-semibold text-lp-sidebar">Harga pas, tetap bisa tanya agen.</p>
    <p class="mt-1 text-[13px] leading-snug text-slate-600">Produk ini tidak bisa ditawar, tetapi agen toko tetap menjawab pertanyaan stok, ongkir, dan COD saat itu juga.</p>
    <form method="POST" action="/toko/chat" class="mt-3 flex gap-2">
        @csrf
        <input type="hidden" name="product_id" value="{{ $product->id }}">
        <input type="hidden" name="buyer_name" value="{{ auth()->user()->name ?? session('buyer_name') ?? 'Pembeli' }}">
        <button class="btn-press shrink-0 rounded-xl bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-4 py-2.5 text-sm font-semibold text-white">Chat Nara</button>
    </form>
</div>
@endif
{{-- Tab Detail Produk, Panduan, Info Penting. Panduan dan info hanya tampil bila pemilik mengaktifkannya. --}}
<div class="mt-4 rounded-2xl border border-slate-200 bg-white p-4">
    <div class="flex gap-5 border-b border-slate-200 text-sm font-semibold" role="tablist">
        <button type="button" role="tab" aria-selected="true" data-tab="detail" class="border-b-2 border-lp-primary pb-2.5 text-lp-deep">Detail Produk</button>
        @if (filled($product->panduan))
            <button type="button" role="tab" aria-selected="false" data-tab="panduan" class="border-b-2 border-transparent pb-2.5 text-slate-500 hover:text-lp-deep">Panduan</button>
        @endif
        @if (filled($product->info_penting))
            <button type="button" role="tab" aria-selected="false" data-tab="info" class="border-b-2 border-transparent pb-2.5 text-slate-500 hover:text-lp-deep">Info Penting</button>
        @endif
    </div>
    <div data-panel="detail" class="pt-3">
        <dl class="space-y-1.5 text-sm">
            <div class="flex justify-between gap-4"><dt class="text-slate-400">Stok</dt><dd class="tnum font-medium">{{ $product->stock > 0 ? $product->stock . ' pcs' : 'Habis' }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-slate-400">Harga</dt><dd class="font-medium">{{ $product->negotiable ? 'Bisa ditawar ke agen' : 'Harga pas' }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-slate-400">Dikirim dari</dt><dd class="font-medium">{{ $store->city }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-slate-400">Jam agen</dt><dd class="tnum font-medium">{{ $store->jamKerjaLabel() }}</dd></div>
        </dl>
        @if ($product->description)
            <p class="mt-3 border-t border-slate-100 pt-3 text-sm whitespace-pre-line text-slate-600">{{ $product->description }}</p>
        @endif
    </div>
    @if (filled($product->panduan))
        <div data-panel="panduan" class="hidden pt-3 text-sm whitespace-pre-line text-slate-600">{{ $product->panduan }}</div>
    @endif
    @if (filled($product->info_penting))
        <div data-panel="info" class="hidden pt-3 text-sm whitespace-pre-line text-slate-600">{{ $product->info_penting }}</div>
    @endif
    <script>
    document.querySelectorAll('[data-tab]').forEach(function (tab) {
        tab.addEventListener('click', function () {
            document.querySelectorAll('[data-tab]').forEach(function (x) {
                x.classList.remove('border-lp-primary', 'text-lp-deep');
                x.classList.add('border-transparent', 'text-slate-500');
            });
            tab.classList.add('border-lp-primary', 'text-lp-deep');
            tab.classList.remove('border-transparent', 'text-slate-500');
            document.querySelectorAll('[data-tab]').forEach(function (x) {
                x.setAttribute('aria-selected', x === tab ? 'true' : 'false');
            });
            document.querySelectorAll('[data-panel]').forEach(function (panel) {
                var tampil = panel.dataset.panel === tab.dataset.tab;
                panel.classList.toggle('hidden', !tampil);
                if (tampil && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    panel.classList.remove('lp-tab-isi-masuk');
                    void panel.offsetWidth;
                    panel.classList.add('lp-tab-isi-masuk');
                }
            });
        });
    });
    </script>
</div>
</div>
{{-- Kotak beli desktop pola marketplace: atur jumlah, subtotal, keranjang, beli langsung --}}
<aside class="sticky top-24 hidden lg:col-span-3 lg:block">
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        @if ($akunPenjual ?? false)
        <p class="font-display text-sm font-semibold text-lp-ink">{{ ($tokoSendiri ?? false) ? 'Produk toko kamu' : 'Pratinjau penjual' }}</p>
        <p class="mt-1 text-[13px] leading-snug text-slate-600">{{ ($tokoSendiri ?? false) ? 'Kelola produk ini dari katalog penjual.' : 'Akun penjual hanya bisa melihat produk ini.' }}</p>
        @if ($tokoSendiri ?? false)
        <a href="/katalog/{{ $product->id }}/ubah" class="btn-press mt-3 block rounded-xl bg-lp-primary px-4 py-3 text-center text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">Edit produk</a>
        <a href="/katalog?q={{ urlencode($product->name) }}" class="btn-press mt-2 block rounded-xl border border-lp-primary px-4 py-3 text-center text-sm font-semibold text-lp-deep transition hover:bg-lp-sky/15">Lihat di katalog</a>
        <a href="/katalog/{{ $product->id }}/pratinjau" class="btn-press mt-2 block rounded-xl bg-lp-sky/20 px-4 py-3 text-center text-sm font-semibold text-lp-deep transition hover:bg-lp-sky/35">Pratinjau pembeli</a>
        @else
        <a href="/" class="btn-press mt-3 block rounded-xl bg-lp-primary px-4 py-3 text-center text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">Kembali ke beranda</a>
        <a href="/konsol" class="btn-press mt-2 block rounded-xl border border-lp-primary px-4 py-3 text-center text-sm font-semibold text-lp-deep transition hover:bg-lp-sky/15">Buka konsol</a>
        @endif
        @else
        <p class="font-display text-sm font-semibold text-lp-ink">Atur jumlah dan catatan</p>
        <div class="mt-3 flex items-center gap-2.5">
            @if ($product->image && \App\Support\MediaProduk::tampil($product->image))
                <img src="{{ $product->image }}" alt="" class="h-11 w-11 rounded-lg object-cover">
            @endif
            <p class="line-clamp-2 text-[13px] leading-snug text-slate-700">{{ $product->name }}</p>
        </div>
        <div class="mt-3.5 flex items-center gap-3">
            <span class="kotak-cari pemilih-jumlah flex items-center overflow-hidden rounded-xl border border-slate-300">
                <button type="button" data-qty="-1" class="px-3 py-1.5 text-lg leading-none text-lp-deep" aria-label="Kurangi jumlah">−</button>
                <input id="qty-beli" type="number" value="1" min="1" max="{{ max($product->stock, 1) }}" class="tnum w-10 border-x border-slate-200 py-1.5 text-center text-sm font-semibold text-lp-ink outline-none" aria-label="Jumlah">
                <button type="button" data-qty="1" class="px-3 py-1.5 text-lg leading-none text-lp-deep" aria-label="Tambah jumlah">+</button>
            </span>
            <span class="tnum text-[13px] text-slate-500">Stok: <b class="text-lp-ink">{{ $product->stock }}</b></span>
        </div>
        <div class="mt-3.5 flex items-baseline justify-between border-t border-dashed border-slate-200 pt-3">
            <span class="text-[13px] text-slate-500">Subtotal</span>
            <b id="subtotal-beli" class="tnum font-display text-lg text-lp-ink">Rp{{ number_format($product->price, 0, ',', '.') }}</b>
        </div>
        @if ($product->stock > 0)
            <form method="POST" action="/toko/keranjang/{{ $product->id }}" data-keranjang class="mt-3">@csrf
                <input type="hidden" name="qty" data-qty-isi value="1">
                <button class="btn-press w-full rounded-xl bg-lp-primary px-4 py-3 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">+ Keranjang</button>
            </form>
            <form method="POST" action="/toko/beli/{{ $product->id }}" class="mt-2">@csrf
                <input type="hidden" name="qty" data-qty-isi value="1">
                <button class="btn-press w-full rounded-xl border border-lp-primary px-4 py-3 text-sm font-semibold text-lp-deep transition hover:bg-lp-sky/15">Beli Langsung</button>
            </form>
            @if ($product->negotiable)
                <form method="POST" action="/toko/chat" class="mt-2">@csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <input type="hidden" name="buyer_name" value="{{ auth()->user()->name ?? session('buyer_name') ?? 'Pembeli' }}">
                    <button class="btn-press w-full rounded-xl bg-lp-sky/20 px-4 py-3 text-center text-sm font-semibold text-lp-deep transition hover:bg-lp-sky/35">Tawar ke Agen AI</button>
                </form>
            @endif
        @else
            <p class="mt-3 rounded-xl bg-slate-100 px-4 py-3 text-center text-sm font-semibold text-slate-500">Stok habis</p>
        @endif
        <div class="mt-3.5 flex items-center justify-center gap-4 border-t border-slate-100 pt-3 text-[13px] font-medium text-slate-600">
            <form method="POST" action="/toko/chat">@csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <input type="hidden" name="buyer_name" value="{{ auth()->user()->name ?? session('buyer_name') ?? 'Pembeli' }}">
                <button class="hover:text-lp-deep">Chat Nara</button>
            </form>
            <a href="/toko/{{ $store->slug }}" class="hover:text-lp-deep">Kunjungi toko</a>
        </div>
        @endif
    </div>
    <script>
    (function () {
        var input = document.getElementById('qty-beli');
        if (!input) return;
        var harga = {{ (int) $product->price }};
        function segar() {
            var qty = Math.max(1, Math.min(parseInt(input.value) || 1, {{ max($product->stock, 1) }}));
            input.value = qty;
            document.querySelectorAll('[data-qty-isi]').forEach(function (x) { x.value = qty; });
            document.getElementById('subtotal-beli').textContent = 'Rp' + (harga * qty).toLocaleString('id-ID');
        }
        document.querySelectorAll('[data-qty]').forEach(function (b) {
            b.addEventListener('click', function () { input.value = (parseInt(input.value) || 1) + parseInt(b.dataset.qty); segar(); });
        });
        input.addEventListener('change', segar);
    })();
    </script>
</aside>
</div>
{{-- Kartu toko pola marketplace --}}
<div class="lp-kartu-toko-detail mt-4 flex flex-wrap items-center gap-3">
    <a href="/toko/{{ $store->slug }}" class="flex min-w-0 flex-1 basis-56 items-center gap-3">
        @include('partials.avatar-toko', ['toko' => $store, 'class' => 'flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-lp-sky font-display text-lg font-bold text-lp-deep'])
        <span class="min-w-0 flex-1 leading-tight">
            <span class="font-display block truncate text-sm font-semibold text-lp-ink">{{ $store->name }}</span>
            <span class="mt-0.5 block text-xs text-slate-500">{{ $store->city }}@if ($store->category) · {{ $store->category }}@endif</span>
            <span class="mt-1 inline-flex items-center gap-1 text-[11px] font-medium text-lp-deep"><span class="h-1.5 w-1.5 rounded-full bg-lp-green"></span>Agen AI aktif, nego di dalam pagar pemilik</span>
        </span>
    </a>
    <span class="ml-auto flex basis-full shrink-0 items-center justify-end gap-2 sm:basis-auto">
        <a href="/toko/{{ $store->slug }}" class="btn-press whitespace-nowrap rounded-full border border-lp-primary px-3.5 py-1.5 text-xs font-semibold text-lp-deep">Kunjungi toko</a>
        @if (auth()->check())
            @if ($akunPenjual ?? false)
            <span class="inline-flex shrink-0 items-center whitespace-nowrap rounded-full border border-lp-green bg-lp-green/10 px-3.5 py-1.5 text-xs font-semibold text-lp-deep">{{ ($tokoSendiri ?? false) ? 'Toko kamu' : 'Pratinjau penjual' }}</span>
            @else
            <form method="POST" action="/toko/toko/{{ $store->id }}/ikuti" class="shrink-0">@csrf
                <button class="btn-press inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border {{ ($diikutiToko ?? false) ? 'border-lp-green bg-lp-green/10 text-lp-deep' : 'border-lp-primary bg-white text-lp-deep' }} px-3.5 py-1.5 text-xs font-semibold">
                    @if ($diikutiToko ?? false)
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>Mengikuti
                    @else
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>Ikuti toko
                    @endif
                </button>
            </form>
            @endif
        @endif
    </span>
</div>
@if (auth()->check())
<div class="mt-2.5 px-1">
    <p class="flex min-w-0 items-center gap-1.5 text-xs leading-snug text-slate-500" title="Kabar produk baru toko ini muncul di Notifikasi">
        <svg class="h-4 w-4 shrink-0 text-lp-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/></svg>
        <span>{{ ($tokoSendiri ?? false) ? 'Ini toko kamu' : (($akunPenjual ?? false) ? 'Pratinjau penjual, follow tidak tersedia' : 'Kabar produk baru toko ini di Notifikasi') }}</span>
    </p>
</div>
@endif
{{-- Bandingkan di detail produk --}}
@if (($bandingDetail ?? collect())->isNotEmpty())
<div class="mt-4 max-w-3xl rounded-2xl border border-slate-200 bg-white p-4 md:p-5">
    <p class="font-display text-base font-semibold text-lp-ink">Bandingkan produk mirip</p>
    <p class="mt-1 text-xs text-slate-500">Harga, rating, stok, dan nego berdampingan tanpa kembali ke katalog.</p>
    <div class="mt-3 overflow-x-auto">
    <table class="w-full min-w-[560px] text-left text-sm">
        <thead><tr class="border-b border-slate-100 text-xs text-slate-400"><th class="min-w-[220px] py-2 pr-8">Produk</th><th class="py-2 pr-6">Harga</th><th class="py-2 pr-6">Rating</th><th class="py-2 pr-6">Stok</th><th class="py-2 pr-6">Nego</th><th class="py-2"></th></tr></thead>
        <tbody>
        <tr class="border-b border-lp-sky/40 bg-lp-sky/10 font-semibold"><td class="py-2.5 pr-6">{{ $product->name }} <span class="text-[11px] text-lp-deep">(ini)</span></td><td class="tnum py-2.5 pr-6">Rp{{ number_format($product->price, 0, ',', '.') }}</td><td class="tnum py-2.5 pr-6">{{ $product->rating_rata ? number_format($product->rating_rata, 1, ',', '.') : 'Belum ada' }}</td><td class="tnum py-2.5 pr-6">{{ $product->stock }}</td><td class="py-2.5 pr-6">{{ $product->negotiable ? 'Bisa' : 'Harga pas' }}</td><td></td></tr>
        @foreach ($bandingDetail as $b)
        <tr class="border-b border-slate-50"><td class="py-2.5 pr-6"><a class="font-medium text-slate-800 hover:text-lp-deep" href="/toko/produk/{{ $b->id }}">{{ $b->name }}</a><span class="block text-[11px] text-slate-400">{{ $b->store->name }}</span></td><td class="tnum py-2.5 pr-6">Rp{{ number_format($b->price, 0, ',', '.') }}</td><td class="tnum py-2.5 pr-6">{{ $b->rating_rata ? number_format($b->rating_rata, 1, ',', '.') : 'Belum ada' }}</td><td class="tnum py-2.5 pr-6">{{ $b->stock }}</td><td class="py-2.5 pr-6">{{ $b->negotiable ? 'Bisa' : 'Harga pas' }}</td><td class="py-2.5">@if ($akunPenjual ?? false)<a href="/toko/produk/{{ $b->id }}" class="btn-press whitespace-nowrap rounded-full border border-lp-primary px-3 py-1.5 text-xs font-semibold text-lp-deep">Lihat detail</a>@else<a href="/toko/bandingkan?ids[]={{ $product->id }}&ids[]={{ $b->id }}" class="btn-press whitespace-nowrap rounded-full border border-lp-primary px-3 py-1.5 text-xs font-semibold text-lp-deep">Bandingkan</a>@endif</td></tr>
        @endforeach
        </tbody>
    </table>
    </div>
</div>
@endif
{{-- Ulasan pembeli ala marketplace: skor besar, kata pembeli, chip kata kunci --}}
<div class="mt-4 rounded-2xl border border-slate-200 bg-white p-4 md:p-5">
    <div class="flex items-baseline justify-between gap-3">
        <p class="font-display text-base font-semibold text-lp-ink">Ulasan pembeli ({{ $ulasan->count() }})</p>
        @if ($ulasan->isNotEmpty())
        <a href="/toko/produk/{{ $product->id }}/ulasan" class="btn-press shrink-0 text-sm font-semibold text-lp-deep">Lihat semua ›</a>
        @endif
    </div>
    @if ($ulasan->isEmpty())
        <p class="mt-2 text-sm text-slate-500">{{ ($akunPenjual ?? false) ? 'Belum ada ulasan pembeli untuk produk ini.' : 'Belum ada ulasan untuk produk ini. Jadilah pembeli pertama yang bercerita.' }}</p>
    @else
        <div class="mt-2 flex items-center gap-2.5">
            <span class="tnum font-display text-3xl font-bold text-lp-ink">{{ number_format($rataUlasan, 1, ',', '.') }}</span>
            <span class="tnum text-sm text-slate-400">/5</span>
            @include('partials.bintang-ulasan', ['nilai' => $rataUlasan, 'ukuran' => 'text-xl'])
        </div>
        @if ($ringkasanUlasan)
        <div class="mt-3 rounded-2xl bg-lp-bg p-4">
            <p class="flex items-center gap-1.5 text-sm font-bold text-lp-ink"><span class="text-lp-primary" aria-hidden="true">✦</span> Kata pembeli</p>
            <p class="mt-1.5 text-sm leading-relaxed text-slate-700">{{ $ringkasanUlasan }}</p>
            @if (! empty($chipUlasan))
            <div class="mt-3 flex flex-wrap gap-1.5">
                @foreach (array_slice($chipUlasan, 0, 6) as $chip)
                <a href="/toko/produk/{{ $product->id }}/ulasan?kata={{ urlencode($chip['label']) }}" class="btn-press tnum lp-chip-ulasan">{{ $chip['label'] }} ({{ $chip['jumlah'] }})</a>
                @endforeach
            </div>
            @endif
            <p class="mt-3 text-[11px] text-slate-400">ⓘ Ringkasan otomatis dari ulasan pembeli</p>
        </div>
        @endif
        <div class="mt-1 divide-y divide-slate-100">
            @foreach ($ulasan->take(5) as $u)
                @include('partials.kartu-ulasan', ['u' => $u])
            @endforeach
        </div>
        @if ($ulasan->count() > 5)
        <a href="/toko/produk/{{ $product->id }}/ulasan" class="btn-press mt-2 flex w-full items-center justify-center rounded-xl border border-lp-primary py-2.5 text-sm font-semibold text-lp-deep transition hover:bg-lp-sky/15">Tampilkan semua {{ $ulasan->count() }} ulasan</a>
        @endif
    @endif
</div>
{{-- Lainnya di toko ini: geser di mobile, grid di desktop --}}
@if (($lainnya ?? collect())->isNotEmpty())
<p class="font-display mt-5 text-base font-semibold text-lp-ink">Lainnya di toko ini</p>
<div class="mt-3 flex snap-x gap-3 overflow-x-auto pb-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden lg:grid lg:grid-cols-6 lg:overflow-visible">
    @foreach ($lainnya as $p)
        <a href="/toko/produk/{{ $p->id }}" class="w-36 shrink-0 overflow-hidden rounded-2xl border border-slate-200 bg-white transition hover:shadow-md lg:w-auto">
            @if ($p->image && \App\Support\MediaProduk::tampil($p->image))
                <img src="{{ $p->image }}" alt="{{ $p->name }}" class="aspect-square w-full object-cover" loading="lazy">
            @else
                <div class="flex aspect-square items-center justify-center bg-lp-bg text-3xl font-bold text-lp-deep">{{ substr($p->name, 0, 1) }}</div>
            @endif
            <div class="p-2.5">
                <p class="line-clamp-2 min-h-8 text-xs leading-snug text-slate-800">{{ $p->name }}</p>
                <p class="tnum font-display mt-0.5 text-sm font-bold text-lp-ink">Rp{{ number_format($p->price, 0, ',', '.') }}</p>
                <p class="tnum mt-0.5 text-[11px] text-slate-400">Terjual {{ $p->sold_count }}</p>
            </div>
        </a>
    @endforeach
</div>
@endif
{{-- Produk toko lain: grid vertikal scroll ke bawah di HP, grid desktop --}}
@if (($luarToko ?? collect())->isNotEmpty())
<p class="font-display mt-6 text-base font-semibold text-lp-ink">Produk dari toko lain</p>
<div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
    @foreach ($luarToko as $p)
        <a href="/toko/produk/{{ $p->id }}" class="overflow-hidden rounded-2xl border border-slate-200 bg-white transition hover:shadow-md">
            @if ($p->image && \App\Support\MediaProduk::tampil($p->image))
                <img src="{{ $p->image }}" alt="{{ $p->name }}" class="aspect-square w-full object-cover" loading="lazy">
            @else
                <div class="flex aspect-square items-center justify-center bg-lp-bg text-3xl font-bold text-lp-deep">{{ substr($p->name, 0, 1) }}</div>
            @endif
            <div class="p-2.5">
                <p class="line-clamp-2 min-h-8 text-xs leading-snug text-slate-800">{{ $p->name }}</p>
                <p class="tnum font-display mt-0.5 text-sm font-bold text-lp-ink">Rp{{ number_format($p->price, 0, ',', '.') }}</p>
                <p class="mt-0.5 truncate text-[11px] text-slate-400">{{ $p->store->name }} · {{ $p->store->city }}</p>
                <p class="tnum mt-0.5 text-[11px] text-slate-400">Terjual {{ $p->sold_count }}{{ $p->negotiable ? ' · Bisa nego' : '' }}</p>
            </div>
        </a>
    @endforeach
</div>
@endif
<div class="h-24 md:h-16" aria-hidden="true"></div>
{{-- Bilah aksi lengket pola detail marketplace, di atas navigasi bawah --}}
<div class="bar-aksi-bawah bar-aksi-fokus fixed left-1/2 z-10 flex lg:hidden w-full max-w-md md:max-w-3xl lg:max-w-6xl xl:max-w-[1400px] -translate-x-1/2 items-center gap-2 border-t border-slate-200 bg-white px-4 py-2.5">
    @if ($akunPenjual ?? false)
        @if ($tokoSendiri ?? false)
        <a href="/katalog/{{ $product->id }}/ubah" class="btn-press flex-1 rounded-xl bg-lp-primary px-1 py-3 text-center text-[13px] font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep sm:text-sm">Edit produk</a>
        <a href="/katalog/{{ $product->id }}/pratinjau" class="btn-press flex-1 rounded-xl border border-lp-primary px-1 py-3 text-center text-[13px] font-semibold text-lp-deep sm:text-sm">Pratinjau pembeli</a>
        @else
        <a href="/" class="btn-press flex-1 rounded-xl bg-lp-primary px-1 py-3 text-center text-[13px] font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep sm:text-sm">Beranda</a>
        <a href="/konsol" class="btn-press flex-1 rounded-xl border border-lp-primary px-1 py-3 text-center text-[13px] font-semibold text-lp-deep sm:text-sm">Buka konsol</a>
        @endif
    @else
    <form method="POST" action="/toko/chat" class="shrink-0">@csrf
        <input type="hidden" name="product_id" value="{{ $product->id }}">
        <input type="hidden" name="buyer_name" value="{{ auth()->user()->name ?? session('buyer_name') ?? 'Pembeli' }}">
        <button aria-label="Chat agen toko" class="btn-press flex h-11 w-11 items-center justify-center rounded-xl border border-slate-300 text-lp-deep">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 11.5a8.38 8.38 0 01-8.5 8.5 8.5 8.5 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 018.5-8.5 8.38 8.38 0 013.8.9l.7.3a8.38 8.38 0 013 2.4 8.4 8.4 0 011 5.5z"/></svg>
        </button>
    </form>
    @if ($product->negotiable)
        <form method="POST" action="/toko/chat" class="flex-1">@csrf
            <input type="hidden" name="product_id" value="{{ $product->id }}">
            <input type="hidden" name="buyer_name" value="{{ auth()->user()->name ?? session('buyer_name') ?? 'Pembeli' }}">
            <button class="btn-press w-full rounded-xl border border-lp-primary whitespace-nowrap px-1 py-3 text-center text-[13px] font-semibold text-lp-deep sm:text-sm">Tawar ke Agen</button>
        </form>
    @endif
    @if ($product->stock > 0)
        <button type="button" data-buka-panel-varian="beli" class="btn-press flex-1 rounded-xl border border-lp-primary whitespace-nowrap px-1 py-3 text-[13px] font-semibold text-lp-deep sm:text-sm">Beli</button>
        <button type="button" data-buka-panel-varian="keranjang" class="btn-press flex-1 rounded-xl bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep whitespace-nowrap px-1 py-3 text-[13px] font-semibold text-white sm:text-sm">+ Keranjang</button>
    @else
        <p class="flex-1 rounded-xl bg-slate-100 px-3 py-3 text-center text-sm font-semibold text-slate-500">Stok habis</p>
    @endif
    @endif
</div>

{{-- Panel bawah pilih varian dan jumlah pola marketplace, identitas LapakPilot.
     Produk tanpa data varian ditampilkan satu pilihan apa adanya. --}}
@if ($product->stock > 0 && ! ($akunPenjual ?? false))
<div id="panel-varian" class="fixed inset-0 z-40 hidden lg:hidden" role="dialog" aria-modal="true" aria-labelledby="judul-panel-varian">
    <div id="latar-panel-varian" class="absolute inset-0 bg-slate-950/50 opacity-0 transition-opacity duration-300"></div>
    <div id="lembar-panel-varian" class="absolute inset-x-0 bottom-0 mx-auto w-full max-w-md translate-y-full rounded-t-[28px] bg-white px-5 pt-2 pb-[calc(1.25rem+env(safe-area-inset-bottom))] shadow-2xl transition-transform duration-300 md:max-w-3xl">
        <div id="pegangan-panel-varian" class="cursor-grab touch-none py-2 active:cursor-grabbing" aria-hidden="true">
            <div class="mx-auto h-1.5 w-12 rounded-full bg-slate-300"></div>
        </div>
        <div class="flex items-start gap-3">
            @if ($product->image && \App\Support\MediaProduk::tampil($product->image))
                <img src="{{ $product->image }}" alt="{{ $product->name }}" class="h-20 w-20 shrink-0 rounded-2xl object-cover">
            @else
                <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-2xl bg-lp-bg text-2xl font-bold text-lp-deep">{{ substr($product->name, 0, 1) }}</div>
            @endif
            <div class="min-w-0 flex-1 pt-0.5">
                <p id="judul-panel-varian" class="font-display text-base font-bold text-lp-ink">Pilih varian dan jumlah</p>
                <p class="mt-0.5 line-clamp-2 text-sm text-slate-600">{{ $product->name }}</p>
                <p class="tnum font-display mt-1 text-lg font-bold text-lp-deep">Rp{{ number_format($product->price, 0, ',', '.') }}</p>
                <p class="tnum text-xs text-slate-500">Stok tersedia <b class="text-lp-ink">{{ $product->stock }}</b> pcs</p>
            </div>
            <button type="button" id="tutup-panel-varian" aria-label="Tutup panel" class="btn-press flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-600">
                <svg class="lp-ikon-x" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
        <div class="mt-4">
            <p class="text-sm font-semibold text-lp-ink">Varian</p>
            <span class="mt-2 inline-flex items-center gap-1.5 rounded-full border border-lp-primary bg-lp-sky/15 px-3.5 py-2 text-sm font-semibold text-lp-deep">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                Satu pilihan, produk ini tidak punya varian
            </span>
        </div>
        <form id="form-panel-varian" method="POST" action="/toko/keranjang/{{ $product->id }}" class="mt-5">@csrf
            <div class="flex items-center justify-between gap-3">
                <label for="qty-panel-varian" class="text-sm font-semibold text-lp-ink">Jumlah</label>
                <span class="flex items-center gap-3">
                    <button type="button" id="qty-kurang" aria-label="Kurangi jumlah" class="btn-press flex h-10 w-10 items-center justify-center rounded-full border border-slate-300 text-xl font-semibold text-lp-deep disabled:opacity-35" disabled>−</button>
                    <input id="qty-panel-varian" name="qty" type="number" inputmode="numeric" pattern="[0-9]*" step="1" min="1" max="{{ $product->stock }}" value="1" class="tnum w-14 rounded-xl border border-slate-200 py-2 text-center text-base font-bold text-lp-ink outline-none focus:border-lp-primary" aria-label="Jumlah pembelian">
                    <button type="button" id="qty-tambah" aria-label="Tambah jumlah" class="btn-press flex h-10 w-10 items-center justify-center rounded-full border border-lp-primary bg-lp-sky/15 text-xl font-semibold text-lp-deep disabled:opacity-35">+</button>
                </span>
            </div>
            <div class="mt-4 flex items-baseline justify-between border-t border-dashed border-slate-200 pt-3">
                <span class="text-sm text-slate-500">Total harga</span>
                <b id="total-panel-varian" class="tnum font-display text-xl text-lp-ink">Rp{{ number_format($product->price, 0, ',', '.') }}</b>
            </div>
            <button id="kirim-panel-varian" class="btn-press mt-4 w-full rounded-2xl bg-lp-primary px-4 py-3.5 text-sm font-bold text-white shadow-sm shadow-blue-600/25 transition hover:bg-lp-deep">Masukkan keranjang</button>
        </form>
    </div>
</div>
<script>
(function () {
    var panel = document.getElementById('panel-varian');
    if (!panel) return;
    var latar = document.getElementById('latar-panel-varian');
    var lembar = document.getElementById('lembar-panel-varian');
    var form = document.getElementById('form-panel-varian');
    var input = document.getElementById('qty-panel-varian');
    var kurang = document.getElementById('qty-kurang');
    var tambah = document.getElementById('qty-tambah');
    var kirim = document.getElementById('kirim-panel-varian');
    var harga = {{ (int) $product->price }};
    var stok = {{ (int) $product->stock }};
    var aksi = 'keranjang';
    var kurangiGerak = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    function qtyBersih() {
        var qty = Math.floor(Number(input.value));
        if (!isFinite(qty) || qty < 1) qty = 1;
        if (qty > stok) qty = stok;
        input.value = qty;
        kurang.disabled = qty <= 1;
        tambah.disabled = qty >= stok;
        document.getElementById('total-panel-varian').textContent = 'Rp' + (harga * qty).toLocaleString('id-ID');
        return qty;
    }
    function buka(pilihan) {
        aksi = pilihan;
        form.action = aksi === 'beli' ? '/toko/beli/{{ $product->id }}' : '/toko/keranjang/{{ $product->id }}';
        kirim.textContent = aksi === 'beli' ? 'Beli langsung' : 'Masukkan keranjang';
        qtyBersih();
        panel.classList.remove('hidden');
        document.body.classList.add('panel-varian-terbuka');
        document.body.style.overflow = 'hidden';
        requestAnimationFrame(function () {
            latar.style.opacity = '1';
            lembar.style.translate = '0 0';
        });
        kirim.focus({preventScroll: true});
    }
    function tutup() {
        latar.style.opacity = '0';
        lembar.style.translate = '';
        document.body.style.overflow = '';
        setTimeout(function () { panel.classList.add('hidden'); document.body.classList.remove('panel-varian-terbuka'); }, kurangiGerak ? 0 : 300);
    }
    document.querySelectorAll('[data-buka-panel-varian]').forEach(function (b) {
        b.addEventListener('click', function () { buka(b.dataset.bukaPanelVarian); });
    });
    document.getElementById('tutup-panel-varian').addEventListener('click', tutup);
    latar.addEventListener('click', tutup);
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !panel.classList.contains('hidden')) tutup();
    });
    kurang.addEventListener('click', function () { input.value = qtyBersih() - 1; qtyBersih(); });
    tambah.addEventListener('click', function () { input.value = qtyBersih() + 1; qtyBersih(); });
    input.addEventListener('input', function () { input.value = input.value.replace(/[^0-9]/g, ''); });
    input.addEventListener('change', qtyBersih);
    input.addEventListener('blur', qtyBersih);
    form.addEventListener('submit', function (e) {
        qtyBersih();
        if (aksi !== 'keranjang') return;
        e.preventDefault();
        kirim.disabled = true;
        fetch(form.action, {method: 'POST', headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'}, body: new FormData(form)})
            .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
            .then(function (data) {
                document.querySelectorAll('[data-badge-keranjang]').forEach(function (b) { b.textContent = data.total; });
                var toast = document.getElementById('toast-keranjang');
                if (toast) {
                    toast.textContent = data.pesan || 'Ditambahkan ke keranjang';
                    toast.classList.remove('hidden');
                    clearTimeout(window.__toastTimer);
                    window.__toastTimer = setTimeout(function () { toast.classList.add('hidden'); }, 2200);
                }
                tutup();
            })
            .catch(function () { form.submit(); })
            .finally(function () { kirim.disabled = false; });
    });
    var awalY = null, geserY = 0;
    var pegangan = document.getElementById('pegangan-panel-varian');
    pegangan.addEventListener('pointerdown', function (e) {
        awalY = e.clientY; geserY = 0;
        lembar.style.transition = 'none';
        pegangan.setPointerCapture(e.pointerId);
    });
    pegangan.addEventListener('pointermove', function (e) {
        if (awalY === null) return;
        geserY = Math.max(0, e.clientY - awalY);
        lembar.style.translate = '0 ' + geserY + 'px';
        latar.style.opacity = String(Math.max(0, 1 - geserY / 260));
    });
    function lepasGeser() {
        if (awalY === null) return;
        awalY = null;
        lembar.style.transition = '';
        if (geserY > 90) tutup();
        else { lembar.style.translate = '0 0'; latar.style.opacity = '1'; }
    }
    pegangan.addEventListener('pointerup', lepasGeser);
    pegangan.addEventListener('pointercancel', lepasGeser);
})();
</script>
@endif
@endsection
