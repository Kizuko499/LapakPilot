{{-- Umpan produk pola marketplace: kartu foto penuh, harga pahlawan, chip keunggulan, terjual dan kota --}}
<div id="katalog" class="mt-5">
    <form method="GET" action="/toko/bandingkan" id="form-bandingkan"></form>
    <div class="mb-1 flex items-center gap-2">
        <p class="text-xs text-slate-400">Centang dua produk untuk membandingkan harga, rating, stok, dan ongkir.</p>
        <button form="form-bandingkan" id="tombol-bandingkan" disabled class="btn-press ml-auto shrink-0 rounded-full bg-lp-primary px-4 py-1.5 text-xs font-semibold text-white disabled:opacity-40">Bandingkan (0/2)</button>
    </div>
    <div class="flex items-baseline gap-2">
        @if ($q !== '')
            <p class="font-display text-base font-semibold text-lp-ink">Hasil untuk "{{ $q }}"</p>
        @elseif ($kategori !== 'semua')
            <p class="font-display text-base font-semibold text-lp-ink">{{ $judulKategori ?? 'Produk' }}</p>
        @else
            <p class="font-display text-base font-semibold text-lp-ink">{{ $judulUmpan ?? 'Buat kamu' }}</p>
        @endif
        <span class="tnum text-xs text-slate-400">{{ $products->count() }} produk</span>
    </div>
    <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5 xl:grid-cols-6">
        @forelse ($products as $p)
            <div class="rise overflow-hidden rounded-2xl border border-slate-200 bg-white transition duration-200 hover:-translate-y-0.5 hover:shadow-md" style="--d: {{ $loop->index * 50 }}ms">
            <a href="/toko/produk/{{ $p->id }}" class="block">
                @if ($p->image && file_exists(public_path(ltrim($p->image, '/'))))
                    <img src="{{ $p->image }}" alt="{{ $p->name }}" class="aspect-square w-full object-cover" loading="lazy">
                @else
                    <div class="flex aspect-square items-center justify-center bg-lp-bg text-4xl font-bold text-lp-deep">{{ substr($p->name, 0, 1) }}</div>
                @endif
                <div class="p-3 pb-0">
                    <p class="line-clamp-2 min-h-10 text-sm leading-snug text-slate-800">{{ $p->name }}</p>
                    <p class="tnum font-display mt-1 text-base font-bold text-lp-ink">Rp{{ number_format($p->price, 0, ',', '.') }}</p>
                    <div class="mt-1.5 flex flex-wrap items-center gap-1">
                        @if ($p->negotiable)
                            <span class="rounded-md bg-lp-sky/20 px-1.5 py-0.5 text-[11px] font-semibold text-lp-deep">Bisa Nego</span>
                        @else
                            <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-semibold text-slate-500">Harga Pas</span>
                        @endif
                        @if ($p->stock > 0 && $p->stock <= 3)
                            <span class="rounded-md bg-lp-bg px-1.5 py-0.5 text-[11px] font-semibold text-lp-deep">Sisa {{ $p->stock }}</span>
                        @endif
                    </div>
                    <p class="tnum mt-1.5 text-[11px] text-slate-400">Terjual {{ $p->sold_count }}@if (($tampilToko ?? false) && $p->store) · {{ $p->store->city }}@endif</p>
                    @if (($tampilToko ?? false) && $p->store)
                        <p class="mt-0.5 flex items-center gap-1 truncate text-[11px] text-slate-500">
                            <span class="flex h-3.5 w-3.5 shrink-0 items-center justify-center rounded bg-lp-sidebar text-[8px] font-bold text-lp-sky">{{ substr($p->store->name, 0, 1) }}</span>
                            {{ $p->store->name }}
                        </p>
                    @endif
                </div>
            </a>
            <div class="p-3 pt-2">
            <label class="mb-2 flex cursor-pointer items-center gap-1.5 text-[11px] font-medium text-slate-500">
                <input type="checkbox" name="ids[]" value="{{ $p->id }}" form="form-bandingkan" class="cek-bandingkan h-3.5 w-3.5 accent-lp-primary"> Bandingkan
            </label>
            @if ($p->stock > 0)
                <div class="flex gap-1.5">
                    @if ($p->negotiable)
                        <form method="POST" action="/toko/chat" class="shrink-0">@csrf
                            <input type="hidden" name="buyer_name" value="{{ auth()->user()->name ?? 'Pembeli' }}">
                            <input type="hidden" name="product_id" value="{{ $p->id }}">
                            <button class="btn-press rounded-xl bg-lp-sky/25 px-2.5 py-1.5 text-xs font-semibold text-lp-deep" aria-label="Nego {{ $p->name }} dengan agen AI">Nego</button>
                        </form>
                    @endif
                    <form method="POST" action="/toko/keranjang/{{ $p->id }}" data-keranjang class="min-w-0 flex-1">@csrf
                        <button class="btn-press w-full rounded-xl border border-lp-primary bg-white px-2 py-1.5 text-xs font-semibold text-lp-deep">+ Keranjang</button>
                    </form>
                </div>
            @else
                <p class="rounded-xl bg-slate-100 px-2 py-1.5 text-center text-xs font-medium text-slate-500">Stok habis</p>
            @endif
            </div>
            </div>
        @empty
            <div class="col-span-full rounded-2xl border border-slate-200 bg-white px-4 py-8 text-center">
                <p class="font-display font-semibold text-lp-ink">Tidak ada produk yang cocok</p>
                <p class="mx-auto mt-1 max-w-xs text-sm text-slate-500">Coba kata kunci lain atau kategori Semua. Di LapakPilot kamu juga bisa tanya langsung ke agen toko lewat halaman produk.</p>
                <a href="/" class="btn-press mt-4 inline-block rounded-xl bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-5 py-2.5 text-sm font-semibold text-white">Lihat semua produk</a>
            </div>
        @endforelse
    </div>
</div>
<script>
(function(){var c=document.querySelectorAll(".cek-bandingkan"),b=document.getElementById("tombol-bandingkan");function u(){var n=[].filter.call(c,function(x){return x.checked}).length;b.textContent="Bandingkan ("+n+"/2)";b.disabled=n!==2;c.forEach(function(x){x.disabled=!x.checked&&n>=2})}c.forEach(function(x){x.addEventListener("change",u)});u()})();
</script>
