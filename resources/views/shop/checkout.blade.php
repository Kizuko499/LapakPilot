@extends('layouts.shop')
@section('content')
@include('partials.tombol-kembali', ['href' => '/toko/keranjang', 'label' => 'Keranjang'])
<p class="font-display mt-3 text-lg font-semibold text-lp-ink">Checkout satu halaman</p>
<ol class="mt-2 flex flex-wrap gap-1.5 text-[11px] font-semibold text-lp-deep" aria-label="Langkah checkout">
    <li class="rounded-full bg-lp-sky/25 px-2.5 py-1">1 Alamat</li><li class="rounded-full bg-lp-sky/25 px-2.5 py-1">2 Barang dan kupon</li><li class="rounded-full bg-lp-sky/25 px-2.5 py-1">3 Pembayaran</li><li class="rounded-full bg-lp-primary px-2.5 py-1 text-white">Bayar di bar bawah</li>
</ol>
<form method="POST" action="/toko/checkout" class="mt-3 space-y-3">
    @csrf
    {{-- Kartu alamat pola checkout marketplace --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <p class="text-[11px] font-bold tracking-[0.12em] text-slate-400">ALAMAT PENGIRIMAN</p>
        <label class="mt-2 block">
            <span class="text-xs font-medium text-slate-500">Nama penerima</span>
            <input name="buyer_name" required value="{{ old('buyer_name', $profil->name ?? session('buyer_name')) }}" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
        </label>
        @if (($alamats ?? collect())->isNotEmpty())
        <label class="mt-3 block">
            <span class="text-xs font-medium text-slate-500">Alamat tersimpan</span>
            <select name="alamat_id" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                <option value="">Tulis manual di bawah</option>
                @foreach ($alamats as $a)
                <option value="{{ $a->id }}" @selected($a->utama)>{{ $a->label }} · {{ $a->kota }}{{ $a->provinsi ? ', ' . $a->provinsi : '' }} · {{ $a->alamat }}{{ $a->utama ? ' (utama)' : '' }}</option>
                @endforeach
            </select>
            <span class="mt-1 block text-[11px] text-slate-400">Alamat tersimpan yang dipilih mengisi alamat dan kota ongkir otomatis. Kelola di Pengaturan, Daftar alamat.</span>
        </label>
        @endif
        <label class="mt-3 block">
            <span class="text-xs font-medium text-slate-500">Alamat lengkap</span>
            <textarea name="alamat" required rows="2" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">{{ old('alamat', $profil->address ?? '') }}</textarea>
        </label>
        <div class="mt-3 grid grid-cols-2 gap-3">
            <label class="block">
                <span class="text-xs font-medium text-slate-500">Kota tujuan</span>
                <input name="kota" id="ongkir-kota" maxlength="80" value="{{ old('kota', $alamatUtama->kota ?? $profil->city ?? '') }}" placeholder="Misalnya Rembang" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
            </label>
            <label class="block">
                <span class="text-xs font-medium text-slate-500">Provinsi tujuan</span>
                <input name="provinsi" id="ongkir-provinsi" maxlength="80" value="{{ old('provinsi', $alamatUtama->provinsi ?? '') }}" placeholder="Misalnya Jawa Tengah" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
            </label>
        </div>
        <p class="mt-1.5 text-[11px] text-slate-400">Kota dan provinsi menentukan zona ongkir. Alamat tersimpan yang dipilih mengalahkan isian ini.</p>
        @if ($profil ?? null)
            <p class="mt-2 text-xs text-slate-400">Terisi dari profil akunmu ({{ $profil->email }}).@if ($profil->phone) WhatsApp {{ $profil->phone }}.@endif @if ($profil->city) Kotamu {{ $profil->city }}, ongkir terdeteksi otomatis. @else Isi kotamu di menu Akun supaya ongkir terdeteksi otomatis. @endif</p>
        @endif
        @unless ($ongkirAuto ?? null)
        <label class="mt-3 block">
            <span class="text-xs font-medium text-slate-500">Tujuan pengiriman</span>
            <select name="tujuan" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                <option value="semarang">Dalam kota toko</option>
                <option value="luar">Luar kota</option>
            </select>
        </label>
        @endunless
    </div>
    {{-- Barang per toko --}}
    @foreach (collect($items)->groupBy(fn ($it) => $it['product']->store_id) as $grupToko)
        @php $tokoGrup = $grupToko->first()['product']->store; @endphp
        <div class="rounded-2xl border border-slate-200 bg-white p-4">
            <div class="flex items-center gap-2">
                @include('partials.avatar-toko', ['toko' => $tokoGrup, 'class' => 'flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-lp-sidebar text-[11px] font-bold text-lp-sky'])
                <span class="text-sm font-semibold text-lp-ink">{{ $tokoGrup->name }}</span>
                <span class="text-xs text-slate-400">{{ $tokoGrup->city }}</span>
            </div>
            <div class="mt-3 divide-y divide-slate-100">
            @foreach ($grupToko as $it)
                <div class="flex items-center gap-3 py-2.5 first:pt-0 last:pb-0">
                    @if ($it['product']->image && \App\Support\MediaProduk::tampil($it['product']->image))
                        <img src="{{ $it['product']->image }}" alt="{{ $it['product']->name }}" class="h-12 w-12 shrink-0 rounded-lg object-cover">
                    @else
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-lp-bg font-bold text-lp-deep">{{ substr($it['product']->name, 0, 1) }}</div>
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="line-clamp-1 text-sm text-slate-800">{{ $it['product']->name }}</p>
                        <p class="tnum text-[11px] text-slate-400">{{ $it['qty'] }} pcs × Rp{{ number_format($it['product']->price, 0, ',', '.') }}</p>
                    </div>
                    <p class="tnum text-sm font-semibold text-lp-ink">Rp{{ number_format($it['total'], 0, ',', '.') }}</p>
                </div>
            @endforeach
            </div>
            @if (\App\Support\OngkirToko::kurirToko($tokoGrup) !== [])
            <label class="mt-3 block">
                <span class="text-xs font-medium text-slate-500">Kurir {{ $tokoGrup->name }}</span>
                <select name="kurir[{{ $tokoGrup->id }}]" data-kurir-toko="{{ $tokoGrup->id }}" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                    @foreach (\App\Support\OngkirToko::kurirToko($tokoGrup) as $kurirPilihan)
                    <option value="{{ $kurirPilihan['nama'] }}">{{ $kurirPilihan['nama'] }}{{ $kurirPilihan['biaya_dasar'] > 0 ? ' · tambahan Rp' . number_format($kurirPilihan['biaya_dasar'], 0, ',', '.') : ' · tanpa tambahan' }}</option>
                    @endforeach
                </select>
            </label>
            @endif
        </div>
    @endforeach
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <p class="flex items-center gap-2 font-display text-sm font-semibold text-lp-ink">@include('partials.ikon-pengaturan', ['nama' => 'kupon', 'class' => 'h-8 w-8'])Kupon promo toko</p>
        {{-- Kupon yang sedang dipakai, jelas dengan tombol lepas --}}
        <div id="kupon-terpakai" class="mt-3 {{ $kuponTerpilih ? 'flex' : 'hidden' }} items-center gap-3 rounded-xl border border-lp-green/50 bg-lp-green/10 px-3.5 py-3">
            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold text-lp-ink">Kupon <span id="kupon-terpakai-kode">{{ $kuponTerpilih['kupon']->kode ?? '' }}</span> sedang dipakai</p>
                <p class="tnum text-xs text-slate-500">Potongan <span id="kupon-terpakai-diskon">Rp{{ number_format($kuponTerpilih['diskon'] ?? 0, 0, ',', '.') }}</span> untuk barang dari toko pemilik kupon.</p>
            </div>
            <button type="button" id="kupon-lepas" class="btn-press shrink-0 rounded-full border border-lp-deep/30 bg-white px-3.5 py-1.5 text-xs font-semibold text-lp-deep">Lepas</button>
        </div>
        {{-- Daftar kupon aktif, kelayakan dan potongan dari server --}}
        @if (! empty($daftarKupon))
            <p class="mt-3 text-xs font-bold tracking-wide text-slate-500 uppercase">Kupon yang bisa dipakai</p>
            <div class="mt-2 space-y-2">
                @foreach ($daftarKupon as $d)
                    @php $terpakai = $kuponTerpilih && $kuponTerpilih['kupon']->id === $d['kupon']->id; @endphp
                    <button type="button" @disabled(! $d['bisa'])
                        data-kupon-pilih data-kode="{{ $d['kupon']->kode }}" data-kupon-id="{{ $d['kupon']->id }}" data-diskon="{{ $d['diskon'] }}"
                        aria-pressed="{{ $terpakai ? 'true' : 'false' }}"
                        class="flex w-full items-center gap-3 rounded-xl border border-dashed px-3.5 py-3 text-left {{ $terpakai ? 'border-lp-green bg-lp-green/10 ring-1 ring-lp-green/50' : 'border-lp-sky' }} {{ $d['bisa'] ? 'btn-press cursor-pointer' : 'cursor-not-allowed opacity-60' }}">
                        @include('partials.ikon-pengaturan', ['nama' => 'kupon', 'class' => 'h-11 w-11 shrink-0'])
                        <span class="min-w-0 flex-1">
                            <span class="block font-display text-sm font-bold tracking-wide text-lp-ink">{{ $d['kupon']->kode }} <span class="font-sans text-xs font-medium text-slate-500">· {{ $d['kupon']->store->name ?? 'Toko' }} · {{ $d['kupon']->jenisLabel() }} · {{ $d['kupon']->syaratTeks() }}</span></span>
                            @if ($d['bisa'])
                                <span class="tnum block text-xs text-slate-500">Hemat Rp{{ number_format($d['diskon'], 0, ',', '.') }} untuk isi keranjangmu</span>
                            @else
                                <span class="block text-xs text-slate-500">{{ $d['alasan'] }}</span>
                            @endif
                        </span>
                        @if ($terpakai)
                            <span data-kupon-label class="shrink-0 rounded-full bg-lp-green/20 px-2.5 py-1 text-[11px] font-bold text-lp-deep ring-1 ring-lp-green/50">Terpakai</span>
                        @elseif ($d['bisa'])
                            <span data-kupon-label class="shrink-0 rounded-full bg-lp-sky/20 px-2.5 py-1 text-[11px] font-bold text-lp-deep ring-1 ring-lp-sky/50">Pakai</span>
                        @else
                            <span data-kupon-label class="shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-500 ring-1 ring-slate-200">Belum bisa</span>
                        @endif
                    </button>
                @endforeach
            </div>
        @else
            <p class="mt-3 rounded-xl bg-lp-bg px-3.5 py-3 text-sm text-slate-500">Belum ada kupon promo aktif dari toko mana pun.</p>
        @endif
        <div class="mt-3">
            <label for="input-kupon" class="text-xs font-medium text-slate-500">Atau redeem kode kupon sendiri</label>
            <div class="mt-1 flex gap-2">
                <input id="input-kupon" name="kupon" value="{{ old('kupon', $kuponTerpilih['kupon']->kode ?? session('kupon_pilihan')) }}" maxlength="30" autocomplete="off" placeholder="Kode kupon, misalnya HEMAT10" class="min-w-0 flex-1 rounded-xl border border-slate-300 px-3 py-2.5 text-sm uppercase">
                <button type="button" id="kupon-redeem" class="btn-press shrink-0 rounded-xl bg-lp-primary px-5 py-2.5 text-sm font-semibold text-white hover:bg-lp-deep">Redeem</button>
            </div>
            <p id="kupon-redeem-pesan" class="mt-1.5 hidden text-xs font-medium" role="status" aria-live="polite"></p>
        </div>
        <p id="kupon-catatan" class="mt-1.5 text-[11px] text-slate-400">Kupon berlaku untuk barang dari toko pemilik kupon. Potongan dihitung server dan tampil di ringkasan serta Detail pesanan.@if (session('kupon_pilihan') && $kuponTerpilih) {{ session('kupon_sumber') === 'asisten' ? 'Kode ini dipilihkan Asisten Belanja untukmu' : 'Kode ini sedang terpasang untukmu' }}, boleh diganti atau dilepas.@elseif (session('kupon_pilihan')) Kode tersimpanmu belum bisa dipakai untuk keranjang ini, alasannya ada di daftar kupon di atas.@endif</p>
    </div>
    {{-- Metode pembayaran berkelompok ala marketplace: COD, e-wallet, virtual account bank --}}
    @php
        $grupMetode = [
            'Bayar di Tempat' => [
                ['cod', 'COD', 'Bayar di tempat saat barang tiba', 'C'],
            ],
            'QRIS Manual Toko' => [
                ['qris_manual', 'QRIS Manual', 'Pindai QRIS toko, bayar nominal persis, unggah bukti bayar untuk diverifikasi penjual', 'QR'],
            ],
            'E-Wallet' => [
                ['ewallet_gopay', 'GoPay', 'Saldo e-wallet GoPay', 'G'],
                ['ewallet_ovo', 'OVO', 'Saldo e-wallet OVO', 'O'],
                ['ewallet_dana', 'DANA', 'Saldo e-wallet DANA', 'D'],
                ['ewallet_shopeepay', 'ShopeePay', 'Saldo e-wallet ShopeePay', 'S'],
                ['ewallet_linkaja', 'LinkAja', 'Saldo e-wallet LinkAja', 'L'],
            ],
            'Virtual Account' => [
                ['va_bca', 'BCA Virtual Account', 'Nomor VA dikirim sesudah pesanan dibuat', 'BCA'],
                ['va_mandiri', 'Mandiri Virtual Account', 'Nomor VA dikirim sesudah pesanan dibuat', 'M'],
                ['va_bri', 'BRI Virtual Account', 'Nomor VA dikirim sesudah pesanan dibuat', 'BRI'],
                ['va_bni', 'BNI Virtual Account', 'Nomor VA dikirim sesudah pesanan dibuat', 'BNI'],
                ['va_bsi', 'BSI Virtual Account', 'Nomor VA dikirim sesudah pesanan dibuat', 'BSI'],
                ['va_permata', 'Permata Virtual Account', 'Nomor VA dikirim sesudah pesanan dibuat', 'P'],
            ],
        ];
    @endphp
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <p class="font-display text-sm font-semibold text-lp-ink">Metode pembayaran</p>
        @foreach ($grupMetode as $grup => $daftar)
            <p class="mt-4 text-xs font-bold tracking-wide text-slate-500 uppercase">{{ $grup }}</p>
            <div class="mt-2 space-y-2">
                @foreach ($daftar as [$nilai, $nama, $ket, $inisial])
                    <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-3.5 py-3 has-checked:border-lp-primary has-checked:bg-lp-sky/10">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-lp-bg text-[11px] font-bold text-lp-deep">{{ $inisial }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-semibold text-lp-ink">{{ $nama }}</span>
                            <span class="block truncate text-xs text-slate-500">{{ $ket }}</span>
                        </span>
                        <input type="radio" name="metode" value="{{ $nilai }}" @checked($nilai === 'cod') class="h-4 w-4 shrink-0 accent-lp-primary">
                    </label>
                @endforeach
            </div>
        @endforeach
        <p class="mt-3 text-[11px] text-slate-400">QRIS manual berarti uang masuk langsung ke QRIS toko dan bukti bayarmu diverifikasi penjual, tanpa payment gateway. E-wallet dan Virtual Account masih simulasi demo, tidak ada saldo yang dipotong.</p>
    </div>
    {{-- Ringkasan pembayaran --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-4 text-sm">
        <p class="font-display text-sm font-semibold text-lp-ink">Ringkasan pembayaran</p>
        <div class="mt-3 space-y-2">
            <div class="flex items-center justify-between">
                <p class="text-slate-500">Subtotal barang</p>
                <p class="tnum font-medium">Rp{{ number_format($subtotal, 0, ',', '.') }}</p>
            </div>
            <div id="baris-potongan-kupon" class="{{ $kuponTerpilih ? 'flex' : 'hidden' }} items-center justify-between">
                <p class="text-slate-500">Potongan kupon <span id="ringkasan-kupon-kode" class="font-semibold text-lp-deep">{{ $kuponTerpilih['kupon']->kode ?? '' }}</span></p>
                <p id="ringkasan-kupon-diskon" class="tnum font-medium text-lp-deep">-Rp{{ number_format($kuponTerpilih['diskon'] ?? 0, 0, ',', '.') }}</p>
            </div>
            <div id="baris-ongkir" class="space-y-2">
            @if ($ongkirAuto ?? null)
                @foreach ($ongkirAuto as $o)
                    <div class="flex items-start justify-between gap-3">
                        <p class="text-slate-500">Ongkir {{ $o['toko']->name }} <span class="block text-xs text-slate-400">{{ ucfirst($o['label']) }}</span></p>
                        <p class="tnum shrink-0 font-medium">{{ $o['fee'] === 0 ? 'Gratis' : 'Rp' . number_format($o['fee'], 0, ',', '.') }}</p>
                    </div>
                @endforeach
            @endif
            </div>
            @if ($ongkirAuto ?? null)
                <div class="flex items-center justify-between border-t border-slate-100 pt-2">
                    <p class="font-semibold text-lp-ink">Total bayar</p>
                    <p data-total-bayar data-total-dasar="{{ $subtotal + array_sum(array_column($ongkirAuto, 'fee')) }}" class="tnum font-display text-base font-bold text-lp-ink">Rp{{ number_format($subtotal + array_sum(array_column($ongkirAuto, 'fee')) - ($kuponTerpilih['diskon'] ?? 0), 0, ',', '.') }}</p>
                </div>
            @else
                @foreach ($storesToko ?? [] as $ts)
                    <p class="text-xs text-slate-400">Ongkir {{ $ts->name }}: {{ \App\Support\OngkirToko::ringkasanTeks($ts) }} Isi kota tujuan di atas supaya rincian ongkir tampil dan masuk total.</p>
                @endforeach
            @endif
        </div>
    </div>
    @if ($errors->any())
        <p class="rounded-xl bg-lp-bg px-3 py-2.5 text-sm font-medium text-lp-deep">{{ $errors->first() }}</p>
    @endif
    <div class="h-24 md:h-16" aria-hidden="true"></div>
    {{-- Bilah total lengket pola checkout marketplace --}}
    <div class="bar-aksi-bawah bar-aksi-fokus fixed left-1/2 z-10 flex w-full max-w-md md:max-w-3xl lg:max-w-6xl xl:max-w-[1400px] -translate-x-1/2 items-center gap-3 border-t border-slate-200 bg-white px-4 py-3">
        <div class="leading-tight">
            <p class="text-[11px] text-slate-400">Total bayar</p>
            <p data-total-bayar data-total-dasar="{{ $subtotal + (($ongkirAuto ?? null) ? array_sum(array_column($ongkirAuto, 'fee')) : 0) }}" class="tnum font-display text-base font-bold text-lp-ink">Rp{{ number_format($subtotal + (($ongkirAuto ?? null) ? array_sum(array_column($ongkirAuto, 'fee')) : 0) - ($kuponTerpilih['diskon'] ?? 0), 0, ',', '.') }}</p>
        </div>
        <button class="btn-press ml-auto rounded-xl bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-6 py-3 text-sm font-semibold text-white">Buat Pesanan</button>
    </div>
</form>
<script>
(function () {
    var input = document.getElementById('input-kupon');
    if (!input) return;
    var tombolDaftar = Array.prototype.slice.call(document.querySelectorAll('[data-kupon-pilih]'));
    var banner = document.getElementById('kupon-terpakai');
    var baris = document.getElementById('baris-potongan-kupon');
    var csrf = document.querySelector('input[name="_token"]').value;
    function rp(n) { return 'Rp' + n.toLocaleString('id-ID'); }
    function kirim(url, data) {
        var body = new URLSearchParams(data || {});
        body.append('_token', csrf);
        return fetch(url, { method: 'POST', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: body, keepalive: true });
    }
    // Angka potongan selalu dari server (data-diskon), JS hanya menampilkannya.
    function terapkan(kode, diskon) {
        input.value = kode || '';
        tombolDaftar.forEach(function (b) {
            var aktif = !!kode && b.dataset.kode === kode;
            b.setAttribute('aria-pressed', aktif ? 'true' : 'false');
            b.classList.toggle('border-lp-green', aktif);
            b.classList.toggle('bg-lp-green/10', aktif);
            b.classList.toggle('ring-1', aktif);
            b.classList.toggle('ring-lp-green/50', aktif);
            b.classList.toggle('border-lp-sky', !aktif);
            var label = b.querySelector('[data-kupon-label]');
            if (label && !b.disabled) label.textContent = aktif ? 'Terpakai' : 'Pakai';
        });
        banner.classList.toggle('hidden', !kode);
        banner.classList.toggle('flex', !!kode);
        baris.classList.toggle('hidden', !kode);
        baris.classList.toggle('flex', !!kode);
        if (kode) {
            document.getElementById('kupon-terpakai-kode').textContent = kode;
            document.getElementById('kupon-terpakai-diskon').textContent = rp(diskon);
            document.getElementById('ringkasan-kupon-kode').textContent = kode;
            document.getElementById('ringkasan-kupon-diskon').textContent = '-' + rp(diskon);
        }
        document.querySelectorAll('[data-total-bayar]').forEach(function (el) {
            el.textContent = rp(Math.max(0, parseInt(el.dataset.totalDasar, 10) - (kode ? diskon : 0)));
        });
    }
    tombolDaftar.forEach(function (b) {
        b.addEventListener('click', function () {
            if (b.disabled) return;
            terapkan(b.dataset.kode, parseInt(b.dataset.diskon, 10));
            kirim('/toko/kupon/pakai', { kode: b.dataset.kode, kupon_id: b.dataset.kuponId });
        });
    });
    document.getElementById('kupon-lepas').addEventListener('click', function () {
        terapkan('', 0);
        kirim('/toko/kupon/lepas');
    });
    var pesanRedeem = document.getElementById('kupon-redeem-pesan');
    function tampilPesan(teks, ok) {
        pesanRedeem.textContent = teks;
        pesanRedeem.classList.remove('hidden');
        pesanRedeem.classList.toggle('text-lp-deep', !!ok);
        pesanRedeem.classList.toggle('text-slate-600', !ok);
    }
    document.getElementById('kupon-redeem').addEventListener('click', function () {
        var kode = input.value.trim().toUpperCase();
        if (!kode) { tampilPesan('Masukkan kode kuponnya dulu ya.', false); input.focus(); return; }
        var tombol = this; tombol.disabled = true; tombol.textContent = 'Memeriksa…';
        kirim('/toko/kupon/redeem', { kode: kode, asal: 'checkout' })
            .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
            .then(function (h) {
                if (h.ok && h.j.ok) { terapkan(h.j.kode, h.j.diskon); tampilPesan(h.j.pesan, true); }
                else tampilPesan(h.j.pesan || 'Kode kupon belum bisa di-redeem.', false);
            })
            .catch(function () { tampilPesan('Redeem belum terkirim, periksa koneksimu lalu coba lagi.', false); })
            .finally(function () { tombol.disabled = false; tombol.textContent = 'Redeem'; });
    });
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); document.getElementById('kupon-redeem').click(); }
    });
})();
</script>
<script>
(function () {
    var csrf = document.querySelector('input[name="_token"]').value;
    var baris = document.getElementById('baris-ongkir');
    if (!baris) return;
    function rp(n) { return 'Rp' + n.toLocaleString('id-ID'); }
    var timer = null;
    function segarkan() {
        var body = new URLSearchParams();
        body.append('_token', csrf);
        var kota = document.getElementById('ongkir-kota');
        var provinsi = document.getElementById('ongkir-provinsi');
        var alamat = document.querySelector('select[name="alamat_id"]');
        var tujuan = document.querySelector('select[name="tujuan"]');
        var kupon = document.getElementById('input-kupon');
        if (kota) body.append('kota', kota.value);
        if (provinsi) body.append('provinsi', provinsi.value);
        if (alamat && alamat.value) body.append('alamat_id', alamat.value);
        if (tujuan) body.append('tujuan', tujuan.value);
        if (kupon && kupon.value.trim()) body.append('kupon', kupon.value.trim());
        document.querySelectorAll('[data-kurir-toko]').forEach(function (sel) {
            body.append('kurir[' + sel.dataset.kurirToko + ']', sel.value);
        });
        fetch('/toko/checkout/ongkir', { method: 'POST', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: body })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                baris.textContent = '';
                (j.per_toko || []).forEach(function (o) {
                    var div = document.createElement('div');
                    div.className = 'flex items-start justify-between gap-3';
                    var kiri = document.createElement('p');
                    kiri.className = 'text-slate-500';
                    kiri.textContent = 'Ongkir ' + o.nama_toko;
                    var kecil = document.createElement('span');
                    kecil.className = 'block text-xs text-slate-400';
                    kecil.textContent = o.label.charAt(0).toUpperCase() + o.label.slice(1);
                    kiri.appendChild(kecil);
                    var kanan = document.createElement('p');
                    kanan.className = 'tnum shrink-0 font-medium';
                    kanan.textContent = o.fee === 0 ? 'Gratis' : rp(o.fee);
                    div.appendChild(kiri); div.appendChild(kanan);
                    baris.appendChild(div);
                });
                var diskon = j.diskon_kupon === null || j.diskon_kupon === undefined ? null : j.diskon_kupon;
                if (diskon !== null) {
                    var elDiskon = document.getElementById('ringkasan-kupon-diskon');
                    var elBanner = document.getElementById('kupon-terpakai-diskon');
                    if (elDiskon) elDiskon.textContent = '-' + rp(diskon);
                    if (elBanner) elBanner.textContent = rp(diskon);
                }
                document.querySelectorAll('[data-total-bayar]').forEach(function (el) {
                    el.dataset.totalDasar = String(j.subtotal + j.total_ongkir);
                    var potong = diskon === null ? 0 : diskon;
                    el.textContent = rp(Math.max(0, j.subtotal + j.total_ongkir - potong));
                });
            })
            .catch(function () { /* Ongkir final tetap dihitung server saat pesanan dibuat. */ });
    }
    function jadwal() { clearTimeout(timer); timer = setTimeout(segarkan, 350); }
    ['ongkir-kota', 'ongkir-provinsi'].forEach(function (id) {
        var el = document.getElementById(id);
        if (el) el.addEventListener('input', jadwal);
    });
    document.querySelectorAll('select[name="alamat_id"], select[name="tujuan"], [data-kurir-toko]').forEach(function (el) {
        el.addEventListener('change', segarkan);
    });
})();
</script>
@endsection
