@extends('layouts.console')
@section('content')
@php
    $awal = $bulan->copy()->startOfWeek(\Carbon\Carbon::MONDAY);
    $akhir = $bulan->copy()->endOfMonth()->endOfWeek(\Carbon\Carbon::SUNDAY);
@endphp
<div class="rise space-y-4">
    <header class="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-white p-4 shadow-sm sm:p-5">
        <div><h1 class="font-display text-lg font-bold text-lp-deep">Kalender tugas dan pengingat</h1>
        <p class="text-sm text-slate-500">Pengingat berulang diproyeksikan dari data catatan toko kamu.</p></div>
        <div class="flex items-center gap-2">
            <a href="/catatan/kalender?bulan={{ $bulan->copy()->subMonth()->format('Y-m') }}" class="rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold">@include('partials.ikon-dropdown', ['nama' => 'kiri', 'kelas' => 'ikon-chevron-tautan']) Bulan lalu</a>
            <span class="font-display min-w-32 text-center font-bold text-lp-deep">{{ $bulan->translatedFormat('F Y') }}</span>
            <a href="/catatan/kalender?bulan={{ $bulan->copy()->addMonth()->format('Y-m') }}" class="rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold">Bulan depan @include('partials.ikon-dropdown', ['nama' => 'kanan', 'kelas' => 'ikon-chevron-tautan'])</a>
            <a href="/catatan" class="rounded-xl bg-lp-primary px-3.5 py-2 text-sm font-semibold text-white">Semua catatan</a>
        </div>
    </header>
    <section class="overflow-x-auto rounded-2xl bg-white p-3 shadow-sm sm:p-4" aria-label="Kalender {{ $bulan->translatedFormat('F Y') }}">
        <div class="grid min-w-[720px] grid-cols-7 gap-1.5">
            @foreach (['Sen','Sel','Rab','Kam','Jum','Sab','Min'] as $hari)
                <div class="px-2 py-1 text-center text-[11px] font-bold tracking-wide text-slate-400 uppercase">{{ $hari }}</div>
            @endforeach
            @for ($d = $awal->copy(); $d->lte($akhir); $d->addDay())
                <div class="min-h-24 rounded-xl border p-2 {{ $d->month === $bulan->month ? 'border-slate-100 bg-white' : 'border-transparent bg-lp-bg/60 text-slate-300' }} {{ $d->isToday() ? 'ring-2 ring-lp-primary' : '' }}">
                    <p class="text-[13px] font-bold {{ $d->isToday() ? 'text-lp-primary' : 'text-lp-deep' }}">{{ $d->day }}</p>
                    @foreach (($acara[$d->toDateString()] ?? []) as $a)
                        <a href="{{ $a['url'] }}" class="mt-1 block rounded-lg bg-lp-sky/20 px-2 py-1 text-[11px] leading-tight font-semibold text-lp-deep hover:bg-lp-sky/35">
                            {{ $a['judul'] }}<span class="block font-normal text-slate-500">{{ $a['jenis'] }}</span></a>
                    @endforeach
                </div>
            @endfor
        </div>
    </section>
</div>
@endsection
