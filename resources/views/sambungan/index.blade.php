@extends('layouts.console')
@section('content')
@php
    $meta = [
        'telegram' => ['Telegram Bot', 'Perintah ringkasan, pesanan, stok, bantuan, dan tombol Setujui atau Tolak antrean oleh pemilik.'],
        'discord' => ['Discord Webhook', 'Notifikasi antrean dan uji kirim ke channel Discord. Webhook tersimpan terenkripsi, tampil tersamar.'],
        'whatsapp' => ['WhatsApp', 'Fondasi demo jujur. WhatsApp Business API belum aktif, belum ada pesan terkirim.'],
    ];
    $kodeFlash = session('kode_sambungan');
@endphp
<div class="rise rounded-2xl bg-white p-6 shadow-sm">
    <p class="font-display text-lg font-bold text-lp-deep">Pusat Sambungan</p>
    <p class="mt-1 text-sm leading-relaxed text-slate-500">Hubungkan Telegram, Discord, dan fondasi WhatsApp untuk {{ $toko->name }}. Notifikasi menghormati saklar dan jam tenang. Refund, komplain, harga di bawah batas, dan pesanan besar tetap keputusan manusia.</p>
    @if ($kodeFlash)
        <div class="mt-4 rounded-2xl border border-lp-sky bg-lp-sky/15 p-4">
            <p class="text-sm font-semibold text-lp-deep">Kode {{ ucfirst($kodeFlash['channel']) }} sekali pakai, berlaku 10 menit</p>
            <p class="tnum mt-1 font-mono text-2xl font-bold tracking-widest text-lp-deep">{{ $kodeFlash['kode'] }}</p>
            <p class="mt-1 text-xs text-slate-500">Kode hanya tampil sekali ini. Telegram kirim /start KODE ke bot. WhatsApp kirim kode ke nomor bisnis saat API aktif.</p>
        </div>
    @endif
