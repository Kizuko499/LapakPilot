{{-- Kartu satu ulasan ala marketplace. Butuh $u (Review), $store, opsional $product. --}}
<article class="py-4">
    <div class="flex items-center gap-2.5">
        <img src="{{ \App\Support\AvatarPreset::bawaanAnonim($u->buyer_name)['gambar'] }}" alt="Avatar anonim {{ $u->buyer_name }}" class="h-9 w-9 shrink-0 lp-avatar-gambar lp-avatar-gambar-utuh rounded-full object-cover" data-avatar-anonim>
        <span class="min-w-0">
            <span class="block truncate text-sm font-semibold text-lp-ink">{{ $u->buyer_name }}</span>
            @include('partials.bintang-ulasan', ['nilai' => $u->rating, 'ukuran' => 'text-[13px]'])
        </span>
        <span class="tnum ml-auto shrink-0 text-xs text-slate-400">{{ $u->created_at->translatedFormat('d M Y') }}</span>
    </div>
    <p class="mt-1.5 text-xs text-slate-400">
        Item: {{ $product->name ?? $u->product?->name }}
        @if ($u->order_id)<span class="ml-1 inline-flex items-center gap-1 rounded-full bg-lp-green/25 px-2 py-0.5 font-semibold text-lp-positif">Pembelian terverifikasi</span>@endif
    </p>
    <p class="mt-1.5 text-sm leading-relaxed text-slate-700">{{ $u->body }}</p>
    @if ($u->fotoUrl())
        <div class="mt-2.5 grid max-w-xs grid-cols-2 gap-2">
            <a href="{{ $u->fotoUrl() }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-xl border border-slate-200">
                <img src="{{ $u->fotoUrl() }}" alt="Foto ulasan dari {{ $u->buyer_name }}" class="aspect-square w-full object-cover" loading="lazy">
            </a>
        </div>
    @endif
    @if ($u->balasan_toko)
    <div class="mt-3 rounded-xl bg-lp-bg px-3.5 py-2.5">
        <p class="text-sm text-slate-600"><span class="font-bold text-slate-700">Dari penjual:</span> {{ $u->balasan_toko }}</p>
        <p class="mt-0.5 text-[11px] text-slate-400">{{ $store->name }}@if ($u->dibalas_pada) · {{ $u->dibalas_pada->translatedFormat('d M Y') }}@endif</p>
    </div>
    @endif
    @if (! (auth()->user()?->akunPenjual() ?? false))
    <div class="mt-2.5 flex items-center justify-end">
        @if (auth()->check())
        <form method="POST" action="/toko/ulasan/{{ $u->id }}/membantu">@csrf
            <button class="btn-press inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-semibold transition {{ ($u->sayaMembantu ?? false) ? 'border-lp-primary bg-lp-primary text-white' : 'border-slate-300 text-slate-600 hover:border-lp-primary hover:text-lp-deep' }}" aria-pressed="{{ ($u->sayaMembantu ?? false) ? 'true' : 'false' }}">
                <span aria-hidden="true">👍</span> Membantu <span class="tnum">({{ $u->helpfuls_count ?? 0 }})</span>
            </button>
        </form>
        @else
        <a href="/toko/masuk" class="inline-flex items-center gap-1.5 rounded-full border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-lp-primary hover:text-lp-deep">
            <span aria-hidden="true">👍</span> Membantu <span class="tnum">({{ $u->helpfuls_count ?? 0 }})</span>
        </a>
        @endif
    </div>
    @endif
</article>
