<form method="POST" action="/keluar" onsubmit="return confirm('Keluar dari akun LapakPilot?')" class="mt-4">
    @csrf
    <button class="btn-press flex w-full items-center gap-3.5 rounded-3xl border border-slate-200/80 bg-white px-5 py-4 text-left shadow-sm shadow-slate-100 transition hover:border-lp-sky hover:bg-lp-sky/10">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-lp-sky/20 text-lp-deep">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 4h3a2 2 0 012 2v12a2 2 0 01-2 2h-3M10 8l4 4-4 4M14 12H3"/></svg>
        </span>
        <span class="min-w-0 flex-1 leading-tight">
            <span class="block font-display text-sm font-semibold text-lp-ink">Keluar akun</span>
            <span class="mt-0.5 block text-[13px] text-slate-500">Akhiri sesi masuk di perangkat ini.</span>
        </span>
        <span class="shrink-0 text-slate-300" aria-hidden="true">›</span>
    </button>
</form>
