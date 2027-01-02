@extends('layouts.console')
@section('content')
<div class="rise space-y-4">
    <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="font-display text-lg font-semibold text-lp-deep">Katalog produk</p>
                @include('partials.nara-pintu', ['perintah' => 'Rapikan katalog', 'teks' => 'Usulan rapian katalog dari Nara masuk persetujuan dulu, tidak diterapkan diam diam.'])
                <p class="mt-1 max-w-xl text-sm text-slate-500">Nara hanya boleh menyebut produk, harga, dan stok dari katalog ini. Harga lantai hanya tampil di konsol penjual, tidak pernah dibuka ke pembeli.</p>
            </div>
            <a href="/katalog/baru" class="btn-press shrink-0 rounded-lg bg-lp-primary px-4 py-2.5 text-sm font-semibold whitespace-nowrap text-white hover:bg-lp-deep">+ Tambah produk</a>
        </div>
        <div class="mt-4 flex flex-wrap gap-2 text-[13px] font-semibold">
            <span class="lp-kat-chip">{{ $ringkasan['total'] }} produk</span>
            <span class="lp-kat-chip">{{ $ringkasan['aktif'] }} aktif</span>
            <span class="lp-kat-chip">{{ $ringkasan['kritis'] }} stok kritis</span>
            <span class="lp-kat-chip">{{ $ringkasan['arsip'] }} di arsip</span>
        </div>
        <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4">
            <a href="/katalog/ekspor.xlsx?{{ http_build_query(array_filter($saring)) }}" class="btn-press rounded-lg bg-lp-primary px-3.5 py-2 text-[13px] font-semibold text-white hover:bg-lp-deep">Ekspor Excel (XLSX) saringan ini</a>
            <a href="/katalog/ekspor.csv?{{ http_build_query(array_filter($saring)) }}" class="btn-press rounded-lg border border-slate-300 px-3.5 py-2 text-[13px] font-semibold text-lp-deep">CSV cadangan</a>
            <a href="/katalog/template-impor.csv" class="btn-press rounded-lg border border-slate-300 px-3.5 py-2 text-[13px] font-semibold text-lp-deep">Template impor CSV</a>
            <form method="POST" action="/katalog/impor" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2">
                @csrf
                <label class="btn-press cursor-pointer rounded-lg border border-lp-primary px-3.5 py-2 text-[13px] font-semibold text-lp-deep">
                    Pilih CSV impor
                    <input type="file" name="berkas" accept=".csv,text/csv" class="hidden" onchange="this.form.querySelector('[data-impor-nama]').textContent = this.files[0] ? this.files[0].name : ''">
                </label>
                <span class="max-w-44 truncate text-xs text-slate-500" data-impor-nama></span>
                <button class="btn-press rounded-lg bg-lp-primary px-3.5 py-2 text-[13px] font-semibold text-white hover:bg-lp-deep">Impor</button>
            </form>
        </div>
        @if (session('impor_gagal'))
            <div class="mt-3 rounded-xl bg-lp-bg px-4 py-3 text-[13px] text-lp-deep">
                <p class="font-semibold">Baris yang dilewati saat impor:</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach (session('impor_gagal') as $g)<li>{{ $g }}</li>@endforeach
                </ul>
            </div>
        @endif
    </div>

    @if ($restock->isNotEmpty())
        <div class="rounded-2xl border border-lp-sky bg-lp-sky/10 p-5">
            <p class="font-display text-sm font-semibold text-lp-sidebar">Peringatan restock</p>
            <ul class="mt-2 space-y-2 text-sm text-slate-600">
                @foreach ($restock as $r)
                    <li>
                        <a href="/katalog/{{ $r['produk']->id }}/pratinjau" class="font-semibold text-lp-deep hover:underline">{{ $r['produk']->name }}</a>
                        {{ $r['usul']['habis'] ? 'stok habis' : 'stok tinggal ' . $r['usul']['stok'] }}.
                        @if ($r['usul']['pemasok'])
                            Usul pesan <strong>{{ $r['usul']['usul_qty'] }} pcs</strong> ke {{ $r['usul']['pemasok']->name }}
                            (Rp{{ number_format($r['usul']['pemasok']->unit_price, 0, ',', '.') }} per pcs, MOQ {{ $r['usul']['pemasok']->moq }},
                            kirim {{ $r['usul']['pemasok']->lead_days }} hari, perkiraan Rp{{ number_format($r['usul']['perkiraan_biaya'], 0, ',', '.') }}).
                            Keputusan pesan tetap di tanganmu.
                        @else
                            Belum ada pemasok tercatat untuk produk ini, usul pesan {{ $r['usul']['usul_qty'] }} pcs.
                            <a href="/pemasok/baru" class="font-semibold text-lp-primary hover:underline">Catat pemasok</a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <nav class="lp-segmented lp-subtab" data-segmented aria-label="Status produk">
        @foreach (['semua' => 'Semua', 'aktif' => 'Aktif', 'nonaktif' => 'Nonaktif', 'arsip' => 'Arsip'] as $v => $labelSeg)
            <a href="/katalog?{{ http_build_query(array_merge(array_filter($saring), ['status' => $v])) }}"
               class="shrink-0 rounded-full px-4 py-2 text-[13px] font-semibold whitespace-nowrap {{ $saring['status'] === $v ? 'aktif-seg bg-lp-primary text-white' : 'text-lp-deep' }}"
               @if ($saring['status'] === $v) aria-current="page" @endif>{{ $labelSeg }}</a>
        @endforeach
    </nav>

    <form method="GET" action="/katalog" class="rounded-2xl bg-white p-4 shadow-sm">
        <div class="grid grid-cols-2 gap-2.5 md:grid-cols-4 xl:grid-cols-8">
            <label class="col-span-2 block">
                <span class="text-xs font-semibold text-slate-500">Cari nama, deskripsi, kategori</span>
                <input name="q" value="{{ $saring['q'] }}" placeholder="Cari produk..." class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <label class="block">
                <span class="text-xs font-semibold text-slate-500">Status</span>
                <select name="status" class="mt-1 w-full rounded-lg border border-slate-300 px-2 py-2 text-sm">
                    @foreach (['semua' => 'Semua (tanpa arsip)', 'aktif' => 'Aktif', 'nonaktif' => 'Nonaktif', 'arsip' => 'Arsip'] as $v => $label)
                        <option value="{{ $v }}" @selected($saring['status'] === $v)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block">
                <span class="text-xs font-semibold text-slate-500">Kategori</span>
                <select name="kategori" class="mt-1 w-full rounded-lg border border-slate-300 px-2 py-2 text-sm">
                    <option value="">Semua kategori</option>
                    <option value="__tanpa__" @selected($saring['kategori'] === '__tanpa__')>Belum berkategori</option>
                    @foreach ($kategoriAda as $kat)
                        <option value="{{ $kat }}" @selected($saring['kategori'] === $kat)>{{ $kat }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block">
                <span class="lp-label-harga">Stok</span>
                <select name="stok" class="mt-1 w-full rounded-lg border border-slate-300 px-2 py-2 text-sm">
                    @foreach (['' => 'Semua stok', 'menipis' => 'Menipis (1 sampai 3)', 'habis' => 'Habis', 'aman' => 'Aman (di atas 3)'] as $v => $label)
                        <option value="{{ $v }}" @selected($saring['stok'] === $v)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block">
                <span class="text-xs font-semibold text-slate-500">Nego</span>
                <select name="nego" class="mt-1 w-full rounded-lg border border-slate-300 px-2 py-2 text-sm">
                    @foreach (['' => 'Semua', 'bisa' => 'Bisa nego', 'pas' => 'Harga pas'] as $v => $label)
                        <option value="{{ $v }}" @selected($saring['nego'] === $v)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block">
                <span class="text-xs font-semibold text-slate-500">Kesehatan</span>
                <select name="kesehatan" class="mt-1 w-full rounded-lg border border-slate-300 px-2 py-2 text-sm">
                    @foreach (['' => 'Semua', 'sehat' => 'Sehat (85+)', 'perlu' => 'Perlu dilengkapi'] as $v => $label)
                        <option value="{{ $v }}" @selected($saring['kesehatan'] === $v)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block">
                <span class="text-xs font-semibold text-slate-500">Urutkan</span>
                <select name="urut" class="mt-1 w-full rounded-lg border border-slate-300 px-2 py-2 text-sm">
                    @foreach (['nama' => 'Nama A sampai Z', 'terbaru' => 'Terbaru', 'harga-rendah' => 'Harga terendah', 'harga-tinggi' => 'Harga tertinggi', 'stok-sedikit' => 'Stok tersedikit', 'stok-banyak' => 'Stok terbanyak', 'terjual' => 'Paling laris', 'kesehatan' => 'Kesehatan terendah'] as $v => $label)
                        <option value="{{ $v }}" @selected($saring['urut'] === $v)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <div class="mt-3 flex gap-2">
            <button class="btn-press rounded-lg bg-lp-primary px-4 py-2 text-sm font-semibold text-white hover:bg-lp-deep">Terapkan saringan</button>
            <a href="/katalog" class="btn-press rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-lp-deep">Atur ulang</a>
        </div>
    </form>

    <form id="bulk-katalog" method="POST" action="/katalog/bulk" class="rounded-2xl bg-white p-4 shadow-sm">
        @csrf
        <div class="flex flex-wrap items-center gap-2.5">
            <label class="flex items-center gap-2 text-sm font-semibold">
                <input type="checkbox" data-pilih-semua class="h-4 w-4 rounded accent-lp-primary">
                Pilih semua di halaman ini
            </label>
            <span class="tnum text-[13px] text-slate-500" data-bulk-hitung>0 terpilih</span>
            <select name="aksi" class="rounded-lg border border-slate-300 px-2 py-2 text-sm" data-bulk-aksi>
                <option value="aktif">Aktifkan</option>
                <option value="nonaktif">Nonaktifkan</option>
                <option value="arsip">Arsipkan</option>
                <option value="pulihkan">Pulihkan dari arsip</option>
                <option value="kategori">Pindah kategori</option>
                <option value="ekspor">Ekspor terpilih Excel (XLSX)</option>
                <option value="ekspor-csv">Ekspor terpilih CSV cadangan</option>
            </select>
            <input name="kategori" list="daftar-kategori-katalog" placeholder="Nama kategori tujuan"
                   class="hidden rounded-lg border border-slate-300 px-3 py-2 text-sm" data-bulk-kategori>
            <datalist id="daftar-kategori-katalog">
                @foreach ($daftarKategori as $kat)<option value="{{ $kat }}"></option>@endforeach
            </datalist>
            <button class="btn-press rounded-lg bg-lp-deep px-4 py-2 text-sm font-semibold text-white">Jalankan aksi massal</button>
        </div>
    </form>

    @if ($products->isEmpty())
        <div class="rounded-2xl bg-white p-6 shadow-sm">
            @include('partials.kosong', ['judul' => ($ringkasan['total'] + $ringkasan['arsip'] === 0) ? 'Katalogmu masih kosong' : 'Tidak ada produk yang cocok', 'teks' => 'Longgarkan saringan, atau tambah produk baru dan Nara bisa mulai melayani pembeli dari katalog ini.', 'aksiUrl' => '/katalog/baru', 'aksiLabel' => '+ Tambah produk'])
        </div>
    @else
        <div class="space-y-3">
        @foreach ($products as $p)
            @php $stat = $statistik[$p->id]; $sehat = $p->kesehatan; @endphp
            <article class="lp-produk-kartu rounded-2xl bg-white p-4 shadow-sm sm:p-5 {{ $p->archived_at ? 'opacity-75' : '' }}">
                <div class="flex gap-3.5">
                    <input type="checkbox" form="bulk-katalog" name="ids[]" value="{{ $p->id }}" data-pilih-produk
                           class="mt-1.5 h-4 w-4 shrink-0 rounded accent-lp-primary" aria-label="Pilih {{ $p->name }}">
                    <a href="/katalog/{{ $p->id }}/pratinjau" class="shrink-0">
                        @if (\App\Support\MediaProduk::tampil($p->image))
                            <img src="{{ $p->image }}" alt="{{ $p->name }}" class="h-20 w-20 rounded-2xl object-cover sm:h-24 sm:w-24" loading="lazy">
                        @else
                            <span class="flex h-20 w-20 items-center justify-center rounded-2xl bg-lp-bg text-3xl font-bold text-lp-deep sm:h-24 sm:w-24">{{ substr($p->name, 0, 1) }}</span>
                        @endif
                    </a>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                            <a href="/katalog/{{ $p->id }}/pratinjau" class="lp-produk-judul font-display font-semibold text-lp-ink hover:text-lp-deep">{{ $p->name }}</a>
                            <span class="lp-kat-chip">{{ $p->category ?: 'Belum berkategori' }}</span>
                            @if ($p->archived_at)
                                <span class="lp-kat-chip lp-kat-chip-arsip">Arsip</span>
                            @elseif ($p->is_active)
                                <span class="lp-kat-chip lp-kat-chip-aktif">Aktif</span>
                            @else
                                <span class="lp-kat-chip">Nonaktif</span>
                            @endif
                            <span class="lp-kat-chip">{{ $p->media_count }} media</span>
                        </div>
                        <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-[13px]">
                            <span class="font-semibold text-lp-deep">Kesehatan {{ $sehat['skor'] }}/100 · {{ $sehat['label'] }}</span>
                            <span class="lp-sehat-bar" role="img" aria-label="Skor kesehatan {{ $sehat['skor'] }} dari 100">
                                <span style="width:{{ $sehat['skor'] }}%"></span>
                            </span>
                            @if ($sehat['kurang'])
                                <span class="text-slate-500">{{ implode(' · ', array_slice($sehat['kurang'], 0, 2)) }}</span>
                            @endif
                        </div>
                        <dl class="lp-produk-stat tnum mt-3 text-center" aria-label="Statistik {{ $p->name }}">
                            <div class="lp-stat-mini"><dt>Dilihat</dt><dd>{{ $stat['ada_catatan'] ? $stat['dilihat'] : 'belum tercatat' }}</dd></div>
                            <div class="lp-stat-mini"><dt>Keranjang</dt><dd>{{ $stat['ada_catatan'] ? $stat['keranjang'] : 'belum tercatat' }}</dd></div>
                            <div class="lp-stat-mini"><dt>Chat</dt><dd>{{ $stat['ada_catatan'] ? $stat['chat'] : 'belum tercatat' }}</dd></div>
                            <div class="lp-stat-mini"><dt>Terjual</dt><dd>{{ $stat['terjual_total'] }}</dd></div>
                            <div class="lp-stat-mini"><dt>Konversi</dt><dd>{{ $stat['konversi'] !== null ? number_format($stat['konversi'], 1, ',', '.') . '%' : 'belum tercatat' }}</dd></div>
                            <div class="lp-stat-mini"><dt>Rating</dt><dd>{{ $stat['rating'] !== null ? number_format($stat['rating'], 1, ',', '.') . ' (' . $stat['ulasan'] . ')' : 'belum ada' }}</dd></div>
                        </dl>
                        @if (! $stat['ada_catatan'])
                            <p class="mt-1.5 text-[11px] text-slate-400">Dilihat, keranjang, dan chat mulai tercatat {{ $stat['mulai']?->translatedFormat('d M Y') }}. Masa sebelumnya belum tercatat, jadi tidak dikarang.</p>
                        @endif
                    </div>
                </div>

                <div class="lp-produk-harga mt-4 border-t border-slate-100 pt-4">
                    <label class="block">
                        <span class="lp-label-harga">Harga jual (Rp)</span>
                        <input type="number" min="1000" step="500" value="{{ $p->price }}" data-inline="price" data-produk="{{ $p->id }}"
                               class="tnum mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
                    </label>
                    @if ($bolehLantai ?? true)
                    <label class="block">
                        <span class="lp-label-harga">Harga lantai (Rp)</span>
                        <input type="number" min="0" step="500" value="{{ $p->floor_price }}" placeholder="Harga pas" data-inline="floor_price" data-produk="{{ $p->id }}"
                               class="tnum mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
                    </label>
                    @endif
                    <label class="block">
                        <span class="text-xs font-semibold text-slate-500">Stok</span>
                        <input type="number" min="0" value="{{ $p->stock }}" data-inline="stock" data-produk="{{ $p->id }}"
                               class="tnum mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
                    </label>
                </div>
                <p class="mt-1 h-4 text-xs font-medium text-lp-deep" data-inline-status="{{ $p->id }}" aria-live="polite"></p>

                <div class="lp-produk-aksi mt-2">
                    <form method="POST" action="/katalog/{{ $p->id }}/saklar">
                        @csrf
                        <input type="hidden" name="jenis" value="aktif">
                        <input type="hidden" name="nilai" value="{{ $p->is_active ? 0 : 1 }}">
                        <button class="btn-press rounded-full border px-3.5 py-1.5 text-[13px] font-semibold {{ $p->is_active ? 'border-lp-primary bg-lp-sky/20 text-lp-deep' : 'border-slate-300 text-slate-500' }}"
                                role="switch" aria-checked="{{ $p->is_active ? 'true' : 'false' }}">
                            Aktif {{ $p->is_active ? 'nyala' : 'mati' }}
                        </button>
                    </form>
                    @if ($bolehLantai ?? true)
                    <form method="POST" action="/katalog/{{ $p->id }}/saklar">
                        @csrf
                        <input type="hidden" name="jenis" value="nego">
                        <input type="hidden" name="nilai" value="{{ $p->negotiable ? 0 : 1 }}">
                        <button class="btn-press rounded-full border px-3.5 py-1.5 text-[13px] font-semibold {{ $p->negotiable ? 'border-lp-primary bg-lp-sky/20 text-lp-deep' : 'border-slate-300 text-slate-500' }}"
                                role="switch" aria-checked="{{ $p->negotiable ? 'true' : 'false' }}">
                            Bisa nego {{ $p->negotiable ? 'nyala' : 'mati' }}
                        </button>
                    </form>
                    @endif
                    <a href="/katalog/{{ $p->id }}/pratinjau" class="btn-press rounded-full border border-slate-300 px-3.5 py-1.5 text-[13px] font-semibold text-lp-deep">Pratinjau pembeli</a>
                    <a href="/katalog/{{ $p->id }}/ubah" class="btn-press rounded-full border border-slate-300 px-3.5 py-1.5 text-[13px] font-semibold text-lp-deep">Ubah</a>
                    <form method="POST" action="/katalog/{{ $p->id }}/duplikat">
                        @csrf
                        <button class="btn-press rounded-full border border-slate-300 px-3.5 py-1.5 text-[13px] font-semibold text-lp-deep">Duplikat</button>
                    </form>
                    <form method="POST" action="/katalog/{{ $p->id }}/rapikan">
                        @csrf
                        <button class="btn-press rounded-full border border-slate-300 px-3.5 py-1.5 text-[13px] font-semibold text-lp-deep">Rapikan deskripsi</button>
                    </form>
                    @if ($p->archived_at)
                        <form method="POST" action="/katalog/{{ $p->id }}/pulihkan">
                            @csrf
                            <button class="btn-press rounded-full bg-lp-primary px-3.5 py-1.5 text-[13px] font-semibold text-white">Pulihkan dari arsip</button>
                        </form>
                    @else
                        <form method="POST" action="/katalog/{{ $p->id }}" onsubmit="return confirm('Arsipkan produk ini? Produk hilang dari pembeli dan agen, tetapi pesanan, ulasan, dan media tetap utuh dan bisa dipulihkan.')">
                            @csrf @method('DELETE')
                            <button class="btn-press rounded-full border border-slate-300 px-3.5 py-1.5 text-[13px] font-semibold text-lp-deep">Arsipkan</button>
                        </form>
                    @endif
                </div>
            </article>
        @endforeach
        </div>
    @endif
    @include('partials.pagination', ['paginator' => $products])
</div>
<script>
(function () {
    var tokenEl = document.querySelector('#bulk-katalog input[name="_token"]');
    var token = tokenEl ? tokenEl.value : '';
    document.querySelectorAll('[data-inline]').forEach(function (input) {
        input.dataset.awal = input.value;
        input.addEventListener('change', function () {
            var status = document.querySelector('[data-inline-status="' + input.dataset.produk + '"]');
            status.textContent = 'Menyimpan...';
            fetch('/katalog/' + input.dataset.produk + '/inline', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                body: JSON.stringify({ field: input.dataset.inline, value: input.value === '' ? null : parseInt(input.value, 10), nilai_awal: input.dataset.awal === '' ? null : parseInt(input.dataset.awal, 10) })
            }).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
            .then(function (hasil) {
                if (hasil.ok && hasil.j.ok) {
                    if (hasil.j.value !== null && hasil.j.value !== undefined) input.value = hasil.j.value;
                    input.dataset.awal = input.value;
                    status.textContent = 'Tersimpan dan tercatat di riwayat.';
                } else {
                    input.value = input.dataset.awal;
                    status.textContent = hasil.j.pesan || 'Gagal menyimpan, nilai dikembalikan.';
                }
            }).catch(function () {
                input.value = input.dataset.awal;
                status.textContent = 'Jaringan bermasalah, nilai dikembalikan.';
            });
        });
    });
    var pilihSemua = document.querySelector('[data-pilih-semua]');
    var hitung = document.querySelector('[data-bulk-hitung]');
    function segarHitung() {
        var n = document.querySelectorAll('[data-pilih-produk]:checked').length;
        hitung.textContent = n + ' terpilih';
    }
    document.querySelectorAll('[data-pilih-produk]').forEach(function (c) {
        c.addEventListener('change', segarHitung);
    });
    if (pilihSemua) pilihSemua.addEventListener('change', function () {
        document.querySelectorAll('[data-pilih-produk]').forEach(function (c) { c.checked = pilihSemua.checked; });
        segarHitung();
    });
    var aksi = document.querySelector('[data-bulk-aksi]');
    var kategori = document.querySelector('[data-bulk-kategori]');
    function segarAksi() { kategori.classList.toggle('hidden', aksi.value !== 'kategori'); }
    aksi.addEventListener('change', segarAksi);
    segarAksi();
    segarHitung();
})();
</script>
@endsection
