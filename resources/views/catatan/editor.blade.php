@extends('layouts.console')
@section('content')
<div class="rise space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <a href="/catatan" class="text-sm font-semibold text-lp-primary hover:underline">← Semua catatan</a>
        <div class="flex flex-wrap gap-1.5 text-xs font-semibold">
            <a class="rounded-lg bg-lp-primary px-3 py-2 text-white" href="/chat-agen?catatan={{ $catatan->id }}">Tanya Chat Agen tentang catatan ini</a>
            <a class="rounded-lg border border-slate-200 bg-white px-3 py-2" href="/catatan/{{ $catatan->id }}/presentasi">Presentasi slide</a>
            <form method="POST" action="/catatan/{{ $catatan->id }}/pin">@csrf<button class="rounded-lg border border-slate-200 bg-white px-3 py-2">{{ $catatan->pin ? 'Lepas pin' : 'Pin' }}</button></form>
            <form method="POST" action="/catatan/{{ $catatan->id }}/duplikat">@csrf<button class="rounded-lg border border-slate-200 bg-white px-3 py-2">Duplikat</button></form>
            <form method="POST" action="/catatan/{{ $catatan->id }}/template">@csrf<button class="rounded-lg border border-slate-200 bg-white px-3 py-2">{{ $catatan->is_template ? 'Bukan template lagi' : 'Jadikan template' }}</button></form>
            <form method="POST" action="/catatan/{{ $catatan->id }}/sampah" onsubmit="return confirm('Pindahkan catatan ini ke sampah?')">@csrf<button class="rounded-lg border border-slate-200 bg-white px-3 py-2">Ke sampah</button></form>
        </div>
    </div>
    @if (session('sukses'))<p class="rounded-xl bg-white p-3 text-sm font-medium text-lp-deep shadow-sm" role="status">{{ session('sukses') }}</p>@endif
    @if (session('galat'))<p class="rounded-xl bg-white p-3 text-sm font-medium text-lp-deep shadow-sm" role="alert">{{ session('galat') }}</p>@endif
    @if ($errors->any())<p class="rounded-xl bg-white p-3 text-sm font-medium text-lp-deep shadow-sm" role="alert">{{ $errors->first() }}</p>@endif

    @if ($usulan)
        <section class="rounded-2xl border-2 border-lp-sky bg-white p-5 shadow-sm" aria-label="Usulan AI menunggu persetujuan">
            <p class="font-display font-bold text-lp-deep">Usulan AI: {{ $usulan['aksi'] }} · {{ $usulan['mesin'] ?? '' }}</p>
            <p class="mt-1 text-sm text-slate-500">{{ $usulan['ringkasan'] ?? '' }} Belum diterapkan. Tinjau dulu, lalu setujui atau tolak.</p>
            @if (! empty($usulan['label']))<p class="mt-2 text-sm">Label usulan: <strong>{{ implode(', ', (array) $usulan['label']) }}</strong></p>@endif
            <p class="mt-2 text-sm">Judul usulan: <strong>{{ $usulan['judul'] ?? $catatan->judul }}</strong></p>
            <div class="isi-catatan mt-3 max-h-80 overflow-auto rounded-xl bg-lp-bg p-4 text-sm">{!! \App\Support\CatatanHtml::renderBlok($usulan['html'] ?? '', $toko) !!}</div>
            <div class="mt-3 flex gap-2">
                <form method="POST" action="/catatan/{{ $catatan->id }}/ai/setujui">@csrf<button class="rounded-xl bg-lp-primary px-4 py-2 text-sm font-semibold text-white">Setujui dan terapkan</button></form>
                <form method="POST" action="/catatan/{{ $catatan->id }}/ai/tolak">@csrf<button class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold">Tolak</button></form>
            </div>
        </section>
    @endif

    <form method="POST" action="/catatan/{{ $catatan->id }}" id="form-catatan" class="space-y-4">@csrf
        <section class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
            <input name="judul" value="{{ old('judul', $catatan->judul) }}" required maxlength="200" aria-label="Judul catatan"
                class="font-display w-full border-0 bg-transparent text-xl font-bold text-lp-deep sm:text-2xl outline-none">
            <div class="mt-3 flex flex-wrap gap-1.5" role="toolbar" aria-label="Alat editor">
                <button type="button" class="tombol-alat" data-perintah="bold"><strong>B</strong></button>
                <button type="button" class="tombol-alat" data-perintah="italic"><em>I</em></button>
                <button type="button" class="tombol-alat" data-perintah="underline"><u>U</u></button>
                <button type="button" class="tombol-alat" data-perintah="strikeThrough"><s>S</s></button>
                <button type="button" class="tombol-alat" data-blok="h1">Judul 1</button>
                <button type="button" class="tombol-alat" data-blok="h2">Judul 2</button>
                <button type="button" class="tombol-alat" data-blok="h3">Judul 3</button>
                <button type="button" class="tombol-alat" data-blok="p">Paragraf</button>
                <button type="button" class="tombol-alat" data-perintah="insertUnorderedList">Daftar</button>
                <button type="button" class="tombol-alat" data-perintah="insertOrderedList">Nomor</button>
                <button type="button" class="tombol-alat" id="alat-ceklist">Ceklist</button>
                <button type="button" class="tombol-alat" data-blok="blockquote">Kutipan</button>
                <button type="button" class="tombol-alat" id="alat-tautan">Tautan</button>
                <button type="button" class="tombol-alat" id="alat-tabel">Tabel</button>
                <button type="button" class="tombol-alat" id="alat-baris">+ Baris tabel</button>
                <button type="button" class="tombol-alat" id="alat-kolom">+ Kolom tabel</button>
                <button type="button" class="tombol-alat" id="alat-grafik">Grafik / diagram</button>
                <button type="button" class="tombol-alat" id="alat-toko">Data toko hidup</button>
                <button type="button" class="tombol-alat" id="alat-garis">Pemisah slide</button>
                <button type="button" class="tombol-alat" data-perintah="undo">Urungkan</button>
                <button type="button" class="tombol-alat" data-perintah="redo">Ulangi</button>
            </div>
            <p class="mt-2 text-xs text-slate-400">Blok grafik dan data toko hidup tampil sebagai penanda di editor, hasil aslinya dirender server saat catatan dibuka, diekspor, dibagikan, dan dipresentasikan. Angka data toko selalu dari server.</p>
            <div id="editor" contenteditable="true" class="isi-catatan editor-catatan mt-3 rounded-2xl border border-slate-200 p-4" aria-label="Isi catatan">{!! $catatan->isi_html !!}</div>
            <input type="hidden" name="isi_html" id="isi-html">
            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <label class="text-sm font-semibold">Folder
                    <select name="folder_id" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 font-normal">
                        <option value="">Tanpa folder</option>
                        @foreach ($folders as $f)<option value="{{ $f->id }}" @selected($catatan->folder_id === $f->id)>{{ $f->nama }}</option>@endforeach
                    </select>
                </label>
                <label class="text-sm font-semibold">Label, pisah koma
                    <input name="labels" value="{{ $catatan->labels->pluck('nama')->implode(', ') }}" placeholder="Stok, Promo" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 font-normal">
                </label>
                <label class="text-sm font-semibold">Pengingat
                    <input type="datetime-local" name="pengingat_at" data-status-tanggal="Pengingat" value="{{ $catatan->pengingat_at?->format('Y-m-d\TH:i') }}" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 font-normal">
                </label>
                <label class="flex items-end gap-2 pb-2 text-sm font-semibold"><input type="checkbox" name="pin" value="1" @checked($catatan->pin)> Pin catatan ini</label>
            </div>
            <div class="mt-4">
                <p class="text-sm font-semibold">Tugas</p>
                <div id="daftar-tugas" class="mt-2 space-y-2"></div>
                <button type="button" id="tambah-tugas" class="tombol-alat mt-2">+ Tambah tugas</button>
                <input type="hidden" name="tugas" id="tugas-json">
            </div>
            <div class="mt-5 flex flex-wrap items-center gap-3">
                <button class="rounded-xl bg-lp-primary px-5 py-2.5 text-sm font-semibold text-white">Simpan catatan</button>
                <span class="text-xs text-slate-400">Terakhir diubah {{ $catatan->updated_at->translatedFormat('d M Y H:i') }}. Setiap simpan yang mengubah isi menyimpan versi sebelumnya.</span>
            </div>
        </section>
    </form>

    <section class="rounded-2xl bg-white p-5 shadow-sm">
        <p class="font-display font-bold text-lp-deep">Pratinjau hasil render</p>
        <div class="isi-catatan mt-3">{!! $htmlTampil !!}</div>
    </section>

    <div class="grid gap-4 lg:grid-cols-2">
        <section class="rounded-2xl bg-white p-5 shadow-sm">
            <p class="font-display font-bold text-lp-deep">Foto dan lampiran</p>
            <p class="mt-1 text-xs text-slate-500">Unggah banyak foto sekaligus, maksimal 10 berkas dan 5 MB per berkas. Atur ukuran tampil, keterangan, urutan, crop, lalu sisipkan ke isi catatan. Lampiran hanya bisa dibuka toko pemiliknya.</p>
            <form method="POST" action="/catatan/{{ $catatan->id }}/lampiran" enctype="multipart/form-data" class="mt-3 flex flex-wrap gap-2">@csrf
                <input type="file" name="berkas[]" multiple required accept="image/png,image/jpeg,image/webp,image/gif,.pdf,.txt,.md,.csv,.docx" class="min-w-0 flex-1 text-sm">
                <button class="rounded-xl bg-lp-primary px-4 py-2 text-sm font-semibold text-white">Unggah</button>
            </form>
            <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3" id="galeri">
                @foreach ($catatan->lampirans as $l)
                    <figure class="rounded-2xl border border-slate-200 p-2">
                        @if ($l->jenis === 'foto')
                            <button type="button" class="block w-full" data-lightbox="{{ $l->url() }}" data-keterangan="{{ $l->keterangan ?? $l->nama }}">
                                <img src="{{ $l->url() }}" alt="{{ $l->keterangan ?? $l->nama }}" class="h-28 w-full rounded-xl object-cover" loading="lazy">
                            </button>
                        @else
                            <a href="{{ $l->url() }}" class="flex h-28 flex-col items-center justify-center gap-1 rounded-xl bg-lp-bg p-2 text-center text-xs font-semibold text-lp-deep">@include('partials.ikon-dokumen', ['nama' => $l->nama, 'kelas' => 'ikon-dokumen-lampiran'])<span class="max-w-full truncate">Pratinjau / unduh {{ $l->nama }}</span></a>
                        @endif
                        <figcaption class="mt-1 truncate text-xs text-slate-500">{{ $l->keterangan ?: $l->nama }} · {{ number_format($l->ukuran / 1024, 0, ',', '.') }} KB</figcaption>
                        <form method="POST" action="/catatan/lampiran/{{ $l->id }}/ubah" class="mt-2 space-y-1.5">@csrf
                            <input name="keterangan" value="{{ $l->keterangan }}" placeholder="Keterangan foto" maxlength="300" class="w-full rounded-lg border border-slate-200 px-2 py-1.5 text-xs">
                            <label class="block text-xs">Ukuran tampil
                                <select name="lebar_persen" class="w-full rounded-lg border border-slate-200 px-2 py-1.5">
                                    @foreach ([25, 50, 75, 100] as $w)<option value="{{ $w }}" @selected($l->lebar_persen === $w)>{{ $w }}%</option>@endforeach
                                </select>
                            </label>
                            <div class="flex flex-wrap gap-1 text-xs font-semibold">
                                <button class="tombol-alat">Simpan</button>
                                <button class="tombol-alat" name="arah" value="naik" title="Geser urutan naik">↑</button>
                                <button class="tombol-alat" name="arah" value="turun" title="Geser urutan turun">↓</button>
                                @if ($l->jenis === 'foto')
                                    <button type="button" class="tombol-alat" data-sisip="{{ $l->url() }}" data-lebar="{{ $l->lebar_persen }}" data-alt="{{ $l->keterangan ?? $l->nama }}">Sisipkan</button>
                                    <button type="button" class="tombol-alat" data-crop="{{ $l->url() }}">Crop</button>
                                @endif
                            </div>
                        </form>
                        <form method="POST" action="/catatan/lampiran/{{ $l->id }}/hapus" onsubmit="return confirm('Hapus lampiran ini?')" class="mt-1">@csrf
                            <button class="text-xs font-semibold text-slate-400 hover:text-lp-deep">Hapus lampiran</button>
                        </form>
                    </figure>
                @endforeach
            </div>
            @if ($catatan->lampirans->isEmpty())<p class="mt-3 text-sm text-slate-400">Belum ada lampiran.</p>@endif
        </section>

        <div class="space-y-4">
            <section class="rounded-2xl bg-white p-5 shadow-sm">
                <p class="font-display font-bold text-lp-deep">Bantuan AI catatan</p>
                <p class="mt-1 text-xs text-slate-500">AI hanya membaca catatan toko kamu ini. Hasilnya usulan, diterapkan hanya sesudah kamu setujui. Bila kunci Gemini belum aktif di server, mesin lokal ekstraktif yang bekerja dan dilabeli apa adanya.</p>
                <div class="mt-3 flex flex-wrap gap-1.5">
                    @foreach (['ringkas' => 'Ringkas', 'rapikan' => 'Rapikan', 'judul' => 'Usul judul', 'label' => 'Usul label', 'tabel' => 'Jadikan tabel', 'grafik' => 'Jadikan grafik'] as $aksi => $labelAksi)
                        <form method="POST" action="/catatan/{{ $catatan->id }}/ai">@csrf
                            <input type="hidden" name="aksi" value="{{ $aksi }}">
                            <button class="tombol-alat">{{ $labelAksi }}</button>
                        </form>
                    @endforeach
                </div>
            </section>

            <section class="rounded-2xl bg-white p-5 shadow-sm">
                <p class="font-display font-bold text-lp-deep">Ekspor</p>
                <div class="mt-3 flex flex-wrap gap-1.5 text-xs font-semibold">
                    <a class="tombol-alat tombol-dokumen" href="/catatan/{{ $catatan->id }}/ekspor/pdf">@include('partials.ikon-dokumen', ['format' => 'pdf', 'kelas' => 'ikon-dokumen-kecil'])<span>PDF</span></a>
                    <a class="tombol-alat tombol-dokumen" href="/catatan/{{ $catatan->id }}/ekspor/word">@include('partials.ikon-dokumen', ['format' => 'docx', 'kelas' => 'ikon-dokumen-kecil'])<span>Word (.doc)</span></a>
                    <a class="tombol-alat tombol-dokumen" href="/catatan/{{ $catatan->id }}/ekspor/md">@include('partials.ikon-dokumen', ['format' => 'md', 'kelas' => 'ikon-dokumen-kecil'])<span>Markdown</span></a>
                    <a class="tombol-alat" href="/catatan/{{ $catatan->id }}/ekspor/html">HTML</a>
                    <a class="tombol-alat" href="/catatan/{{ $catatan->id }}/ekspor/txt">Teks</a>
                    <a class="tombol-alat tombol-dokumen" href="/catatan/{{ $catatan->id }}/ekspor/zip">@include('partials.ikon-dokumen', ['format' => 'zip', 'kelas' => 'ikon-dokumen-kecil'])<span>Teks + gambar (ZIP)</span></a>
                </div>
                <p class="mt-2 text-xs text-slate-400">Word diekspor sebagai .doc HTML yang dibuka Word dan LibreOffice. ZIP berisi teks, Markdown, dan semua lampiran.</p>
            </section>

            <section class="rounded-2xl bg-white p-5 shadow-sm">
                <p class="font-display font-bold text-lp-deep">Berbagi aman hanya-baca</p>
                <p class="mt-1 text-xs text-slate-500">Token tautan tersimpan sebagai hash dan hanya ditampilkan sekali. Kata sandi tersimpan sebagai hash. Atur kedaluwarsa dan cabut kapan saja.</p>
                @if ($tautanBersama)
                    <p class="mt-3 break-all rounded-xl bg-lp-bg p-3 text-sm font-semibold text-lp-deep">{{ $tautanBersama }}</p>
                @endif
                <form method="POST" action="/catatan/{{ $catatan->id }}/share" class="mt-3 grid gap-2 sm:grid-cols-3">@csrf
                    <input name="password" type="password" minlength="4" placeholder="Kata sandi, opsional" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <input name="hari" type="number" min="1" max="365" placeholder="Kedaluwarsa, hari" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <button class="rounded-xl bg-lp-primary px-4 py-2 text-sm font-semibold text-white">Buat tautan</button>
                </form>
                <ul class="mt-3 space-y-1.5 text-sm">
                    @foreach ($catatan->shares as $s)
                        <li class="flex flex-wrap items-center justify-between gap-2">
                            <span>Tautan {{ $s->created_at->translatedFormat('d M Y H:i') }}
                                · {{ $s->password_hash ? 'berkata sandi' : 'tanpa kata sandi' }}
                                · {{ $s->expires_at ? 'kedaluwarsa ' . $s->expires_at->translatedFormat('d M Y') : 'tanpa kedaluwarsa' }}
                                · dibuka {{ $s->dibuka }} kali
                                · <strong>{{ $s->aktif() ? 'aktif' : 'tidak aktif' }}</strong></span>
                            @if ($s->aktif())
                                <form method="POST" action="/catatan/{{ $catatan->id }}/share/{{ $s->id }}/cabut" onsubmit="return confirm('Cabut tautan berbagi ini?')">@csrf
                                    <button class="tombol-alat">Cabut</button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="rounded-2xl bg-white p-5 shadow-sm">
                <p class="font-display font-bold text-lp-deep">Riwayat versi</p>
                <ul class="mt-2 space-y-1.5 text-sm">
                    @forelse ($catatan->versis as $v)
                        <li class="flex flex-wrap items-center justify-between gap-2">
                            <span>{{ $v->judul }} <span class="text-slate-400">{{ $v->created_at->translatedFormat('d M Y H:i') }}</span></span>
                            <form method="POST" action="/catatan/{{ $catatan->id }}/versi/{{ $v->id }}/pulihkan" onsubmit="return confirm('Pulihkan versi ini? Isi sekarang ikut tersimpan sebagai versi.')">@csrf
                                <button class="tombol-alat">Pulihkan</button>
                            </form>
                        </li>
                    @empty
                        <li class="text-slate-400">Belum ada versi lama. Versi tersimpan otomatis tiap isi berubah.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