</div>
<div class="mt-4 grid gap-4 xl:grid-cols-3">
@foreach ($meta as $channel => [$judul, $keterangan])
    @php $s = $sambungan[$channel]; @endphp
    <section class="rise rounded-2xl bg-white p-5 shadow-sm" data-sambungan="{{ $channel }}">
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="font-display font-bold text-lp-deep">{{ $judul }}</p>
                <p class="mt-1 text-sm leading-relaxed text-slate-500">{{ $keterangan }}</p>
            </div>
            <span class="shrink-0 rounded-full px-3 py-1 text-xs font-bold {{ $s->status === 'terhubung' ? 'bg-lp-green/25 text-lp-deep' : 'bg-lp-sky/20 text-lp-deep' }}">{{ $s->labelStatus() }}</span>
        </div>
        <dl class="mt-4 space-y-2 text-sm">
            @if ($channel === 'telegram')
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Token bot env</dt><dd class="font-semibold">{{ $telegramSiap ? 'Siap di server' : 'Belum diatur' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Chat pemilik</dt><dd class="font-semibold">{{ $s->external_label ?: 'Belum terhubung' }}</dd></div>
                <p class="rounded-xl bg-lp-bg p-3 text-xs leading-relaxed text-slate-500">Webhook siap di /api/webhook/telegram. Perintah /ringkasan /pesanan /stok /bantuan. Tombol antrean hanya sah dari chat pemilik terhubung.</p>
            @elseif ($channel === 'discord')
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Webhook</dt><dd class="tnum truncate font-mono text-xs font-semibold">{{ $s->webhookTersamar() ?: 'Belum tersimpan' }}</dd></div>
                <form method="POST" action="/sambungan/discord" class="space-y-2">
                    @csrf
                    <input type="url" name="webhook_url" required placeholder="https://discord.com/api/webhooks/..." class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm" autocomplete="off">
                    <button class="w-full rounded-full bg-lp-primary px-4 py-2.5 text-sm font-bold text-white hover:bg-lp-deep">Hubungkan Discord</button>
                </form>
            @else
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Business API</dt><dd class="font-semibold">{{ $whatsappSiap ? 'Kredensial env terdeteksi' : 'Belum aktif' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Nomor tercatat</dt><dd class="font-semibold">{{ $s->external_label ?: 'Belum ada' }}</dd></div>
                <p class="rounded-xl bg-lp-sky/15 p-3 text-xs leading-relaxed text-lp-deep">Demo jujur: uji kirim dicatat di jurnal, tidak diklaim terkirim ke WhatsApp.</p>
            @endif
            @if ($s->terakhir_uji_pada)
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Uji terakhir</dt><dd class="tnum font-semibold">{{ $s->terakhir_uji_pada->translatedFormat('d M H:i') }}</dd></div>
            @endif
        </dl>
        <form method="POST" action="/sambungan/{{ $channel }}/pengaturan" class="mt-4 space-y-3 border-t border-slate-100 pt-4">
            @csrf
            <label class="flex items-center justify-between gap-3 text-sm font-medium">
                Notifikasi aktif
                <input type="checkbox" name="notifikasi_aktif" value="1" @checked($s->notifikasi_aktif) class="h-5 w-5 rounded">
            </label>
            <div class="grid grid-cols-2 gap-2">
                <label class="text-xs font-medium text-slate-500">Jam tenang mulai
                    <input type="time" name="jam_tenang_mulai" value="{{ $s->jam_tenang_mulai ? substr($s->jam_tenang_mulai, 0, 5) : '' }}" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </label>
                <label class="text-xs font-medium text-slate-500">Jam tenang selesai
                    <input type="time" name="jam_tenang_selesai" value="{{ $s->jam_tenang_selesai ? substr($s->jam_tenang_selesai, 0, 5) : '' }}" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </label>
            </div>
            <button class="w-full rounded-full border border-lp-primary px-4 py-2 text-sm font-bold text-lp-deep hover:bg-lp-sky/15">Simpan pengaturan</button>
        </form>
        <div class="mt-3 grid grid-cols-2 gap-2">
            @if ($channel !== 'discord')
                <form method="POST" action="/sambungan/{{ $channel }}/kode">@csrf<button class="w-full rounded-full bg-lp-primary px-3 py-2.5 text-sm font-bold text-white hover:bg-lp-deep">Buat kode</button></form>
            @endif
            <form method="POST" action="/sambungan/{{ $channel }}/uji" class="{{ $channel === 'discord' ? 'col-span-1' : '' }}">@csrf<button class="w-full rounded-full border border-lp-primary px-3 py-2.5 text-sm font-bold text-lp-deep hover:bg-lp-sky/15">Uji kirim</button></form>
            <form method="POST" action="/sambungan/{{ $channel }}/putuskan" onsubmit="return confirm('Putuskan sambungan {{ $judul }}?')">@csrf<button class="w-full rounded-full border border-slate-300 px-3 py-2.5 text-sm font-bold text-slate-600 hover:bg-slate-50">Putuskan</button></form>
        </div>
    </section>
@endforeach
</div>
<div class="rise mt-4 rounded-2xl bg-white p-6 shadow-sm">
    <p class="font-display font-bold text-lp-deep">Jurnal Sambungan</p>
    <div class="mt-3 divide-y divide-slate-100">
        @forelse ($jurnal as $j)
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 py-3 text-sm">
                <span class="rounded-full bg-lp-sky/20 px-2.5 py-0.5 text-xs font-bold text-lp-deep">{{ ucfirst($j->channel) }}</span>
                <span class="font-semibold">{{ $j->aksi }}</span>
                <span class="text-slate-500">{{ $j->pesan }}</span>
                <span class="tnum ml-auto text-xs text-slate-400">{{ $j->created_at->translatedFormat('d M H:i:s') }}</span>
            </div>
        @empty
            <p class="py-3 text-sm text-slate-500">Belum ada aktivitas sambungan.</p>
        @endforelse
    </div>
</div>
@endsection
