            <div class="rise relative overflow-hidden rounded-2xl border border-slate-200 bg-white transition duration-200 hover:-translate-y-0.5 hover:shadow-md" >
            <label title="Ketuk untuk membandingkan {{ $p->name }} dengan produk lain" aria-label="Bandingkan {{ $p->name }}" class="label-bandingkan absolute z-10 cursor-pointer items-center rounded-full shadow-sm ring-1 ring-slate-200" style="display:none;top:.45rem;right:.45rem;height:1.5rem;gap:.3rem;padding:0 .55rem;background:rgba(255,255,255,.95);color:#1E40AF;font-size:11px;font-weight:600;line-height:1">
                <input type="checkbox" name="ids[]" value="{{ $p->id }}" form="form-bandingkan" class="cek-bandingkan accent-lp-primary" style="height:.85rem;width:.85rem;margin:0" aria-label="Pilih {{ $p->name }} untuk dibandingkan">
                <span class="teks-bandingkan">Bandingkan</span>
            </label>
            <span class="absolute left-2 top-2 z-10">@include('partials.tombol-bagikan', ['p' => $p, 'class' => 'btn-press inline-flex h-8 w-8 items-center justify-center rounded-full bg-white/95 text-lp-deep shadow-sm ring-1 ring-slate-200 [&_span]:sr-only'])</span>
            <a href="/toko/produk/{{ $p->id }}" class="block">
                @if ($p->image && file_exists(public_path(ltrim($p->image, '/'))))
                    <img src="{{ $p->image }}" alt="{{ $p->name }}" class="aspect-square w-full object-cover" loading="lazy">
                @else
                    <div class="flex aspect-square items-center justify-center bg-lp-bg text-4xl font-bold text-lp-deep">{{ substr($p->name, 0, 1) }}</div>
                @endif
                <div class="p-2.5 pb-0">
                    <p class="line-clamp-2 min-h-10 text-sm leading-snug text-slate-800">{{ $p->name }}</p>
                    <p class="tnum font-display mt-1 text-base font-bold text-lp-ink">Rp{{ number_format($p->price, 0, ',', '.') }}</p>
                    <div class="mt-1.5 flex flex-wrap items-center gap-1">
                        @if ($p->negotiable)
                            <span class="rounded-md bg-lp-sky/20 px-1.5 py-0.5 text-[11px] font-semibold text-lp-deep">Bisa Nego</span>
                        @else
                            <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-semibold text-slate-500">Harga Pas</span>
                        @endif
                        @if (($p->hemat_nego ?? 0) > 0)
                            <span class="tnum rounded-md bg-lp-green/25 px-1.5 py-0.5 text-[11px] font-semibold text-lp-deep">Hemat nego Rp{{ number_format($p->hemat_nego, 0, ',', '.') }}</span>
                        @endif
                        @if ($p->stock > 0 && $p->stock <= 3)
                            <span class="rounded-md bg-lp-bg px-1.5 py-0.5 text-[11px] font-semibold text-lp-deep">Sisa {{ $p->stock }}</span>
                        @endif
                    </div>
                    <p class="tnum mt-1.5 text-[11px] text-slate-400">@if (($p->rating_rata ?? null))<span class="font-semibold text-lp-deep">★ {{ number_format($p->rating_rata, 1, ',', '.') }} ({{ $p->jumlah_ulasan }})</span> · @endif Terjual {{ $p->sold_count }}@if (($tampilToko ?? false) && $p->store) · {{ $p->store->city }}@endif</p>
                    @if (($tampilToko ?? false) && $p->store)
                        <p class="mt-0.5 flex items-center gap-1 truncate text-[11px] text-slate-500">
                            <span class="flex h-3.5 w-3.5 shrink-0 items-center justify-center rounded bg-lp-sidebar text-[8px] font-bold text-lp-sky">{{ substr($p->store->name, 0, 1) }}</span>
                            {{ $p->store->name }}
                        </p>
                    @endif
                </div>
            </a>
            <div class="p-2.5 pt-2">
            @if ($p->stock > 0)
                <div class="flex items-stretch gap-1.5">
                    @if ($p->negotiable)
                        <form method="POST" action="/toko/chat" class="shrink-0">@csrf
                            <input type="hidden" name="buyer_name" value="{{ auth()->user()->name ?? 'Pembeli' }}">
                            <input type="hidden" name="product_id" value="{{ $p->id }}">
                            <button class="btn-press flex items-center justify-center gap-1 rounded-full bg-lp-sky/25 text-xs font-semibold whitespace-nowrap text-lp-deep" style="height:2.25rem;padding:0 .65rem 0 .35rem" aria-label="Nego {{ $p->name }} dengan agen AI">@include('partials.ikon-menu', ['nama' => 'nego', 'class' => 'h-5 w-5 shrink-0'])Nego</button>
                        </form>
                    @endif
                    <form method="POST" action="/toko/keranjang/{{ $p->id }}" data-keranjang class="min-w-0 flex-1">@csrf
                        <button class="btn-press flex w-full items-center justify-center rounded-full border border-lp-primary bg-white text-xs font-semibold whitespace-nowrap text-lp-deep" style="height:2.25rem;padding:0 .5rem" aria-label="Tambah {{ $p->name }} ke keranjang">+ Keranjang</button>
                    </form>
                </div>
            @else
                <p class="rounded-xl bg-slate-100 px-2 py-1.5 text-center text-xs font-medium text-slate-500">Stok habis</p>
            @endif
            </div>
            </div>
