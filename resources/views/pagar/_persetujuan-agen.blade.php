@php
    $jenisPersetujuan = \App\Support\PengaturanPersetujuanAgen::JENIS;
    $modePersetujuan = \App\Support\PengaturanPersetujuanAgen::MODES;
    $presetPersetujuan = \App\Support\PengaturanPersetujuanAgen::PRESET;
@endphp
<section class="mb-4 rounded-2xl bg-white p-4 shadow-sm sm:p-6" aria-labelledby="judul-persetujuan-agen">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="max-w-2xl">
            <p class="text-xs font-bold tracking-wide text-lp-primary uppercase">Pengaturan Nara</p>
            <h2 id="judul-persetujuan-agen" class="font-display mt-1 text-xl font-bold text-lp-deep">Siapa yang memutuskan persetujuan?</h2>
            <p class="mt-1 text-sm leading-relaxed text-slate-500">Lempar keputusan rutin ke Nara dalam batasmu, atau tetap tanya kamu dulu. Pagar server tidak bisa dilanggar, refund tetap keputusanmu dan nilai di atas Rp500.000 selalu kembali ke kamu.</p>
        </div>
        <div class="flex rounded-full bg-lp-bg p-1" role="group" aria-label="Preset persetujuan Nara">
            @foreach ($presetPersetujuan as $kunciPreset => $preset)
                <button type="button" data-preset-persetujuan="{{ $kunciPreset }}" class="rounded-full px-3 py-2 text-xs font-bold text-lp-deep transition hover:bg-white focus-visible:outline-2 focus-visible:outline-lp-primary">{{ $preset['label'] }}</button>
            @endforeach
        </div>
    </div>

    <form method="POST" action="/pagar/persetujuan-agen" class="mt-5" data-form-persetujuan-agen>
        @csrf
        <div class="grid gap-3 lg:grid-cols-2">
            @foreach ($jenisPersetujuan as $jenis => [$labelJenis, $catatanJenis])
                <article class="rounded-2xl border border-lp-sky/50 bg-lp-bg/60 p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="font-bold text-lp-deep">{{ $labelJenis }}</h3>
                            <p class="mt-1 text-xs leading-relaxed text-slate-500">{{ $catatanJenis }}</p>
                        </div>
                        @if ($jenis === 'refund')
                            <span class="shrink-0 rounded-full bg-lp-deep px-2.5 py-1 text-[11px] font-bold text-white">Terkunci manusia</span>
                        @endif
                    </div>
                    <div class="mt-3 grid gap-3 sm:grid-cols-[1fr_150px]">
                        <label class="block text-xs font-bold text-slate-600">Keputusan
                            <select name="modes[{{ $jenis }}]" data-mode-persetujuan="{{ $jenis }}" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-semibold text-lp-deep">
                                @foreach ($modePersetujuan as $mode => $labelMode)
                                    @php $terkunci = ($jenis === 'refund' && in_array($mode, ['auto','reject'], true)) || ($jenis === 'complaint' && in_array($mode, ['auto','reject'], true)); @endphp
                                    <option value="{{ $mode }}" @selected(old('modes.'.$jenis, $persetujuanAgen['modes'][$jenis]) === $mode) @disabled($terkunci)>{{ $labelMode }}{{ $terkunci ? ' (terkunci)' : '' }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block text-xs font-bold text-slate-600">Batas nilai (Rp)
                            <input type="number" name="limits[{{ $jenis }}]" data-batas-persetujuan="{{ $jenis }}" min="0" max="500000" step="1000" value="{{ old('limits.'.$jenis, $persetujuanAgen['limits'][$jenis]) }}" class="tnum mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-semibold text-lp-deep">
                        </label>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-4 rounded-2xl border-2 border-lp-sky bg-white p-4" aria-live="polite">
            <p class="font-bold text-lp-deep">Pratinjau dampak sebelum simpan</p>
            <ul class="mt-2 grid gap-2 text-sm text-slate-600 md:grid-cols-2" data-pratinjau-persetujuan>
                @foreach ($dampakPersetujuan as $dampak)
                    <li class="rounded-xl bg-lp-bg px-3 py-2"><strong class="text-lp-deep">{{ $dampak['label'] }}:</strong> {{ $dampak['teks'] }}</li>
                @endforeach
            </ul>
            <label class="mt-3 flex items-start gap-2 text-sm font-semibold text-lp-deep">
                <input type="checkbox" name="paham_dampak" value="1" required class="mt-0.5 h-4 w-4 accent-lp-primary">
                Saya paham dampaknya dan pagar keras server tetap berlaku.
            </label>
        </div>
        <div class="mt-4 flex justify-end">
            <button class="btn-press w-full rounded-xl bg-lp-primary px-5 py-3 font-bold text-white shadow-lg hover:bg-lp-deep sm:w-auto">Simpan pengaturan persetujuan</button>
        </div>
    </form>
</section>
<script>
(() => {
    const form = document.querySelector('[data-form-persetujuan-agen]');
    if (!form) return;
    const preset = @json(collect($presetPersetujuan)->map(fn ($p) => $p['modes']));
    const labelJenis = @json(collect($jenisPersetujuan)->map(fn ($j) => $j[0]));
    const rp = n => 'Rp' + Number(n || 0).toLocaleString('id-ID');
    const teks = (jenis, mode, batas) => {
        if (jenis === 'refund') return 'Selalu masuk antrean pemilik. Nara hanya merangkum.';
        if (jenis === 'complaint' && mode === 'nara') return 'Nara merangkum dan memberi rekomendasi, pemilik memutuskan.';
        if (mode === 'ask') return 'Selalu masuk Antrean Persetujuan pemilik.';
        if (mode === 'reject') return 'Ditolak sopan tanpa menunggu pemilik, tetap tercatat di audit.';
        if (jenis === 'below_floor' && mode === 'nara') return `Nara counter pada batas harga pemilik sampai ${rp(batas)}, tidak pernah di bawahnya.`;
        if (jenis === 'below_floor') return `Deal dibuat pada batas harga pemilik sampai ${rp(batas)}, tidak pernah di bawahnya.`;
        if (jenis === 'coupon_rescue') return 'Kupon penyelamat aktif sendiri hanya di dalam pagar kupon pemilik.';
        if (jenis === 'catalog') return 'Rapian katalog diterapkan sendiri sesudah cek keamanan isi.';
        return `Diputuskan sendiri sampai ${rp(batas)}. Di atas itu kembali ke pemilik.`;
    };
    const gambar = () => {
        const ul = form.querySelector('[data-pratinjau-persetujuan]');
        ul.replaceChildren(...Object.keys(labelJenis).map(jenis => {
            const li = document.createElement('li');
            li.className = 'rounded-xl bg-lp-bg px-3 py-2';
            const kuat = document.createElement('strong');
            kuat.className = 'text-lp-deep'; kuat.textContent = labelJenis[jenis] + ': ';
            li.append(kuat, document.createTextNode(teks(jenis,
                form.querySelector(`[data-mode-persetujuan="${jenis}"]`).value,
                form.querySelector(`[data-batas-persetujuan="${jenis}"]`).value)));
            return li;
        }));
    };
    form.addEventListener('change', gambar); form.addEventListener('input', gambar);
    document.querySelectorAll('[data-preset-persetujuan]').forEach(tombol => tombol.addEventListener('click', () => {
        Object.entries(preset[tombol.dataset.presetPersetujuan]).forEach(([jenis, mode]) => {
            form.querySelector(`[data-mode-persetujuan="${jenis}"]`).value = mode;
        });
        gambar();
    }));
    gambar();
})();
</script>
