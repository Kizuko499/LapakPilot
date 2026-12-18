@extends('layouts.shop')
@section('content')
<a href="/" class="btn-press inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white py-1.5 pr-3.5 pl-2.5 text-[13px] font-semibold text-lp-deep shadow-sm transition hover:bg-lp-sky/15">
    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>
    Semua produk
</a>
<div class="md:mt-3 md:grid md:grid-cols-2 md:items-start md:gap-6 lg:grid-cols-12">
<div class="lg:col-span-4">
{{-- Galeri produk --}}
@if ($product->image && file_exists(public_path(ltrim($product->image, '/'))))
    <img src="{{ $product->image }}" alt="{{ $product->name }}" class="mt-3 aspect-square w-full rounded-2xl object-cover">
@else
    <div class="mt-3 flex aspect-square items-center justify-center rounded-2xl bg-lp-bg text-6xl font-bold text-lp-deep">{{ substr($product->name, 0, 1) }}</div>
@endif
</div>
<div class="lg:col-span-5">
{{-- Blok harga pola detail marketplace --}}
<p class="tnum font-display mt-4 text-2xl font-bold text-lp-ink">Rp{{ number_format($product->price, 0, ',', '.') }}</p>
<div class="mt-3 flex flex-wrap gap-2">
    @auth
    <form method="POST" action="/toko/produk/{{ $product->id }}/wishlist">@csrf
        <button class="btn-press flex items-center gap-1.5 rounded-full border {{ ($diWishlist ?? false) ? 'border-lp-primary bg-lp-sky/20 text-lp-deep' : 'border-slate-300 bg-white text-slate-600' }} px-3.5 py-2 text-sm font-semibold">
            <svg class="h-4 w-4" fill="{{ ($diWishlist ?? false) ? 'currentColor' : 'none' }}" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-7.5-4.6-9.8-9C.7 8.9 2.6 5 6.1 5c2 0 3.4 1.1 4.2 2.4h3.4C14.5 6.1 15.9 5 17.9 5c3.5 0 5.4 3.9 3.9 7-2.3 4.4-9.8 9-9.8 9z" transform="scale(0.92) translate(1 0)"/></svg>
            {{ ($diWishlist ?? false) ? 'Di wishlist' : 'Wishlist' }}</button></form>
    <form method="POST" action="/toko/produk/{{ $product->id }}/kabari">@csrf
        <button class="btn-press rounded-full border {{ ($peringatanAktif ?? false) ? 'border-lp-primary bg-lp-sky/20 text-lp-deep' : 'border-slate-300 bg-white text-slate-600' }} px-3.5 py-2 text-sm font-semibold">
            {{ ($peringatanAktif ?? false) ? 'Peringatan aktif' : ($product->stock < 1 ? 'Kabari saya saat stok kembali' : 'Kabari saya saat harga turun') }}</button></form>
    @else
    <a href="/toko/masuk" class="rounded-full border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-600">Masuk untuk wishlist dan kabari saya</a>
    @endauth
</div>
<h1 class="mt-1 text-base leading-snug text-slate-800">{{ $product->name }}</h1>
<p class="tnum mt-1.5 text-xs text-slate-500">Terjual {{ $product->sold_count }} · {{ $product->stock > 0 ? 'Stok ' . $product->stock . ' pcs' : 'Stok habis' }} · Dikirim dari {{ $store->city }}</p>
<div class="mt-2 flex flex-wrap gap-1.5">
    @if ($product->negotiable)
        <span class="rounded-md bg-lp-sky/20 px-2 py-1 text-[11px] font-semibold text-lp-deep">Bisa Nego ke Agen</span>
    @else
        <span class="rounded-md bg-slate-100 px-2 py-1 text-[11px] font-semibold text-slate-500">Harga Pas</span>
    @endif
    <span class="rounded-md bg-lp-bg px-2 py-1 text-[11px] font-semibold text-lp-deep">COD tersedia</span>
    <span class="rounded-md bg-lp-bg px-2 py-1 text-[11px] font-semibold text-lp-deep">Ongkir dalam kota Rp{{ number_format($store->shipping_local_fee, 0, ',', '.') }}</span>
