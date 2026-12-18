@extends('layouts.shop')
@section('content')
{{-- Kepala chat toko pola marketplace --}}
<div class="flex items-center gap-3">
    <a href="/toko/{{ $store->slug }}" class="flex min-w-0 flex-1 items-center gap-3">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-lp-sidebar font-display text-base font-bold text-lp-sky">{{ substr($store->name, 0, 1) }}</span>
        <span class="min-w-0 leading-tight">
            <span class="font-display block truncate text-sm font-semibold text-lp-ink">{{ $store->name }}</span>
            @if ($conversation->status === 'waiting_human')
                <span class="block text-xs font-medium text-lp-deep">Menunggu keputusan pemilik toko</span>
            @else
                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-lp-deep"><span class="h-1.5 w-1.5 rounded-full bg-lp-green"></span>Agen AI aktif, membalas langsung</span>
            @endif
        </span>
    </a>
    <a href="/toko/{{ $store->slug }}" class="shrink-0 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-lp-deep">Lihat toko</a>
</div>
@if ($conversation->messages->where('sender','agent')->last() && str_contains($conversation->messages->where('sender','agent')->last()->body, 'Deal di'))
    <a href="/toko/pesanan" class="mt-3 block rounded-2xl bg-lp-primary px-4 py-3 text-center text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">Lihat Pesanan / Bayar Sekarang</a>
@endif
@if ($conversation->product)
    <a href="/toko/produk/{{ $conversation->product->id }}" class="mt-3 flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm shadow-slate-100">
        @if ($conversation->product->image && file_exists(public_path(ltrim($conversation->product->image, '/'))))
            <img src="{{ $conversation->product->image }}" alt="{{ $conversation->product->name }}" class="h-12 w-12 shrink-0 rounded-xl object-cover">
        @else
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-lp-bg font-display font-bold text-lp-deep">{{ substr($conversation->product->name, 0, 1) }}</div>
        @endif
        <span class="min-w-0 flex-1 leading-tight">
            <span class="block truncate text-sm font-medium text-slate-800">{{ $conversation->product->name }}</span>
            <span class="block text-[11px] text-slate-500">Harga katalog</span>
            <span class="tnum font-display block text-sm font-bold text-lp-ink">Rp{{ number_format($conversation->product->price, 0, ',', '.') }}</span>
        </span>
        @if ($conversation->product->negotiable)
            <span class="shrink-0 rounded-full bg-lp-sky/20 px-2.5 py-1 text-[11px] font-semibold text-lp-deep">Bisa Nego</span>
        @else
            <span class="shrink-0 rounded-full bg-lp-bg px-2.5 py-1 text-[11px] font-semibold text-lp-deep">Harga Pas</span>
        @endif
    </a>
@endif
<p class="mx-auto mt-3 w-fit max-w-full rounded-full bg-lp-bg px-3 py-1.5 text-center text-[11px] leading-relaxed text-lp-deep">Kamu dilayani <b>Agen AI</b> toko ini di dalam pagar harga pemilik. Pemilik bisa mengambil alih chat kapan saja.</p>
<div class="mt-4 space-y-2.5 pb-2">
    @foreach ($messages as $m)
        @if ($m->sender === 'buyer')
            <div class="ml-auto w-fit max-w-[85%] whitespace-pre-line break-words rounded-3xl rounded-br-md bg-lp-primary px-4 py-2.5 text-sm leading-relaxed text-white shadow-sm shadow-blue-600/20">{{ $m->body }}</div>
        @else
            <div class="w-fit max-w-[85%] rounded-3xl rounded-bl-md border border-slate-200 bg-white px-4 py-2.5 text-sm leading-relaxed text-slate-800 shadow-sm shadow-slate-100">
                <p class="mb-0.5 text-[10px] font-bold tracking-wide text-lp-deep">{{ $m->sender === 'owner' ? 'PEMILIK TOKO' : 'AGEN AI' }}</p>
                <span class="whitespace-pre-line break-words">{{ $m->body }}</span>
            </div>
        @endif
    @endforeach
