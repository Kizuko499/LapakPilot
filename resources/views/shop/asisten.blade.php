@extends('layouts.shop')
@section('content')
<div class="mx-auto w-full max-w-2xl pb-52 md:pb-28">
    <p class="font-display text-lg font-semibold text-lp-ink">Asisten Belanja</p>
@include('partials.panel-chat', ['baru' => '/toko/asisten/baru', 'buka' => '/toko/asisten/buka', 'hapus' => '/toko/asisten/hapus', 'ubah' => '/toko/asisten/ubah'])

    <p class="mt-1 text-sm text-slate-500">Sebut barang dan anggaranmu, asisten mencarikan yang paling mendekati dari katalog semua toko. Asisten ini hanya membantu belanja dan tidak bisa membuka data toko.</p>
    <div id="daftar-chat" class="mt-4 space-y-3">
        @forelse ($riwayat as $r)
            <div @if ($loop->last) id="pesan-terbaru" @endif data-pesan-chat class="{{ $r['dari'] === 'kamu' ? 'ml-auto bg-lp-primary text-white' : 'mr-auto bg-white text-slate-700 border border-slate-200' }} w-fit max-w-[88%] rounded-2xl px-4 py-2.5 text-sm leading-relaxed">{{ $r['teks'] }}
                @if (! empty($r['langkah']))
                    <span class="mt-2 block space-y-0.5 border-t border-slate-200/70 pt-2 text-[11px] leading-snug opacity-75">
                        <details><summary class="cursor-pointer font-semibold">Aktivitas Agen</summary>
                        @foreach ($r['langkah'] as $i => $langkah)
                            <span class="flex items-start gap-1.5"><span class="mt-0.5 flex h-3.5 w-3.5 shrink-0 items-center justify-center rounded-full bg-lp-positif text-[9px] font-bold text-white">✓</span><span>Langkah {{ $i + 1 }}. {{ $langkah }}</span></span>
                        @endforeach
                    </details>
                    </span>
                @endif
            </div>
            @if (! empty($r['produk']))
                <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                    @foreach ($r['produk'] as $x)
                        <a href="/toko/produk/{{ $x['id'] }}" class="overflow-hidden rounded-2xl border border-slate-200 bg-white transition hover:shadow-md">
                            @if ($x['image'] && file_exists(public_path(ltrim($x['image'], '/'))))
                                <img src="{{ $x['image'] }}" alt="{{ $x['name'] }}" class="aspect-square w-full object-cover" loading="lazy">
                            @endif
                            <div class="p-2.5">
                                <p class="line-clamp-2 min-h-8 text-xs leading-snug text-slate-800">{{ $x['name'] }}</p>
                                <p class="tnum font-display mt-0.5 text-sm font-bold text-lp-ink">Rp{{ number_format($x['price'], 0, ',', '.') }}</p>
                                <p class="mt-0.5 text-[11px] text-slate-400">{{ $x['store'] }}{{ $x['negotiable'] ? ' · bisa nego' : '' }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        @empty
            <p class="rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-600">Halo, lagi cari apa? Misalnya: cari sepatu lari sekitar 200 ribu.</p>
        @endforelse
    </div>
    @if (! empty($izinPending))
        <div class="mt-4 rounded-3xl border border-lp-primary/40 bg-lp-sky/10 p-4">
            <p class="text-sm font-semibold text-lp-ink">Asisten meminta izinmu</p>
            <p class="mt-1 text-[13px] leading-relaxed text-slate-600">{{ \App\Support\IzinAsisten::label($izinPending['kemampuan'] ?? '') }} belum dijalankan. Setujui untuk melanjutkan sekali ini, atau batalkan.</p>
            <div class="mt-3 flex gap-2">
                <form method="POST" action="/toko/asisten/izin" class="flex-1">@csrf<input type="hidden" name="chat_id" value="{{ $aktifId ?? '' }}">
                    <input type="hidden" name="keputusan" value="setuju">
                    <button class="btn-press w-full rounded-full bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">Setuju, jalankan</button>
                </form>
                <form method="POST" action="/toko/asisten/izin" class="flex-1">@csrf<input type="hidden" name="chat_id" value="{{ $aktifId ?? '' }}">
                    <input type="hidden" name="keputusan" value="batal">
                    <button class="btn-press w-full rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600">Batal</button>
                </form>
            </div>
            <a href="/toko/pengaturan/izin-ai" class="mt-2.5 block text-center text-xs font-semibold text-lp-deep">Atur Izin Asisten AI</a>
        </div>
    @endif
    <div class="mt-4 flex flex-wrap gap-1.5">
        @foreach (['Riwayat pembelianku', 'Di mana pesananku', 'Nego pintar Sepatu Runner X anggaran 200 ribu', 'Pantau wishlistku', 'Paket hemat lintas toko di bawah 300 ribu', 'Mode hemat target 100 ribu bulan ini', 'Ingatkan beli ulang', 'Cari dari foto sepatu warna putih'] as $cepat)
            <form method="POST" action="/toko/asisten">@csrf<input type="hidden" name="chat_id" value="{{ $aktifId ?? '' }}">
                <input type="hidden" name="pesan" value="{{ $cepat }}">
                <button class="btn-press rounded-full border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-lp-primary hover:text-lp-deep">{{ $cepat }}</button>
            </form>
        @endforeach
    </div>
    <div data-komposer-chat class="bar-aksi-bawah bar-aksi-melayang fixed left-1/2 z-20 w-[calc(100%-2.5rem)] max-w-2xl -translate-x-1/2 rounded-3xl border border-slate-200 bg-white/95 p-2 shadow-lg backdrop-blur-md ">
        <p class="px-2 pb-1.5 text-[11px] font-semibold text-lp-deep">{{ ! empty($riwayat) ? 'Lanjut chat ini, tidak perlu chat baru' : 'Mulai obrolan baru' }}</p>
    <form method="POST" action="/toko/asisten" data-berpikir class="flex gap-2">
        @csrf<input type="hidden" name="chat_id" value="{{ $aktifId ?? '' }}">
        <input name="pesan" required maxlength="500" autofocus autocomplete="off" aria-label="Pesan untuk asisten" placeholder="Lanjut tanya di obrolan ini..." class="min-w-0 flex-1 rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
        <button type="submit" class="btn-press shrink-0 rounded-xl bg-lp-primary px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">Kirim</button>
    </form>
    </div>
</div>
<script>
// Sesudah jawaban atau refresh, tetap di obrolan yang sama: gulir ke pesan
// terakhir dan fokuskan kotak lanjut chat, tombol selalu aktif lagi.
(function () {
    var input = document.querySelector('[data-komposer-chat] input[name="pesan"]');
    var terbaru = document.getElementById('pesan-terbaru');
    window.scrollTo(0, document.documentElement.scrollHeight);
    if (input) input.focus({preventScroll: true});
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('[data-komposer-chat] button[type="submit"]').forEach(function (b) {
            b.disabled = false; b.textContent = 'Kirim';
        });
    });
})();
// Agen berpikir dulu: gelembung titik bergerak tampil sebelum jawaban datang.
document.querySelectorAll('form[data-berpikir], form[action="/toko/asisten"]').forEach(function (form) {
    form.addEventListener('submit', function () {
        if (document.getElementById('agen-berpikir')) return;
        var gelembung = document.createElement('div');
        gelembung.id = 'agen-berpikir';
        gelembung.className = 'mr-auto w-fit rounded-2xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-500';
        gelembung.innerHTML = 'Agen sedang berpikir dan mencari<span class="animate-pulse">...</span>';
        var daftar = document.getElementById('daftar-chat') || document.querySelector('.space-y-3');
        if (daftar) { daftar.appendChild(gelembung); gelembung.scrollIntoView({behavior: 'smooth', block: 'center'}); }
        var tombol = form.querySelector('button');
        if (tombol) { tombol.disabled = true; tombol.textContent = 'Mencari...'; }
    });
});
</script>
@endsection
