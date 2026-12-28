@extends('layouts.shop')
@section('content')
{{-- Kepala chat toko pola marketplace --}}
<div class="mb-3">@include('partials.tombol-kembali', ['href' => '/toko/' . $store->slug, 'label' => $store->name])</div>
<div id="ruang-chat-pembeli" aria-live="polite">
<div class="flex items-center gap-3">
    <a href="/toko/{{ $store->slug }}" class="flex min-w-0 flex-1 items-center gap-3">
        @include('partials.avatar-toko', ['toko' => $store, 'class' => 'flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-lp-sidebar font-display text-base font-bold text-lp-sky'])
        <span class="min-w-0 leading-tight">
            <span class="font-display block truncate text-sm font-semibold text-lp-ink">{{ $store->name }}</span>
            @if ($conversation->status === 'waiting_human')
                <span class="block text-xs font-medium text-lp-deep">Menunggu keputusan pemilik toko</span>
            @else
                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-lp-deep"><span class="h-1.5 w-1.5 rounded-full bg-lp-green"></span>Agen AI aktif</span>
            @endif
        </span>
    </a>
    <a href="/toko/{{ $store->slug }}" class="shrink-0 rounded-full px-2 py-1 text-xs font-semibold text-lp-deep">Lihat toko</a>
</div>
@if ($conversation->product)
    <a href="/toko/produk/{{ $conversation->product->id }}" class="mt-3 flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm shadow-slate-100">
        @if ($conversation->product->image && \App\Support\MediaProduk::tampil($conversation->product->image))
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
@if ($conversation->product)
<div class="mt-3 flex flex-wrap gap-2" aria-label="Pilihan cepat chat produk">
    <a href="#pantau-harga-chat-{{ $conversation->product->id }}" class="btn-press inline-flex items-center gap-1.5 rounded-full bg-lp-primary px-3.5 py-2 text-xs font-bold text-white shadow-sm shadow-blue-600/20">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M3 17l6-6 4 4 8-8"/><path d="M14 7h7v7"/></svg>
        Pantau Harga
    </a>
    <a href="/toko/produk/{{ $conversation->product->id }}" class="btn-press rounded-full border border-slate-200 bg-white px-3.5 py-2 text-xs font-bold text-slate-600">Lihat Produk</a>
    <a href="/toko/asisten" class="btn-press rounded-full border border-slate-200 bg-white px-3.5 py-2 text-xs font-bold text-slate-600">Asisten Belanja</a>
</div>
@include('partials.pantau-harga', ['product' => $conversation->product, 'pantauHarga' => $pantauHarga ?? null, 'konteks' => 'chat'])
@endif
<div class="mt-4 space-y-2.5 pb-2">
    @foreach ($messages as $m)
        @if ($m->sender === 'buyer')
            <div class="ml-auto w-fit max-w-[85%] whitespace-pre-line break-words rounded-3xl rounded-br-md bg-lp-primary px-4 py-2.5 text-sm leading-relaxed text-white shadow-sm shadow-blue-600/20">{{ $m->body }}</div>
        @else
            <div class="w-fit max-w-[85%] rounded-3xl rounded-bl-md border border-slate-200 bg-white px-4 py-2.5 text-sm leading-relaxed text-slate-800 shadow-sm shadow-slate-100">
                <p class="mb-0.5 text-[10px] font-bold tracking-wide text-lp-deep">{{ $m->sender === 'owner' ? 'PENJUAL' : ($m->sender === 'system' ? 'PEMBERITAHUAN TOKO' : 'AGEN AI') }}</p>
                <span class="whitespace-pre-line break-words">{{ $m->body }}</span>
            </div>
        @endif
    @endforeach
