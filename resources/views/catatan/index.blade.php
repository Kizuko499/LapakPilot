@extends('layouts.console')
@section('content')
@php
    $ikonTemplate = [
        'Catatan rapat' => 'M7 3v3M17 3v3M4.5 8h15M6 5h12a1.5 1.5 0 0 1 1.5 1.5v12A1.5 1.5 0 0 1 18 20H6a1.5 1.5 0 0 1-1.5-1.5v-12A1.5 1.5 0 0 1 6 5Z',
        'Cek stok mingguan' => 'M12 3.5 19.5 7.7v8.6L12 20.5l-7.5-4.2V7.7L12 3.5Zm-7.5 4.2L12 12l7.5-4.3M12 12v8.5',
        'Rencana promo' => 'M4.5 4.5H11L19.5 13a1.8 1.8 0 0 1 0 2.5l-4 4a1.8 1.8 0 0 1-2.5 0L4.5 11V4.5Zm3.5 3.5h.01',
        'Rekap keuangan' => 'M4 20h16M8 16.5v-5M12 16.5V7M16 16.5v-3',
        'SOP toko' => 'M7 3.5h6.5L18 8v12.5H7v-17Zm6.5 0V8H18M9.7 14.2l1.8 1.8 3.3-3.8',
    ];
    $ikonMenu = [
        'Semua catatan' => '<path d="M12 3 21 8l-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5"/><path d="m3 16.5 9 5 9-5"/>',
        'Dipin' => '<path d="M9 4h6l-1 7 3.5 3.5a.8.8 0 0 1-.6 1.3H7.1a.8.8 0 0 1-.6-1.3L10 11 9 4Z"/><path d="M12 15.8V21"/>',
        'Pengingat dekat' => '<path d="M18 16H6c1.5-1.5 2-3 2-6a4 4 0 0 1 8 0c0 3 .5 4.5 2 6Z"/><path d="M10 19a2 2 0 0 0 4 0"/>',
        'Template toko' => '<rect x="4" y="4" width="16" height="16" rx="2"/><path d="M4 10h16M10 10v10"/>',
        'Sampah' => '<path d="M4 7h16M9 7V4h6v3M6.5 7l1 13h9l1-13M10 11v6M14 11v6"/>',
    ];
    $aktifFolder = request('folder'); $aktifLabel = request('label');