</div>

<div id="lightbox" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/80 p-4" role="dialog" aria-label="Galeri foto catatan">
    <figure class="max-h-full text-center">
        <img id="lightbox-img" class="mx-auto max-h-[82vh] rounded-2xl" alt="">
        <figcaption id="lightbox-ket" class="mt-2 text-sm text-white"></figcaption>
        <button id="lightbox-tutup" class="mt-3 rounded-xl bg-white px-4 py-2 text-sm font-semibold text-lp-deep">Tutup galeri</button>
    </figure>
</div>

<div id="modal-crop" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/70 p-4" role="dialog" aria-label="Crop foto">
    <div class="w-full max-w-lg rounded-2xl bg-white p-5">
        <p class="font-display font-bold text-lp-deep">Crop foto</p>
        <p class="mt-1 text-xs text-slate-500">Pilih rasio, hasil crop tengah diunggah sebagai lampiran baru. Foto asli tetap ada.</p>
        <canvas id="canvas-crop" class="mt-3 max-h-80 w-full rounded-xl bg-slate-100"></canvas>
        <div class="mt-3 flex flex-wrap gap-1.5">
            <button type="button" class="tombol-alat" data-rasio="1">1:1</button>
            <button type="button" class="tombol-alat" data-rasio="1.333">4:3</button>
            <button type="button" class="tombol-alat" data-rasio="1.777">16:9</button>
            <button type="button" class="tombol-alat" data-rasio="0.75">3:4</button>
        </div>
        <div class="mt-4 flex gap-2">
            <button type="button" id="crop-simpan" class="rounded-xl bg-lp-primary px-4 py-2 text-sm font-semibold text-white">Unggah hasil crop</button>
            <button type="button" id="crop-batal" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold">Batal</button>
        </div>
    </div>
