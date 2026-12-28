@extends('layouts.console')
@section('content')
<p class="text-sm text-slate-500">Kelola ulasan pembeli produk tokomu sendiri. Balasan tampil di bawah ulasan di halaman produk. Usulan Nara tidak pernah terkirim sebelum kamu setujui atau edit.</p>

<style>
.lp-tab-ulasan{display:grid;grid-template-columns:1fr 1fr;gap:.65rem;margin-top:1rem;padding:.65rem;border:1px solid #bfdbfe;border-radius:1.5rem;background:linear-gradient(135deg,#eff6ff,#fff);box-shadow:0 12px 32px rgb(30 64 175/.08);overflow:hidden}
.lp-tab-ulasan a{display:flex;align-items:center;justify-content:center;gap:.5rem;min-height:4.25rem;padding:1rem;border:1px solid #dbeafe;border-radius:1.15rem;background:#fff;color:#1e40af;font-size:1rem;font-weight:850;text-align:center;transition:transform .18s ease,box-shadow .18s ease,background .18s ease}
.lp-tab-ulasan a.aktif{background:linear-gradient(135deg,#1e40af,#1d4ed8);border-color:#1d4ed8;color:#fff;box-shadow:0 12px 26px rgb(29 78 216/.28);transform:translateY(-1px)}
.lp-tab-ulasan .lp-thumb{top:.35rem;bottom:.35rem;border-radius:.8rem}
.lp-tab-ulasan.lp-thumb-siap a.aktif-seg{background:transparent;color:#fff}
.lp-tab-ulasan .jumlah{padding:.1rem .45rem;border-radius:999px;background:rgb(125 211 252/.35);font-size:.72rem}
.lp-tab-ulasan a.aktif .jumlah{background:rgb(255 255 255/.2)}
.lp-preset-tanggal{flex:0 0 auto;padding:.55rem .85rem;border:1px solid #cbd5e1;border-radius:999px;color:#475569;font-size:.8rem;font-weight:700;white-space:nowrap}
.lp-preset-tanggal:hover{border-color:#1d4ed8;color:#1e40af}
.lp-preset-tanggal.aktif{border-color:#1d4ed8;background:#1d4ed8;color:#fff}
html.gelap .lp-tab-ulasan{border-color:#24406f;background:linear-gradient(135deg,#0e1b33,#10203d)}html.gelap .lp-tab-ulasan a{background:#0b1730;border-color:#24406f}
html.gelap .lp-tab-ulasan a{color:#bfdbfe}
html.gelap .lp-tab-ulasan a.aktif{background:#1d4ed8;color:#fff}
html.gelap .lp-preset-tanggal{border-color:#334a73;color:#cbd5e1;background:#10203d}
html.gelap .lp-preset-tanggal:hover{border-color:#7dd3fc;color:#e0f2fe}
html.gelap .lp-preset-tanggal.aktif{border-color:#38bdf8;background:#1d4ed8;color:#fff}
@media (max-width:640px){.lp-tab-ulasan{gap:.5rem;padding:.5rem;border-radius:1.25rem}.lp-tab-ulasan a{min-height:3.75rem;padding:.8rem .45rem;font-size:.9rem}}@media(prefers-reduced-motion:reduce){.lp-tab-ulasan a{transition:none}}
</style>
<nav class="lp-tab-ulasan lp-segmented" data-segmented aria-label="Tab ulasan pembeli">
    <a href="/ulasan" class="{{ $tab === 'ringkasan' ? 'aktif' : '' }}" @if ($tab === 'ringkasan') aria-current="page" @endif>Ringkasan dan kelola</a>
    <a href="/ulasan?tab=semua" class="{{ $tab === 'semua' ? 'aktif' : '' }}" @if ($tab === 'semua') aria-current="page" @endif>Semua Ulasan <span class="jumlah tnum">{{ $totalSemua }}</span></a>
</nav>
@include('partials.nara-pintu', ['perintah' => 'Ulasan dan usulan Nara', 'teks' => 'Status ulasan dan usulan balasan Nara dirangkum di chat, persetujuan tetap satu per satu.'])

@if ($tab === 'semua')
    @include('ulasan._semua')
@else

@if ($bintangRendah->count() > 0)
<div class="mt-4 rounded-2xl border border-lp-deep/40 bg-white p-4" role="alert">
    <p class="text-sm font-bold text-lp-ink">Peringatan bintang rendah: {{ $bintangRendah->count() }} ulasan 1 sampai 2 bintang belum dibalas.</p>
    <p class="mt-1 text-sm text-slate-600">Prioritaskan membalas dan membuka konteks pesanannya supaya pembeli merasa ditangani.</p>
    <a href="/ulasan?status=rendah" class="mt-2 inline-block rounded-xl bg-lp-primary px-4 py-2 text-sm font-semibold text-white hover:bg-lp-deep">Lihat ulasan bintang rendah</a>
</div>
@endif

@if ($lewatTarget->count() > 0)
<div class="mt-3 rounded-2xl border border-slate-200 bg-white p-4" role="alert">
    <p class="text-sm font-bold text-lp-ink">Pengingat target respons: {{ $lewatTarget->count() }} ulasan belum dibalas melewati target {{ $targetJam }} jam.</p>
    <a href="/ulasan?status=lewat" class="mt-2 inline-block rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600 hover:border-lp-primary hover:text-lp-deep">Lihat yang lewat target</a>
</div>
@endif

<div class="mt-4 grid gap-3 lg:grid-cols-3">
    <section class="rounded-2xl border border-slate-200 bg-white p-4">
        <h2 class="text-sm font-bold text-lp-ink">Ringkasan rating</h2>
        <div class="mt-2 flex items-end gap-2">
            <span class="tnum text-4xl font-extrabold text-lp-ink">{{ $rata !== null ? number_format($rata, 1, ',', '.') : '—' }}</span>
            <span class="pb-1 text-sm text-amber-500">★★★★★</span>
        </div>
        <p class="mt-1 text-xs text-slate-500">Dari {{ $total }} ulasan tampil. {{ $belumDibalas }} belum dibalas, {{ $jumlahTersembunyi }} tersembunyi, {{ $jumlahDilaporkan }} menunggu tinjau, {{ $jumlahUsulan }} usulan Nara menunggu.</p>
        <div class="mt-3 space-y-1.5">
            @foreach ($distribusi as $bintang => $jumlah)
            <div class="flex items-center gap-2 text-xs">
                <span class="tnum w-8 shrink-0 text-slate-500">{{ $bintang }} ★</span>
                <span class="h-2.5 flex-1 overflow-hidden rounded-full bg-slate-100">
                    <span class="block h-full rounded-full bg-lp-primary" style="width: {{ $total > 0 ? round($jumlah / $total * 100) : 0 }}%"></span>
                </span>
                <span class="tnum w-16 shrink-0 whitespace-nowrap text-right text-slate-500">{{ $jumlah }} ({{ $total > 0 ? round($jumlah / $total * 100) : 0 }}%)</span>
            </div>
            @endforeach
        </div>
        <div class="mt-3 flex flex-wrap gap-1.5 text-xs font-semibold">
            <span class="rounded-full bg-lp-green/25 px-2.5 py-1 text-lp-positif">Positif {{ $sentimen['positif'] }}</span>
            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-slate-600">Netral {{ $sentimen['netral'] }}</span>
            <span class="rounded-full bg-lp-deep px-2.5 py-1 text-white">Negatif {{ $sentimen['negatif'] }}</span>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-4">
        <h2 class="text-sm font-bold text-lp-ink">Tren 6 bulan</h2>
        <div class="mt-3 flex items-end gap-2">
            @foreach ($tren as $t)
            <div class="flex flex-1 flex-col items-center gap-1">
                <span class="tnum text-[11px] font-semibold text-slate-500">{{ $t['rata'] !== null ? number_format($t['rata'], 1, ',', '.') : '—' }}</span>
                <span class="flex h-20 w-full items-end rounded-lg bg-slate-50">
                    <span class="block w-full rounded-lg bg-lp-primary" style="height: {{ $t['jumlah'] > 0 ? max(12, min(100, $t['jumlah'] * 18)) : 4 }}%"></span>
                </span>
                <span class="tnum text-[11px] text-slate-500">{{ $t['jumlah'] }} ulasan</span>
                <span class="text-center text-[10px] leading-tight text-slate-400">{{ $t['label'] }}</span>
            </div>
            @endforeach
        </div>
        <form method="POST" action="/ulasan/target" class="mt-4 flex flex-nowrap items-stretch gap-2">
            @csrf
            <label class="flex shrink-0 items-center text-[13px] font-semibold leading-none text-slate-600" for="target-jam">Target respons (jam)</label>
            <input id="target-jam" name="target_jam" type="number" min="1" max="720" value="{{ $targetJam }}" class="tnum h-10 w-[4.5rem] shrink-0 rounded-xl border border-slate-300 px-2 text-center text-sm font-semibold leading-none text-lp-ink">
            <button class="btn-press flex h-10 shrink-0 items-center whitespace-nowrap rounded-xl border border-slate-300 px-3 text-sm font-semibold leading-none text-slate-600 hover:border-lp-primary hover:text-lp-deep">Simpan target</button>
        </form>
        <span class="mt-3 flex flex-wrap gap-2">
            <a href="/ulasan/ekspor.xlsx" class="inline-block rounded-xl bg-lp-primary px-4 py-2 text-sm font-semibold text-white hover:bg-lp-deep">Ekspor Excel (XLSX)</a>
            <a href="/ulasan/ekspor.csv" class="inline-block rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-lp-deep hover:bg-lp-sky/15">CSV cadangan</a>
        </span>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-4">
        <h2 class="text-sm font-bold text-lp-ink">Analisis tema dan sentimen</h2>
        <p class="mt-1 text-xs text-slate-500">Dihitung hanya dari teks ulasan asli tokomu, tema yang tidak disebut tidak ditampilkan.</p>
        @forelse ($analisisTema as $a)
        <div class="mt-2.5">
            <div class="flex items-baseline justify-between gap-2 text-xs">
                <span class="font-semibold text-slate-700">{{ $a['tema'] }}</span>
                <span class="tnum text-slate-500">{{ $a['total'] }} sebutan · positif {{ $a['positif'] }} · negatif {{ $a['negatif'] }} · netral {{ $a['netral'] }}</span>
            </div>
            <div class="mt-1 flex h-2.5 overflow-hidden rounded-full bg-slate-100">
                <span class="block h-full bg-lp-green" style="width: {{ $a['total'] > 0 ? round($a['positif'] / $a['total'] * 100) : 0 }}%"></span>
                <span class="block h-full bg-lp-deep" style="width: {{ $a['total'] > 0 ? round($a['negatif'] / $a['total'] * 100) : 0 }}%"></span>
            </div>
        </div>
        @empty
        <p class="mt-3 text-sm text-slate-500">Belum ada tema yang terdeteksi dari ulasan tampil.</p>
        @endforelse
    </section>
</div>

@if ($fotoTerbaik->count() > 0)
<section class="mt-4 rounded-2xl border border-slate-200 bg-white p-4">
    <h2 class="text-sm font-bold text-lp-ink">Foto ulasan terbaik</h2>
    <p class="mt-1 text-xs text-slate-500">Diurutkan dari tanda membantu pembeli. Ketuk foto untuk melihat besar.</p>
    <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        @foreach ($fotoTerbaik as $f)
        <button type="button" class="group text-left" data-foto-besar="{{ $f->fotoUrl() }}" data-foto-judul="{{ $f->buyer_name }} · {{ $f->product?->name }} · {{ $f->rating }} bintang">
            <img src="{{ $f->fotoUrl() }}" alt="Foto ulasan dari {{ $f->buyer_name }} untuk {{ $f->product?->name }}" class="aspect-square w-full rounded-2xl border border-slate-200 object-cover" loading="lazy">
            <span class="mt-1 block truncate text-xs font-semibold text-slate-700">{{ $f->buyer_name }} · {{ $f->rating }} ★</span>
            <span class="block truncate text-[11px] text-slate-400">{{ $f->product?->name }} · membantu {{ $f->helpfuls_count }}</span>
        </button>
        @endforeach
    </div>
</section>
@endif

<section class="mt-4 rounded-2xl border border-slate-200 bg-white p-4">
    <h2 class="text-sm font-bold text-lp-ink">Template balasan</h2>
    <div class="mt-2 flex flex-wrap gap-2">
        @forelse ($template as $tpl)
        <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-300 py-1 pl-3 pr-1.5 text-xs font-semibold text-slate-600">
            {{ $tpl->judul }}
            <form method="POST" action="/ulasan/template/{{ $tpl->id }}" class="inline">
                @csrf
                @method('DELETE')
                <button class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-500 hover:text-lp-deep" aria-label="Hapus template {{ $tpl->judul }}">Hapus</button>
            </form>
        </span>
        @empty
        <span class="text-sm text-slate-500">Belum ada template. Simpan balasan yang sering dipakai.</span>
        @endforelse
    </div>
    <form method="POST" action="/ulasan/template" class="mt-3 grid gap-2 sm:grid-cols-[180px_1fr_auto]">
        @csrf
        <input name="judul" required maxlength="80" placeholder="Judul template" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
        <input name="isi" required maxlength="500" placeholder="Isi balasan template" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
        <button class="btn-press rounded-xl bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white hover:bg-lp-deep">Simpan template</button>
    </form>
</section>

<form method="GET" action="/ulasan" data-saring-otomatis class="lp-ulasan-filter mt-4 rounded-2xl border border-slate-200 bg-white p-3">
    <input name="q" value="{{ $q }}" placeholder="Cari pembeli, isi, produk" aria-label="Cari pembeli, isi, atau produk" class="lp-filter-kontrol lp-filter-cari">
    <select name="status" aria-label="Status ulasan" class="lp-filter-kontrol">
        @foreach (['semua' => 'Semua tampil', 'belum' => 'Belum dibalas', 'sudah' => 'Sudah dibalas', 'rendah' => 'Bintang rendah', 'foto' => 'Dengan foto', 'usulan' => 'Usulan Nara menunggu', 'lewat' => 'Lewat target', 'dilaporkan' => 'Dilaporkan', 'tersembunyi' => 'Tersembunyi'] as $nilai => $label)
        <option value="{{ $nilai }}" @selected($status === $nilai)>{{ $label }}</option>
        @endforeach
    </select>
    @include('partials.rating-bintang', ['nama' => 'rating', 'awalan' => 'filter-rating', 'terpilih' => $rating, 'bolehSemua' => true, 'legenda' => 'Filter bintang', 'ukuran' => 'lp-rating-kecil', 'kelas' => 'lp-rating-filter'])
    <select name="produk" aria-label="Produk" class="lp-filter-kontrol">
        <option value="">Semua produk</option>
        @foreach ($daftarProduk as $p)
        <option value="{{ $p->id }}" @selected($produkId === $p->id)>{{ $p->name }}</option>
        @endforeach
    </select>
    <select name="urut" aria-label="Urutan ulasan" class="lp-filter-kontrol">
        @foreach (['terbaru' => 'Terbaru', 'terlama' => 'Terlama', 'rating-tinggi' => 'Rating tertinggi', 'rating-rendah' => 'Rating terendah', 'membantu' => 'Paling membantu'] as $nilai => $label)
        <option value="{{ $nilai }}" @selected($urut === $nilai)>{{ $label }}</option>
        @endforeach
    </select>
    <div class="lp-ulasan-filter-bawah">
        <a href="/ulasan" class="rounded-full border border-slate-300 px-3.5 py-1.5 text-xs font-semibold text-slate-600 hover:border-lp-primary hover:text-lp-deep">Atur ulang</a>
        <span class="tnum ml-auto self-center text-xs text-slate-500">{{ $ulasan->count() }} ulasan pada saringan ini</span>
    </div>
</form>

<form id="bulk-form" method="POST" action="/ulasan/bulk" class="mt-3 grid gap-2 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-[1fr_auto_auto]">
    @csrf
    <div class="grid gap-2 sm:grid-cols-2">
        <input name="balasan" maxlength="500" placeholder="Isi balasan untuk ulasan tercentang" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
        <select name="template_id" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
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
    <p class="rounded-2xl border border-slate-200 bg-white px-4 py-8 text-center text-sm text-slate-500">Tidak ada ulasan pada saringan ini. Coba atur ulang saringan atau tunggu ulasan pembeli berikutnya.</p>
@endforelse
</div>

@endif

<dialog id="dialog-foto" class="w-[min(92vw,720px)] rounded-3xl border border-slate-200 bg-white p-3">
    <img id="dialog-foto-img" src="" alt="Foto ulasan ukuran besar" class="max-h-[75vh] w-full rounded-2xl object-contain">
    <div class="flex items-center gap-2 px-1 pb-1 pt-3">
        <p id="dialog-foto-judul" class="min-w-0 flex-1 truncate text-sm font-semibold text-slate-700"></p>
        <button type="button" id="dialog-foto-tutup" class="btn-press shrink-0 rounded-xl bg-lp-primary px-4 py-2 text-sm font-semibold text-white hover:bg-lp-deep">Tutup</button>
    </div>
</dialog>

<script>
document.querySelectorAll('[data-foto-besar]').forEach(function (el) {
    el.addEventListener('click', function () {
        var d = document.getElementById('dialog-foto');
        document.getElementById('dialog-foto-img').src = el.getAttribute('data-foto-besar');
        document.getElementById('dialog-foto-judul').textContent = el.getAttribute('data-foto-judul') || '';
        if (d.showModal) d.showModal();
    });
});
document.getElementById('dialog-foto-tutup').addEventListener('click', function () {
    document.getElementById('dialog-foto').close();
});
document.querySelectorAll('[data-pakai-template]').forEach(function (el) {
    el.addEventListener('click', function () {
        var target = document.getElementById(el.getAttribute('data-pakai-template'));
        if (target) { target.value = el.getAttribute('data-isi-template'); target.focus(); }
    });
});
document.querySelectorAll('[data-saring-otomatis]').forEach(function(form){
 var timer;
 form.addEventListener('change',function(e){if(e.target.name!=='q')form.requestSubmit();});
 form.addEventListener('input',function(e){if(e.target.name!=='q')return;clearTimeout(timer);timer=setTimeout(function(){form.requestSubmit();},550);});
});
</script>
@endsection