</div>
<div class="h-56 md:h-44" aria-hidden="true"></div>
{{-- Saran tawaran dan kolom pesan lengket di atas navigasi bawah --}}
<div class="bar-aksi-bawah bar-aksi-fokus fixed left-1/2 z-10 w-full max-w-md -translate-x-1/2 overflow-hidden border-t border-slate-200 bg-white/95 px-3 py-2 backdrop-blur sm:px-4 md:max-w-3xl lg:max-w-6xl xl:max-w-[1400px]">
    <div id="indikator-mengetik" class="mb-2 hidden w-fit items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-lp-deep shadow-sm" role="status" aria-live="polite">
        <span class="flex gap-1" aria-hidden="true"><span class="h-1.5 w-1.5 animate-pulse rounded-full bg-lp-sky"></span><span class="h-1.5 w-1.5 animate-pulse rounded-full bg-lp-primary"></span><span class="h-1.5 w-1.5 animate-pulse rounded-full bg-lp-deep"></span></span>
        Agen sedang mengetik...
    </div>
    @if ($conversation->channel !== 'penjual' && (auth()->user()?->pemilikToko($conversation->store_id) ?? false))
        <div class="mb-2 rounded-2xl bg-lp-sky/20 px-3.5 py-3 text-sm font-semibold text-lp-deep">
            Ini toko kamu sendiri. Nego pembeli tidak bisa dilanjutkan dari akun pemilik.
            @if ($conversation->product)
                <a href="/katalog/{{ $conversation->product->id }}/ubah" class="mt-1 block text-xs font-bold underline">Edit produk</a>
            @endif
        </div>
    @else
    @if (! empty($deal))
        @if ($deal->status === 'waiting_approval')
            <div class="mb-2 flex items-center gap-2 rounded-2xl bg-lp-sky/20 px-3.5 py-2.5 text-xs font-semibold text-lp-deep">
                <span class="min-w-0 flex-1 truncate">Deal Rp{{ number_format($deal->final_price, 0, ',', '.') }} menunggu persetujuan toko</span>
                <span class="shrink-0 font-medium">Bar Beli muncul sesudah disetujui</span>
            </div>
        @elseif ($deal->status === 'created' && ! $deal->deal_checkout_at)
            <a href="/toko/pesanan/{{ $deal->id }}/checkout" class="btn-press mb-2 flex items-center gap-2 rounded-2xl bg-lp-primary px-3.5 py-2.5 text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">
                <span class="min-w-0 flex-1 leading-tight"><span class="block truncate text-sm font-bold">Beli Sekarang · Deal Rp{{ number_format($deal->final_price, 0, ',', '.') }}</span>
                <span class="block truncate text-[11px] text-white/85">Checkout sebelum {{ $deal->deal_expires_at?->translatedFormat('d M H:i') }} WIB, sisa {{ $deal->deal_expires_at?->diffForHumans(null, true) }} lagi, sesudah itu harga normal</span></span>
                <span class="shrink-0 rounded-full bg-white px-3 py-1.5 text-xs font-bold text-lp-deep">Checkout</span>
            </a>
        @elseif ($deal->deal_checkout_at)
            <a href="/toko/pesanan/{{ $deal->id }}" class="mb-2 flex items-center gap-2 rounded-2xl bg-lp-green/25 px-3.5 py-2.5 text-xs font-semibold text-lp-deep">
                <span class="min-w-0 flex-1 truncate">Deal sudah checkout Rp{{ number_format($deal->final_price, 0, ',', '.') }}</span><span class="shrink-0">Lihat Pesanan</span>
            </a>
        @elseif ($deal->status === 'cancelled')
            <div class="mb-2 rounded-2xl bg-slate-100 px-3.5 py-2.5 text-xs font-medium text-slate-500">Deal kedaluwarsa, harga kembali normal. Nego lagi untuk harga baru.</div>
        @endif
    @endif
    @if ($conversation->status === 'agent')
        @php $tawaranTerakhir = collect($messages)->where('sender', 'agent')->filter(fn ($m) => ($m->meta['decision'] ?? null) === 'counter' && isset($m->meta['agent_price']))->last()?->meta['agent_price'] ?? null; @endphp
        <div class="mb-2 flex max-w-full items-center gap-1.5 overflow-x-auto pb-0.5 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
            @if ($conversation->product && $conversation->product->negotiable)
                <span class="shrink-0 text-[11px] font-semibold text-slate-500">Tawar cepat</span>
                @foreach ([10, 15, 20] as $persen)
                    @php $tawaran = (int) round($conversation->product->price * (100 - $persen) / 100, -3); @endphp
                    <form method="POST" action="/toko/chat/{{ $conversation->id }}/pesan" class="shrink-0" data-form-chat data-no-loading>
                        @csrf
                        <input type="hidden" name="body" value="{{ number_format($tawaran, 0, ',', '.') }} bisa?">
                        <button type="submit" class="btn-press tnum rounded-full whitespace-nowrap border border-lp-sky/60 bg-lp-sky/20 px-3.5 py-1.5 text-xs font-semibold text-lp-deep transition hover:bg-lp-sky/40">Tawar Rp{{ number_format($tawaran, 0, ',', '.') }} <span class="font-medium text-lp-primary">hemat {{ $persen }}%</span></button>
                    </form>
                @endforeach
            @endif
            <form method="POST" action="/toko/chat/{{ $conversation->id }}/pesan" class="shrink-0" data-form-chat data-no-loading>
                @csrf
                <input type="hidden" name="body" value="Ongkirnya berapa kak?">
                <button type="submit" class="btn-press rounded-full whitespace-nowrap border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-lp-deep transition hover:bg-lp-bg">Tanya ongkir</button>
            </form>
            @if ($tawaranTerakhir)
                <form method="POST" action="/toko/chat/{{ $conversation->id }}/pesan" class="shrink-0" data-form-chat data-no-loading>
                    @csrf
                    <input type="hidden" name="body" value="deal">
                    <button type="submit" class="btn-press tnum rounded-full whitespace-nowrap bg-lp-primary px-3.5 py-1.5 text-xs font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">Deal Rp{{ number_format((int) $tawaranTerakhir, 0, ',', '.') }}</button>
                </form>
            @endif
        </div>
    @endif
    <form method="POST" action="/toko/chat/{{ $conversation->id }}/pesan" class="kotak-cari flex w-full min-w-0 items-center gap-2 rounded-full border border-slate-300 bg-white p-1.5 shadow-sm transition" data-form-chat data-no-loading>
        @csrf
        <label for="pesan-chat" class="hidden">Tulis pesan atau nominal tawaran</label>
        <input id="pesan-chat" name="body" required autocomplete="off" enterkeyhint="send" placeholder="{{ $conversation->product && $conversation->product->negotiable ? 'Nominal tawaran, contoh 150.000' : 'Tulis pesan untuk toko ini' }}" class="min-w-0 flex-1 bg-transparent px-3 py-1.5 text-sm text-slate-800 outline-none placeholder:text-slate-400">
        <button type="submit" class="btn-press shrink-0 rounded-full bg-lp-primary px-5 py-2 text-sm font-semibold whitespace-nowrap text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">Kirim</button>
    </form>
    @endif
