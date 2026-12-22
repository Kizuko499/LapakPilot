@extends('layouts.console')
@section('content')
<div class="rise space-y-4">
    <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="font-display text-lg font-semibold text-lp-deep">Catatan Penjual</p>
                <p class="mt-1 max-w-2xl text-sm text-slate-500">Catatan toko dengan folder, label, pin, editor kaya, foto, grafik, tabel, data toko hidup, pengingat, tugas, riwayat versi, sampah, berbagi aman, presentasi, dan bantuan AI yang menunggu persetujuanmu. Chat Agen ada di tab sidebar sendiri.</p>
            </div>
            <form method="POST" action="/catatan">@csrf
                <button class="rounded-xl bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white">+ Catatan baru</button>
            </form>
        </div>
        <div class="mt-4 flex flex-wrap gap-2">
            <span class="self-center text-xs font-bold tracking-wide text-slate-500 uppercase">Template</span>
            @foreach ($templateBawaan as $nama)
                <form method="POST" action="/catatan">@csrf
                    <input type="hidden" name="template_bawaan" value="{{ $nama }}">
                    <button class="rounded-full border border-lp-sky bg-lp-sky/10 px-3 py-1.5 text-xs font-semibold text-lp-deep">{{ $nama }}</button>
                </form>
            @endforeach
            @foreach ($templates as $tpl)
                <form method="POST" action="/catatan">@csrf
                    <input type="hidden" name="template_id" value="{{ $tpl->id }}">
                    <button class="rounded-full border border-lp-primary bg-white px-3 py-1.5 text-xs font-semibold text-lp-deep">{{ $tpl->judul }} (template toko)</button>
                </form>
            @endforeach
        </div>
        @if (session('sukses'))<p class="mt-3 rounded-xl bg-lp-bg p-3 text-sm font-medium text-lp-deep" role="status">{{ session('sukses') }}</p>@endif
        @if (session('galat'))<p class="mt-3 rounded-xl bg-lp-bg p-3 text-sm font-medium text-lp-deep" role="alert">{{ session('galat') }}</p>@endif
    </div>

    @if ($pengingatDekat->isNotEmpty() && ! $sampah)
        <div class="rounded-2xl bg-white p-5 shadow-sm">
            <p class="font-display text-sm font-bold text-lp-deep">Pengingat dan tugas dekat</p>
            <ul class="mt-2 space-y-1 text-sm">
                @foreach ($pengingatDekat as $c)
                    <li><a class="font-semibold text-lp-primary hover:underline" href="/catatan/{{ $c->id }}">{{ $c->judul }}</a>
                        <span class="text-slate-500">pengingat {{ $c->pengingat_at->translatedFormat('d M Y H:i') }}</span></li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-4 lg:grid-cols-[16rem_1fr]">
        <aside class="space-y-4">
            <div class="rounded-2xl bg-white p-4 shadow-sm">
                <p class="font-display text-sm font-bold text-lp-deep">Folder</p>
                <ul class="mt-2 space-y-1 text-sm">
                    <li><a class="hover:underline" href="/catatan">Semua catatan</a></li>
                    <li><a class="hover:underline" href="/catatan?pin=1">Dipin</a></li>
                    <li><a class="hover:underline" href="/catatan?pengingat=1">Pengingat dekat</a></li>
                    <li><a class="hover:underline" href="/catatan?template=1">Template toko</a></li>
                    <li><a class="hover:underline" href="/catatan?sampah=1">Sampah ({{ $jumlahSampah }})</a></li>
                    @foreach ($folders as $f)
                        <li class="flex items-center justify-between gap-2">
                            <a class="truncate hover:underline" href="/catatan?folder={{ $f->id }}">{{ $f->nama }}</a>
                            <span class="flex gap-1">
                                <form method="POST" action="/catatan/folder/{{ $f->id }}/ubah" onsubmit="var n=prompt('Nama folder baru', @js($f->nama)); if(!n) return false; this.nama.value=n;">@csrf
                                    <input type="hidden" name="nama"><button class="text-xs text-slate-400 hover:text-lp-deep" title="Ubah nama folder">Ubah</button>
                                </form>
                                <form method="POST" action="/catatan/folder/{{ $f->id }}/hapus" onsubmit="return confirm('Hapus folder ini? Catatannya tetap ada tanpa folder.')">@csrf
                                    <button class="text-xs text-slate-400 hover:text-lp-deep" title="Hapus folder">Hapus</button>
                                </form>
                            </span>
                        </li>
                    @endforeach
                </ul>
                <form method="POST" action="/catatan/folder" class="mt-3 flex gap-2">@csrf
                    <input name="nama" required maxlength="80" placeholder="Folder baru" class="min-w-0 flex-1 rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <button class="rounded-xl bg-lp-primary px-3 py-2 text-sm font-semibold text-white">Buat</button>
                </form>
            </div>
            <div class="rounded-2xl bg-white p-4 shadow-sm">
                <p class="font-display text-sm font-bold text-lp-deep">Label</p>
                <div class="mt-2 flex flex-wrap gap-1.5">
                    @forelse ($labels as $l)
                        <span class="inline-flex items-center gap-1 rounded-full bg-lp-sky/15 px-2.5 py-1 text-xs font-semibold text-lp-deep">
                            <a href="/catatan?label={{ $l->id }}">{{ $l->nama }}</a>
                            <form method="POST" action="/catatan/label/{{ $l->id }}/hapus" onsubmit="return confirm('Hapus label ini dari semua catatan?')">@csrf
                                <button title="Hapus label" aria-label="Hapus label {{ $l->nama }}">×</button>
                            </form>
                        </span>
                    @empty
                        <p class="text-xs text-slate-400">Belum ada label. Tambahkan dari editor catatan.</p>
                    @endforelse
                </div>
            </div>
            <div class="rounded-2xl bg-white p-4 shadow-sm">
                <p class="font-display text-sm font-bold text-lp-deep">Impor dan konversi</p>
                <p class="mt-1 text-xs text-slate-500">Teks, Markdown, CSV menjadi tabel, Word .docx, PDF, atau gambar, maksimal 5 MB. Berkas asli tersimpan sebagai lampiran. OCR server belum aktif. OCR gambar berjalan di browser dan butuh internet, statusnya tampil saat memilih gambar.</p>
                <form method="POST" action="/catatan/impor" enctype="multipart/form-data" class="mt-3 space-y-2" id="form-impor">@csrf
                    <input type="file" name="berkas" id="berkas-impor" required accept=".txt,.md,.markdown,.csv,.docx,.pdf,.png,.jpg,.jpeg,.webp" class="w-full text-sm">
                    <input type="hidden" name="ocr_teks" id="ocr-teks">
                    <p id="status-ocr" class="text-xs text-slate-400" role="status"></p>
                    <button class="w-full rounded-xl bg-lp-primary px-3 py-2 text-sm font-semibold text-white">Impor jadi catatan</button>
                </form>
            </div>
        </aside>

        <section class="lp-stagger space-y-3" data-stagger aria-label="Daftar catatan">
            <form method="GET" action="/catatan" class="flex flex-wrap gap-2 rounded-2xl bg-white p-4 shadow-sm">
                @if ($sampah)<input type="hidden" name="sampah" value="1">@endif
                <input name="q" value="{{ request('q') }}" placeholder="Cari judul atau isi catatan" class="min-w-44 flex-1 rounded-xl border border-slate-200 px-3 py-2 text-sm">
                <select name="folder" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="">Semua folder</option>
                    @foreach ($folders as $f)<option value="{{ $f->id }}" @selected((string) request('folder') === (string) $f->id)>{{ $f->nama }}</option>@endforeach
                </select>
                <select name="label" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="">Semua label</option>
                    @foreach ($labels as $l)<option value="{{ $l->id }}" @selected((string) request('label') === (string) $l->id)>{{ $l->nama }}</option>@endforeach
                </select>
                <select name="urut" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="pin" @selected(request('urut', 'pin') === 'pin')>Pin dan terbaru</option>
                    <option value="manual" @selected(request('urut') === 'manual')>Urutan manual</option>
                    <option value="judul" @selected(request('urut') === 'judul')>Judul A sampai Z</option>
                    <option value="lama" @selected(request('urut') === 'lama')>Terlama diubah</option>
                </select>
                <label class="flex items-center gap-1.5 text-sm"><input type="checkbox" name="pin" value="1" @checked(request()->boolean('pin'))> Hanya pin</label>
                <button class="rounded-xl bg-lp-primary px-4 py-2 text-sm font-semibold text-white">Saring</button>
            </form>

            @forelse ($catatans as $c)
                <article class="rounded-2xl bg-white p-4 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0">
                            <a href="/catatan/{{ $c->id }}" class="font-display font-semibold text-lp-deep hover:underline">{{ $c->pin ? '📌 ' : '' }}{{ $c->judul }}</a>
                            <p class="mt-1 line-clamp-2 text-sm text-slate-500">{{ $c->cuplikan() ?: 'Catatan kosong.' }}</p>
                            <p class="mt-2 flex flex-wrap gap-1.5 text-xs text-slate-400">
                                @if ($c->folder)<span class="rounded-full bg-slate-100 px-2 py-0.5">{{ $c->folder->nama }}</span>@endif
                                @foreach ($c->labels as $l)<span class="rounded-full bg-lp-sky/15 px-2 py-0.5 font-semibold text-lp-deep">{{ $l->nama }}</span>@endforeach
                                @if ($c->is_template)<span class="rounded-full bg-lp-sky/15 px-2 py-0.5 font-semibold text-lp-deep">Template</span>@endif
                                <span>{{ $c->lampirans_count }} lampiran</span>
                                <span>diubah {{ $c->updated_at->translatedFormat('d M Y H:i') }}</span>
                                @if ($c->pengingat_at)<span class="font-semibold text-lp-deep">pengingat {{ $c->pengingat_at->translatedFormat('d M H:i') }}</span>@endif
                            </p>
                            @if (! empty($c->tugas))
                                <ul class="mt-2 space-y-0.5 text-xs text-slate-500">
                                    @foreach ($c->tugas as $t)
                                        <li>{{ ! empty($t['selesai']) ? '☑' : '☐' }} {{ $t['teks'] }}@if (! empty($t['tempo'])) <span class="text-slate-400">tempo {{ $t['tempo'] }}</span>@endif</li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                        <div class="flex flex-wrap gap-1.5 text-xs font-semibold">
                            @if ($sampah)
                                <form method="POST" action="/catatan/{{ $c->id }}/pulihkan">@csrf<button class="rounded-lg bg-lp-primary px-2.5 py-1.5 text-white">Pulihkan</button></form>
                                <form method="POST" action="/catatan/{{ $c->id }}/hapus-permanen" onsubmit="return confirm('Hapus permanen? Tindakan ini tidak bisa dibatalkan.')">@csrf
                                    <input type="hidden" name="konfirmasi" value="HAPUS">
                                    <button class="rounded-lg border border-lp-deep px-2.5 py-1.5 text-lp-deep">Hapus permanen</button>
                                </form>
                            @else
                                <a class="rounded-lg bg-lp-primary px-2.5 py-1.5 text-white" href="/chat-agen?catatan={{ $c->id }}">Tanya Chat Agen</a>
                                <form method="POST" action="/catatan/{{ $c->id }}/pin">@csrf<button class="rounded-lg border border-slate-200 px-2.5 py-1.5">{{ $c->pin ? 'Lepas pin' : 'Pin' }}</button></form>
                                <form method="POST" action="/catatan/{{ $c->id }}/urutan">@csrf<input type="hidden" name="arah" value="naik"><button class="rounded-lg border border-slate-200 px-2.5 py-1.5" title="Naikkan urutan manual">↑</button></form>
                                <form method="POST" action="/catatan/{{ $c->id }}/urutan">@csrf<input type="hidden" name="arah" value="turun"><button class="rounded-lg border border-slate-200 px-2.5 py-1.5" title="Turunkan urutan manual">↓</button></form>
                                <form method="POST" action="/catatan/{{ $c->id }}/duplikat">@csrf<button class="rounded-lg border border-slate-200 px-2.5 py-1.5">Duplikat</button></form>
                                <form method="POST" action="/catatan/{{ $c->id }}/sampah" onsubmit="return confirm('Pindahkan catatan ini ke sampah?')">@csrf<button class="rounded-lg border border-slate-200 px-2.5 py-1.5">Sampah</button></form>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl bg-white p-8 text-center shadow-sm">
                    <p class="font-display font-semibold text-lp-deep">{{ $sampah ? 'Sampah kosong' : 'Belum ada catatan yang cocok' }}</p>
                    <p class="mt-1 text-sm text-slate-500">Buat catatan baru, pakai template, atau impor berkas dari panel kiri.</p>
                </div>
            @endforelse
        </section>
    </div>
</div>
<script>
(function () {
    var input = document.getElementById('berkas-impor'), status = document.getElementById('status-ocr'), ocr = document.getElementById('ocr-teks');
    if (!input) return;
    input.addEventListener('change', function () {
        var f = input.files[0]; ocr.value = '';
        if (!f || !/^image\//.test(f.type)) { status.textContent = ''; return; }
        status.textContent = 'OCR browser: memuat mesin OCR, butuh internet...';
        var s = document.createElement('script');
        s.src = 'https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js';
        s.onerror = function () { status.textContent = 'OCR browser belum aktif karena mesin OCR gagal dimuat. Gambar tetap bisa diimpor sebagai lampiran.'; };
        s.onload = function () {
            Tesseract.recognize(f, 'ind+eng').then(function (r) {
                ocr.value = (r.data && r.data.text) || '';
                status.textContent = ocr.value.trim() ? 'OCR browser selesai, teksnya akan ikut masuk catatan.' : 'OCR browser selesai tetapi tidak menemukan teks.';
            }).catch(function () { status.textContent = 'OCR browser gagal membaca gambar ini. Gambar tetap bisa diimpor sebagai lampiran.'; });
        };
        document.head.appendChild(s);
    });
})();
</script>
@endsection