</div>

<script>
(function () {
    var editor = document.getElementById('editor');
    function tandaiBlok() {
        editor.querySelectorAll('[data-blok]').forEach(function (el) {
            if (el.dataset.blok === 'grafik') el.textContent = '[Grafik ' + (el.dataset.jenis || 'batang') + ': ' + (el.dataset.judul || '') + ' | ' + (el.dataset.data || '') + ']';
            else el.textContent = '[Data toko hidup: ' + (el.dataset.jenis || 'omzet_30') + ']';
            el.setAttribute('contenteditable', 'false');
            el.className = 'blok-toko';
        });
    }
    tandaiBlok();
    document.querySelectorAll('[data-perintah]').forEach(function (b) {
        b.addEventListener('click', function () { editor.focus(); document.execCommand(b.dataset.perintah, false, null); });
    });
    document.querySelectorAll('[data-blok]').forEach(function (b) {
        if (b.closest('#editor')) return;
        b.addEventListener('click', function () { editor.focus(); document.execCommand('formatBlock', false, b.dataset.blok); });
    });
    function sisipHtml(html) { editor.focus(); document.execCommand('insertHTML', false, html); tandaiBlok(); }
    document.getElementById('alat-ceklist').addEventListener('click', function () {
        sisipHtml('<ul class="ceklist"><li><input type="checkbox" disabled> Tugas baru</li></ul><p></p>');
    });
    document.getElementById('alat-tautan').addEventListener('click', function () {
        var url = prompt('Alamat tautan, mulai https://'); if (!url) return;
        if (!/^https?:\/\//.test(url)) { alert('Tautan harus mulai http:// atau https://'); return; }
        editor.focus(); document.execCommand('createLink', false, url);
    });
    document.getElementById('alat-tabel').addEventListener('click', function () {
        sisipHtml('<table><thead><tr><th>Kolom 1</th><th>Kolom 2</th></tr></thead><tbody><tr><td></td><td></td></tr><tr><td></td><td></td></tr></tbody></table><p></p>');
    });
    function selAktif() {
        var s = window.getSelection(); if (!s.rangeCount) return null;
        var n = s.anchorNode; while (n && n !== editor && !/^(TD|TH)$/.test(n.nodeName)) n = n.parentNode;
        return n && n !== editor ? n : null;
    }
    document.getElementById('alat-baris').addEventListener('click', function () {
        var sel = selAktif(); if (!sel) { alert('Klik dulu di dalam tabel.'); return; }
        var baris = sel.parentNode, baru = baris.cloneNode(true);
        baru.querySelectorAll('td,th').forEach(function (c) { c.textContent = ''; });
        baris.after(baru);
    });
    document.getElementById('alat-kolom').addEventListener('click', function () {
        var sel = selAktif(); if (!sel) { alert('Klik dulu di dalam tabel.'); return; }
        var tabel = sel.closest('table');
        tabel.querySelectorAll('tr').forEach(function (r) {
            var c = document.createElement(r.querySelector('th') ? 'th' : 'td'); r.appendChild(c);
        });
    });
    document.getElementById('alat-grafik').addEventListener('click', function () {
        var jenis = prompt('Jenis grafik: batang, garis, area, pie, donut, atau funnel', 'batang'); if (!jenis) return;
        jenis = jenis.toLowerCase().trim();
        if (['batang','garis','area','pie','donut','funnel'].indexOf(jenis) < 0) { alert('Jenis tidak dikenal.'); return; }
        var judul = prompt('Judul grafik', 'Grafik catatan'); if (judul === null) return;
        var data = prompt('Data, satu baris per titik, format Label: nilai', 'Januari: 10\nFebruari: 14'); if (!data) return;
        var bersih = data.split('\n').map(function (b) { return b.trim(); }).filter(Boolean).join(';').replace(/"/g, '');
        sisipHtml('<div data-blok="grafik" data-jenis="' + jenis + '" data-judul="' + judul.replace(/"/g, '') + '" data-data="' + bersih + '"></div><p></p>');
    });
    document.getElementById('alat-toko').addEventListener('click', function () {
        var jenis = prompt('Data toko hidup: omzet_hari, omzet_30, pesanan_hari, pesanan_30, stok_kritis, produk_aktif, terlaris', 'omzet_30');
        if (!jenis) return; jenis = jenis.toLowerCase().trim();
        if (['omzet_hari','omzet_30','pesanan_hari','pesanan_30','stok_kritis','produk_aktif','terlaris'].indexOf(jenis) < 0) { alert('Jenis data tidak dikenal.'); return; }
        sisipHtml('<div data-blok="toko" data-jenis="' + jenis + '"></div><p></p>');
    });
    document.getElementById('alat-garis').addEventListener('click', function () { sisipHtml('<hr><p></p>'); });

    var tugas = @json($catatan->tugas ?? []);
    var wadahTugas = document.getElementById('daftar-tugas');
    function gambarTugas() {
        wadahTugas.innerHTML = '';
        tugas.forEach(function (t, i) {
            var baris = document.createElement('div');
            baris.className = 'flex flex-wrap items-center gap-2';
            baris.innerHTML = '<input type="checkbox" ' + (t.selesai ? 'checked' : '') + ' aria-label="Tugas selesai">'
                + '<input type="text" maxlength="200" class="min-w-40 flex-1 rounded-xl border border-slate-200 px-3 py-2 text-sm" placeholder="Tugas">'
                + '<input type="date" class="rounded-xl border border-slate-200 px-3 py-2 text-sm" aria-label="Tempo tugas">'
                + '<button type="button" class="tombol-alat">Hapus</button>';
            var kotak = baris.children[0], teks = baris.children[1], tempo = baris.children[2];
            teks.value = t.teks || ''; tempo.value = t.tempo || '';
            kotak.addEventListener('change', function () { tugas[i].selesai = kotak.checked; });
            teks.addEventListener('input', function () { tugas[i].teks = teks.value; });
            tempo.addEventListener('change', function () { tugas[i].tempo = tempo.value || null; });
            baris.children[3].addEventListener('click', function () { tugas.splice(i, 1); gambarTugas(); });
            wadahTugas.appendChild(baris);
        });
    }
    gambarTugas();
    document.getElementById('tambah-tugas').addEventListener('click', function () { tugas.push({teks: '', selesai: false, tempo: null}); gambarTugas(); });

    document.getElementById('form-catatan').addEventListener('submit', function () {
        editor.querySelectorAll('[data-blok]').forEach(function (el) { el.textContent = ''; el.removeAttribute('contenteditable'); el.removeAttribute('class'); });
        document.getElementById('isi-html').value = editor.innerHTML;
        document.getElementById('tugas-json').value = JSON.stringify(tugas.filter(function (t) { return (t.teks || '').trim(); }));
    });

    document.querySelectorAll('[data-sisip]').forEach(function (b) {
        b.addEventListener('click', function () {
            sisipHtml('<p><img src="' + b.dataset.sisip + '" alt="' + (b.dataset.alt || '').replace(/"/g, '') + '" style="width:' + b.dataset.lebar + '%"></p><p></p>');
            editor.scrollIntoView({behavior: 'smooth'});
        });
    });
    var lightbox = document.getElementById('lightbox');
    document.querySelectorAll('[data-lightbox]').forEach(function (b) {
        b.addEventListener('click', function () {
            document.getElementById('lightbox-img').src = b.dataset.lightbox;
            document.getElementById('lightbox-ket').textContent = b.dataset.keterangan || '';
            lightbox.classList.remove('hidden'); lightbox.classList.add('flex');
        });
    });
    document.getElementById('lightbox-tutup').addEventListener('click', function () { lightbox.classList.add('hidden'); lightbox.classList.remove('flex'); });

    var modal = document.getElementById('modal-crop'), canvas = document.getElementById('canvas-crop'), gambar = new Image(), rasio = 1;
    function gambarCrop() {
        var w = gambar.naturalWidth, h = gambar.naturalHeight; if (!w) return;
        var cw = w, ch = w / rasio; if (ch > h) { ch = h; cw = h * rasio; }
        canvas.width = Math.round(cw); canvas.height = Math.round(ch);
        canvas.getContext('2d').drawImage(gambar, (w - cw) / 2, (h - ch) / 2, cw, ch, 0, 0, cw, ch);
    }
    document.querySelectorAll('[data-crop]').forEach(function (b) {
        b.addEventListener('click', function () {
            gambar = new Image(); gambar.onload = gambarCrop; gambar.src = b.dataset.crop;
            modal.classList.remove('hidden'); modal.classList.add('flex');
        });
    });
    document.querySelectorAll('[data-rasio]').forEach(function (b) {
        b.addEventListener('click', function () { rasio = parseFloat(b.dataset.rasio); gambarCrop(); });
    });
    document.getElementById('crop-batal').addEventListener('click', function () { modal.classList.add('hidden'); modal.classList.remove('flex'); });
    document.getElementById('crop-simpan').addEventListener('click', function () {
        canvas.toBlob(function (blob) {
            var fd = new FormData();
            fd.append('_token', document.querySelector('meta[name="csrf-token"]') ? document.querySelector('meta[name="csrf-token"]').content : @json(csrf_token()));
            fd.append('berkas[]', blob, 'hasil-crop.jpg');
            fetch('/catatan/{{ $catatan->id }}/lampiran', {method: 'POST', body: fd, headers: {'X-Requested-With': 'XMLHttpRequest'}})
                .then(function () { location.reload(); });
        }, 'image/jpeg', 0.9);
    });
})();
</script>
@endsection
