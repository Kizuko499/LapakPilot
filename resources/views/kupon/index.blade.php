@extends('layouts.console')
@section('content')
@php
    $dasar = $ubah ? $ubah->toArray() : ($template ?? []);
    $v = fn ($kunci, $bawaan = '') => old($kunci, $dasar[$kunci] ?? $bawaan);
    $fmtTanggal = function ($nilai) {
        if (! $nilai) return '';
        return \Illuminate\Support\Carbon::parse($nilai)->format('Y-m-d\TH:i');
    };
    $jenisPilih = $v('jenis', 'persen');
    $statusPilih = $v('status', 'aktif');
    $targetPilih = $v('target', 'semua');
@endphp
<div class="rise space-y-4">
    <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
        <p class="font-display text-lg font-semibold text-lp-deep">Kupon Promo</p>
        <p class="mt-1 max-w-2xl text-sm text-slate-500">Buat potongan persen, nominal, gratis ongkir, beli gratis, atau paket. Semua potongan dihitung server saat checkout, tidak pernah melebihi subtotal barang yang memenuhi syarat atau ongkir toko ini.</p>
        <div class="mt-4 grid grid-cols-2 gap-2 text-center sm:grid-cols-5">
            <div class="rounded-xl bg-lp-bg px-2 py-3"><p class="tnum font-display text-lg font-bold text-lp-ink">{{ number_format($totalStatistik['dilihat'], 0, ',', '.') }}</p><p class="text-[11px] font-semibold text-slate-500">Dilihat</p></div>
            <div class="rounded-xl bg-lp-bg px-2 py-3"><p class="tnum font-display text-lg font-bold text-lp-ink">{{ number_format($totalStatistik['klaim'], 0, ',', '.') }}</p><p class="text-[11px] font-semibold text-slate-500">Klaim</p></div>
            <div class="rounded-xl bg-lp-bg px-2 py-3"><p class="tnum font-display text-lg font-bold text-lp-ink">{{ number_format($totalStatistik['pakai'], 0, ',', '.') }}</p><p class="text-[11px] font-semibold text-slate-500">Dipakai</p></div>
            <div class="rounded-xl bg-lp-bg px-2 py-3"><p class="tnum font-display text-lg font-bold text-lp-ink">Rp{{ number_format($totalStatistik['potongan'], 0, ',', '.') }}</p><p class="text-[11px] font-semibold text-slate-500">Total potongan</p></div>
            <div class="rounded-xl bg-lp-bg px-2 py-3 col-span-2 sm:col-span-1"><p class="tnum font-display text-lg font-bold text-lp-ink">Rp{{ number_format($totalStatistik['omzet'], 0, ',', '.') }}</p><p class="text-[11px] font-semibold text-slate-500">Omzet berkupon</p></div>
        </div>
        <p class="mt-2 text-[11px] text-slate-400">Statistik dicatat sebagai event mulai fitur ini hidup. Pemakaian sebelum pencatatan tidak dikarang, jadi angka lama yang belum tercatat memang belum masuk.</p>
        <div class="mt-4 flex flex-wrap gap-2">
            <a href="/kupon/ekspor.xlsx" class="btn-press rounded-lg bg-lp-primary px-3.5 py-2 text-[13px] font-semibold text-white hover:bg-lp-deep">Ekspor Excel (XLSX)</a>
            <a href="/kupon/ekspor.csv" class="btn-press rounded-lg border border-slate-300 px-3.5 py-2 text-[13px] font-semibold text-lp-deep">CSV cadangan</a>
        </div>
        <div class="mt-4 flex flex-wrap gap-2">
            <span class="text-xs font-bold tracking-wide text-slate-500 uppercase self-center">Template cepat</span>
            @foreach ($templates as $i => $t)
                <a href="/kupon?template={{ $i }}" class="btn-press rounded-full border border-lp-sky bg-lp-sky/10 px-3 py-1.5 text-xs font-semibold text-lp-deep">{{ $t['nama'] }}</a>
            @endforeach
        </div>
    </div>

    @if (session('peringatan_margin'))
        <div class="rounded-2xl border border-lp-deep/40 bg-lp-bg p-4" role="alert">
            <p class="font-display text-sm font-bold text-lp-deep">Peringatan margin, khusus penjual</p>
            <ul class="mt-1 list-inside list-disc text-sm text-slate-600">
                @foreach (session('peringatan_margin') as $peringatan)
                    <li>{{ $peringatan }}</li>
                @endforeach
            </ul>
            <p class="mt-1 text-xs text-slate-500">Harga lantai dan modal tidak pernah dibuka ke pembeli. Centang konfirmasi di form bila potongan ini memang disengaja, lalu simpan lagi.</p>
        </div>
    @endif

    <form method="POST" action="{{ $ubah ? '/kupon/' . $ubah->id . '/ubah' : '/kupon' }}" class="rounded-2xl bg-white p-5 shadow-sm sm:p-6" id="form-kupon">
        @csrf
        @if ($template && ! $ubah)
            <input type="hidden" name="sumber" value="template">
        @endif
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="font-display text-base font-semibold text-lp-ink">{{ $ubah ? 'Ubah kupon ' . $ubah->kode : 'Buat kupon baru' }}</p>
            @if ($ubah)
                <a href="/kupon" class="text-xs font-semibold text-lp-primary hover:underline">Batal ubah, buat baru</a>
            @endif
        </div>
        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <label class="block"><span class="text-xs font-medium text-slate-500">Kode kupon</span>
                <span class="mt-1 flex gap-2">
                    <input id="input-kode" name="kode" required maxlength="30" value="{{ $v('kode') }}" placeholder="HEMAT10" class="min-w-0 flex-1 rounded-xl border border-slate-300 px-3 py-2.5 text-sm uppercase">
                    <button type="button" id="tombol-acak" class="btn-press shrink-0 rounded-xl border border-lp-primary px-3 py-2.5 text-xs font-semibold text-lp-deep">Kode acak</button>
                </span>
            </label>
            <label class="block"><span class="text-xs font-medium text-slate-500">Jenis potongan</span>
                <select name="jenis" id="input-jenis" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                    <option value="persen" @selected($jenisPilih === 'persen')>Persen</option>
                    <option value="nominal" @selected($jenisPilih === 'nominal')>Nominal rupiah</option>
                    <option value="gratis_ongkir" @selected($jenisPilih === 'gratis_ongkir')>Gratis ongkir</option>
                    <option value="bogo" @selected($jenisPilih === 'bogo')>Beli gratis (BOGO)</option>
                    <option value="paket" @selected($jenisPilih === 'paket')>Harga paket</option>
                </select>
            </label>
            <label class="block"><span class="text-xs font-medium text-slate-500">Status</span>
                <select name="status" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                    <option value="aktif" @selected($statusPilih === 'aktif')>Aktif</option>
                    <option value="terjadwal" @selected($statusPilih === 'terjadwal')>Terjadwal</option>
                    <option value="draft" @selected($statusPilih === 'draft')>Draft</option>
                    <option value="nonaktif" @selected($statusPilih === 'nonaktif')>Nonaktif</option>
                </select>
            </label>
            <label class="block" data-jenis="persen"><span class="text-xs font-medium text-slate-500">Diskon persen (1 sampai 90)</span>
                <input name="persen" type="number" min="0" max="90" value="{{ $v('persen') }}" placeholder="10" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></label>
            <label class="block" data-jenis="nominal gratis_ongkir"><span class="text-xs font-medium text-slate-500">Nominal (Rp, gratis ongkir kosongkan untuk penuh)</span>
                <input name="nominal" type="number" min="0" step="1000" value="{{ $v('nominal') }}" placeholder="20000" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></label>
            <label class="block"><span class="text-xs font-medium text-slate-500">Potongan maks. (Rp, opsional)</span>
                <input name="maks_potongan" type="number" min="0" step="1000" value="{{ $v('maks_potongan') }}" placeholder="50000" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></label>
            <div class="grid grid-cols-2 gap-2" data-jenis="bogo">
                <label class="block"><span class="text-xs font-medium text-slate-500">Beli qty</span>
                    <input name="beli_qty" type="number" min="1" max="100" value="{{ $v('beli_qty', 1) }}" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></label>
                <label class="block"><span class="text-xs font-medium text-slate-500">Gratis qty</span>
                    <input name="gratis_qty" type="number" min="1" max="100" value="{{ $v('gratis_qty', 1) }}" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></label>
            </div>
            <div class="grid grid-cols-2 gap-2" data-jenis="paket">
                <label class="block"><span class="text-xs font-medium text-slate-500">Isi paket (item)</span>
                    <input name="paket_qty" type="number" min="0" max="100" value="{{ $v('paket_qty') }}" placeholder="3" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></label>
                <label class="block"><span class="text-xs font-medium text-slate-500">Harga paket (Rp)</span>
                    <input name="paket_harga" type="number" min="0" step="1000" value="{{ $v('paket_harga') }}" placeholder="100000" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></label>
            </div>
            <label class="block"><span class="text-xs font-medium text-slate-500">Kuota total (kosong = tanpa batas)</span>
                <input name="kuota_total" type="number" min="1" value="{{ $v('kuota_total') }}" placeholder="100" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></label>
            <label class="block"><span class="text-xs font-medium text-slate-500">Kuota per pembeli (kosong = tanpa batas)</span>
                <input name="kuota_per_pembeli" type="number" min="1" value="{{ $v('kuota_per_pembeli') }}" placeholder="1" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></label>
            <label class="block"><span class="text-xs font-medium text-slate-500">Mulai berlaku (opsional)</span>
                <input name="mulai_pada" type="datetime-local" data-status-tanggal="Mulai" value="{{ $fmtTanggal($v('mulai_pada')) }}" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></label>
            <label class="block"><span class="text-xs font-medium text-slate-500">Berlaku sampai (opsional)</span>
                <input name="berlaku_sampai" type="datetime-local" data-status-tanggal="Berlaku sampai" value="{{ $fmtTanggal($v('berlaku_sampai')) }}" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></label>
            <label class="block"><span class="text-xs font-medium text-slate-500">Khusus produk (opsional)</span>
                <select name="product_id" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                    <option value="">Semua produk toko ini</option>
                    @foreach ($produks as $produk)
                        <option value="{{ $produk->id }}" @selected((string) $v('product_id') === (string) $produk->id)>{{ $produk->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block"><span class="text-xs font-medium text-slate-500">Khusus kategori (opsional)</span>
                <select name="kategori" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                    <option value="">Semua kategori</option>
                    @foreach ($kategoris as $kategori)
                        <option value="{{ $kategori }}" @selected($v('kategori') === $kategori)>{{ $kategori }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block"><span class="text-xs font-medium text-slate-500">Target pembeli</span>
                <select name="target" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                    <option value="semua" @selected($targetPilih === 'semua')>Semua pembeli</option>
                    <option value="baru" @selected($targetPilih === 'baru')>Pembeli baru di toko ini</option>
                    <option value="pernah_beli" @selected($targetPilih === 'pernah_beli')>Pernah beli di toko ini</option>
                    <option value="langganan" @selected($targetPilih === 'langganan')>Pelanggan setia (min. 2 selesai)</option>
                </select>
            </label>
            <label class="block"><span class="text-xs font-medium text-slate-500">Min. belanja layak (Rp)</span>
                <input name="min_belanja" type="number" min="0" step="1000" value="{{ $v('min_belanja', 0) }}" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></label>
            <label class="block"><span class="text-xs font-medium text-slate-500">Maks. belanja layak (Rp, opsional)</span>
                <input name="maks_belanja" type="number" min="0" step="1000" value="{{ $v('maks_belanja') }}" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></label>
            <label class="block"><span class="text-xs font-medium text-slate-500">Min. qty item layak</span>
                <input name="min_qty" type="number" min="0" value="{{ $v('min_qty', 0) }}" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></label>
        </div>
        @if ($errors->any())
            <p class="mt-3 rounded-xl bg-lp-bg px-3 py-2.5 text-sm font-medium text-lp-deep">{{ $errors->first() }}</p>
        @endif
        <label class="mt-4 flex items-start gap-2 text-sm text-slate-600">
            <input type="checkbox" name="konfirmasi_margin" value="1" class="mt-0.5 h-4 w-4 shrink-0 accent-lp-primary">
            <span>Saya paham bila potongan ini menembus harga lantai atau modal, dan memang menyengajanya. Tanpa centang ini, kupon yang menembus margin akan ditahan untuk konfirmasi.</span>
        </label>
        <button class="btn-press mt-4 rounded-xl bg-lp-primary px-5 py-2.5 text-sm font-semibold text-white hover:bg-lp-deep">{{ $ubah ? 'Simpan perubahan' : 'Buat kupon' }}</button>
    </form>

    <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
        <p class="font-display text-base font-semibold text-lp-ink">Kupon otomatis agen</p>
        <p class="mt-1 text-sm text-slate-500">Agen hanya boleh membuat kupon bila kamu menyetujui pagar ini. Persen agen dibatasi pagar ini dan pagar diskon agen, kuota per pembeli 1 kali, dan pembuatannya tercatat di jurnal agen.</p>
        <form method="POST" action="/kupon/pagar-agen" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @csrf
            <label class="flex items-center gap-2 text-sm font-semibold text-lp-ink">
                <input type="checkbox" name="kupon_otomatis" value="1" @checked($guardrail->kupon_otomatis) class="h-4 w-4 accent-lp-primary">
                Setujui kupon otomatis agen
            </label>
            <label class="block"><span class="text-xs font-medium text-slate-500">Maks. persen agen</span>
                <input name="kupon_otomatis_maks_persen" type="number" min="1" max="50" required value="{{ old('kupon_otomatis_maks_persen', $guardrail->kupon_otomatis_maks_persen ?? 10) }}" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></label>
            <label class="block"><span class="text-xs font-medium text-slate-500">Min. belanja (Rp)</span>
                <input name="kupon_otomatis_min_belanja" type="number" min="0" step="1000" value="{{ old('kupon_otomatis_min_belanja', $guardrail->kupon_otomatis_min_belanja ?? 0) }}" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></label>
            <label class="block"><span class="text-xs font-medium text-slate-500">Kuota total</span>
                <input name="kupon_otomatis_kuota" type="number" min="1" required value="{{ old('kupon_otomatis_kuota', $guardrail->kupon_otomatis_kuota ?? 20) }}" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></label>
            <label class="block"><span class="text-xs font-medium text-slate-500">Berlaku (hari)</span>
                <input name="kupon_otomatis_hari" type="number" min="1" max="90" required value="{{ old('kupon_otomatis_hari', $guardrail->kupon_otomatis_hari ?? 7) }}" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></label>
            <div class="flex items-end">
                <button class="btn-press rounded-xl bg-lp-primary px-5 py-2.5 text-sm font-semibold text-white hover:bg-lp-deep">Simpan pagar agen</button>
            </div>
        </form>
    </div>

    <div class="space-y-2">
        @forelse ($kupons as $k)
            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                    <p class="font-display font-bold text-lp-ink">{{ $k->kode }}</p>
                    <span class="rounded-md bg-lp-sky/20 px-2 py-0.5 text-xs font-semibold text-lp-deep">{{ $k->jenisLabel() }}</span>
                    <span class="rounded-md bg-lp-bg px-2 py-0.5 text-xs font-semibold text-lp-deep">{{ $k->statusLabel() }}</span>
                    @if ($k->sumber === 'agen')
                        <span class="rounded-md bg-lp-green/15 px-2 py-0.5 text-xs font-semibold text-lp-deep ring-1 ring-lp-green/40">Dibuat agen dalam pagar pemilik</span>
                    @endif
                    <span class="text-xs text-slate-500">{{ $k->syaratTeks() }}</span>
                </div>
                @if ($k->catatan_pagar)
                    <p class="mt-1 text-[11px] text-slate-400">{{ $k->catatan_pagar }}</p>
                @endif
                <p class="tnum mt-2 text-xs text-slate-500">
                    Dilihat {{ $k->statistik['dilihat'] }} · klaim {{ $k->statistik['klaim'] }} · dipakai {{ $k->statistik['pakai'] }}
                    · konversi {{ $k->statistik['konversi'] === null ? 'belum ada klaim' : $k->statistik['konversi'] . '%' }}
                    · potongan Rp{{ number_format($k->statistik['potongan'], 0, ',', '.') }}
                    · omzet Rp{{ number_format($k->statistik['omzet'], 0, ',', '.') }}
                    @if ($k->kuota_total !== null)
                        · kuota terpakai {{ $k->terpakai_count }}/{{ $k->kuota_total }}
                    @endif
                </p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <a href="/kupon/{{ $k->id }}/pratinjau" class="btn-press rounded-xl border border-lp-primary px-3 py-1.5 text-xs font-semibold text-lp-deep">Pratinjau pembeli + QR</a>
                    <a href="/kupon?ubah={{ $k->id }}" class="btn-press rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-semibold text-lp-deep">Ubah</a>
                    <form method="POST" action="/kupon/{{ $k->id }}/duplikat">@csrf
                        <button class="btn-press rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-semibold text-lp-deep">Duplikat</button>
                    </form>
                    <form method="POST" action="/kupon/{{ $k->id }}/saklar">@csrf
                        <button class="btn-press rounded-xl border border-lp-primary px-3 py-1.5 text-xs font-semibold text-lp-deep">{{ $k->berlaku() ? 'Matikan' : 'Aktifkan' }}</button>
                    </form>
                    <form method="POST" action="/kupon/{{ $k->id }}/hapus" onsubmit="return confirm('Hapus kupon {{ $k->kode }}? Riwayat pesanan tetap tercatat.')">@csrf
                        <button class="btn-press rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-600">Hapus</button>
                    </form>
                </div>
            </div>
        @empty
            <p class="rounded-2xl border border-slate-200 bg-white px-4 py-8 text-center text-sm text-slate-500">Belum ada kupon. Buat yang pertama dari template cepat atau form di atas.</p>
        @endforelse
    </div>

    @if ($riwayat->isNotEmpty())
        <div class="rounded-2xl bg-white p-5 shadow-sm">
            <p class="font-display text-sm font-semibold text-lp-ink">Riwayat kupon terakhir</p>
            <ul class="mt-2 space-y-1.5 text-xs text-slate-500">
                @foreach ($riwayat as $event)
                    <li class="tnum">{{ $event->created_at->translatedFormat('d M Y H.i') }} WIB · {{ $event->kupon->kode ?? 'kupon terhapus' }} · {{ $event->jenis_event }}@if ($event->potongan > 0) · potongan Rp{{ number_format($event->potongan, 0, ',', '.') }}@endif</li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
<script>
(function () {
    var jenis = document.getElementById('input-jenis');
    function saring() {
        document.querySelectorAll('[data-jenis]').forEach(function (el) {
            el.style.display = el.dataset.jenis.split(' ').indexOf(jenis.value) >= 0 ? '' : 'none';
        });
    }
    if (jenis) { jenis.addEventListener('change', saring); saring(); }
    var acak = document.getElementById('tombol-acak');
    if (acak) acak.addEventListener('click', function () {
        fetch('/kupon/acak', { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (j) { if (j.kode) document.getElementById('input-kode').value = j.kode; });
    });
})();
</script>
@endsection