</div>
{{-- Kartu keunggulan nego, pembeda LapakPilot dari marketplace biasa --}}
@if ($product->negotiable)
<div id="nego" class="mt-4 rounded-2xl border border-lp-sky bg-lp-sky/10 p-4">
    <p class="font-display text-sm font-semibold text-lp-sidebar">Harga ini bisa turun. Tawar ke agen toko.</p>
    <p class="mt-1 text-[13px] leading-snug text-slate-600">Agen membalas langsung dan menurunkan harga bertahap sampai batas terendah yang diizinkan pemilik. Di bawah batas itu agen berhenti dan meminta keputusan pemilik, jadi tidak ada harga yang dijanjikan sepihak.</p>
    <form method="POST" action="/toko/chat" class="mt-3 flex gap-2">
        @csrf
        <input type="hidden" name="product_id" value="{{ $product->id }}">
        <input type="hidden" name="buyer_name" value="{{ auth()->user()->name ?? session('buyer_name') ?? 'Pembeli' }}">
        <button class="btn-press shrink-0 rounded-xl bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-4 py-2.5 text-sm font-semibold text-white">Chat Agen</button>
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
<div id="nego" class="mt-4 rounded-2xl border border-slate-200 bg-white p-4">
    <p class="font-display text-sm font-semibold text-lp-sidebar">Harga pas, tetap bisa tanya agen.</p>
    <p class="mt-1 text-[13px] leading-snug text-slate-600">Produk ini tidak bisa ditawar, tetapi agen toko tetap menjawab pertanyaan stok, ongkir, dan COD saat itu juga.</p>
    <form method="POST" action="/toko/chat" class="mt-3 flex gap-2">
        @csrf
        <input type="hidden" name="product_id" value="{{ $product->id }}">
        <input type="hidden" name="buyer_name" value="{{ auth()->user()->name ?? session('buyer_name') ?? 'Pembeli' }}">
        <button class="btn-press shrink-0 rounded-xl bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-4 py-2.5 text-sm font-semibold text-white">Chat Agen</button>
    </form>
</div>
@endif
{{-- Tab Detail Produk, Panduan, Info Penting. Panduan dan info hanya tampil bila pemilik mengaktifkannya. --}}
<div class="mt-4 rounded-2xl border border-slate-200 bg-white p-4">
    <div class="flex gap-5 border-b border-slate-200 text-sm font-semibold" role="tablist">
        <button type="button" data-tab="detail" class="border-b-2 border-lp-primary pb-2.5 text-lp-deep">Detail Produk</button>
        @if (filled($product->panduan))
            <button type="button" data-tab="panduan" class="border-b-2 border-transparent pb-2.5 text-slate-500 hover:text-lp-deep">Panduan</button>
        @endif
        @if (filled($product->info_penting))
            <button type="button" data-tab="info" class="border-b-2 border-transparent pb-2.5 text-slate-500 hover:text-lp-deep">Info Penting</button>
        @endif
    </div>
    <div data-panel="detail" class="pt-3">
        <dl class="space-y-1.5 text-sm">
            <div class="flex justify-between gap-4"><dt class="text-slate-400">Stok</dt><dd class="tnum font-medium">{{ $product->stock > 0 ? $product->stock . ' pcs' : 'Habis' }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-slate-400">Harga</dt><dd class="font-medium">{{ $product->negotiable ? 'Bisa ditawar ke agen' : 'Harga pas' }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-slate-400">Dikirim dari</dt><dd class="font-medium">{{ $store->city }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-slate-400">Jam agen</dt><dd class="tnum font-medium">{{ substr($store->agent_open_time, 0, 5) }} sampai {{ substr($store->agent_close_time, 0, 5) }}</dd></div>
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
            document.querySelectorAll('[data-panel]').forEach(function (panel) {
                panel.classList.toggle('hidden', panel.dataset.panel !== tab.dataset.tab);
            });
        });
    });
    </script>
