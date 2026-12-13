@extends('layouts.shop')
@section('content')
{{-- Kepala chat toko pola marketplace --}}
<div class="flex items-center gap-3">
    <a href="/toko/{{ $store->slug }}" class="flex min-w-0 flex-1 items-center gap-3">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-lp-sidebar font-display text-base font-bold text-lp-sky">{{ substr($store->name, 0, 1) }}</span>
        <span class="min-w-0 leading-tight">
            <span class="font-display block truncate text-sm font-semibold text-lp-ink">{{ $store->name }}</span>
            @if ($conversation->messages->where('sender','agent')->last() && str_contains($conversation->messages->where('sender','agent')->last()->body, 'Deal di'))<a href="/toko/pesanan" class="block rounded-2xl bg-lp-primary px-4 py-3 text-center font-semibold text-white">Lihat Pesanan / Bayar Sekarang</a>@endif
            @if ($conversation->status === 'waiting_human')
                <span class="block text-xs font-medium text-lp-deep">Menunggu keputusan pemilik toko</span>
            @else
                <span class="inline-flex items-center gap-1 text-xs font-medium text-lp-deep"><span class="h-1.5 w-1.5 rounded-full bg-lp-green"></span>Agen AI aktif, membalas langsung</span>
            @endif
        </span>
    </a>
    <a href="/toko/{{ $store->slug }}" class="shrink-0 text-xs font-semibold text-lp-deep">Lihat toko</a>
</div>
@if ($conversation->product)
    <a href="/toko/produk/{{ $conversation->product->id }}" class="mt-3 flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-3">
        @if ($conversation->product->image && file_exists(public_path(ltrim($conversation->product->image, '/'))))
            <img src="{{ $conversation->product->image }}" alt="{{ $conversation->product->name }}" class="h-12 w-12 shrink-0 rounded-lg object-cover">
        @else
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-lp-bg font-bold text-lp-deep">{{ substr($conversation->product->name, 0, 1) }}</div>
        @endif
        <span class="min-w-0 flex-1 leading-tight">
            <span class="block truncate text-sm font-medium text-slate-800">{{ $conversation->product->name }}</span>
            <span class="tnum font-display block text-sm font-bold text-lp-ink">Rp{{ number_format($conversation->product->price, 0, ',', '.') }}</span>
        </span>
        @if ($conversation->product->negotiable)
            <span class="shrink-0 rounded-md bg-lp-sky/20 px-2 py-1 text-[11px] font-semibold text-lp-deep">Bisa Nego</span>
        @endif
    </a>
@endif
<p class="mt-3 rounded-xl bg-lp-bg px-3 py-2 text-center text-[11px] text-lp-deep">Kamu dilayani <b>Agen AI</b> toko ini di dalam pagar harga pemilik. Pemilik bisa mengambil alih chat kapan saja.</p>
<div class="mt-3 space-y-2 pb-2">
    @foreach ($messages as $m)
        @if ($m->sender === 'buyer')
            <div class="ml-auto w-fit max-w-[85%] rounded-2xl rounded-br-sm bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-3.5 py-2.5 text-sm leading-relaxed text-white">{{ $m->body }}</div>
        @else
            <div class="w-fit max-w-[85%] rounded-2xl rounded-bl-sm border border-slate-200 bg-white px-3.5 py-2.5 text-sm leading-relaxed">
                <p class="text-[10px] font-bold tracking-wide text-lp-deep">{{ $m->sender === 'owner' ? 'PEMILIK TOKO' : 'AGEN AI' }}</p>
                {{ $m->body }}
            </div>
        @endif
    @endforeach
</div>
<div class="h-28"></div>
{{-- Chip tawar cepat dan kolom pesan lengket di atas navigasi bawah --}}
<div class="fixed bottom-16 left-1/2 md:bottom-0 z-10 w-full max-w-md md:max-w-3xl lg:max-w-6xl xl:max-w-[1400px] -translate-x-1/2 border-t border-slate-200 bg-white px-4 py-2.5">
    @if ($conversation->product && $conversation->product->negotiable && $conversation->status === 'agent')
        <div class="mb-2 flex gap-2 overflow-x-auto pb-0.5">
            @foreach ([10, 15, 20] as $persen)
                @php $tawaran = (int) round($conversation->product->price * (100 - $persen) / 100, -3); @endphp
                <form method="POST" action="/toko/chat/{{ $conversation->id }}/pesan" class="shrink-0">
                    @csrf
                    <input type="hidden" name="body" value="{{ number_format($tawaran, 0, ',', '.') }} bisa?">
                    <button class="btn-press tnum rounded-full bg-lp-sky/20 px-3.5 py-1.5 text-xs font-semibold text-lp-deep">Tawar Rp{{ number_format($tawaran, 0, ',', '.') }}</button>
                </form>
            @endforeach
            <form method="POST" action="/toko/chat/{{ $conversation->id }}/pesan" class="shrink-0">
                @csrf
                <input type="hidden" name="body" value="Ongkirnya berapa kak?">
                <button class="btn-press rounded-full bg-lp-sky/20 px-3.5 py-1.5 text-xs font-semibold text-lp-deep">Tanya ongkir</button>
            </form>
        </div>
    @endif
    <form method="POST" action="/toko/chat/{{ $conversation->id }}/pesan" class="flex gap-2">
        @csrf
        <input name="body" required placeholder="Tulis pesan atau nominal tawaran..." class="min-w-0 flex-1 rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
        <button class="btn-press shrink-0 rounded-xl bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-5 py-2.5 text-sm font-semibold text-white">Kirim</button>
    </form>
</div>
<script>document.querySelectorAll("form").forEach(f=>f.addEventListener("submit",()=>{const d=document.createElement("div");d.textContent="Agen sedang mengetik...";d.className="text-sm text-slate-400 px-4 py-2";f.parentElement.appendChild(d);}));window.scrollTo(0,document.body.scrollHeight);</script>
@endsection
