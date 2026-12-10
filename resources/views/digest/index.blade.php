@extends('layouts.console')
@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
    <p class="text-sm text-slate-500">Ringkasan otomatis mingguan tokomu, dibuat dari data pesanan dan kerja agen. Digest baru tersusun sendiri tiap Senin pukul 06.00, atau buat sekarang dari data terbaru.</p>
    <form method="POST" action="/digest/buat">@csrf
        <button class="btn-press rounded-lg bg-lp-primary px-3.5 py-2 text-sm font-semibold text-white">Buat Digest Minggu Ini</button>
    </form>
</div>
<div class="space-y-4">
    @forelse($digests as $d)
        <article class="rise rounded-xl bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="font-display font-semibold text-lp-deep">Minggu {{ $d->week_start->translatedFormat('d F Y') }}</p>
                <p class="tnum text-sm font-semibold text-slate-900">Rp{{ number_format($d->revenue, 0, ',', '.') }}</p>
            </div>
            <div class="mt-3 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                <div><p class="text-slate-400">Pesanan</p><p class="tnum font-semibold">{{ $d->orders_count }}</p></div>
                <div><p class="text-slate-400">Dibuat agen</p><p class="tnum font-semibold">{{ $d->agent_orders }}</p></div>
                <div><p class="text-slate-400">Eskalasi</p><p class="tnum font-semibold">{{ $d->escalations }}</p></div>
                <div><p class="text-slate-400">Menunggu keputusan</p><p class="tnum font-semibold">{{ $d->pending_approvals }}</p></div>
            </div>
            <p class="teks-baca mt-3 text-sm leading-relaxed text-slate-600">{{ $d->summary }}</p>
        </article>
    @empty
        <div class="rounded-xl bg-white p-6 text-center shadow-sm">
            <p class="font-semibold text-lp-deep">Belum ada digest</p>
            <p class="mt-1 text-sm text-slate-500">Tekan tombol Buat Digest Minggu Ini dan ringkasan pertama tokomu langsung tersusun dari data 7 hari terakhir.</p>
        </div>
    @endforelse
</div>
@endsection