</div>
</div>
{{-- Kotak beli desktop pola marketplace: atur jumlah, subtotal, keranjang, beli langsung --}}
<aside class="sticky top-24 hidden lg:col-span-3 lg:block">
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <p class="font-display text-sm font-semibold text-lp-ink">Atur jumlah dan catatan</p>
        <div class="mt-3 flex items-center gap-2.5">
            @if ($product->image && file_exists(public_path(ltrim($product->image, '/'))))
                <img src="{{ $product->image }}" alt="" class="h-11 w-11 rounded-lg object-cover">
            @endif
            <p class="line-clamp-2 text-[13px] leading-snug text-slate-700">{{ $product->name }}</p>
        </div>
        <div class="mt-3.5 flex items-center gap-3">
            <span class="flex items-center rounded-xl border border-slate-300">
                <button type="button" data-qty="-1" class="px-3 py-1.5 text-lg leading-none text-lp-deep" aria-label="Kurangi jumlah">−</button>
                <input id="qty-beli" type="number" value="1" min="1" max="{{ max($product->stock, 1) }}" class="tnum w-10 border-x border-slate-200 py-1.5 text-center text-sm outline-none" aria-label="Jumlah">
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
                <button class="hover:text-lp-deep">Chat Agen</button>
            </form>
            <a href="/toko/{{ $store->slug }}" class="hover:text-lp-deep">Kunjungi toko</a>
        </div>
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
<a href="/toko/{{ $store->slug }}" class="mt-4 flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 transition hover:shadow-md">
    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-lp-sky font-display text-lg font-bold text-lp-deep">{{ substr($store->name, 0, 1) }}</span>
    <span class="min-w-0 flex-1 leading-tight">
        <span class="font-display block truncate text-sm font-semibold text-lp-ink">{{ $store->name }}</span>
        <span class="mt-0.5 block text-xs text-slate-500">{{ $store->city }}@if ($store->category) · {{ $store->category }}@endif</span>
        <span class="mt-1 inline-flex items-center gap-1 text-[11px] font-medium text-lp-deep"><span class="h-1.5 w-1.5 rounded-full bg-lp-green"></span>Agen AI aktif, nego di dalam pagar pemilik</span>
    </span>
    <span class="shrink-0 rounded-full border border-lp-primary px-3.5 py-1.5 text-xs font-semibold text-lp-deep">Kunjungi toko</span>
