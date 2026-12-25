{{-- Alamat tersimpan langsung di profil: Rumah, Kos, Kantor, atau label lain. --}}
<div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-100">
    <div class="flex items-baseline justify-between gap-2">
        <p class="font-display text-base font-semibold text-lp-ink">Alamat tersimpan</p>
        <a href="/toko/pengaturan/alamat" class="text-xs font-semibold text-lp-deep">Halaman alamat</a>
    </div>
    <p class="mt-0.5 text-[13px] text-slate-500">Simpan alamat Rumah, Kos, atau Kantor. Alamat utama terisi otomatis saat checkout.</p>
    @forelse (($alamats ?? collect()) as $a)
        <div class="mt-3 rounded-2xl border {{ $a->utama ? 'border-lp-primary bg-lp-sky/10' : 'border-slate-200' }} p-4">
            <p class="flex flex-wrap items-center gap-2 text-sm font-semibold text-lp-ink">{{ $a->label }}
                @if ($a->utama)<span class="rounded-md bg-white px-2 py-0.5 text-[11px] font-semibold text-lp-deep">Utama</span>@endif
            </p>
            <p class="mt-1 text-sm leading-relaxed text-slate-600">{{ $a->alamat }}, {{ $a->kota }}{{ $a->provinsi ? ', ' . $a->provinsi : '' }}</p>
            <div class="mt-3 flex flex-wrap gap-2">
                @unless ($a->utama)
                <form method="POST" action="/toko/pengaturan/alamat/{{ $a->id }}/utama">@csrf
                    <button class="btn-press rounded-xl border border-lp-primary px-3 py-1.5 text-xs font-semibold text-lp-deep">Jadikan utama</button></form>
                @endunless
                <details class="w-full">
                    <summary class="cursor-pointer text-xs font-semibold text-lp-deep">Ubah alamat ini</summary>
                    <form method="POST" action="/toko/pengaturan/alamat/{{ $a->id }}/ubah" class="mt-2 grid gap-2 sm:grid-cols-2">@csrf
                        <input name="label" required maxlength="30" value="{{ $a->label }}" list="label-alamat" aria-label="Label alamat" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        <input name="kota" required maxlength="60" value="{{ $a->kota }}" aria-label="Kota" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        <input name="provinsi" maxlength="80" value="{{ $a->provinsi }}" aria-label="Provinsi" placeholder="Provinsi" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        <textarea name="alamat" required maxlength="300" rows="2" aria-label="Alamat lengkap" class="rounded-xl border border-slate-300 px-3 py-2 text-sm sm:col-span-2">{{ $a->alamat }}</textarea>
                        <button class="btn-press rounded-xl bg-lp-primary px-3 py-2 text-xs font-semibold text-white hover:bg-lp-deep sm:col-span-2">Simpan perubahan</button>
                    </form>
                </details>
                <form method="POST" action="/toko/pengaturan/alamat/{{ $a->id }}/hapus" onsubmit="return confirm('Hapus alamat {{ $a->label }}?')">@csrf
                    <button class="btn-press rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-600">Hapus</button></form>
            </div>
        </div>
    @empty
        <p class="mt-3 rounded-2xl bg-lp-sky/10 px-4 py-3 text-sm text-slate-600">Belum ada alamat tersimpan. Tambahkan alamat Rumah, Kos, atau Kantor di bawah.</p>
    @endforelse
    <form method="POST" action="/toko/pengaturan/alamat" class="mt-4 border-t border-slate-100 pt-4">
        @csrf
        <p class="text-sm font-semibold text-lp-ink">Tambah alamat</p>
        <div class="mt-2 flex flex-wrap gap-2">
            @foreach (['Rumah', 'Kos', 'Kantor'] as $labelCepat)
                <button type="button" data-label-alamat="{{ $labelCepat }}" class="btn-press rounded-full border border-lp-primary px-3.5 py-1.5 text-xs font-semibold text-lp-deep">{{ $labelCepat }}</button>
            @endforeach
        </div>
        <div class="mt-3 grid gap-3 sm:grid-cols-2">
            <label class="block"><span class="text-xs font-medium text-slate-500">Label</span>
                <input id="label-alamat-baru" name="label" required maxlength="30" placeholder="Rumah, Kos, Kantor" list="label-alamat" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></label>
            <label class="block"><span class="text-xs font-medium text-slate-500">Kota</span>
                <input name="kota" required maxlength="60" placeholder="Rembang" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></label>
            <label class="block"><span class="text-xs font-medium text-slate-500">Provinsi</span>
                <input name="provinsi" maxlength="80" placeholder="Jawa Tengah" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></label>
        </div>
        <datalist id="label-alamat"><option value="Rumah"></option><option value="Kos"></option><option value="Kantor"></option></datalist>
        <label class="mt-3 block"><span class="text-xs font-medium text-slate-500">Alamat lengkap</span>
            <textarea name="alamat" required maxlength="300" rows="2" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></textarea></label>
        <label class="mt-3 flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="utama" value="1" class="h-4 w-4 accent-lp-primary"> Jadikan alamat utama</label>
        <button class="btn-press mt-3 w-full rounded-xl bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white hover:bg-lp-deep sm:w-auto sm:px-8">Simpan alamat</button>
    </form>
    <script>
    document.querySelectorAll('[data-label-alamat]').forEach(function (t) {
        t.addEventListener('click', function () {
            var i = document.getElementById('label-alamat-baru');
            if (i) { i.value = t.dataset.labelAlamat; i.focus(); }
        });
    });
    </script>
</div>
