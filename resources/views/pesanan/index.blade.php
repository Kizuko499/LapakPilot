@extends('layouts.console')
@section('content')
@php
    $querySaring = array_filter($saring, fn ($v) => $v !== null && $v !== '');
    $tautanStatus = function ($kode) use ($querySaring) {
        $q = $querySaring;
        if ($kode) $q['status'] = $kode; else unset($q['status']);
        return '/pesanan' . ($q ? '?' . http_build_query($q) : '');
    };
    $adaSaring = count($querySaring) > 0;
    $labelKanal = ['telegram' => 'Telegram', 'discord' => 'Discord', 'email' => 'Email'];
@endphp
<div class="rise space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl font-bold text-lp-ink">Pesanan</h1>
            <p class="mt-1 max-w-xl text-sm leading-relaxed text-slate-500">Semua pesanan toko dari agen, persetujuan, dan checkout langsung. Satu aksi utama per kartu, detail lengkap geser dari kanan.</p>
        </div>
        <span class="flex flex-wrap gap-2">
            <a href="/pesanan/ekspor.xlsx{{ $querySaring ? '?' . http_build_query($querySaring) : '' }}"
                class="btn-press rounded-full bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-lp-deep">Ekspor Excel (XLSX) saringan ini</a>
            <a href="/pesanan/ekspor.csv{{ $querySaring ? '?' . http_build_query($querySaring) : '' }}"
                class="btn-press rounded-full border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-lp-deep shadow-sm transition hover:bg-lp-sky/15">CSV cadangan</a>
        </span>
    </div>

    <section class="lp-bento grid grid-cols-2 gap-3 lg:grid-cols-5" aria-label="Ringkasan pesanan">
        <div class="rounded-3xl border border-slate-200/80 bg-white p-4 shadow-sm shadow-slate-100">
            <p class="text-xs font-medium text-slate-400">Omzet hari ini</p>
            <p class="tnum font-display mt-1 text-xl font-bold text-lp-ungu">Rp{{ number_format($ringkasan['omzet_hari_ini'], 0, ',', '.') }}</p>
            <p class="mt-0.5 text-xs text-slate-400">{{ $ringkasan['pesanan_hari_ini'] }} pesanan terbayar</p>
        </div>
        <div class="rounded-3xl border border-slate-200/80 bg-white p-4 shadow-sm shadow-slate-100">
            <p class="text-xs font-medium text-slate-400">Perlu diproses</p>
            <p class="tnum font-display mt-1 text-xl font-bold text-lp-ink">{{ $ringkasan['perlu_proses'] }}</p>
            <p class="mt-0.5 text-xs text-slate-400">menunggu sampai dikemas</p>
        </div>
        <div class="rounded-3xl border border-slate-200/80 bg-white p-4 shadow-sm shadow-slate-100">
            <p class="text-xs font-medium text-slate-400">Rata-rata nilai</p>
            <p class="tnum font-display mt-1 text-xl font-bold text-lp-ink">Rp{{ number_format($ringkasan['rata_rata'], 0, ',', '.') }}</p>
            <p class="mt-0.5 text-xs text-slate-400">per pesanan, 30 hari</p>
        </div>
        <div class="rounded-3xl border border-slate-200/80 bg-white p-4 shadow-sm shadow-slate-100">
            <p class="text-xs font-medium text-slate-400">Pembeli hemat</p>
            <p class="tnum font-display mt-1 text-xl font-bold text-lp-deep">Rp{{ number_format($ringkasan['hemat'], 0, ',', '.') }}</p>
            <p class="mt-0.5 text-xs text-slate-400">dari nego dan kupon, 30 hari</p>
        </div>
        <div class="col-span-2 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-sm shadow-slate-100 lg:col-span-1">
            <p class="text-xs font-medium text-slate-400">Omzet 7 hari</p>
            <div class="mt-2 flex h-14 items-end gap-1.5" role="img" aria-label="Grafik omzet 7 hari terakhir">
                @foreach ($ringkasan['grafik'] as $g)
                    <div class="flex flex-1 flex-col items-center gap-1" title="{{ $g['tanggal'] }}: Rp{{ number_format($g['omzet'], 0, ',', '.') }}">
                        <span class="w-full rounded-t-md {{ $loop->last ? 'bg-lp-primary' : 'bg-lp-sky/60' }}" style="height: {{ max(6, (int) round($g['omzet'] / $ringkasan['grafik_maks'] * 40)) }}px"></span>
                        <span class="text-[10px] font-medium text-slate-400">{{ $g['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    @if ($peringatan['total'] > 0)
        <section class="rounded-3xl bg-lp-deep p-4 text-white shadow-sm sm:p-5" aria-label="Peringatan pesanan">
            <p class="font-display font-bold text-white">{{ $peringatan['total'] }} peringatan perlu perhatian</p>
            <p class="mt-1 text-sm text-sky-100">
                {{ $peringatan['hitung']['macet'] }} macet, {{ $peringatan['hitung']['deal'] }} deal mendekati atau lewat kedaluwarsa, {{ $peringatan['hitung']['stok'] }} stok menipis atau habis.
            </p>
            <ul class="mt-2 space-y-1 text-sm text-sky-50">
                @foreach ($peringatan['contoh'] as $c)
                    <li><a class="mr-1 font-semibold text-white underline decoration-sky-300 underline-offset-2" href="/pesanan?detail={{ $c['id'] }}">#{{ $c['id'] }}</a>{{ $c['teks'] }}.</li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="rounded-3xl border border-slate-200/80 bg-white p-4 shadow-sm shadow-slate-100 sm:p-5">
        <form method="GET" action="/pesanan" class="filter-pesanan" aria-label="Saringan pesanan">
            <label class="filter-pesanan-cari kotak-cari">
                <svg class="h-5 w-5 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                <input type="search" name="q" value="{{ $saring['q'] }}" placeholder="Cari nomor, pembeli, atau produk" aria-label="Cari nomor pesanan, pembeli, atau produk">
            </label>
            <div class="filter-pesanan-grid">
                <label class="filter-pesanan-bidang filter-pesanan-sumber"><span>Sumber</span>
                    <select name="sumber">
                        <option value="">Semua sumber</option>
                        <option value="agent" @selected($saring['sumber'] === 'agent')>Agen AI</option>
                        <option value="human" @selected($saring['sumber'] === 'human')>Checkout langsung</option>
                    </select>
                </label>
                <fieldset class="filter-pesanan-grup filter-pesanan-tanggal">
                    <legend>Rentang tanggal</legend>
                    <div class="filter-pesanan-dua">
                        <label class="filter-pesanan-bidang"><span class="sr-only">Dari tanggal</span>
                            <input type="date" name="dari" data-status-tanggal="Dari" value="{{ $saring['dari'] }}">
                        </label>
                        <label class="filter-pesanan-bidang"><span class="sr-only">Sampai tanggal</span>
                            <input type="date" name="sampai" data-status-tanggal="Sampai" value="{{ $saring['sampai'] }}">
                        </label>
                    </div>
                </fieldset>
                <fieldset class="filter-pesanan-grup filter-pesanan-nilai">
                    <legend>Rentang nilai (Rp)</legend>
                    <div class="filter-pesanan-dua">
                        <label class="filter-pesanan-bidang"><span class="sr-only">Nilai minimum (Rp)</span>
                            <input type="number" name="min" aria-label="Nilai minimum (Rp)" min="0" step="1000" value="{{ $saring['min'] }}" placeholder="Minimum">
                        </label>
                        <label class="filter-pesanan-bidang"><span class="sr-only">Nilai maksimum (Rp)</span>
                            <input type="number" name="max" aria-label="Nilai maksimum (Rp)" min="0" step="1000" value="{{ $saring['max'] }}" placeholder="Maksimum">
                        </label>
                    </div>
                </fieldset>
            </div>
            <div class="filter-pesanan-aksi">
                <a href="/pesanan" class="filter-pesanan-atur {{ $adaSaring ? '' : 'nonaktif' }}" @if (!$adaSaring) aria-disabled="true" tabindex="-1" @endif>Atur ulang</a>
                <button class="btn-press filter-pesanan-saring">Saring</button>
            </div>
            @if ($saring['status'])
                <input type="hidden" name="status" value="{{ $saring['status'] }}">
            @endif
        </form>
        <nav class="lp-segmented lp-subtab mt-4" data-segmented aria-label="Saringan status pesanan">
            <a href="{{ $tautanStatus(null) }}" class="shrink-0 rounded-full px-3.5 py-2 text-xs font-semibold whitespace-nowrap {{ !$status ? 'aktif-seg bg-lp-primary text-white' : 'text-lp-deep' }}" @if (!$status) aria-current="page" @endif>Semua ({{ $hitung->sum() }})</a>
            @foreach ($label as $k => $v)
                <a href="{{ $tautanStatus($k) }}" class="shrink-0 rounded-full px-3.5 py-2 text-xs font-semibold whitespace-nowrap {{ $status === $k ? 'aktif-seg bg-lp-primary text-white' : 'text-lp-deep' }}" @if ($status === $k) aria-current="page" @endif>{{ $v }} ({{ $hitung[$k] ?? 0 }})</a>
            @endforeach
        </nav>
    </section>

    <form id="form-bulk-pesanan" method="POST" action="/pesanan/bulk-status"
        class="rounded-3xl border border-slate-200/80 bg-white p-4 shadow-sm shadow-slate-100">
        @csrf
        <div class="flex flex-wrap items-center gap-2">
            <label class="flex items-center gap-2 text-sm font-semibold text-lp-ink">
                <input type="checkbox" id="pilih-semua-pesanan" class="h-4 w-4 accent-blue-700"> Pilih semua di halaman ini
            </label>
            <span id="hitung-pilihan" class="rounded-full bg-lp-bg px-3 py-1 text-xs font-semibold text-lp-deep">0 dipilih</span>
            <span class="flex-1"></span>
            <button type="submit" formaction="/pesanan/cetak" name="jenis" value="label" data-butuh-pilihan disabled
                class="btn-press rounded-full border border-slate-200 px-4 py-2 text-sm font-semibold text-lp-deep disabled:opacity-40">Cetak label PDF</button>
            <button type="submit" formaction="/pesanan/cetak" name="jenis" value="invoice" data-butuh-pilihan disabled
                class="btn-press rounded-full border border-slate-200 px-4 py-2 text-sm font-semibold text-lp-deep disabled:opacity-40">Cetak invoice PDF</button>
        </div>
        <div class="mt-3 flex flex-col gap-2 border-t border-slate-100 pt-3 sm:flex-row sm:items-center">
            <select name="status" class="rounded-full border border-slate-200 bg-lp-bg px-3 py-2 text-sm text-lp-ink" aria-label="Status tujuan bulk">
                <option value="paid">Tandai Dibayar</option>
                <option value="packed">Mulai Kemas</option>
                <option value="shipped">Tandai Dikirim</option>
                <option value="done">Tandai Selesai</option>
                <option value="cancelled">Batalkan, stok kembali</option>
            </select>
            <label class="flex flex-1 items-center gap-2 text-[13px] text-slate-500">
                <input type="checkbox" name="konfirmasi" value="1" class="h-4 w-4 shrink-0 accent-blue-700">
                Saya konfirmasi perubahan massal ini. Pesanan yang transisinya tidak sah dilewati dan dilaporkan.
            </label>
            <button type="submit" data-butuh-pilihan disabled
                class="btn-press rounded-full bg-lp-deep px-5 py-2.5 text-sm font-semibold whitespace-nowrap text-white disabled:opacity-40">Ubah status terpilih</button>
        </div>
        @error('konfirmasi')<p class="mt-2 text-sm font-medium text-lp-deep">{{ $message }}</p>@enderror
        @error('ids')<p class="mt-2 text-sm font-medium text-lp-deep">{{ $message }}</p>@enderror
    </form>

    <div class="space-y-3">
        @forelse ($orders as $o)
            @include('partials.kartu-pesanan-ringkas', ['o' => $o])
        @empty
            @include('partials.kosong', ['judul' => 'Tidak ada pesanan pada saringan ini', 'teks' => 'Coba longgarkan kata cari, tanggal, sumber, atau rentang nilai. Pesanan baru dari agen dan checkout langsung tampil di sini.'])
        @endforelse
    </div>
    @include('partials.pagination', ['paginator' => $orders])

    <section class="rounded-3xl border border-slate-200/80 bg-white p-4 shadow-sm shadow-slate-100 sm:p-5" aria-label="Notifikasi sambungan pesanan">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-display text-sm font-bold text-lp-ink">Kabar perubahan status ke sambungan</h2>
            <a href="/sambungan" class="text-xs font-semibold text-lp-deep">Atur di Pusat Sambungan</a>
        </div>
        <div class="mt-3 grid gap-2 sm:grid-cols-3">
            @foreach (['telegram', 'discord', 'email'] as $kanal)
                @php $s = $sambungan[$kanal] ?? null; @endphp
                <div class="rounded-2xl bg-lp-bg px-3.5 py-3">
                    <p class="text-sm font-semibold text-lp-ink">{{ $labelKanal[$kanal] }}</p>
                    <p class="mt-0.5 text-xs leading-relaxed text-slate-500">
                        @if (! $s)
                            Belum diatur.
                        @elseif ($kanal === 'email' && ! $pengirimEmailAktif)
                            Fondasi persiapan, pengirim email belum aktif di server. Kabar pesanan belum terkirim lewat email.
                        @elseif ($s->status !== 'terhubung')
                            {{ $s->labelStatus() }}, kabar pesanan belum terkirim ke sana.
                        @elseif (! $s->notifikasi_aktif || ! $s->saklar('jenis_pesanan', true))
                            Terhubung, saklar notifikasi pesanan mati.
                        @else
                            Terhubung, saklar notifikasi pesanan menyala{{ $s->jam_tenang_mulai ? ', jam tenang ' . substr($s->jam_tenang_mulai, 0, 5) . ' sampai ' . substr($s->jam_tenang_selesai, 0, 5) : '' }}.
                        @endif
                    </p>
                </div>
            @endforeach
        </div>
    </section>
</div>

<div id="latar-detail-pesanan" class="fixed inset-0 z-40 hidden bg-slate-950/50 backdrop-blur-sm" aria-hidden="true"></div>
<aside id="laci-detail-pesanan" class="fixed inset-y-0 right-0 z-50 flex w-full max-w-md translate-x-full flex-col bg-lp-bg shadow-2xl transition-transform duration-300"
    aria-label="Detail pesanan" aria-hidden="true">
    <div class="flex items-center justify-between gap-3 border-b border-slate-200 bg-white px-5 py-4">
        <p class="font-display font-bold text-lp-ink">Detail pesanan</p>
        <button type="button" id="tutup-detail-pesanan" aria-label="Tutup detail pesanan"
            class="flex h-9 w-9 items-center justify-center rounded-full border border-slate-200 text-lg text-slate-500"><svg class="lp-ikon-x" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
    </div>
    <div id="isi-detail-pesanan" class="flex-1 overflow-y-auto p-4 sm:p-5">
        @if ($detail)
            @include('pesanan._detail', ['o' => $detail])
        @else
            <p class="text-sm text-slate-500">Memuat detail.</p>
        @endif
    </div>
</aside>
<script>
(function () {
    function pendekKetik() {
        document.querySelectorAll('.filter-pesanan .lp-tanggal-fallback-tombol').forEach(function (b) {
            var teks = b.getAttribute('aria-expanded') === 'true' ? 'Tutup' : 'Ketik';
            if (b.textContent !== teks) b.textContent = teks;
        });
    }
    new MutationObserver(pendekKetik).observe(document.querySelector('.filter-pesanan'), {childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ['aria-expanded']});
    pendekKetik();
    var laci = document.getElementById('laci-detail-pesanan');
    var latar = document.getElementById('latar-detail-pesanan');
    var isi = document.getElementById('isi-detail-pesanan');
    function buka() {
        laci.classList.remove('translate-x-full');
        laci.setAttribute('aria-hidden', 'false');
        latar.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }
    function tutup() {
        laci.classList.add('translate-x-full');
        laci.setAttribute('aria-hidden', 'true');
        latar.classList.add('hidden');
        document.body.style.overflow = '';
    }
    document.querySelectorAll('[data-detail-pesanan]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            var id = tombol.getAttribute('data-detail-pesanan');
            isi.innerHTML = '<p class="text-sm text-slate-500">Memuat detail pesanan #' + id + '.</p>';
            buka();
            fetch('/pesanan/' + id + '/detail', {headers: {'X-Requested-With': 'XMLHttpRequest'}})
                .then(function (r) { if (!r.ok) throw new Error(r.status); return r.text(); })
                .then(function (html) { isi.innerHTML = html; isi.scrollTop = 0; })
                .catch(function () { isi.innerHTML = '<p class="text-sm text-slate-500">Detail gagal dimuat. <a class="font-semibold text-lp-deep" href="/pesanan?detail=' + id + '">Buka lewat tautan langsung</a>.</p>'; });
        });
    });
    document.getElementById('tutup-detail-pesanan').addEventListener('click', tutup);
    latar.addEventListener('click', tutup);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') tutup(); });
    @if ($detail)
        buka();
    @endif

    var kotak = document.querySelectorAll('.pilih-pesanan');
    var hitung = document.getElementById('hitung-pilihan');
    var tombolBulk = document.querySelectorAll('[data-butuh-pilihan]');
    var pilihSemua = document.getElementById('pilih-semua-pesanan');
    function segarkan() {
        var n = document.querySelectorAll('.pilih-pesanan:checked').length;
        hitung.textContent = n + ' dipilih';
        tombolBulk.forEach(function (b) { b.disabled = n === 0; });
        pilihSemua.checked = n > 0 && n === kotak.length;
    }
    kotak.forEach(function (k) { k.addEventListener('change', segarkan); });
    pilihSemua.addEventListener('change', function () {
        kotak.forEach(function (k) { k.checked = pilihSemua.checked; });
        segarkan();
    });
    segarkan();
})();
</script>
@endsection
