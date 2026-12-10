{{-- Umpan produk, dipakai halaman utama marketplace dan halaman per toko --}}
<div id="katalog" class="mt-4">
    @if ($q !== '')
        <p class="font-display font-semibold text-slate-900">Hasil untuk "{{ $q }}"</p>
    @elseif ($kategori !== 'semua')
        <p class="font-display font-semibold text-slate-900">{{ $judulKategori ?? 'Produk' }}</p>
    @else
        <p class="font-display font-semibold text-slate-900">{{ $judulUmpan ?? 'Buat kamu' }}</p>
    @endif
    <div class="mt-3 grid grid-cols-2 gap-3">
        @forelse ($products as $p)
            <div class="rise rounded-xl border border-slate-200 bg-white p-3 transition duration-200 hover:-translate-y-0.5 hover:shadow-md" style="--d: {{ $loop->index * 50 }}ms">
            <a href="/toko/produk/{{ $p->id }}" class="block hover:opacity-90">
                @if ($p->image && file_exists(public_path(ltrim($p->image, '/'))))
                    <img src="{{ $p->image }}" alt="{{ $p->name }}" class="aspect-square w-full rounded-lg object-cover" loading="lazy">
                @else
                    <div class="flex aspect-square items-center justify-center rounded-lg bg-lp-bg text-4xl font-bold text-lp-deep">{{ mb_substr($p->name, 0, 1) }}</div>
                @endif
                <p class="font-display mt-2 line-clamp-2 min-h-10 text-sm font-semibold leading-snug text-slate-900">{{ $p->name }}</p>
                <p class="tnum font-display mt-0.5 text-[15px] font-bold text-slate-900">Rp{{ number_format($p->price, 0, ',', '.') }}</p>
                <div class="mt-1 flex flex-wrap items-center gap-1">
                    @if ($p->negotiable)
                        <span class="rounded-full bg-lp-sky/20 px-2 py-0.5 text-[11px] font-medium text-lp-deep">Bisa Nego</span>
                    @else
                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-500">Harga Pas</span>
                    @endif
                    @if ($p->stock > 0 && $p->stock <= 3)<span class="text-[11px] font-medium text-lp-deep">Sisa {{ $p->stock }}</span>@endif
                </div>
                <p class="tnum mt-1 text-[11px] text-slate-400">Terjual {{ $p->sold_count }}</p>
                @if (($tampilToko ?? false) && $p->store)
                    <p class="mt-0.5 truncate text-[11px] text-slate-500">{{ $p->store->name }} · {{ $p->store->city }}</p>
                @endif
            </a>
            @if ($p->stock > 0)
                <form method="POST" action="/toko/keranjang/{{ $p->id }}" class="mt-2">@csrf
                    <button class="btn-press w-full rounded-lg border border-lp-primary bg-white px-2 py-1.5 text-xs font-semibold text-lp-primary">+ Keranjang</button>
                </form>
            @else
                <p class="mt-2 rounded-lg bg-slate-100 px-2 py-1.5 text-center text-xs font-medium text-slate-500">Stok habis</p>
            @endif
            </div>
        @empty
            <p class="col-span-2 py-2 text-sm text-slate-500">@if ($q !== '' || $kategori !== 'semua')Tidak ada produk yang cocok. Coba kata kunci lain, kategori Semua, atau tanya langsung ke agen lewat halaman produk.@elseBelum ada produk yang dijual di sini.@endif</p>
        @endforelse
    </div>
</div>
