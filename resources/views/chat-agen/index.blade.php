@extends('layouts.console')
@section('content')
<div class="rise space-y-4">
    <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="font-display text-lg font-semibold text-lp-deep">Chat Agen</p>
                <p class="mt-1 max-w-2xl text-sm text-slate-500">Tab sendiri, terpisah dari Catatan. Tanya isi catatan toko kamu, minta ringkasan, atau tanya omzet, pesanan, dan stok kritis dari data server. Jawaban hanya disisipkan ke catatan sesudah kamu setujui. Agen hanya membaca catatan toko kamu sendiri.</p>
                <p class="mt-1 text-xs text-slate-400">Mesin: {{ $mesin }}</p>
            </div>
            <form method="POST" action="/chat-agen/baru">@csrf
                <button class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold">Obrolan baru</button>
            </form>
        </div>
        @if (session('sukses'))<p class="mt-3 rounded-xl bg-lp-bg p-3 text-sm font-medium text-lp-deep" role="status">{{ session('sukses') }}</p>@endif
        @if (session('galat'))<p class="mt-3 rounded-xl bg-lp-bg p-3 text-sm font-medium text-lp-deep" role="alert">{{ session('galat') }}</p>@endif
        @include('partials.panel-chat', ['chats' => $chats, 'aktifId' => $aktifId, 'baru' => '/chat-agen/baru', 'buka' => '/chat-agen/buka', 'ubah' => '/chat-agen/ubah', 'hapus' => '/chat-agen/hapus'])
        @if ($konteks)
            <p class="mt-3 inline-flex flex-wrap items-center gap-2 rounded-full bg-lp-sky/15 px-3 py-1.5 text-sm font-semibold text-lp-deep">
                Konteks catatan: {{ $konteks->judul }}
                <a class="underline" href="/catatan/{{ $konteks->id }}">Buka catatan</a>
            </p>
        @endif
    </div>

    <section id="isi-chat-agen" class="lp-stagger space-y-3" data-stagger aria-label="Riwayat Chat Agen">
        @forelse ($riwayat as $i => $pesan)
            @if (($pesan['peran'] ?? $pesan['dari'] ?? '') === 'pemilik' || ($pesan['dari'] ?? '') === 'kamu')
                <div class="agen-masuk ml-auto max-w-2xl rounded-2xl bg-lp-primary p-4 text-sm text-white shadow-sm" style="--d:{{ min($i, 8) * 60 }}ms">
                    <p class="whitespace-pre-wrap">{{ $pesan['teks'] }}</p>
                    @if (! empty($pesan['konteks']))<p class="mt-1 text-xs opacity-80">Konteks: {{ $pesan['konteks'] }}</p>@endif
                </div>
            @else
                <div class="agen-masuk max-w-2xl rounded-2xl bg-white p-4 text-sm shadow-sm" style="--d:{{ min($i, 8) * 60 }}ms">
                    <p class="flex items-center gap-2 text-xs font-bold tracking-wide text-slate-400 uppercase"><span class="maskot-agen" style="width:28px;height:28px" aria-hidden="true"></span>Chat Agen · {{ $pesan['mesin'] ?? 'Mesin lokal' }}</p>
                    <p class="mt-1 whitespace-pre-wrap">{{ $pesan['teks'] }}</p>
                    @include('partials.kartu-berkas', ['berkas' => $pesan['berkas'] ?? null])
                    @if (! empty($pesan['catatan_id']))
                        <form method="POST" action="/chat-agen/sisip" class="mt-3">@csrf
                            <input type="hidden" name="pesan_id" value="{{ $pesan['id'] ?? '' }}"><input type="hidden" name="indeks" value="{{ $i }}">
                            <input type="hidden" name="catatan_id" value="{{ $pesan['catatan_id'] }}">
                            <button class="rounded-xl bg-lp-primary px-3 py-2 text-xs font-semibold text-white">Setujui, sisipkan jawaban ke catatan</button>
                        </form>
                    @endif
                </div>
            @endif
        @empty
            <div class="rounded-2xl bg-white p-8 text-center shadow-sm">
                <p class="font-display font-semibold text-lp-deep">Mulai bertanya</p>
                <p class="mt-1 text-sm text-slate-500">Pilih catatan sebagai konteks, lalu tanya misalnya: ringkas catatan ini, apa tindak lanjutnya, berapa omzet 30 hari, atau stok apa yang kritis.</p>
            </div>
        @endforelse
    </section>

    <div id="berpikir-chat-agen" class="hidden">@include('partials.pill-berpikir')</div>
    <form method="POST" action="/chat-agen" data-berpikir class="rounded-2xl bg-white p-4 shadow-sm">@csrf<input type="hidden" name="chat_id" value="{{ $aktifId ?? '' }}">
        <label class="text-sm font-semibold">Konteks catatan, opsional
            <select name="catatan_id" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 font-normal">
                <option value="">Tanpa konteks, cari di semua catatan toko</option>
                @foreach ($catatans as $c)
                    <option value="{{ $c->id }}" @selected($konteks && $konteks->id === $c->id)>{{ $c->pin ? '📌 ' : '' }}{{ $c->judul }}</option>
                @endforeach
            </select>
        </label>
        <div class="mt-3 flex flex-wrap gap-1.5">
            @foreach (['Ringkas catatan ini', 'Berapa omzet 30 hari?', 'Pesanan hari ini berapa?', 'Stok apa yang kritis?', 'Buatin pdfnya ringkasan laba omzet modal', 'Buatkan Word ringkasan laba'] as $contoh)
                <button type="button" class="tombol-alat" data-contoh="{{ $contoh }}">{{ $contoh }}</button>
            @endforeach
        </div>
        <div class="mt-3 flex gap-2">
            <input name="pesan" id="pesan-agen" required maxlength="2000" placeholder="Tanya Chat Agen..." class="min-w-0 flex-1 rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
            <button class="rounded-xl bg-lp-primary px-5 py-2.5 text-sm font-semibold text-white">Kirim</button>
        </div>
    </form>
</div>
<script>
document.querySelectorAll('form[data-berpikir]').forEach(function (form) {
    form.addEventListener('submit', function () {
        var pill = document.getElementById('berpikir-chat-agen');
        if (pill) { pill.classList.remove('hidden'); pill.scrollIntoView({behavior: 'smooth', block: 'center'}); }
        var tombol = form.querySelector('button[type="submit"], button:not([type])');
        form.querySelectorAll('button').forEach(function (b) { if (b.textContent.trim() === 'Kirim') { b.disabled = true; b.textContent = 'Mikir...'; } });
    });
});
document.querySelectorAll('[data-contoh]').forEach(function (b) {
    b.addEventListener('click', function () { document.getElementById('pesan-agen').value = b.dataset.contoh; document.getElementById('pesan-agen').focus(); });
});
</script>
@endsection