@endphp
<div class="rise space-y-4 pb-24 lg:pb-4">
    <header class="rounded-2xl bg-white p-4 shadow-sm sm:p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <h1 class="font-display text-lg font-bold text-lp-deep">Catatan</h1>
                <p class="mt-0.5 text-sm text-slate-500">Rencana, tugas, dan evaluasi toko dalam satu tempat.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="/catatan/kalender" class="rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-semibold text-lp-deep">Kalender</a>
                <a href="/catatan/kanban" class="rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-semibold text-lp-deep">Kanban tugas</a>
                <button type="button" data-buka-impor class="rounded-xl border border-lp-primary px-3.5 py-2.5 text-sm font-semibold text-lp-deep">Impor</button>
                <form method="POST" action="/catatan">@csrf
                    <button class="rounded-xl bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white">+ Catatan baru</button>
                </form>
            </div>
        </div>
        <div class="lp-template-catatan-grid mt-4 grid grid-cols-2 gap-2 sm:grid-cols-3 xl:grid-cols-6" aria-label="Template catatan">
            @foreach ($templateBawaan as $nama)
                <form method="POST" action="/catatan">@csrf
                    <input type="hidden" name="template_bawaan" value="{{ $nama }}">
                    <button class="lp-template-catatan flex h-full w-full items-center gap-2.5 rounded-xl border border-slate-200 bg-lp-bg/60 px-3 py-2.5 text-left transition hover:-translate-y-0.5 hover:shadow-sm">
                        <span class="lp-template-catatan-ikon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="{{ $ikonTemplate[$nama] ?? $ikonTemplate['Rekap keuangan'] }}"/></svg></span>
                        <span class="lp-template-catatan-teks min-w-0"><span class="lp-template-catatan-judul block text-[13px] font-bold text-lp-deep">{{ $nama }}</span>
                        <span class="lp-template-catatan-sub block text-[11px] text-slate-400">Template siap pakai</span></span>
                    </button>
                </form>
            @endforeach
            @foreach ($templates->take(1) as $tpl)
                <form method="POST" action="/catatan">@csrf
                    <input type="hidden" name="template_id" value="{{ $tpl->id }}">
                    <button class="lp-template-catatan flex h-full w-full items-center gap-2.5 rounded-xl border border-lp-sky bg-lp-sky/10 px-3 py-2.5 text-left">
                        <span class="lp-template-catatan-ikon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M7 3.5h6.5L18 8v12.5H7v-17Zm6.5 0V8H18M10 12.5h4.5M10 16h4.5"/></svg></span>
                        <span class="lp-template-catatan-teks min-w-0"><span class="lp-template-catatan-judul block text-[13px] font-bold text-lp-deep">{{ $tpl->judul }}</span>
                        <span class="lp-template-catatan-sub block text-[11px] text-slate-400">Template toko</span></span>
                    </button>
                </form>
            @endforeach
        </div>
        @if (session('sukses'))<p class="mt-3 rounded-xl bg-lp-bg p-3 text-sm font-medium text-lp-deep" role="status">{{ session('sukses') }}</p>@endif
        @if (session('galat'))<p class="mt-3 rounded-xl bg-lp-bg p-3 text-sm font-medium text-lp-deep" role="alert">{{ session('galat') }}</p>@endif
    </header>

    {{-- Chip folder dan label khusus HP --}}
    <nav class="flex gap-2 overflow-x-auto pb-1 lg:hidden" aria-label="Folder dan label catatan">
        <a href="/catatan" class="shrink-0 rounded-full px-3.5 py-2 text-[13px] font-semibold {{ ! $aktifFolder && ! $aktifLabel && ! request('pin') ? 'bg-lp-deep text-white' : 'bg-white text-lp-deep shadow-sm' }}">Semua {{ $jumlahSemua }}</a>
        <a href="/catatan?pin=1" class="shrink-0 rounded-full bg-white px-3.5 py-2 text-[13px] font-semibold text-lp-deep shadow-sm">Dipin {{ $jumlahPin }}</a>
        @foreach ($folders as $f)
            <a href="/catatan?folder={{ $f->id }}" class="shrink-0 rounded-full px-3.5 py-2 text-[13px] font-semibold {{ (string) $aktifFolder === (string) $f->id ? 'bg-lp-deep text-white' : 'bg-white text-lp-deep shadow-sm' }}">▱ {{ $f->nama }} {{ $f->catatans_count }}</a>
        @endforeach
        @foreach ($labels as $l)
            <a href="/catatan?label={{ $l->id }}" class="shrink-0 rounded-full bg-white px-3.5 py-2 text-[13px] font-semibold text-lp-deep shadow-sm"><span class="mr-1 inline-block h-2 w-2 rounded-full" style="background:{{ $l->warna }}"></span>{{ $l->nama }} {{ $l->catatans_count }}</a>
        @endforeach
    </nav>

    <div class="grid items-start gap-4 lg:grid-cols-[15rem_minmax(0,1fr)] xl:grid-cols-[15rem_minmax(0,1fr)_17rem]">
        <aside class="hidden space-y-4 lg:block">
            <section class="rounded-2xl bg-white p-3 shadow-sm" aria-label="Folder catatan">
                <div class="flex items-center justify-between px-1">
                    <h2 class="font-display text-sm font-bold text-lp-deep">Folder</h2>
                    <button type="button" id="tambah-folder" class="grid h-7 w-7 place-items-center rounded-lg bg-lp-bg font-bold text-lp-deep" aria-label="Tambah folder"><svg class="lp-ikon-svg lp-ikon-svg-kecil" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M12 5v14M5 12h14"/></svg></button>
                </div>
                <ul class="mt-2 space-y-0.5 text-sm">
                    @foreach ([['Semua catatan', '/catatan', $jumlahSemua, ! $aktifFolder && ! request('pin') && ! request('pengingat') && ! request('template') && ! $sampah],
                        ['Dipin', '/catatan?pin=1', $jumlahPin, request()->boolean('pin')],
                        ['Pengingat dekat', '/catatan?pengingat=1', $jumlahPengingat, request()->boolean('pengingat')],
                        ['Template toko', '/catatan?template=1', $jumlahTemplate, request()->boolean('template')],
                        ['Sampah', '/catatan?sampah=1', $jumlahSampah, $sampah]] as [$namaMenu, $urlMenu, $jumlahMenu, $aktifMenu])
                        <li><a href="{{ $urlMenu }}" class="flex items-center justify-between rounded-lg px-2.5 py-2 {{ $aktifMenu ? 'bg-lp-deep font-semibold text-white' : 'hover:bg-lp-bg' }}">
                            <span class="flex min-w-0 items-center gap-2"><svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! $ikonMenu[$namaMenu] !!}</svg><span class="truncate">{{ $namaMenu }}</span></span><span class="text-xs opacity-70">{{ $jumlahMenu }}</span></a></li>
                    @endforeach
                    @foreach ($folders as $f)
                        <li class="group flex items-center gap-1 rounded-lg px-1 {{ (string) $aktifFolder === (string) $f->id ? 'bg-lp-sky/20' : 'hover:bg-lp-bg' }}">
                            <a class="flex min-w-0 flex-1 items-center justify-between px-1.5 py-2" href="/catatan?folder={{ $f->id }}">
                                <span class="truncate">▱ {{ $f->nama }}</span><span class="text-xs text-slate-400">{{ $f->catatans_count }}</span></a>
                            <form method="POST" action="/catatan/folder/{{ $f->id }}/ubah" onsubmit="var n=prompt('Nama folder baru', @js($f->nama)); if(!n) return false; this.nama.value=n;">@csrf
                                <input type="hidden" name="nama"><button class="px-1 text-[11px] text-slate-400 opacity-0 group-hover:opacity-100 focus:opacity-100" title="Ubah nama folder">Ubah</button></form>
                            <form method="POST" action="/catatan/folder/{{ $f->id }}/hapus" onsubmit="return confirm('Hapus folder ini? Catatannya tetap ada tanpa folder.')">@csrf
                                <button class="px-1 text-[11px] text-slate-400 opacity-0 group-hover:opacity-100 focus:opacity-100" title="Hapus folder">Hapus</button></form>
                        </li>
                    @endforeach
                </ul>
                <form method="POST" action="/catatan/folder" id="form-folder" class="mt-2 hidden gap-2">@csrf
                    <input name="nama" required maxlength="80" placeholder="Nama folder" class="min-w-0 flex-1 rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <button class="rounded-xl bg-lp-primary px-3 py-2 text-sm font-semibold text-white">Buat</button>
                </form>
            </section>
            <section class="rounded-2xl bg-white p-3 shadow-sm" aria-label="Label catatan">
                <h2 class="font-display px-1 text-sm font-bold text-lp-deep">Label</h2>
                <ul class="mt-2 space-y-0.5 text-sm">
                    @forelse ($labels as $l)
                        <li class="group flex items-center gap-1 rounded-lg px-1 {{ (string) $aktifLabel === (string) $l->id ? 'bg-lp-sky/20' : 'hover:bg-lp-bg' }}">
                            <a href="/catatan?label={{ $l->id }}" class="flex min-w-0 flex-1 items-center justify-between px-1.5 py-2">
                                <span class="truncate"><span class="mr-2 inline-block h-2.5 w-2.5 rounded-full" style="background:{{ $l->warna }}"></span>{{ $l->nama }}</span>
                                <span class="text-xs text-slate-400">{{ $l->catatans_count }}</span></a>
                            <form method="POST" action="/catatan/label/{{ $l->id }}/hapus" onsubmit="return confirm('Hapus label ini dari semua catatan?')">@csrf
                                <button class="px-1 text-slate-400 opacity-0 group-hover:opacity-100 focus:opacity-100" aria-label="Hapus label {{ $l->nama }}"><svg class="lp-ikon-x lp-ikon-x-kecil" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg></button></form>
                        </li>
                    @empty
                        <li class="px-1.5 py-2 text-xs text-slate-400">Belum ada label. Tambahkan dari editor.</li>
                    @endforelse
                </ul>
            </section>
        </aside>

        <section aria-label="Daftar catatan">
            <form method="GET" action="/catatan" id="form-saring" class="rounded-2xl bg-white p-3 shadow-sm">
                @if ($sampah)<input type="hidden" name="sampah" value="1">@endif
                <div class="flex flex-wrap items-center gap-2">
                    <label class="min-w-44 flex-1">
                        <span class="sr-only">Cari catatan</span>
                        <input name="q" value="{{ request('q') }}" placeholder="Cari judul atau isi catatan" data-saring-otomatis
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-lp-primary">
                    </label>
                    <button type="button" id="buka-saring-hp" class="rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-semibold text-lp-deep lg:hidden">Saring</button>
                    <div id="saring-lanjutan" class="hidden w-full flex-wrap items-center gap-2 lg:flex lg:w-auto">
                        <select name="folder" data-saring-otomatis aria-label="Folder" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                            <option value="">Semua folder</option>
                            @foreach ($folders as $f)<option value="{{ $f->id }}" @selected((string) $aktifFolder === (string) $f->id)>{{ $f->nama }}</option>@endforeach
                        </select>
                        <select name="label" data-saring-otomatis aria-label="Label" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                            <option value="">Semua label</option>
                            @foreach ($labels as $l)<option value="{{ $l->id }}" @selected((string) $aktifLabel === (string) $l->id)>{{ $l->nama }}</option>@endforeach
                        </select>
                        <select name="urut" data-saring-otomatis aria-label="Urutan" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                            <option value="pin" @selected(request('urut', 'pin') === 'pin')>Pin dan terbaru</option>
                            <option value="manual" @selected(request('urut') === 'manual')>Urutan manual</option>
                            <option value="judul" @selected(request('urut') === 'judul')>Judul A sampai Z</option>
                            <option value="lama" @selected(request('urut') === 'lama')>Terlama diubah</option>
                        </select>
                        <label class="flex cursor-pointer items-center gap-2 rounded-full border border-slate-200 px-3 py-2 text-sm font-semibold text-lp-deep">
                            <input type="checkbox" name="pin" value="1" data-saring-otomatis class="peer sr-only" @checked(request()->boolean('pin'))>
                            <span class="relative h-5 w-9 rounded-full bg-slate-200 transition peer-checked:bg-lp-primary after:absolute after:top-0.5 after:left-0.5 after:h-4 after:w-4 after:rounded-full after:bg-white after:transition peer-checked:after:translate-x-4"></span>
                            Hanya pin
                        </label>
                    </div>
                    <div class="ml-auto flex rounded-xl border border-slate-200 p-0.5" role="group" aria-label="Tampilan daftar">
                        <button type="button" data-tampilan="grid" class="rounded-lg px-3 py-1.5 text-sm font-semibold" aria-label="Tampilan grid">▦</button>
                        <button type="button" data-tampilan="list" class="rounded-lg px-3 py-1.5 text-sm font-semibold" aria-label="Tampilan list">☰</button>
                    </div>
                </div>
                <p class="mt-2 text-[11px] text-slate-400">Saringan berjalan otomatis saat mengetik atau memilih.</p>
            </form>

            <div id="daftar-catatan" class="lp-stagger mt-3 grid gap-3 sm:grid-cols-2" data-stagger>
            @forelse ($catatans as $c)
                @php
                    $tugasCatatan = collect((array) $c->tugas);
                    $tugasSelesai = $tugasCatatan->filter(fn ($t) => ($t['status'] ?? '') === 'selesai' || ! empty($t['selesai']))->count();
                    $adaGrafik = str_contains((string) $c->isi_html, 'data-blok="grafik"') || str_contains((string) $c->isi_html, "data-blok='grafik'");
                @endphp
                <article class="group flex flex-col rounded-2xl bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                    <div class="flex items-start justify-between gap-2">
                        <a href="/catatan/{{ $c->id }}" class="font-display line-clamp-2 min-w-0 font-bold text-lp-deep hover:underline">{{ $c->pin ? '📌 ' : '' }}{{ $c->judul }}</a>
                        <span class="shrink-0 text-[11px] text-slate-400">{{ $c->updated_at->translatedFormat('d M') }}</span>
                    </div>
                    <p class="mt-1.5 line-clamp-3 flex-1 text-sm leading-relaxed text-slate-500">{{ $c->cuplikan(180) ?: 'Catatan kosong. Klik untuk mulai menulis.' }}</p>
                    @php $svgMindMap = $sampah ? '' : \App\Support\CatatanMindMap::svgMini(\App\Support\CatatanMindMap::dariCatatan($c->isi_html, $c->judul), (session('preferensi.mode_tampilan') ?? auth()->user()?->preferences['mode_tampilan'] ?? 'terang') === 'gelap'); @endphp
                    @if ($svgMindMap)<a href="/catatan/{{ $c->id }}/mindmap" class="lp-mm-pratinjau" aria-label="Buka mind map {{ $c->judul }}">{!! $svgMindMap !!}</a>@endif
                    <div class="mt-3 flex flex-wrap gap-1.5 text-[11px]">
                        @if ($c->folder)<span class="rounded-full bg-slate-100 px-2 py-1 font-semibold text-slate-600">▱ {{ $c->folder->nama }}</span>@endif
                        @foreach ($c->labels as $l)<span class="rounded-full px-2 py-1 font-semibold text-white" style="background:{{ $l->warna }}">{{ $l->nama }}</span>@endforeach
                        @if ($c->is_template)<span class="rounded-full bg-lp-sky/20 px-2 py-1 font-semibold text-lp-deep">Template</span>@endif
                        @foreach ($c->tautans->take(2) as $t)<a href="{{ $t->url() }}" class="rounded-full bg-lp-bg px-2 py-1 font-semibold text-lp-deep">{{ $t->namaJenis() }}: {{ $t->label }}</a>@endforeach
                        @if ($c->lampirans_count)<span class="rounded-full bg-slate-100 px-2 py-1 text-slate-500">{{ $c->lampirans_count }} lampiran</span>@endif
                        @if ($adaGrafik)<span class="rounded-full bg-lp-sky/20 px-2 py-1 font-semibold text-lp-deep">Ada grafik</span>@endif
                        @if ($c->pengingat_at)<span class="rounded-full bg-lp-deep px-2 py-1 font-semibold text-white">Pengingat {{ $c->pengingat_at->translatedFormat('d M H:i') }}{{ $c->pengingat_ulang !== 'tidak' ? ' · ' . $c->pengingat_ulang : '' }}</span>@endif
                    </div>
                    @if ($tugasCatatan->isNotEmpty())
                        <div class="mt-3">
                            <div class="flex justify-between text-[11px] font-semibold text-slate-500"><span>Tugas</span><span>{{ $tugasSelesai }}/{{ $tugasCatatan->count() }} selesai</span></div>
                            <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-lp-primary" style="width:{{ $tugasCatatan->count() ? round($tugasSelesai / $tugasCatatan->count() * 100) : 0 }}%"></div></div>
                            <ul class="mt-2 space-y-0.5 text-xs text-slate-500">
                                @foreach ($tugasCatatan->take(3) as $t)<li>{{ (($t['status'] ?? '') === 'selesai' || ! empty($t['selesai'])) ? '☑' : '☐' }} {{ $t['teks'] }}@if (! empty($t['tempo'])) <span class="text-slate-400">tempo {{ $t['tempo'] }}</span>@endif</li>@endforeach
                            </ul>
                        </div>
                    @endif
                    <div class="mt-4 flex flex-wrap gap-1.5 border-t border-slate-100 pt-3 text-xs font-semibold opacity-100 transition lg:opacity-0 lg:group-hover:opacity-100 lg:focus-within:opacity-100">
                        @if ($sampah)
                            <form method="POST" action="/catatan/{{ $c->id }}/pulihkan">@csrf<button class="rounded-lg bg-lp-primary px-2.5 py-1.5 text-white">Pulihkan</button></form>
                            <form method="POST" action="/catatan/{{ $c->id }}/hapus-permanen" onsubmit="return confirm('Hapus permanen? Tindakan ini tidak bisa dibatalkan.')">@csrf
                                <input type="hidden" name="konfirmasi" value="HAPUS"><button class="rounded-lg border border-lp-deep px-2.5 py-1.5 text-lp-deep">Hapus permanen</button></form>
                        @else
                            <a class="rounded-lg bg-lp-primary px-2.5 py-1.5 text-white" href="/catatan/{{ $c->id }}">Buka</a>
                            <a class="rounded-lg border border-slate-200 px-2.5 py-1.5" href="/catatan/{{ $c->id }}/mindmap">Mind Map</a>
                            <a class="rounded-lg border border-slate-200 px-2.5 py-1.5" href="?nara=1&catatan={{ $c->id }}" data-buka-nara data-catatan-id="{{ $c->id }}" data-catatan-judul="{{ $c->judul }}">Tanya Nara</a>
                            <form method="POST" action="/catatan/{{ $c->id }}/pin">@csrf<button class="rounded-lg border border-slate-200 px-2.5 py-1.5">{{ $c->pin ? 'Lepas pin' : 'Pin' }}</button></form>
                            <form method="POST" action="/catatan/{{ $c->id }}/duplikat">@csrf<button class="rounded-lg border border-slate-200 px-2.5 py-1.5">Duplikat</button></form>
                            <form method="POST" action="/catatan/{{ $c->id }}/urutan">@csrf<input type="hidden" name="arah" value="naik"><button class="rounded-lg border border-slate-200 px-2.5 py-1.5" title="Naikkan urutan manual">↑</button></form>
                            <form method="POST" action="/catatan/{{ $c->id }}/urutan">@csrf<input type="hidden" name="arah" value="turun"><button class="rounded-lg border border-slate-200 px-2.5 py-1.5" title="Turunkan urutan manual">↓</button></form>
                            <form method="POST" action="/catatan/{{ $c->id }}/sampah" onsubmit="return confirm('Pindahkan catatan ini ke sampah?')">@csrf<button class="rounded-lg border border-slate-200 px-2.5 py-1.5">Sampah</button></form>
                        @endif
                    </div>
                </article>
            @empty
                <div class="rounded-2xl bg-white p-8 text-center shadow-sm sm:col-span-2">
                    <img src="/images/maskot-agen.png" alt="Maskot Agen LapakPilot" class="mx-auto h-28 w-28 rounded-full object-cover">
                    <p class="font-display mt-4 font-bold text-lp-deep">{{ $sampah ? 'Sampah kosong' : 'Belum ada catatan yang cocok' }}</p>
                    <p class="mx-auto mt-1 max-w-sm text-sm text-slate-500">Mulai dari catatan pertama, template siap pakai, atau impor berkas yang sudah kamu punya.</p>
                    <div class="mt-4 flex flex-wrap justify-center gap-2">
                        <form method="POST" action="/catatan">@csrf<button class="rounded-xl bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white">Buat catatan pertama</button></form>
                        <form method="POST" action="/catatan">@csrf<input type="hidden" name="template_bawaan" value="Catatan rapat">
                            <button class="rounded-xl border border-lp-primary px-4 py-2.5 text-sm font-semibold text-lp-deep">Pakai template</button></form>
                        <button type="button" data-buka-impor class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-lp-deep">Impor berkas</button>
                    </div>
                </div>
            @endforelse
            </div>
        </section>

        <aside class="space-y-4 lg:col-start-2 xl:col-start-auto" aria-label="Ringkasan catatan">
            <section class="rounded-2xl bg-white p-4 shadow-sm">
                <h2 class="font-display text-sm font-bold text-lp-deep">Pengingat dan tugas dekat</h2>
                @forelse ($pengingatDekat as $c)
                    <a href="/catatan/{{ $c->id }}" class="mt-2.5 block rounded-xl bg-lp-bg px-3 py-2.5">
                        <span class="block truncate text-sm font-semibold text-lp-deep">{{ $c->judul }}</span>
                        <span class="text-xs text-slate-500">{{ $c->pengingat_at->translatedFormat('d M Y H:i') }}{{ $c->pengingat_ulang !== 'tidak' ? ' · berulang ' . $c->pengingat_ulang : '' }}</span>
                    </a>
                @empty
                    <p class="mt-2 text-xs text-slate-400">Tidak ada pengingat dalam 7 hari.</p>
                @endforelse
                @if ($tugasBelum->isNotEmpty())
                    <h3 class="mt-4 text-xs font-bold tracking-wide text-slate-400 uppercase">Tugas belum selesai</h3>
                    <ul class="mt-2 space-y-2 text-sm">
                        @foreach ($tugasBelum as $t)
                            <li class="flex items-start justify-between gap-2">
                                <a href="/catatan/{{ $t['catatan']->id }}" class="min-w-0"><span class="block truncate font-medium text-lp-deep">{{ $t['teks'] }}</span>
                                <span class="text-[11px] text-slate-400">{{ $t['catatan']->judul }}{{ $t['tempo'] ? ' · tempo ' . $t['tempo'] : '' }}</span></a>
                                <span class="shrink-0 rounded-full bg-lp-sky/20 px-2 py-0.5 text-[11px] font-semibold text-lp-deep">{{ $t['status'] === 'proses' ? 'Proses' : 'Belum' }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
            <section class="rounded-2xl bg-white p-4 shadow-sm">
                <h2 class="font-display text-sm font-bold text-lp-deep">Terakhir diubah</h2>
                <ul class="mt-2 space-y-2 text-sm">
                    @forelse ($terakhirDiubah as $c)
                        <li><a href="/catatan/{{ $c->id }}" class="block truncate font-medium text-lp-deep hover:underline">{{ $c->judul }}</a>
                        <span class="text-[11px] text-slate-400">{{ $c->updated_at->translatedFormat('d M Y H:i') }}</span></li>
                    @empty
                        <li class="text-xs text-slate-400">Belum ada catatan.</li>
                    @endforelse
                </ul>
                <div class="mt-4 grid grid-cols-2 gap-2">
                    <a href="/catatan/kalender" class="rounded-xl bg-lp-bg px-3 py-2.5 text-center text-[13px] font-bold text-lp-deep">Kalender</a>
                    <a href="/catatan/kanban" class="rounded-xl bg-lp-bg px-3 py-2.5 text-center text-[13px] font-bold text-lp-deep">Kanban</a>
                </div>
            </section>
        </aside>
    </div>
</div>

{{-- Panel impor geser kanan --}}
<div id="panel-impor" class="fixed inset-0 z-[70] hidden" role="dialog" aria-modal="true" aria-label="Impor catatan">
    <button type="button" data-tutup-impor class="absolute inset-0 h-full w-full bg-lp-deep/50" aria-label="Tutup panel impor"></button>
    <aside class="absolute top-0 right-0 flex h-full w-full max-w-md flex-col bg-white p-5 shadow-2xl">
        <div class="flex items-center justify-between">
            <div><h2 class="font-display text-lg font-bold text-lp-deep">Impor jadi catatan</h2>
            <p class="text-sm text-slate-500">Teks, Markdown, CSV, Word, PDF, atau gambar.</p></div>
            <button type="button" data-tutup-impor class="grid h-10 w-10 place-items-center rounded-xl bg-lp-bg text-xl text-lp-deep" aria-label="Tutup"><svg class="lp-ikon-x" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
        </div>
        <form method="POST" action="/catatan/impor" enctype="multipart/form-data" id="form-impor" class="mt-5 flex flex-1 flex-col">@csrf
            <label id="zona-seret" class="grid flex-1 cursor-pointer place-items-center rounded-2xl border-2 border-dashed border-lp-sky bg-lp-bg/60 p-6 text-center transition">
                <span>
                    <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-lp-deep text-2xl text-lp-sky" aria-hidden="true">⇪</span>
                    <span class="mt-3 block font-display font-bold text-lp-deep">Seret berkas ke sini</span>
                    <span class="mt-1 block text-sm text-slate-500">atau klik untuk memilih. Maksimal 5 MB.</span>
                    <span id="pratinjau-impor" class="mt-4 hidden rounded-xl bg-white px-3 py-2 text-left text-[13px] text-lp-deep shadow-sm"></span>
                </span>
                <input type="file" name="berkas" id="berkas-impor" required accept=".txt,.md,.markdown,.csv,.docx,.pdf,.png,.jpg,.jpeg,.webp" class="sr-only">
            </label>
            <input type="hidden" name="ocr_teks" id="ocr-teks">
            <p id="status-ocr" class="mt-3 text-xs text-slate-400" role="status">Berkas asli tersimpan sebagai lampiran. OCR gambar berjalan di browser dan butuh internet, OCR server belum aktif.</p>
            <button class="mt-4 w-full rounded-xl bg-lp-primary px-4 py-3 text-sm font-semibold text-white">Impor jadi catatan</button>
        </form>
    </aside>
</div>

<form method="POST" action="/catatan" class="fixed right-4 bottom-24 z-40 lg:hidden">@csrf
    <button class="rounded-full bg-lp-primary px-4 py-3 text-sm font-bold text-white shadow-lg" aria-label="Catatan baru">+ Catatan</button>
</form>

<script>
(function () {
    var formSaring = document.getElementById('form-saring'), timer;
    document.querySelectorAll('[data-saring-otomatis]').forEach(function (el) {
        el.addEventListener(el.tagName === 'INPUT' && el.type === 'text' || el.name === 'q' ? 'input' : 'change', function () {
            clearTimeout(timer); timer = setTimeout(function () { formSaring.requestSubmit(); }, el.name === 'q' ? 450 : 0);
        });
    });
    var saringHp = document.getElementById('saring-lanjutan');
    document.getElementById('buka-saring-hp').addEventListener('click', function () {
        saringHp.classList.toggle('hidden'); saringHp.classList.toggle('flex');
    });
    var tambahFolder = document.getElementById('tambah-folder'), formFolder = document.getElementById('form-folder');
    if (tambahFolder) tambahFolder.addEventListener('click', function () {
        formFolder.classList.toggle('hidden'); formFolder.classList.toggle('flex');
        var input = formFolder.querySelector('input'); if (input) input.focus();
    });
    var daftar = document.getElementById('daftar-catatan');
    function setTampilan(mode) {
        localStorage.setItem('catatan-tampilan', mode);
        daftar.classList.toggle('sm:grid-cols-2', mode === 'grid');
        document.querySelectorAll('[data-tampilan]').forEach(function (b) {
            var aktif = b.dataset.tampilan === mode;
            b.classList.toggle('bg-lp-deep', aktif); b.classList.toggle('text-white', aktif);
            b.setAttribute('aria-pressed', aktif ? 'true' : 'false');
        });
    }
    document.querySelectorAll('[data-tampilan]').forEach(function (b) {
        b.addEventListener('click', function () { setTampilan(b.dataset.tampilan); });
    });
    setTampilan(localStorage.getItem('catatan-tampilan') === 'list' ? 'list' : 'grid');

    var panel = document.getElementById('panel-impor');
    document.querySelectorAll('[data-buka-impor]').forEach(function (b) {
        b.addEventListener('click', function () { panel.classList.remove('hidden'); document.body.style.overflow = 'hidden'; });
    });
    document.querySelectorAll('[data-tutup-impor]').forEach(function (b) {
        b.addEventListener('click', function () { panel.classList.add('hidden'); document.body.style.overflow = ''; });
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !panel.classList.contains('hidden')) { panel.classList.add('hidden'); document.body.style.overflow = ''; }
    });
    var input = document.getElementById('berkas-impor'), status = document.getElementById('status-ocr'),
        ocr = document.getElementById('ocr-teks'), pratinjau = document.getElementById('pratinjau-impor'), zona = document.getElementById('zona-seret');
    function tampilBerkas(f) {
        if (!f) return;
        pratinjau.classList.remove('hidden');
        pratinjau.textContent = f.name + ' · ' + (f.size / 1024).toFixed(0) + ' KB · ' + (f.type || 'berkas');
        ocr.value = '';
        if (!/^image\//.test(f.type)) { status.textContent = 'Siap diimpor. Berkas asli akan tersimpan sebagai lampiran.'; return; }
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
    }
    input.addEventListener('change', function () { tampilBerkas(input.files[0]); });
    ['dragenter', 'dragover'].forEach(function (ev) { zona.addEventListener(ev, function (e) { e.preventDefault(); zona.classList.add('border-lp-primary', 'bg-lp-sky/20'); }); });
    ['dragleave', 'drop'].forEach(function (ev) { zona.addEventListener(ev, function (e) { e.preventDefault(); zona.classList.remove('border-lp-primary', 'bg-lp-sky/20'); }); });
    zona.addEventListener('drop', function (e) {
        if (e.dataTransfer.files.length) { input.files = e.dataTransfer.files; tampilBerkas(input.files[0]); }
    });
})();
</script>
@endsection