</div>
</div>
<script>
(function () {
    // Chat pembeli tanpa refresh dan tanpa loader halaman: kirim lewat
    // fetch, lalu tukar isi ruang chat dengan HTML segar dari server
    // (status agen, bar deal, dan saran tawaran ikut terbarui). Bila
    // fetch gagal, form dikirim cara biasa sebagai cadangan jujur.
    var ruang = document.getElementById('ruang-chat-pembeli');
    var terkirim = false;

    function keBawah() { window.scrollTo(0, document.body.scrollHeight); }

    function pasang() {
        document.querySelectorAll('[data-form-chat]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (terkirim) { event.preventDefault(); return; }
                if (!window.fetch || !window.DOMParser || !ruang) return;
                event.preventDefault();
                terkirim = true;
                var indikator = document.getElementById('indikator-mengetik');
                if (indikator) { indikator.classList.remove('hidden'); indikator.classList.add('flex'); }
                document.querySelectorAll('[data-form-chat] button').forEach(function (tombol) {
                    tombol.disabled = true; tombol.classList.add('opacity-60');
                });
                var input = document.getElementById('pesan-chat');
                if (input) input.readOnly = true;
                keBawah();

                var batalChat = new AbortController();
                setTimeout(function () { batalChat.abort(); }, 45000);
                fetch(form.action, { signal: batalChat.signal,
                    method: 'POST',
                    body: new FormData(form),
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                    credentials: 'same-origin',
                    cache: 'no-store'
                }).then(function (respons) {
                    if (!respons.ok) throw new Error('HTTP ' + respons.status);
                    return respons.text();
                }).then(function (html) {
                    var dokumen = new DOMParser().parseFromString(html, 'text/html');
                    var segar = dokumen.getElementById('ruang-chat-pembeli');
                    if (!segar) throw new Error('Ruang chat tidak ditemukan');
                    ruang.innerHTML = segar.innerHTML;
                    terkirim = false;
                    pasang();
                    keBawah();
                    var isian = document.getElementById('pesan-chat');
                    if (isian) { try { isian.focus({preventScroll:true}); } catch (e) { isian.focus(); } }
                }).catch(function () {
                    // Pesan mungkin sudah tercatat di server; muat ulang
                    // halaman apa adanya daripada mengirim dua kali.
                    window.location.reload();
                });
            });
        });
    }

    pasang();
    keBawah();
})();
</script>
@endsection
