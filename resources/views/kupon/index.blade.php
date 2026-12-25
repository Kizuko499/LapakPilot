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
        @include('partials.nara-pintu', ['perintah' => 'Kupon otomatis Nara', 'teks' => 'Status kupon otomatis dan draf kupon Nara lewat chat, pagar persen dan kuota tetap dari server.'])
        <p class="mt-1 max-w-2xl text-sm text-slate-500">Buat potongan persen, nominal, gratis ongkir, beli gratis, atau paket. Semua potongan dihitung server saat checkout, tidak pernah melebihi subtotal barang yang memenuhi syarat atau ongkir toko ini.</p>
        <div class="mt-4 grid grid-cols-2 gap-2 text-center sm:grid-cols-3 lg:grid-cols-6">
            <div class="rounded-xl bg-lp-bg px-2 py-3"><p class="tnum font-display text-lg font-bold text-lp-ink">{{ $kuponAktif ?? 0 }}</p><p class="text-[11px] font-semibold text-slate-500">Kupon aktif</p></div>
            <div class="rounded-xl bg-lp-bg px-2 py-3"><p class="tnum font-display text-lg font-bold text-lp-ink">{{ number_format($totalStatistik['dilihat'], 0, ',', '.') }}</p><p class="text-[11px] font-semibold text-slate-500">Dilihat</p></div>
            <div class="rounded-xl bg-lp-bg px-2 py-3"><p class="tnum font-display text-lg font-bold text-lp-ink">{{ number_format($totalStatistik['klaim'], 0, ',', '.') }}</p><p class="text-[11px] font-semibold text-slate-500">Klaim</p></div>
            <div class="rounded-xl bg-lp-bg px-2 py-3"><p class="tnum font-display text-lg font-bold text-lp-ink">{{ number_format($totalStatistik['pakai'], 0, ',', '.') }}</p><p class="text-[11px] font-semibold text-slate-500">Dipakai</p></div>
            <div class="rounded-xl bg-lp-bg px-2 py-3"><p class="tnum font-display text-lg font-bold text-lp-ink">Rp{{ number_format($totalStatistik['potongan'], 0, ',', '.') }}</p><p class="text-[11px] font-semibold text-slate-500">Total potongan</p></div>
            <div class="rounded-xl bg-lp-bg px-2 py-3 "><p class="tnum font-display text-lg font-bold text-lp-ink">Rp{{ number_format($totalStatistik['omzet'], 0, ',', '.') }}</p><p class="text-[11px] font-semibold text-slate-500">Omzet berkupon</p></div>
        </div>
        <p class="mt-2 text-[11px] text-slate-400">Statistik dicatat sebagai event mulai fitur ini hidup. Pemakaian sebelum pencatatan tidak dikarang, jadi angka lama yang belum tercatat memang belum masuk.</p>
        <div class="mt-4 flex flex-wrap gap-2">
            <a href="/kupon/ekspor.xlsx" class="btn-press rounded-lg bg-lp-primary px-3.5 py-2 text-[13px] font-semibold text-white hover:bg-lp-deep">Ekspor Excel (XLSX)</a>
            <a href="/kupon/ekspor.csv" class="btn-press rounded-lg border border-slate-300 px-3.5 py-2 text-[13px] font-semibold text-lp-deep">CSV cadangan</a>
        </div>
        <div class="kupon-template-kepala">
            <div>
                <p class="text-xs font-bold tracking-wide text-slate-500 uppercase">Template kupon</p>
                <p class="mt-1 text-sm text-slate-500">Pilih pola siap pakai, lalu sesuaikan kode, syarat, jadwal, dan pagar marginnya.</p>
            </div>
            <span class="kupon-template-geser" aria-hidden="true">Geser untuk lihat semua</span>
        </div>
        <div class="kupon-template-grid" aria-label="Template kupon">
            @foreach ($templates as $i => $t)
                <a href="/kupon?template={{ $i }}#form-kupon"
                   class="kupon-template-kartu{{ ! $ubah && request()->query('template') !== null && (int) request()->query('template') === $i ? ' aktif' : '' }}"
                   data-template-ikon="{{ $t['ikon'] ?? 'persen' }}"
                   @if (! $ubah && request()->query('template') !== null && (int) request()->query('template') === $i) aria-current="true" @endif>
                    <span class="kupon-template-ikon" data-ikon-slot="{{ $t['ikon'] ?? 'hemat10' }}" aria-hidden="true">
                        <img src="{{ \App\Support\IkonKuponGambar::ambil($t['ikon'] ?? 'hemat10', 'terang') }}" alt="" loading="lazy" class="ikon-kupon-template ikon-kupon-terang">
                        <img src="{{ \App\Support\IkonKuponGambar::ambil($t['ikon'] ?? 'hemat10', 'gelap') }}" alt="" loading="lazy" class="ikon-kupon-template ikon-kupon-gelap">                    </span>
                    <span class="kupon-template-isi">
                        <span class="kupon-template-judul">{{ $t['nama'] }}</span>
                        <span class="kupon-template-ket">{{ $t['keterangan'] ?? 'Pola kupon siap disesuaikan.' }}</span>
                        <span class="kupon-template-kaki">
                            <span class="kupon-template-lencana">{{ $t['lencana'] ?? 'Hemat' }}</span>
                            <span class="kupon-template-pakai">{{ ! $ubah && request()->query('template') !== null && (int) request()->query('template') === $i ? 'Sedang dipakai' : 'Pakai template' }} <span aria-hidden="true">›</span></span>
                        </span>
                    </span>
                </a>
            @endforeach
        </div>
    </div>

    <form method="POST" action="{{ $ubah ? '/kupon/' . $ubah->id . '/ubah' : '/kupon' }}" class="kupon-form-kartu" id="form-kupon">
        @csrf
        @if ($template && ! $ubah)
            <input type="hidden" name="sumber" value="template">
        @endif
        <div class="kupon-form-kepala">
            <div>
                <p class="font-display text-lg font-semibold text-lp-ink">{{ $ubah ? 'Ubah kupon ' . $ubah->kode : 'Buat kupon baru' }}</p>
                <p class="mt-1 text-sm text-slate-500">Isi tiga tahap di kiri, lihat hasil yang diterima pembeli di pratinjau kanan.</p>
            </div>
            @if ($ubah)
                <a href="/kupon" class="kupon-batal-ubah">Batal ubah, buat baru</a>
            @endif
        </div>
        <ol class="kupon-langkah" aria-label="Tahap membuat kupon">
            <li><span>1</span> Kode, jenis, dan nilai</li>
            <li><span>2</span> Syarat dan target</li>
            <li><span>3</span> Jadwal dan kuota</li>
        </ol>
        <div class="kupon-form-grid">
            <div class="kupon-form-utama">
                <fieldset class="kupon-tahap">
                    <legend><span>1</span> Kode, jenis, dan nilai</legend>
                    <label class="kupon-label" for="input-kode">Kode kupon</label>
                    <div class="kupon-bar-kode">
                        <span class="kupon-bar-kode-ikon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M19 5 5 19"/><circle cx="7" cy="7" r="2.6"/><circle cx="17" cy="17" r="2.6"/></svg></span>
                        <input id="input-kode" name="kode" required maxlength="30" value="{{ $v('kode') }}" placeholder="HEMAT10" autocomplete="off" spellcheck="false">
                        <button type="button" id="tombol-acak" class="kupon-bar-tombol">Acak</button>
                        <button type="button" id="tombol-salin-kode-form" class="kupon-bar-tombol kupon-bar-salin">Salin</button>
                    </div>
                    <p class="kupon-bantu">Huruf besar, angka, dan tanda hubung. Kode ini yang diketik pembeli saat checkout.</p>
                    <p class="kupon-label mt-5" id="label-jenis-kupon">Jenis potongan</p>
                    <div class="kupon-jenis-segmented lp-segmented" data-segmented role="group" aria-labelledby="label-jenis-kupon">
                        @foreach (['persen' => 'Persen', 'nominal' => 'Nominal', 'gratis_ongkir' => 'Ongkir', 'bogo' => 'BOGO', 'paket' => 'Paket'] as $nilaiJenis => $labelJenis)
                            <button type="button" data-jenis-pilih="{{ $nilaiJenis }}"
                                class="{{ $jenisPilih === $nilaiJenis ? 'aktif-seg' : '' }}"
                                aria-pressed="{{ $jenisPilih === $nilaiJenis ? 'true' : 'false' }}">{{ $labelJenis }}</button>
                        @endforeach
                    </div>
                    <select name="jenis" id="input-jenis" class="sr-only" aria-label="Jenis potongan">
                        <option value="persen" @selected($jenisPilih === 'persen')>Persen</option>
                        <option value="nominal" @selected($jenisPilih === 'nominal')>Nominal rupiah</option>
                        <option value="gratis_ongkir" @selected($jenisPilih === 'gratis_ongkir')>Gratis ongkir</option>
                        <option value="bogo" @selected($jenisPilih === 'bogo')>Beli gratis (BOGO)</option>
                        <option value="paket" @selected($jenisPilih === 'paket')>Harga paket</option>
                    </select>
                    <div class="kupon-isian-grid">
                        <label class="block"><span class="kupon-label">Status</span>
                            <select name="status" class="kupon-isian">
                                <option value="aktif" @selected($statusPilih === 'aktif')>Aktif</option>
                                <option value="terjadwal" @selected($statusPilih === 'terjadwal')>Terjadwal</option>
                                <option value="draft" @selected($statusPilih === 'draft')>Draft</option>
                                <option value="nonaktif" @selected($statusPilih === 'nonaktif')>Nonaktif</option>
                            </select>
                        </label>
                        <label class="block" data-jenis="persen"><span class="kupon-label">Diskon persen (1 sampai 90)</span>
                            <input name="persen" type="number" min="0" max="90" value="{{ $v('persen') }}" placeholder="10" class="kupon-isian"></label>
                        <label class="block" data-jenis="nominal gratis_ongkir"><span class="kupon-label">Nominal (Rp, gratis ongkir kosongkan untuk penuh)</span>
                            <input name="nominal" type="number" min="0" step="1000" value="{{ $v('nominal') }}" placeholder="20000" class="kupon-isian"></label>
                        <label class="block"><span class="kupon-label">Potongan maks. (Rp, opsional)</span>
                            <input name="maks_potongan" type="number" min="0" step="1000" value="{{ $v('maks_potongan') }}" placeholder="50000" class="kupon-isian"></label>
                        <div class="grid grid-cols-2 gap-2" data-jenis="bogo">
                            <label class="block"><span class="kupon-label">Beli qty</span>
                                <input name="beli_qty" type="number" min="1" max="100" value="{{ $v('beli_qty', 1) }}" class="kupon-isian"></label>
                            <label class="block"><span class="kupon-label">Gratis qty</span>
                                <input name="gratis_qty" type="number" min="1" max="100" value="{{ $v('gratis_qty', 1) }}" class="kupon-isian"></label>
                        </div>
                        <div class="grid grid-cols-2 gap-2" data-jenis="paket">
                            <label class="block"><span class="kupon-label">Isi paket (item)</span>
                                <input name="paket_qty" type="number" min="0" max="100" value="{{ $v('paket_qty') }}" placeholder="3" class="kupon-isian"></label>
                            <label class="block"><span class="kupon-label">Harga paket (Rp)</span>
                                <input name="paket_harga" type="number" min="0" step="1000" value="{{ $v('paket_harga') }}" placeholder="100000" class="kupon-isian"></label>
                        </div>
                    </div>
                </fieldset>

                <fieldset class="kupon-tahap">
                    <legend><span>2</span> Syarat dan target</legend>
                    <div class="kupon-isian-grid">
                        <label class="block"><span class="kupon-label">Khusus produk (opsional)</span>
                            <select name="product_id" class="kupon-isian">
                                <option value="">Semua produk toko ini</option>
                                @foreach ($produks as $produk)
                                    <option value="{{ $produk->id }}" @selected((string) $v('product_id') === (string) $produk->id)>{{ $produk->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block"><span class="kupon-label">Khusus kategori (opsional)</span>
                            <select name="kategori" class="kupon-isian">
                                <option value="">Semua kategori</option>
                                @foreach ($kategoris as $kategori)
                                    <option value="{{ $kategori }}" @selected($v('kategori') === $kategori)>{{ $kategori }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block"><span class="kupon-label">Target pembeli</span>
                            <select name="target" class="kupon-isian">
                                <option value="semua" @selected($targetPilih === 'semua')>Semua pembeli</option>
                                <option value="baru" @selected($targetPilih === 'baru')>Pembeli baru di toko ini</option>
                                <option value="pernah_beli" @selected($targetPilih === 'pernah_beli')>Pernah beli di toko ini</option>
                                <option value="langganan" @selected($targetPilih === 'langganan')>Pelanggan setia (min. 2 selesai)</option>
                                <option value="pengikut" @selected($targetPilih === 'pengikut')>Pengikut toko ini</option>
                            </select>
                        </label>
                        <label class="block"><span class="kupon-label">Min. belanja layak (Rp)</span>
                            <input name="min_belanja" type="number" min="0" step="1000" value="{{ $v('min_belanja', 0) }}" class="kupon-isian"></label>
                        <label class="block"><span class="kupon-label">Maks. belanja layak (Rp, opsional)</span>
                            <input name="maks_belanja" type="number" min="0" step="1000" value="{{ $v('maks_belanja') }}" class="kupon-isian"></label>
                        <label class="block"><span class="kupon-label">Min. qty item layak</span>
                            <input name="min_qty" type="number" min="0" value="{{ $v('min_qty', 0) }}" class="kupon-isian"></label>
                    </div>
                </fieldset>

                <fieldset class="kupon-tahap">
                    <legend><span>3</span> Jadwal dan kuota</legend>
                    <div class="kupon-isian-grid">
                        <label class="block"><span class="kupon-label">Mulai berlaku (opsional)</span>
                            <input name="mulai_pada" type="datetime-local" data-status-tanggal="Mulai" value="{{ $fmtTanggal($v('mulai_pada')) }}" class="kupon-isian"></label>
                        <label class="block"><span class="kupon-label">Berlaku sampai (opsional)</span>
                            <input name="berlaku_sampai" type="datetime-local" data-status-tanggal="Berlaku sampai" value="{{ $fmtTanggal($v('berlaku_sampai')) }}" class="kupon-isian"></label>
                        <div class="block"><span class="kupon-label">Jadwal cepat</span>
                            <span class="kupon-preset-baris">
                                <button type="button" class="kupon-preset" data-preset-jadwal="hari">Hari ini</button>
                                <button type="button" class="kupon-preset" data-preset-jadwal="3hari">3 hari</button>
                                <button type="button" class="kupon-preset" data-preset-jadwal="7hari">7 hari</button>
                                <button type="button" class="kupon-preset" data-preset-jadwal="kilat">Promo kilat 3 jam</button>
                            </span>
                        </div>
                        <label class="block"><span class="kupon-label">Kuota total (kosong = tanpa batas)</span>
                            <input name="kuota_total" type="number" min="1" value="{{ $v('kuota_total') }}" placeholder="100" class="kupon-isian"></label>
                        <label class="block"><span class="kupon-label">Kuota per pembeli (kosong = tanpa batas)</span>
                            <input name="kuota_per_pembeli" type="number" min="1" value="{{ $v('kuota_per_pembeli') }}" placeholder="1" class="kupon-isian"></label>
                    </div>
                </fieldset>
            </div>

            <aside class="kupon-form-samping" aria-label="Pratinjau dan konfirmasi kupon">
                <div class="kupon-pratinjau" aria-live="polite">
                    <div class="kupon-pratinjau-atas">
                        <p class="kupon-pratinjau-label">Pratinjau pembeli langsung</p>
                        <span class="kupon-pratinjau-lencana" id="pratinjau-lencana">Hemat</span>
                    </div>
                    <p class="kupon-pratinjau-isi" id="pratinjau-isi">Diskon akan tampil di sini saat kamu mengisi form.</p>
                    <p class="kupon-pratinjau-syarat" id="pratinjau-syarat"></p>
                    <div class="kupon-pratinjau-garis" aria-hidden="true"></div>
                    <div class="kupon-pratinjau-bawah">
                        <div>
                            <p class="kupon-pratinjau-kode-label">Kode kupon</p>
                            <p class="kupon-pratinjau-kode" id="pratinjau-kode">KODEKUPON</p>
                        </div>
                        <button type="button" id="tombol-salin-pratinjau" class="kupon-pratinjau-salin">Salin</button>
                    </div>
                    <p class="kupon-pratinjau-meta" id="pratinjau-meta"></p>
                </div>
                <div class="kupon-margin-kotak">
                    <p class="kupon-margin-judul">Pagar margin penjual</p>
                    @if (session('peringatan_margin'))
                        <ul class="kupon-margin-daftar">
                            @foreach (session('peringatan_margin') as $peringatan)
                                <li>{{ $peringatan }}</li>
                            @endforeach
                        </ul>
                    @else
                        <p>Server memeriksa harga sesudah kupon terhadap harga lantai dan modal toko ini sebelum kupon disimpan.</p>
                    @endif
                    <p class="kupon-margin-catatan">Harga lantai dan modal tidak pernah dibuka ke pembeli.</p>
                    <label class="kupon-konfirmasi-margin">
                        <input type="checkbox" name="konfirmasi_margin" value="1">
                        <span>Saya paham bila potongan ini menembus harga lantai atau modal, dan memang menyengajanya.</span>
                    </label>
                </div>
                @if ($errors->any())
                    <p class="kupon-form-error" role="alert">{{ $errors->first() }}</p>
                @endif
            </aside>
        </div>
        <div class="kupon-simpan-menempel">
            <p>Potongan final selalu dihitung server saat checkout.</p>
            <button class="btn-press">{{ $ubah ? 'Simpan perubahan' : 'Buat kupon' }}</button>
        </div>
    </form>

    <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
        <p class="font-display text-base font-semibold text-lp-ink">Kupon otomatis Nara</p>
        <p class="mt-1 text-sm text-slate-500">Nara hanya boleh membuat kupon bila kamu menyetujui pagar ini. Persen Nara dibatasi pagar ini dan pagar diskon Nara, kuota per pembeli 1 kali, dan pembuatannya tercatat di jurnal Nara.</p>
        <form method="POST" action="/kupon/pagar-agen" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @csrf
            <label class="flex items-center gap-2 text-sm font-semibold text-lp-ink">
                <input type="checkbox" name="kupon_otomatis" value="1" @checked($guardrail->kupon_otomatis) class="h-4 w-4 accent-lp-primary">
                Setujui kupon otomatis Nara
            </label>
            <label class="block"><span class="text-xs font-medium text-slate-500">Maks. persen Nara</span>
                <input name="kupon_otomatis_maks_persen" type="number" min="1" max="50" required value="{{ old('kupon_otomatis_maks_persen', $guardrail->kupon_otomatis_maks_persen ?? 10) }}" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></label>
            <label class="block"><span class="text-xs font-medium text-slate-500">Min. belanja (Rp)</span>
                <input name="kupon_otomatis_min_belanja" type="number" min="0" step="1000" value="{{ old('kupon_otomatis_min_belanja', $guardrail->kupon_otomatis_min_belanja ?? 0) }}" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></label>
            <label class="block"><span class="text-xs font-medium text-slate-500">Kuota total</span>
                <input name="kupon_otomatis_kuota" type="number" min="1" required value="{{ old('kupon_otomatis_kuota', $guardrail->kupon_otomatis_kuota ?? 20) }}" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></label>
            <label class="block"><span class="text-xs font-medium text-slate-500">Berlaku (hari)</span>
                <input name="kupon_otomatis_hari" type="number" min="1" max="90" required value="{{ old('kupon_otomatis_hari', $guardrail->kupon_otomatis_hari ?? 7) }}" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></label>
            <fieldset class="sm:col-span-2 lg:col-span-4">
                <legend class="text-xs font-medium text-slate-500">Pemicu kupon otomatis Nara, hanya yang kamu centang</legend>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach (\App\Support\KuponPromo::PEMICU as $kunciPemicu => $labelPemicu)
                        <label class="kupon-pemicu"><input type="checkbox" name="pemicu[]" value="{{ $kunciPemicu }}"
                            @checked(in_array($kunciPemicu, $guardrail->kupon_otomatis_pemicu ?? [], true))> {{ $labelPemicu }}</label>
                    @endforeach
                </div>
                <p class="mt-2 text-[11px] text-slate-400">Nego macet dan keranjang ditinggalkan memakai pagar persetujuan ini. Ulang tahun dibagikan saat pembeli berulang tahun, server tidak mengarang tanggal lahir. Promo kilat berlaku 3 jam.</p>
            </fieldset>
            <div class="flex items-end">
                <button class="btn-press rounded-xl bg-lp-primary px-5 py-2.5 text-sm font-semibold text-white hover:bg-lp-deep">Simpan pagar Nara</button>
            </div>
        </form>
    </div>

    <section class="kupon-daftar-bagian" aria-label="Daftar kupon">
        <div class="kupon-daftar-kepala">
            <div>
                <p class="font-display text-base font-semibold text-lp-ink">Kupon toko</p>
                <p class="text-xs text-slate-500">Menampilkan {{ $kuponsTampil->count() }} dari {{ $kupons->count() }} kupon, yang aktif dan paling dekat kedaluwarsa didahulukan.</p>
            </div>
            @if ($kupons->count() > $kuponsTampil->count())
                <button type="button" class="kupon-lihat-semua" data-buka-semua-kupon>Lihat semua kupon ({{ $kupons->count() }})</button>
            @endif
        </div>
        <div class="kupon-daftar-grid">
            @forelse ($kuponsTampil as $k)
                @include('kupon.kartu', ['k' => $k])
            @empty
                <div class="kupon-kosong">
                    <span class="maskot-agen" style="width:72px;height:72px" aria-hidden="true"></span>
                    <p class="font-display font-semibold text-lp-deep">Belum ada kupon</p>
                    <p class="text-sm text-slate-500">Mulai dari template di atas, misalnya pembeli baru atau gratis ongkir, lalu sesuaikan pagar marginnya.</p>
                </div>
            @endforelse
        </div>
        @if ($kupons->count() > $kuponsTampil->count())
            <div class="kupon-daftar-kaki">
                <button type="button" class="kupon-lihat-semua" data-buka-semua-kupon>Lihat semua kupon ({{ $kupons->count() }})</button>
            </div>
        @endif
    </section>

    @if ($kupons->isNotEmpty())
        <div class="kupon-semua-latar" data-panel-semua-kupon hidden>
            <div class="kupon-semua-panel" role="dialog" aria-modal="true" aria-labelledby="judul-semua-kupon">
                <div class="kupon-semua-kepala">
                    <div>
                        <p id="judul-semua-kupon" class="font-display text-lg font-semibold text-lp-ink">Semua kupon</p>
                        <p class="text-xs text-slate-500">{{ $kupons->count() }} kupon toko ini, aktif didahulukan.</p>
                    </div>
                    <button type="button" class="kupon-semua-tutup" data-tutup-semua-kupon aria-label="Tutup daftar semua kupon"><svg class="lp-ikon-x" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
                </div>
                <label class="kupon-semua-cari">
                    <span class="sr-only">Cari kupon</span>
                    <input type="search" placeholder="Cari kode atau jenis kupon" data-cari-kupon>
                </label>
                <div class="kupon-semua-isi">
                    <div class="kupon-daftar-grid">
                        @foreach ($kupons as $k)
                            <div data-baris-kupon="{{ strtolower($k->kode . ' ' . $k->jenisLabel() . ' ' . $k->statusLabel()) }}">
                                @include('kupon.kartu', ['k' => $k])
                            </div>
                        @endforeach
                    </div>
                    <p class="kupon-semua-kosong" data-kupon-tidak-ketemu hidden>Tidak ada kupon yang cocok.</p>
                </div>
            </div>
        </div>
    @endif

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
    document.querySelectorAll('[data-jenis-pilih]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            if (!jenis) return;
            jenis.value = tombol.dataset.jenisPilih;
            document.querySelectorAll('[data-jenis-pilih]').forEach(function (lain) {
                lain.setAttribute('aria-pressed', lain === tombol ? 'true' : 'false');
            });
            jenis.dispatchEvent(new Event('change', { bubbles: true }));
        });
    });
    var acak = document.getElementById('tombol-acak');
    if (acak) acak.addEventListener('click', function () {
        fetch('/kupon/acak', { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                if (!j.kode) return;
                var input = document.getElementById('input-kode');
                input.value = j.kode;
                input.dispatchEvent(new Event('input', { bubbles: true }));
            });
    });
    var form = document.getElementById('form-kupon');
    function rp(n) { return 'Rp' + Number(n || 0).toLocaleString('id-ID'); }
    function pratinjau() {
        if (!form) return;
        var ambil = function (nama) { var el = form.querySelector('[name="' + nama + '"]'); return el ? el.value : ''; };
        document.getElementById('pratinjau-kode').textContent = (ambil('kode') || 'KODEKUPON').toUpperCase();
        var jenisNilai = ambil('jenis'), isi = '';
        if (jenisNilai === 'persen') isi = 'Diskon ' + (ambil('persen') || 0) + '%' + (ambil('maks_potongan') ? ', maks. ' + rp(ambil('maks_potongan')) : '');
        else if (jenisNilai === 'nominal') isi = 'Potongan ' + rp(ambil('nominal'));
        else if (jenisNilai === 'gratis_ongkir') isi = Number(ambil('nominal')) > 0 ? 'Gratis ongkir s.d. ' + rp(ambil('nominal')) : 'Gratis ongkir penuh toko ini';
        else if (jenisNilai === 'bogo') isi = 'Beli ' + (ambil('beli_qty') || 1) + ' gratis ' + (ambil('gratis_qty') || 1);
        else if (jenisNilai === 'paket') isi = 'Paket ' + (ambil('paket_qty') || 0) + ' item ' + rp(ambil('paket_harga'));
        document.getElementById('pratinjau-isi').textContent = isi;
        var syarat = [];
        if (Number(ambil('min_belanja')) > 0) syarat.push('min. belanja ' + rp(ambil('min_belanja')));
        if (ambil('kuota_total')) syarat.push('kuota ' + ambil('kuota_total'));
        if (ambil('berlaku_sampai')) syarat.push('berlaku s.d. ' + ambil('berlaku_sampai').replace('T', ' '));
        document.getElementById('pratinjau-syarat').textContent = syarat.length ? syarat.join(' · ') : 'Tanpa min. belanja khusus.';
        var lencana = document.getElementById('pratinjau-lencana');
        if (lencana) {
            lencana.textContent = jenisNilai === 'persen' ? 'Hemat ' + (ambil('persen') || 0) + '%'
                : jenisNilai === 'nominal' ? 'Hemat ' + rp(ambil('nominal'))
                : jenisNilai === 'gratis_ongkir' ? 'Ongkir Rp0'
                : jenisNilai === 'bogo' ? 'BOGO' : 'Paket hemat';
        }
        var meta = document.getElementById('pratinjau-meta');
        if (meta) {
            var statusEl = form.querySelector('[name="status"]');
            var targetEl = form.querySelector('[name="target"]');
            meta.textContent = (statusEl ? statusEl.options[statusEl.selectedIndex].text : 'Aktif')
                + ' · ' + (targetEl ? targetEl.options[targetEl.selectedIndex].text : 'Semua pembeli');
        }
    }
    if (form) { form.addEventListener('input', pratinjau); form.addEventListener('change', pratinjau); pratinjau(); }
    function fmtTanggal(d) {
        var pad = function (n) { return String(n).padStart(2, '0'); };
        return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) + 'T' + pad(d.getHours()) + ':' + pad(d.getMinutes());
    }
    document.querySelectorAll('[data-preset-jadwal]').forEach(function (b) {
        b.addEventListener('click', function () {
            var mulai = new Date(), selesai = new Date();
            if (b.dataset.presetJadwal === 'hari') selesai.setHours(23, 59, 0, 0);
            if (b.dataset.presetJadwal === '3hari') selesai.setDate(selesai.getDate() + 3);
            if (b.dataset.presetJadwal === '7hari') selesai.setDate(selesai.getDate() + 7);
            if (b.dataset.presetJadwal === 'kilat') selesai.setHours(selesai.getHours() + 3);
            form.querySelector('[name="mulai_pada"]').value = fmtTanggal(mulai);
            form.querySelector('[name="berlaku_sampai"]').value = fmtTanggal(selesai);
            pratinjau();
        });
    });
    function salinKodeForm(tombol) {
        var input = document.getElementById('input-kode');
        var kode = (input && input.value ? input.value : 'KODEKUPON').toUpperCase();
        var selesai = function () {
            var lama = tombol.textContent;
            tombol.textContent = 'Tersalin';
            setTimeout(function () { tombol.textContent = lama; }, 1800);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(kode).then(selesai).catch(function () {
                if (input) { input.focus(); input.select(); }
                selesai();
            });
        } else if (input) { input.focus(); input.select(); selesai(); }
    }
    ['tombol-salin-kode-form', 'tombol-salin-pratinjau'].forEach(function (id) {
        var tombol = document.getElementById(id);
        if (tombol) tombol.addEventListener('click', function () { salinKodeForm(tombol); });
    });
    var kartuAktif = document.querySelector('.kupon-template-kartu.aktif');
    if (kartuAktif && window.innerWidth < 760) kartuAktif.scrollIntoView({ block: 'nearest', inline: 'center' });
    document.querySelectorAll('[data-salin-kode]').forEach(function (b) {
        b.addEventListener('click', function () {
            var selesai = function () { b.textContent = 'Tersalin'; setTimeout(function () { b.textContent = 'Salin kode'; }, 1800); };
            if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(b.dataset.salinKode).then(selesai);
            else selesai();
        });
    });
    var panelKupon = document.querySelector('[data-panel-semua-kupon]');
    if (panelKupon) document.body.appendChild(panelKupon);
    var tombolBukaKupon = document.querySelectorAll('[data-buka-semua-kupon]');
    function bukaPanelKupon() {
        if (!panelKupon) return;
        panelKupon.hidden = false;
        document.body.style.overflow = 'hidden';
        var cari = panelKupon.querySelector('[data-cari-kupon]');
        if (cari) cari.focus();
    }
    function tutupPanelKupon() {
        if (!panelKupon) return;
        panelKupon.hidden = true;
        document.body.style.overflow = '';
    }
    tombolBukaKupon.forEach(function (b) { b.addEventListener('click', bukaPanelKupon); });
    if (panelKupon) {
        panelKupon.querySelector('[data-tutup-semua-kupon]').addEventListener('click', tutupPanelKupon);
        panelKupon.addEventListener('click', function (e) { if (e.target === panelKupon) tutupPanelKupon(); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !panelKupon.hidden) tutupPanelKupon(); });
        var cariKupon = panelKupon.querySelector('[data-cari-kupon]');
        cariKupon.addEventListener('input', function () {
            var q = cariKupon.value.trim().toLowerCase(), ketemu = 0;
            panelKupon.querySelectorAll('[data-baris-kupon]').forEach(function (baris) {
                var cocok = !q || baris.dataset.barisKupon.indexOf(q) >= 0;
                baris.hidden = !cocok;
                if (cocok) ketemu++;
            });
            panelKupon.querySelector('[data-kupon-tidak-ketemu]').hidden = ketemu > 0;
        });
    }
})();
</script>
@endsection
