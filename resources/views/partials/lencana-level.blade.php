{{-- Lencana level pembeli dari pesanan selesai dan hemat nego (data server). Ketuk untuk tab peringkat. --}}
<a href="/toko/pengaturan/level" class="block rounded-3xl border border-slate-200/80 bg-white p-4 shadow-sm shadow-slate-100 transition hover:border-lp-sky" aria-label="Lihat peringkat Level Pembeli">
    <div class="flex flex-wrap items-center gap-3">
        <img src="{{ \App\Support\LencanaLevelGambar::untuk($level['tingkat']) }}" alt="Lencana {{ $level['nama'] }}" class="ikon-lingkaran h-12 w-12 shrink-0 rounded-full">
        <div class="min-w-0 flex-1 basis-40 leading-tight">
            <p class="text-[11px] font-bold tracking-[0.14em] text-lp-deep">LEVEL PEMBELI {{ $level['tingkat'] }}</p>
            <p class="font-display break-words text-base font-semibold leading-snug text-lp-ink">{{ $level['nama'] }}</p>
        </div>
        <span class="tnum order-3 w-full shrink-0 rounded-full bg-lp-sky/20 px-2.5 py-1 text-center text-xs font-semibold text-lp-deep sm:order-none sm:w-auto">{{ $level['selesai'] }} selesai · hemat Rp{{ number_format($level['hemat'], 0, ',', '.') }}</span>
        <span class="hidden shrink-0 text-slate-300 sm:block" aria-hidden="true">›</span>
    </div>
    @if ($level['berikutnya'])
        <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100">
            <div class="h-full rounded-full bg-lp-primary" style="width: {{ $level['progres'] }}%"></div>
        </div>
        <p class="mt-1.5 text-xs leading-relaxed text-slate-500">Menuju <b class="text-lp-deep">{{ $level['berikutnya'] }}</b>: {{ $level['syarat'] }}. Ketuk untuk melihat semua peringkat dan benefitnya.</p>
    @else
        <p class="mt-2 text-xs leading-relaxed text-slate-500">Level tertinggi. Ketuk untuk melihat semua peringkat dan benefitnya.</p>
    @endif
</a>