</div>
<div class="h-36"></div>
{{-- Saran tawaran dan kolom pesan lengket di atas navigasi bawah --}}
<div class="fixed bottom-16 left-1/2 z-10 w-full max-w-md -translate-x-1/2 border-t border-slate-200 bg-white/95 px-4 py-2.5 backdrop-blur md:bottom-0 md:max-w-3xl lg:max-w-6xl xl:max-w-[1400px]">
    <div id="indikator-mengetik" class="mb-2 hidden w-fit items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-lp-deep shadow-sm" role="status" aria-live="polite">
        <span class="flex gap-1" aria-hidden="true"><span class="h-1.5 w-1.5 animate-pulse rounded-full bg-lp-sky"></span><span class="h-1.5 w-1.5 animate-pulse rounded-full bg-lp-primary"></span><span class="h-1.5 w-1.5 animate-pulse rounded-full bg-lp-deep"></span></span>
        Agen sedang mengetik...
    </div>
    @if ($conversation->status === 'agent')
        @php $tawaranTerakhir = collect($messages)->where('sender', 'agent')->filter(fn ($m) => ($m->meta['decision'] ?? null) === 'counter' && isset($m->meta['agent_price']))->last()?->meta['agent_price'] ?? null; @endphp
        <div class="mb-2 flex items-center gap-2 overflow-x-auto pb-0.5">
            @if ($conversation->product && $conversation->product->negotiable)
                <span class="shrink-0 text-[11px] font-semibold text-slate-500">Tawar cepat</span>
                @foreach ([10, 15, 20] as $persen)
                    @php $tawaran = (int) round($conversation->product->price * (100 - $persen) / 100, -3); @endphp
                    <form method="POST" action="/toko/chat/{{ $conversation->id }}/pesan" class="shrink-0" data-form-chat>
                        @csrf
                        <input type="hidden" name="body" value="{{ number_format($tawaran, 0, ',', '.') }} bisa?">
                        <button type="submit" class="btn-press tnum rounded-full border border-lp-sky/60 bg-lp-sky/20 px-3.5 py-1.5 text-xs font-semibold text-lp-deep transition hover:bg-lp-sky/40">Tawar Rp{{ number_format($tawaran, 0, ',', '.') }} <span class="font-medium text-lp-primary">hemat {{ $persen }}%</span></button>
                    </form>
                @endforeach
            @endif
            <form method="POST" action="/toko/chat/{{ $conversation->id }}/pesan" class="shrink-0" data-form-chat>
                @csrf
                <input type="hidden" name="body" value="Ongkirnya berapa kak?">
                <button type="submit" class="btn-press rounded-full border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-lp-deep transition hover:bg-lp-bg">Tanya ongkir</button>
            </form>
            @if ($tawaranTerakhir)
                <form method="POST" action="/toko/chat/{{ $conversation->id }}/pesan" class="shrink-0" data-form-chat>
                    @csrf
                    <input type="hidden" name="body" value="deal">
                    <button type="submit" class="btn-press tnum rounded-full bg-lp-primary px-3.5 py-1.5 text-xs font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">Deal Rp{{ number_format((int) $tawaranTerakhir, 0, ',', '.') }}</button>
                </form>
            @endif
        </div>
    @endif
    <form method="POST" action="/toko/chat/{{ $conversation->id }}/pesan" class="flex items-center gap-2 rounded-full border border-slate-300 bg-white p-1.5 shadow-sm transition focus-within:border-lp-sky focus-within:ring-2 focus-within:ring-lp-sky/40" data-form-chat>
        @csrf
        <label for="pesan-chat" class="sr-only">Tulis pesan atau nominal tawaran</label>
        <input id="pesan-chat" name="body" required autocomplete="off" enterkeyhint="send" placeholder="{{ $conversation->product && $conversation->product->negotiable ? 'Tulis pesan atau nominal tawaran, contoh 150.000' : 'Tulis pesan untuk toko ini' }}" class="min-w-0 flex-1 bg-transparent px-3 py-1.5 text-sm text-slate-800 outline-none placeholder:text-slate-400">
        <button type="submit" class="btn-press shrink-0 rounded-full bg-lp-primary px-5 py-2 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">Kirim</button>
    </form>
</div>
<script>
(function () {
    var terkirim = false;
    var indikator = document.getElementById('indikator-mengetik');
    document.querySelectorAll('[data-form-chat]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (terkirim) { event.preventDefault(); return; }
            terkirim = true;
            if (indikator) { indikator.classList.remove('hidden'); indikator.classList.add('flex'); }
            document.querySelectorAll('[data-form-chat] button').forEach(function (tombol) { tombol.disabled = true; tombol.classList.add('opacity-60'); });
            var input = document.getElementById('pesan-chat');
            if (input) input.readOnly = true;
            window.scrollTo(0, document.body.scrollHeight);
        });
    });
    window.scrollTo(0, document.body.scrollHeight);
})();
</script>
@endsection
