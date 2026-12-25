@extends('layouts.console')
@section('content')
<div class="grid items-start gap-4 xl:grid-cols-[minmax(0,1fr)_340px]">
<div class="min-w-0 rounded-2xl bg-white p-5 shadow-sm sm:p-6">
    <p class="font-display text-lg font-semibold text-lp-ink">Asisten Pemilik {{ $store->name }}</p>
@include('partials.panel-chat', ['baru' => '/asisten/baru', 'buka' => '/asisten/buka', 'hapus' => '/asisten/hapus', 'ubah' => '/asisten/ubah'])

    <p class="mt-1 text-sm text-slate-500">Tanya soal tokomu sendiri, misalnya ringkasan laba setahun, omzet bulan ini, stok menipis, produk terlaris, atau pesanan yang menunggu. Asisten ini hanya membaca data tokomu dan tidak bisa dipakai untuk hal di luar toko.</p>
    <div id="daftar-chat" class="mt-4 space-y-3">
        @forelse ($riwayat as $r)
            <div @if ($loop->last) id="pesan-terbaru" @endif data-pesan-chat style="--d:{{ min($loop->index, 8) * 60 }}ms" class="agen-masuk {{ $r['dari'] === 'kamu' ? 'ml-auto bg-lp-primary text-white' : 'mr-auto bg-lp-bg text-slate-700' }} w-fit max-w-[85%] rounded-2xl px-4 py-2.5 text-sm leading-relaxed">
                @if ($r['dari'] !== 'kamu')<span class="maskot-agen mr-2 align-middle" style="width:28px;height:28px" aria-hidden="true"></span>@endif{{ $r['teks'] }}
                @include('partials.kartu-berkas', ['berkas' => $r['berkas'] ?? null])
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
        @empty
            <p class="rounded-xl bg-lp-bg px-4 py-3 text-sm text-slate-600">Halo, saya asisten pengelola {{ $store->name }}. Mau mulai dari ringkasan laba setahun atau cek stok menipis?</p>
        @endforelse
    </div>
    <div class="mt-4 flex flex-wrap gap-1.5">
        @foreach (['Ringkas laba setahun', 'Omzet bulan ini', 'Stok apa yang menipis?', 'Produk terlaris', 'Berapa pesanan yang menunggu?', 'Buatin pdfnya ringkasan laba omzet modal', 'Buatkan Excel stok'] as $cepat)
            <form method="POST" action="/asisten">@csrf<input type="hidden" name="chat_id" value="{{ $aktifId ?? '' }}">
                <input type="hidden" name="pesan" value="{{ $cepat }}">
                <button class="btn-press rounded-full border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-lp-primary hover:text-lp-deep">{{ $cepat }}</button>
            </form>
        @endforeach
    </div>
    <div data-komposer-chat class="sticky bottom-4 z-20 mt-4 rounded-3xl border border-slate-200 bg-white/95 p-2 shadow-lg backdrop-blur-md">
        <p class="px-2 pb-1.5 text-[11px] font-semibold text-lp-deep">{{ ! empty($riwayat) ? 'Lanjut chat ini, tidak perlu chat baru' : 'Mulai obrolan baru' }}</p>
    <form method="POST" action="/asisten" data-berpikir class="flex gap-2">
        @csrf<input type="hidden" name="chat_id" value="{{ $aktifId ?? '' }}">
        <input name="pesan" required maxlength="500" autofocus autocomplete="off" aria-label="Pesan untuk asisten" placeholder="Lanjut tanya soal tokomu..." class="min-w-0 flex-1 rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
        <button type="submit" class="btn-press shrink-0 rounded-xl bg-lp-primary px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">Kirim</button>
    </form>
    </div>
