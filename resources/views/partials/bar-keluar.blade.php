<form method="POST" action="/keluar" onsubmit="return confirm('Keluar dari akun LapakPilot?')" class="mt-6">
    @csrf
    <button class="btn-press flex w-full items-center gap-4 rounded-3xl border border-slate-200/80 bg-white px-5 py-5 sm:px-6 text-left shadow-sm shadow-slate-100 transition hover:border-lp-sky hover:bg-lp-sky/10">
        @include('partials.ikon-pengaturan', ['nama' => 'keluar', 'class' => 'h-12 w-12'])
        <span class="min-w-0 flex-1 leading-tight">
            <span class="block font-display text-base font-semibold text-lp-ink">Keluar akun</span>
            <span class="mt-1 block text-[13px] leading-relaxed text-slate-500">Akhiri sesi masuk di perangkat ini.</span>
        </span>
        <span class="shrink-0 text-slate-300" aria-hidden="true">@include('partials.ikon-dropdown', ['nama' => 'kanan', 'kelas' => 'ikon-chevron-tautan'])</span>
    </button>
</form>