</a>
{{-- Ulasan pembeli dengan filter rating --}}
<div class="mt-4 rounded-2xl border border-slate-200 bg-white p-4 md:p-5">
    <div class="flex flex-wrap items-baseline gap-2">
        <p class="flex items-center gap-2 font-display text-base font-semibold text-lp-ink">@include('partials.ikon-pengaturan', ['nama' => 'ulasan', 'class' => 'h-8 w-8'])Ulasan Pembeli</p>
        @if ($rataUlasan)
            <span class="tnum text-sm font-semibold text-lp-deep">{{ number_format($rataUlasan, 1, ',', '.') }} dari 5</span>
            <span class="tnum text-xs text-slate-400">{{ $ulasan->count() }} ulasan</span>
        @endif
    </div>
    @if ($ulasan->isEmpty())
        <p class="mt-2 text-sm text-slate-500">Belum ada ulasan untuk produk ini. Jadilah pembeli pertama yang bercerita.</p>
    @else
        <div class="mt-3 flex flex-wrap gap-1.5" aria-label="Filter rating">
            <button type="button" data-filter-rating="semua" class="btn-press rounded-full bg-lp-primary px-3 py-1.5 text-xs font-semibold text-white">Semua</button>
            @foreach ([5, 4, 3, 2, 1] as $bintang)
                <button type="button" data-filter-rating="{{ $bintang }}" class="btn-press tnum rounded-full border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-lp-primary hover:text-lp-deep">{{ $bintang }} bintang</button>
            @endforeach
        </div>
        <div class="mt-2 divide-y divide-slate-100">
            @foreach ($ulasan->take(5) as $u)
                <article data-ulasan-rating="{{ $u->rating }}" class="py-3.5">
                    <div class="flex items-center gap-2">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-lp-sky/25 font-display text-xs font-bold text-lp-deep">{{ substr($u->buyer_name, 0, 1) }}</span>
                        <span class="text-sm font-semibold text-lp-ink">{{ $u->buyer_name }}</span>
                        <span class="tnum ml-auto text-xs text-slate-400">{{ $u->created_at->translatedFormat('d M Y') }}</span>
                    </div>
                    <p class="mt-1.5 text-sm tracking-wide text-amber-500" aria-label="{{ $u->rating }} dari 5 bintang">{{ str_repeat('★', $u->rating) }}<span class="text-slate-300">{{ str_repeat('★', 5 - $u->rating) }}</span></p>
                    <p class="mt-1 text-sm leading-relaxed text-slate-600">{{ $u->body }}</p>
                    @if ($u->balasan_toko)
                    <div class="mt-2.5 rounded-xl bg-lp-bg px-3.5 py-2.5">
                        <p class="text-xs font-bold text-lp-deep">Balasan {{ $store->name }}</p>
                        <p class="mt-0.5 text-sm text-slate-600">{{ $u->balasan_toko }}</p>
                    </div>
                    @endif
                </article>
            @endforeach
        </div>
        @if ($ulasan->count() > 5)
        <a href="/toko/produk/{{ $product->id }}/ulasan" class="btn-press mt-2 flex w-full items-center justify-center rounded-xl border border-lp-primary py-2.5 text-sm font-semibold text-lp-deep transition hover:bg-lp-sky/15">Tampilkan semua {{ $ulasan->count() }} ulasan</a>
        @endif
        <script>
        document.querySelectorAll('[data-filter-rating]').forEach(function (tombol) {
            tombol.addEventListener('click', function () {
                document.querySelectorAll('[data-filter-rating]').forEach(function (x) {
                    x.classList.remove('bg-lp-primary', 'text-white');
                    x.classList.add('border', 'border-slate-300', 'text-slate-600');
                });
                tombol.classList.add('bg-lp-primary', 'text-white');
                tombol.classList.remove('border', 'border-slate-300', 'text-slate-600');
                document.querySelectorAll('[data-ulasan-rating]').forEach(function (item) {
                    item.classList.toggle('hidden', tombol.dataset.filterRating !== 'semua' && item.dataset.ulasanRating !== tombol.dataset.filterRating);
                });
            });
        });
        </script>
    @endif
</div>
{{-- Lainnya di toko ini: geser di mobile, grid di desktop --}}
@if (($lainnya ?? collect())->isNotEmpty())
<p class="font-display mt-5 text-base font-semibold text-lp-ink">Lainnya di toko ini</p>
<div class="mt-3 flex snap-x gap-3 overflow-x-auto pb-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden lg:grid lg:grid-cols-6 lg:overflow-visible">
    @foreach ($lainnya as $p)
        <a href="/toko/produk/{{ $p->id }}" class="w-36 shrink-0 overflow-hidden rounded-2xl border border-slate-200 bg-white transition hover:shadow-md lg:w-auto">
            @if ($p->image && file_exists(public_path(ltrim($p->image, '/'))))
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
            @if ($p->image && file_exists(public_path(ltrim($p->image, '/'))))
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
<div class="h-16"></div>
{{-- Bilah aksi lengket pola detail marketplace, di atas navigasi bawah --}}
<div class="fixed bottom-16 left-1/2 md:bottom-0 z-10 flex lg:hidden w-full max-w-md md:max-w-3xl lg:max-w-6xl xl:max-w-[1400px] -translate-x-1/2 items-center gap-2 border-t border-slate-200 bg-white px-4 py-2.5">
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
        <form method="POST" action="/toko/beli/{{ $product->id }}" class="flex-1">@csrf
            <button class="btn-press w-full rounded-xl border border-lp-primary whitespace-nowrap px-1 py-3 text-[13px] font-semibold text-lp-deep sm:text-sm">Beli</button>
        </form>
        <form method="POST" action="/toko/keranjang/{{ $product->id }}" data-keranjang class="flex-1">@csrf
            <button class="btn-press w-full rounded-xl bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep whitespace-nowrap px-1 py-3 text-[13px] font-semibold text-white sm:text-sm">+ Keranjang</button>
        </form>
    @else
        <p class="flex-1 rounded-xl bg-slate-100 px-3 py-3 text-center text-sm font-semibold text-slate-500">Stok habis</p>
    @endif
</div>
@endsection
