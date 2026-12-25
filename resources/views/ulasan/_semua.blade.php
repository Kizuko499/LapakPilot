{{-- Tab Semua Ulasan. Data sudah dipaginasi server dan hanya milik toko aktif. --}}
@php
    $namaBulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $labelPeriode = [
        'semua' => 'Semua waktu',
        'hari-ini' => 'Hari ini',
        'bulan-ini' => 'Bulan ini',
        'tahun-ini' => 'Tahun ini',
        'rentang' => 'Rentang tanggal',
    ];
    $parameterDasar = array_filter([
        'tab' => 'semua',
        'q' => $filter['q'],
        'status' => $filter['status'] !== 'semua' ? $filter['status'] : null,
        'rating' => $filter['rating'],
        'produk' => $filter['produkId'],
        'urut' => $filter['urut'] !== 'terbaru' ? $filter['urut'] : null,
    ], fn ($nilai) => $nilai !== null && $nilai !== '');
@endphp

<section class="lp-semua-ulasan mt-4 rounded-2xl border border-slate-200 bg-white p-4" aria-labelledby="judul-semua-ulasan">
    <div class="flex flex-wrap items-start gap-3">
        <div class="min-w-0 flex-1">
            <h2 id="judul-semua-ulasan" class="text-base font-extrabold text-lp-ink">Semua Ulasan</h2>
            <p class="mt-1 text-sm text-slate-500">Seluruh riwayat ulasan toko, termasuk yang tersembunyi. Saring menurut tanggal, status, produk, pembeli, atau isi ulasan.</p>
        </div>
        <span class="tnum shrink-0 rounded-full bg-lp-sky/20 px-3 py-1.5 text-xs font-bold text-lp-deep">{{ $ulasan->total() }} hasil</span>
    </div>

    <nav class="mt-4 flex flex-wrap gap-2" aria-label="Preset tanggal ulasan">
        @foreach ($labelPeriode as $nilai => $label)
            @php $tautanPreset = '/ulasan?' . http_build_query($parameterDasar + ($nilai === 'semua' ? [] : ['periode' => $nilai])); @endphp
            <a href="{{ $tautanPreset }}" class="lp-preset-tanggal {{ $filter['periode'] === $nilai ? 'aktif' : '' }}" @if ($filter['periode'] === $nilai) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    <form method="GET" action="/ulasan" data-saring-otomatis class="mt-3 grid gap-3">
        <input type="hidden" name="tab" value="semua">
        <div class="grid gap-3 lg:grid-cols-4">
            <label class="grid gap-1.5 text-xs font-bold text-slate-600 lg:col-span-2">
                Cari produk, pembeli, atau isi
                <input name="q" value="{{ $filter['q'] }}" placeholder="Contoh: Sepatu Runner, Dimas, solnya empuk" class="min-w-0 rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-normal text-slate-700">
            </label>
            <label class="grid gap-1.5 text-xs font-bold text-slate-600">
                Status
                <select name="status" class="min-w-0 rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-normal text-slate-700">
                    @foreach (['semua' => 'Semua status', 'belum' => 'Belum dibalas', 'sudah' => 'Sudah dibalas', 'lewat' => 'Lewat target', 'tersembunyi' => 'Tersembunyi', 'rendah' => 'Bintang rendah', 'foto' => 'Dengan foto', 'usulan' => 'Usulan Nara menunggu', 'dilaporkan' => 'Dilaporkan'] as $nilai => $label)
                        <option value="{{ $nilai }}" @selected($filter['status'] === $nilai)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="grid gap-1.5 text-xs font-bold text-slate-600">
                Urutan tanggal
                <select name="urut" class="min-w-0 rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-normal text-slate-700">
                    <option value="terbaru" @selected($filter['urut'] === 'terbaru')>Terbaru dulu</option>
                    <option value="terlama" @selected($filter['urut'] === 'terlama')>Terlama dulu</option>
                    <option value="rating-tinggi" @selected($filter['urut'] === 'rating-tinggi')>Rating tertinggi</option>
                    <option value="rating-rendah" @selected($filter['urut'] === 'rating-rendah')>Rating terendah</option>
                    <option value="membantu" @selected($filter['urut'] === 'membantu')>Paling membantu</option>
                </select>
            </label>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <label class="grid gap-1.5 text-xs font-bold text-slate-600">
                Periode
                <select name="periode" class="min-w-0 rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-normal text-slate-700">
                    @foreach ($labelPeriode as $nilai => $label)
                        <option value="{{ $nilai }}" @selected($filter['periode'] === $nilai)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="grid gap-1.5 text-xs font-bold text-slate-600">
                Dari tanggal
                <input type="date" name="dari" value="{{ $filter['dari'] }}" class="tnum min-w-0 rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-normal text-slate-700">
            </label>
            <label class="grid gap-1.5 text-xs font-bold text-slate-600">
                Sampai tanggal
                <input type="date" name="sampai" value="{{ $filter['sampai'] }}" class="tnum min-w-0 rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-normal text-slate-700">
            </label>
            <label class="grid gap-1.5 text-xs font-bold text-slate-600">
                Produk
                <select name="produk" class="min-w-0 rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-normal text-slate-700">
                    <option value="">Semua produk</option>
                    @foreach ($daftarProduk as $p)
                        <option value="{{ $p->id }}" @selected($filter['produkId'] === $p->id)>{{ $p->name }}</option>
                    @endforeach
                </select>
            </label>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <label class="grid gap-1.5 text-xs font-bold text-slate-600">
                Hari
                <select name="hari" class="tnum min-w-0 rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-normal text-slate-700">
                    <option value="">Semua hari</option>
                    @for ($h = 1; $h <= 31; $h++)
                        <option value="{{ $h }}" @selected($filter['hari'] === $h)>Tanggal {{ $h }}</option>
                    @endfor
                </select>
            </label>
            <label class="grid gap-1.5 text-xs font-bold text-slate-600">
                Bulan
                <select name="bulan" class="min-w-0 rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-normal text-slate-700">
                    <option value="">Semua bulan</option>
                    @foreach ($namaBulan as $nomor => $nama)
                        <option value="{{ $nomor }}" @selected($filter['bulan'] === $nomor)>{{ $nama }}</option>
                    @endforeach
                </select>
            </label>
            <label class="grid gap-1.5 text-xs font-bold text-slate-600">
                Tahun
                <select name="tahun" class="tnum min-w-0 rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-normal text-slate-700">
                    <option value="">Semua tahun</option>
                    @foreach ($daftarTahun as $tahun)
                        <option value="{{ $tahun }}" @selected($filter['tahun'] === $tahun)>{{ $tahun }}</option>
                    @endforeach
                </select>
            </label>
            @include('partials.rating-bintang', ['nama' => 'rating', 'awalan' => 'filter-rating-semua', 'terpilih' => $filter['rating'], 'bolehSemua' => true, 'legenda' => 'Bintang', 'ukuran' => 'lp-rating-kecil', 'kelas' => 'lp-rating-filter'])
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button class="btn-press rounded-xl bg-lp-primary px-5 py-2.5 text-sm font-bold text-white hover:bg-lp-deep">Saring ulasan</button>
            <a href="/ulasan?tab=semua" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-600 hover:border-lp-primary hover:text-lp-deep">Atur ulang</a>
            <span class="tnum text-xs text-slate-500">
                @if ($ulasan->total() > 0)
                    Menampilkan {{ $ulasan->firstItem() }} sampai {{ $ulasan->lastItem() }} dari {{ $ulasan->total() }} ulasan
                @else
                    0 ulasan pada saringan ini
                @endif
                · {{ $labelPeriode[$filter['periode']] }}
                @if ($filter['dari'] && $filter['sampai'])
                    · {{ \Illuminate\Support\Carbon::parse($filter['dari'])->translatedFormat('d M Y') }} sampai {{ \Illuminate\Support\Carbon::parse($filter['sampai'])->translatedFormat('d M Y') }}
                @endif
            </span>
            <span class="ml-auto flex flex-wrap gap-2">
                <a href="/ulasan/ekspor.xlsx{{ $queryEkspor ? '?' . $queryEkspor : '' }}" class="rounded-xl bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white hover:bg-lp-deep">Ekspor Excel</a>
                <a href="/ulasan/ekspor.csv{{ $queryEkspor ? '?' . $queryEkspor : '' }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-lp-deep hover:bg-lp-sky/15">CSV</a>
            </span>
        </div>
        <p class="text-xs text-slate-500">Ekspor mengikuti saringan yang sedang aktif. Rentang tanggal dan pilihan hari, bulan, tahun digabungkan.</p>
    </form>
