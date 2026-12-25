{{-- Panel riwayat chat minimalis: bisa dibuka dan ditutup, cari, pin, ganti nama, arsip, hapus. --}}
<div class="mb-3">
    <button type="button" data-panel-toggle class="btn-press inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-3.5 py-1.5 text-[13px] font-semibold text-lp-deep shadow-sm">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h10"/></svg>
        Chats
    </button>
    <aside data-panel-chat class="mt-2 hidden w-full max-w-sm rounded-3xl border border-slate-200 bg-white p-4 shadow-md">
        <div class="flex items-center gap-2">
            <input type="search" data-cari-chat placeholder="Cari obrolan" class="w-full rounded-full border border-slate-200 bg-lp-bg/60 px-4 py-2.5 text-sm outline-none placeholder:text-slate-400 focus:border-lp-sky focus:bg-white">
            <form method="POST" action="{{ $baru }}">@csrf
                <button title="Chat baru" aria-label="Chat baru" class="btn-press lp-tombol-ikon-tengah flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-lp-primary p-0 leading-none text-white"><svg class="lp-ikon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M12 5v14M5 12h14"/></svg></button>
            </form>
        </div>
        <p class="mt-3 px-1 text-[11px] font-bold tracking-wide text-slate-400 uppercase">Riwayat obrolan</p>
        <div class="mt-1 space-y-0.5">
            @forelse (($chats ?? []) as $c)
                <div data-item-chat class="group flex items-center gap-1 rounded-2xl px-3 py-2.5 {{ ($aktifId ?? null) === $c['id'] ? 'bg-lp-sky/20' : 'hover:bg-lp-bg' }} {{ ($c['arsip'] ?? false) ? 'opacity-50' : '' }}">
                    <a href="{{ $buka }}/{{ $c['id'] }}" class="min-w-0 flex-1 truncate text-sm {{ ($aktifId ?? null) === $c['id'] ? 'font-semibold text-lp-deep' : 'text-slate-700' }}">
                        @if ($c['pin'] ?? false)<span class="text-lp-primary">📌</span>@endif {{ $c['judul'] }}
                        <span class="block truncate text-xs font-normal text-slate-400">{{ ($aktifId ?? null) === $c['id'] ? 'Sedang dibuka · ' : '' }}{{ $c['konteks'] ?? 'Nara' }} · {{ $c['jumlah_pesan'] ?? 0 }} pesan · {{ $c['diperbarui'] ?? '' }}</span>
                    </a>
                    <details class="relative shrink-0">
                        <summary class="cursor-pointer list-none rounded-full px-2 py-0.5 text-slate-400 transition hover:bg-white hover:text-lp-deep">•••</summary>
                        <div class="absolute right-0 z-20 mt-1.5 w-48 rounded-2xl border border-slate-200 bg-white p-1.5 shadow-xl">
                            <form method="POST" action="{{ $ubah }}/{{ $c['id'] }}">@csrf<input type="hidden" name="aksi" value="pin">
                                <button class="w-full rounded-xl px-3 py-2 text-left text-sm whitespace-nowrap text-slate-700 hover:bg-lp-bg">{{ ($c['pin'] ?? false) ? 'Lepas pin' : 'Pin' }}</button></form>
                            <form method="POST" action="{{ $ubah }}/{{ $c['id'] }}" onsubmit="var j=prompt('Nama obrolan baru', @js($c['judul'])); if(!j) return false; this.judul.value=j;">@csrf
                                <input type="hidden" name="aksi" value="nama"><input type="hidden" name="judul" value="">
                                <button class="w-full rounded-xl px-3 py-2 text-left text-sm whitespace-nowrap text-slate-700 hover:bg-lp-bg">Ganti nama</button></form>
                            <form method="POST" action="{{ $ubah }}/{{ $c['id'] }}">@csrf<input type="hidden" name="aksi" value="arsip">
                                <button class="w-full rounded-xl px-3 py-2 text-left text-sm whitespace-nowrap text-slate-700 hover:bg-lp-bg">{{ ($c['arsip'] ?? false) ? 'Buka arsip' : 'Arsipkan' }}</button></form>
                            <form method="POST" action="{{ $hapus }}/{{ $c['id'] }}" onsubmit="return confirm('Hapus riwayat chat ini?')">@csrf
                                <button class="w-full rounded-xl px-3 py-2 text-left text-sm font-medium whitespace-nowrap text-lp-deep hover:bg-lp-bg">Hapus</button></form>
                        </div>
                    </details>
                </div>
            @empty
                <p class="px-2 py-2 text-sm text-slate-400">Belum ada obrolan. Mulai dengan tombol +.</p>
            @endforelse
        </div>
        <p class="mt-2 px-1 text-[11px] text-slate-400">Obrolan tersimpan untuk akun ini. Pin yang penting, arsipkan yang selesai.</p>
    </aside>
</div>
<script>
(function () {
    var tombol = document.querySelector('[data-panel-toggle]');
    var panel = document.querySelector('[data-panel-chat]');
    if (tombol && panel) tombol.addEventListener('click', function () { panel.classList.toggle('hidden'); });
    var cari = document.querySelector('[data-cari-chat]');
    if (cari) cari.addEventListener('input', function () {
        var q = cari.value.toLowerCase();
        document.querySelectorAll('[data-item-chat]').forEach(function (item) {
            item.style.display = item.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    });
})();
</script>
