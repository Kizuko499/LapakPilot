<div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-lp-sky/50 bg-lp-sky/15 px-4 py-3">
    <p class="min-w-0 text-sm text-lp-deep"><strong>Satu pintu Nara.</strong> {{ $teks ?? 'Perintah, status, dan hasil pekerjaan ini lewat chat Nara dengan konteks tab aktif.' }}</p>
    <a href="?nara=1&perintah={{ urlencode($perintah ?? 'Status pekerjaan Nara di tab ini') }}&kirim=1"
        data-buka-nara data-perintah-nara="{{ $perintah ?? 'Status pekerjaan Nara di tab ini' }}" data-kirim-nara="1"
        class="btn-press shrink-0 rounded-full bg-lp-primary px-4 py-2 text-sm font-semibold text-white hover:bg-lp-deep">Tanya Nara</a>
</div>