</section>

<form id="bulk-form" method="POST" action="/ulasan/bulk" class="mt-3 grid gap-2 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-[1fr_auto_auto]">
    @csrf
    <div class="grid gap-2 sm:grid-cols-2">
        <input name="balasan" maxlength="500" placeholder="Isi balasan untuk ulasan tercentang" class="min-w-0 rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
        <select name="template_id" class="min-w-0 rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
            <option value="">Atau pakai template</option>
            @foreach ($template as $tpl)
                <option value="{{ $tpl->id }}">{{ $tpl->judul }}</option>
            @endforeach
        </select>
    </div>
    <button name="aksi" value="balas" class="btn-press rounded-xl bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white hover:bg-lp-deep">Balas tercentang</button>
    <button name="aksi" value="usulan" class="btn-press rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-600 hover:border-lp-primary hover:text-lp-deep">Buat usulan Nara</button>
    <p class="text-xs text-slate-500 sm:col-span-3">Centang ulasan di bawah dulu. Balas tercentang langsung terkirim sebagai balasanmu, usulan Nara tetap menunggu persetujuanmu satu per satu.</p>
</form>

<div class="mt-4 space-y-3">
    @forelse ($ulasan as $u)
        @include('ulasan._kartu', ['u' => $u, 'template' => $template, 'targetJam' => $targetJam])
    @empty
        <p class="rounded-2xl border border-slate-200 bg-white px-4 py-8 text-center text-sm text-slate-500">Tidak ada ulasan pada saringan ini. Coba longgarkan tanggal, status, atau kata pencarian.</p>
    @endforelse
</div>

@if ($ulasan->hasPages())
    <div class="mt-4 overflow-x-auto pb-1">
        @include('partials.pagination', ['paginator' => $ulasan])
    </div>
@endif
