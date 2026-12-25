@php
    $saringNego = $saringNego ?? ['q' => '', 'status' => 'semua', 'urut' => 'terbaru', 'halaman' => 1];
    $totalRiwayat = $riwayatNego?->total() ?? 0;
    $tertampilRiwayat = $riwayatNego?->count() ?? 0;
@endphp
<div data-riwayat-nego data-url="/pesanan/{{ $o->id }}/riwayat-chat" class="mt-3">
    <form data-riwayat-form class="rounded-2xl border border-slate-200/80 bg-lp-bg p-2.5" aria-label="Bar riwayat nego dan chat">
        <label class="sr-only" for="cari-nego-{{ $o->id }}">Cari isi chat atau pengirim</label>
        <div class="relative min-w-0">
            <span aria-hidden="true" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-slate-400">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            </span>
            <input id="cari-nego-{{ $o->id }}" name="q_nego" type="search" value="{{ $saringNego['q'] }}" maxlength="80"
                placeholder="Cari isi chat atau pengirim" autocomplete="off"
                class="h-10 w-full min-w-0 rounded-full border border-slate-200 bg-white pr-3 pl-9 text-sm text-lp-ink outline-none placeholder:text-slate-400 focus:border-lp-primary">
        </div>
        <div class="mt-2 grid grid-cols-2 gap-2">
            <label class="min-w-0">
                <span class="sr-only">Saring status nego</span>
                <select name="status_nego" class="h-10 w-full min-w-0 truncate rounded-full border border-slate-200 bg-white px-3 text-[13px] font-medium text-lp-ink outline-none focus:border-lp-primary">
                    @foreach (\App\Support\RiwayatNegoChat::STATUS as $nilai => $label)
                        <option value="{{ $nilai }}" @selected($saringNego['status'] === $nilai)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="min-w-0">
                <span class="sr-only">Urutkan riwayat</span>
                <select name="urut_nego" class="h-10 w-full min-w-0 truncate rounded-full border border-slate-200 bg-white px-3 text-[13px] font-medium text-lp-ink outline-none focus:border-lp-primary">
                    @foreach (\App\Support\RiwayatNegoChat::URUT as $nilai => $label)
                        <option value="{{ $nilai }}" @selected($saringNego['urut'] === $nilai)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <div class="mt-2 flex min-h-6 items-center justify-between gap-3 px-1">
            <p data-riwayat-jumlah class="text-xs font-medium text-slate-500" aria-live="polite">
                {{ $totalRiwayat }} hasil{{ $totalRiwayat > $tertampilRiwayat ? ', tampil ' . $tertampilRiwayat : '' }}
            </p>
            <button type="button" data-riwayat-atur-ulang class="shrink-0 text-xs font-semibold text-lp-deep hover:underline">Atur ulang</button>
        </div>
    </form>

    <div data-riwayat-daftar class="riwayat-nego-scroll mt-3 max-h-80 space-y-2 overflow-y-auto pr-1" aria-live="polite">
        @include('pesanan._riwayat-chat-list')
    </div>

    <button type="button" data-riwayat-muat-lagi data-halaman="{{ $riwayatNego?->currentPage() ?? 1 }}"
        class="btn-press mt-3 w-full rounded-full border border-slate-200 px-4 py-2.5 text-sm font-semibold text-lp-deep disabled:cursor-wait disabled:opacity-60 {{ $riwayatNego && $riwayatNego->hasMorePages() ? '' : 'hidden' }}">
        Muat lagi
    </button>
    <p data-riwayat-gagal class="mt-2 hidden text-xs font-medium text-lp-deep" role="alert">Riwayat gagal dimuat. Coba lagi sebentar.</p>
</div>