</div>
<aside class="space-y-4 xl:sticky xl:top-24" aria-label="Ringkasan toko">
    <div class="rounded-2xl bg-white p-5 shadow-sm">
        <p class="font-display font-bold text-lp-deep">Ringkasan {{ $store->name }}</p>
        <dl class="mt-3 space-y-2.5 text-sm">
            <div class="flex justify-between gap-3"><dt class="text-slate-500">Omzet 30 hari</dt><dd class="tnum font-bold">Rp{{ number_format($panel['omzet30'], 0, ',', '.') }}</dd></div>
            <div class="flex justify-between gap-3"><dt class="text-slate-500">Pesanan perlu diproses</dt><dd class="tnum font-bold">{{ $panel['menunggu'] }}</dd></div>
            <div class="flex justify-between gap-3"><dt class="text-slate-500">Antrean persetujuan</dt><dd class="tnum font-bold">{{ $panel['antrean'] }}</dd></div>
            <div class="flex justify-between gap-3"><dt class="text-slate-500">Agen AI</dt><dd class="font-bold">{{ $store->agenAktif() ? 'Aktif' : 'Di luar jam kerja' }} <span class="tnum font-medium text-slate-400">{{ $store->jamKerjaLabel() }}</span></dd></div>
        </dl>
        <div class="mt-4 grid grid-cols-2 gap-2">
            <a href="/rekap-optimasi" class="rounded-full border border-lp-primary px-3 py-2 text-center text-sm font-bold text-lp-deep hover:bg-lp-sky/15">Lihat Rekap</a>
            <a href="/pesanan" class="rounded-full bg-lp-primary px-3 py-2 text-center text-sm font-bold text-white hover:bg-lp-deep">Pesanan</a>
        </div>
    </div>
    <div class="rounded-2xl bg-white p-5 shadow-sm">
        <p class="font-display font-bold text-lp-deep">Stok menipis</p>
        <div class="mt-3 space-y-2 text-sm">
            @forelse ($panel['stokKritis'] as $produkKritis)
                <div class="flex justify-between gap-3"><span class="min-w-0 truncate">{{ $produkKritis->name }}</span><span class="tnum shrink-0 font-bold text-lp-deep">sisa {{ $produkKritis->stock }}</span></div>
            @empty
                <p class="text-slate-500">Stok semua produk aktif aman.</p>
            @endforelse
        </div>
    </div>
    <div class="rounded-2xl bg-white p-5 shadow-sm">
        <div class="flex items-center justify-between gap-3">
            <p class="font-display font-bold text-lp-deep">Sambungan</p>
            <a href="/sambungan" class="text-sm font-bold text-lp-primary hover:underline">Kelola</a>
        </div>
        <dl class="mt-3 space-y-2.5 text-sm">
            @foreach (['telegram' => 'Telegram', 'discord' => 'Discord', 'whatsapp' => 'WhatsApp', 'email' => 'Email', 'drive' => 'Google Drive'] as $kanal => $labelKanal)
                <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ $labelKanal }}</dt><dd class="font-semibold">{{ $panel['sambungan']->get($kanal)?->labelStatus() ?? 'Belum terhubung' }}</dd></div>
            @endforeach
            @if (($panel['sambungan']->get('drive')?->folder_nama))
                <p class="text-xs text-slate-500">Folder Drive pilihan: {{ $panel['sambungan']->get('drive')->folder_nama }}</p>
            @endif
        </dl>
    </div>
</aside>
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
document.querySelectorAll('form[data-berpikir], form[action="/asisten"]').forEach(function (form) {
    form.addEventListener('submit', function () {
        if (document.getElementById('agen-berpikir')) return;
        var gelembung = document.createElement('div');
        gelembung.id = 'agen-berpikir';
        gelembung.className = 'mr-auto w-fit';
        gelembung.innerHTML = @json(view('partials.pill-berpikir')->render());
        var daftar = document.getElementById('daftar-chat') || document.querySelector('.space-y-3');
        if (daftar) { daftar.appendChild(gelembung); gelembung.scrollIntoView({behavior: 'smooth', block: 'center'}); }
        var tombol = form.querySelector('button');
        if (tombol) { tombol.disabled = true; tombol.textContent = 'Mikir...'; }
    });
});
</script>
@endsection
