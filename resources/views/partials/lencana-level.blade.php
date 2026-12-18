{{-- Lencana level pembeli dari pesanan selesai dan hemat nego (data server). --}}
<div class="rounded-2xl border border-slate-200 bg-white p-4">
    <div class="flex items-center gap-3">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-lp-sidebar text-lp-sky">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15a6 6 0 100-12 6 6 0 000 12zm-3.5.5L7 21l5-2.6L17 21l-1.5-5.5M9.5 9l1.8 1.8L15 7"/></svg>
        </span>
        <div class="min-w-0 leading-tight">
            <p class="text-[11px] font-bold tracking-[0.14em] text-lp-deep">LEVEL PEMBELI {{ $level['tingkat'] }}</p>
            <p class="font-display truncate text-base font-semibold text-lp-ink">{{ $level['nama'] }}</p>
        </div>
        <span class="tnum ml-auto shrink-0 rounded-full bg-lp-sky/20 px-2.5 py-1 text-xs font-semibold text-lp-deep">{{ $level['selesai'] }} selesai · hemat Rp{{ number_format($level['hemat'], 0, ',', '.') }}</span>
    </div>
    @if ($level['berikutnya'])
        <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100">
            <div class="h-full rounded-full bg-lp-primary" style="width: {{ $level['progres'] }}%"></div>
        </div>
        <p class="mt-1.5 text-xs text-slate-500">Menuju <b class="text-lp-deep">{{ $level['berikutnya'] }}</b>: {{ $level['syarat'] }}. Level dihitung dari pesanan selesai dan hemat nego pesanan selesai.</p>
    @else
        <p class="mt-2 text-xs text-slate-500">Level tertinggi. Dihitung dari pesanan selesai dan hemat nego pesanan selesai.</p>
    @endif
</div>
