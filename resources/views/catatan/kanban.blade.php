@extends('layouts.console')
@section('content')
<div class="rise space-y-4">
    <header class="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-white p-4 shadow-sm sm:p-5">
        <div><h1 class="font-display text-lg font-bold text-lp-deep">Kanban tugas catatan</h1>
        <p class="text-sm text-slate-500">Pindah status tugas langsung dari papan. Semua tugas berasal dari catatan toko kamu.</p></div>
        <div class="flex gap-2">
            <a href="/catatan/kalender" class="rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-semibold text-lp-deep">Kalender</a>
            <a href="/catatan" class="rounded-xl bg-lp-primary px-3.5 py-2.5 text-sm font-semibold text-white">Semua catatan</a>
        </div>
    </header>
    <div class="grid items-start gap-4 md:grid-cols-3">
        @foreach (['belum' => 'Belum dikerjakan', 'proses' => 'Sedang proses', 'selesai' => 'Selesai'] as $status => $judulKolom)
            <section class="rounded-2xl bg-white p-3 shadow-sm" aria-label="Kolom {{ $judulKolom }}">
                <div class="flex items-center justify-between px-1">
                    <h2 class="font-display text-sm font-bold text-lp-deep">{{ $judulKolom }}</h2>
                    <span class="rounded-full bg-lp-bg px-2 py-0.5 text-xs font-bold text-lp-deep">{{ $kolom[$status]->count() }}</span>
                </div>
                <div class="mt-3 space-y-2.5">
                    @forelse ($kolom[$status] as $t)
                        <article class="rounded-xl border border-slate-100 bg-lp-bg/50 p-3">
                            <a href="/catatan/{{ $t['catatan']->id }}" class="font-semibold text-lp-deep hover:underline">{{ $t['teks'] }}</a>
                            <p class="mt-1 text-xs text-slate-500">{{ $t['catatan']->judul }}{{ $t['tempo'] ? ' · tempo ' . $t['tempo'] : '' }}</p>
                            <div class="mt-2.5 flex flex-wrap gap-1.5">
                                @foreach (['belum' => 'Belum', 'proses' => 'Proses', 'selesai' => 'Selesai'] as $tujuan => $labelTujuan)
                                    @if ($tujuan !== $status)
                                        <form method="POST" action="/catatan/{{ $t['catatan']->id }}/tugas/status">@csrf
                                            <input type="hidden" name="indeks" value="{{ $t['indeks'] }}">
                                            <input type="hidden" name="status" value="{{ $tujuan }}">
                                            <button class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-lp-deep">Ke {{ $labelTujuan }}</button>
                                        </form>
                                    @endif
                                @endforeach
                            </div>
                        </article>
                    @empty
                        <p class="rounded-xl border border-dashed border-slate-200 p-4 text-center text-xs text-slate-400">Tidak ada tugas di kolom ini.</p>
                    @endforelse
                </div>
            </section>
        @endforeach
    </div>
</div>
@endsection
