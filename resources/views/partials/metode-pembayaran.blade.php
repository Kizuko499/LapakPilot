@php
    $qrisSiapMetode = (bool) ($qrisSiap ?? false);
    $grupMetode = [
        'Bayar di Tempat' => [
            ['cod', 'COD', 'Bayar di tempat saat barang tiba', 'cod'],
        ],
        'QRIS Manual Toko' => $qrisSiapMetode ? [
            ['qris_manual', 'QRIS Manual', 'Pindai QRIS toko, bayar nominal persis, unggah bukti bayar untuk diverifikasi penjual', 'qris'],
        ] : [],
        'E-Wallet' => [
            ['ewallet_gopay', 'GoPay', 'Saldo e-wallet GoPay', 'gopay'],
            ['ewallet_ovo', 'OVO', 'Saldo e-wallet OVO', 'ovo'],
            ['ewallet_dana', 'DANA', 'Saldo e-wallet DANA', 'dana'],
            ['ewallet_shopeepay', 'ShopeePay', 'Saldo e-wallet ShopeePay', 'shopeepay'],
            ['ewallet_linkaja', 'LinkAja', 'Saldo e-wallet LinkAja', 'linkaja'],
        ],
        'Virtual Account' => [
            ['va_bca', 'BCA Virtual Account', 'Nomor VA dikirim sesudah pesanan dibuat', 'bca'],
            ['va_mandiri', 'Mandiri Virtual Account', 'Nomor VA dikirim sesudah pesanan dibuat', 'mandiri'],
            ['va_bri', 'BRI Virtual Account', 'Nomor VA dikirim sesudah pesanan dibuat', 'bri'],
            ['va_bni', 'BNI Virtual Account', 'Nomor VA dikirim sesudah pesanan dibuat', 'bni'],
            ['va_bsi', 'BSI Virtual Account', 'Nomor VA dikirim sesudah pesanan dibuat', 'bsi'],
            ['va_permata', 'Permata Virtual Account', 'Nomor VA dikirim sesudah pesanan dibuat', 'permata'],
        ],
    ];
    $semuaMetode = collect($grupMetode)->flatten(1)->keyBy(fn ($m) => $m[0]);
    $terakhirMetode = $metodeTerakhir ?? null;
    if (! $semuaMetode->has($terakhirMetode)) $terakhirMetode = null;
    $terpilihMetode = old('metode', $terakhirMetode ?? 'cod');
    if (! $semuaMetode->has($terpilihMetode)) $terpilihMetode = 'cod';
    $ringkasMetode = $terakhirMetode
        ? [$semuaMetode[$terpilihMetode]]
        : collect(['cod', 'qris_manual'])->filter(fn ($v) => $semuaMetode->has($v))->map(fn ($v) => $semuaMetode[$v])->values()->all();
    $logoMetode = [
        'qris' => 'qris.svg', 'gopay' => 'gopay.svg', 'ovo' => 'ovo.svg',
        'dana' => 'dana.svg', 'shopeepay' => 'shopeepay.jpg', 'linkaja' => 'linkaja.svg',
        'bca' => 'bca.svg', 'mandiri' => 'mandiri.svg', 'bri' => 'bri.svg',
        'bni' => 'bni.svg', 'bsi' => 'bsi.svg', 'permata' => 'permata.svg',
    ];
    $ikonMetode = [
        'cod' => '<rect x="2.5" y="6" width="19" height="12" rx="2.5"/><circle cx="12" cy="12" r="2.7"/><path d="M6 9.5h.01M18 14.5h.01"/>',
    ];
@endphp
<div class="lp-co-kartu" data-metode-pembayaran>
    <div class="lp-co-kepala">
        <span class="lp-co-ikon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7.5A2.5 2.5 0 0 1 6.5 5h11A2.5 2.5 0 0 1 20 7.5v9A2.5 2.5 0 0 1 17.5 19h-11A2.5 2.5 0 0 1 4 16.5z"/><path d="M15.5 12h4.5v3h-4.5a1.5 1.5 0 0 1 0-3Z"/></svg></span>
        <div class="min-w-0 flex-1">
            <p class="font-display text-[17px] font-bold text-lp-ink">Mau bayar pakai apa?</p>
            <p class="mt-0.5 text-[13px] text-slate-500">{{ $terakhirMetode ? 'Kami tampilkan yang terakhir kamu pakai biar cepat.' : 'Pilih yang paling nyaman buatmu.' }}</p>
        </div>
        <button type="button" data-metode-buka class="btn-press shrink-0 rounded-full bg-lp-sky/20 px-3.5 py-2 text-xs font-extrabold text-lp-deep ring-1 ring-lp-sky/50 hover:bg-lp-sky/30" aria-haspopup="dialog">
            Lihat semua
        </button>
    </div>
    <div class="lp-co-isi">
    <div class="space-y-2" data-metode-ringkas>
        @foreach ($ringkasMetode as [$nilai, $nama, $ket, $ikon])
            <label class="lp-metode-kartu" data-metode-kartu="{{ $nilai }}">
                <span class="lp-metode-ikon lp-metode-ikon-{{ $ikon }}" aria-hidden="true">
                    @if (isset($logoMetode[$ikon]))<img src="/images/metode-pembayaran/{{ $logoMetode[$ikon] }}" alt="" loading="lazy" class="lp-metode-logo">
                    @else<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">{!! $ikonMetode[$ikon] !!}</svg>@endif
                </span>
                <span class="min-w-0 flex-1">
                    <span class="flex flex-wrap items-center gap-2 text-sm font-semibold text-lp-ink">{{ $nama }}@if ($nilai === $terakhirMetode)<span class="lp-co-badge-biru">TERAKHIR DIPAKAI</span>@endif</span>
                    <span class="block text-xs leading-relaxed text-slate-500">{{ $ket }}</span>
                </span>
                <input type="radio" name="metode" value="{{ $nilai }}" @checked($nilai === $terpilihMetode) class="h-4 w-4 shrink-0 accent-lp-primary">
            </label>
        @endforeach
    </div>
    <p class="mt-3 text-[11px] leading-relaxed text-slate-400">
        @if ($qrisSiapMetode)
            QRIS manual berarti uang masuk langsung ke QRIS toko dan bukti bayarmu diverifikasi penjual, tanpa payment gateway.
        @else
            QRIS manual toko ini belum aktif.
        @endif
        E-wallet dan Virtual Account masih simulasi demo, tidak ada saldo yang dipotong.
    </p>
    </div>

    <div class="lp-metode-latar" data-metode-latar hidden>
        <section class="lp-metode-panel" role="dialog" aria-modal="true" aria-labelledby="lp-metode-judul">
            <span class="lp-metode-gagang" data-metode-seret aria-hidden="true"></span>
            <header class="lp-metode-kepala" data-metode-seret>
                <div class="min-w-0 flex-1">
                    <h2 id="lp-metode-judul">Pilih metode pembayaran</h2>
                    <p>Ketuk salah satu, panel langsung tertutup.</p>
                </div>
                <button type="button" class="lp-metode-tutup" data-metode-tutup aria-label="Tutup pilihan metode pembayaran">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
                </button>
            </header>
            <div class="lp-metode-daftar">
                @foreach ($grupMetode as $grup => $daftar)
                    @if ($daftar !== [])
                        <p class="lp-metode-grup">{{ $grup }}</p>
                        <div class="space-y-2">
                            @foreach ($daftar as [$nilai, $nama, $ket, $ikon])
                                <button type="button" class="lp-metode-pilihan {{ $nilai === $terpilihMetode ? 'terpilih' : '' }}"
                                    data-metode-pilih="{{ $nilai }}" data-nama="{{ $nama }}" data-ket="{{ $ket }}" data-ikon="{{ $ikon }}"
                                    aria-pressed="{{ $nilai === $terpilihMetode ? 'true' : 'false' }}">
                                    <span class="lp-metode-ikon lp-metode-ikon-{{ $ikon }}" aria-hidden="true">
                                        @if (isset($logoMetode[$ikon]))<img src="/images/metode-pembayaran/{{ $logoMetode[$ikon] }}" alt="" loading="lazy" class="lp-metode-logo">
                                        @else<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">{!! $ikonMetode[$ikon] !!}</svg>@endif
                                    </span>
                                    <span class="min-w-0 flex-1 text-left">
                                        <span class="block text-sm font-semibold">{{ $nama }}</span>
                                        <span class="block text-xs leading-relaxed opacity-70">{{ $ket }}</span>
                                    </span>
                                    <span class="lp-metode-centang" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                @endforeach
            </div>
        </section>
    </div>
</div>
<script>
(function () {
    var akar = document.currentScript.previousElementSibling;
    if (!akar || !akar.matches('[data-metode-pembayaran]')) return;
    var latar = akar.querySelector('[data-metode-latar]');
    var panel = akar.querySelector('.lp-metode-panel');
    var ringkas = akar.querySelector('[data-metode-ringkas]');
    var tombolBuka = akar.querySelector('[data-metode-buka]');
    var pemicu = null;
    var kunciSebelumnya = '';
    var htmlKunciSebelumnya = '';

    function nilaiTerpilih() {
        var radio = ringkas.querySelector('input[name="metode"]:checked');
        return radio ? radio.value : 'cod';
    }
    function sinkronPanel() {
        var nilai = nilaiTerpilih();
        akar.querySelectorAll('[data-metode-pilih]').forEach(function (b) {
            var aktif = b.dataset.metodePilih === nilai;
            b.classList.toggle('terpilih', aktif);
            b.setAttribute('aria-pressed', aktif ? 'true' : 'false');
        });
    }
    function buatKartu(pilihan) {
        var label = document.createElement('label');
        label.className = 'lp-metode-kartu';
        label.dataset.metodeKartu = pilihan.dataset.metodePilih;
        var ikon = pilihan.querySelector('.lp-metode-ikon').cloneNode(true);
        var teks = document.createElement('span');
        teks.className = 'min-w-0 flex-1';
        var nama = document.createElement('span');
        nama.className = 'block text-sm font-semibold text-lp-ink';
        nama.textContent = pilihan.dataset.nama;
        var ket = document.createElement('span');
        ket.className = 'block text-xs leading-relaxed text-slate-500';
        ket.textContent = pilihan.dataset.ket;
        teks.append(nama, ket);
        var radio = document.createElement('input');
        radio.type = 'radio';
        radio.name = 'metode';
        radio.value = pilihan.dataset.metodePilih;
        radio.checked = true;
        radio.className = 'h-4 w-4 shrink-0 accent-lp-primary';
        label.append(ikon, teks, radio);
        return label;
    }
    function pilih(pilihan) {
        var nilai = pilihan.dataset.metodePilih;
        var radio = ringkas.querySelector('input[name="metode"][value="' + nilai + '"]');
        if (radio) {
            radio.checked = true;
        } else {
            ringkas.replaceChildren(buatKartu(pilihan));
        }
        sinkronPanel();
        tutup();
    }
    function buka() {
        pemicu = document.activeElement;
        sinkronPanel();
        latar.hidden = false;
        document.body.appendChild(latar);
        kunciSebelumnya = document.body.style.overflow;
        htmlKunciSebelumnya = document.documentElement.style.overflow;
        document.body.style.overflow = 'hidden';
        document.documentElement.style.overflow = 'hidden';
        requestAnimationFrame(function () {
            latar.classList.add('buka');
            var terpilih = latar.querySelector('[data-metode-pilih].terpilih');
            if (terpilih) terpilih.focus({ preventScroll: true });
        });
    }
    function tutup() {
        if (latar.hidden) return;
        latar.classList.remove('buka');
        panel.style.transform = '';
        latar.style.opacity = '';
        document.body.style.overflow = kunciSebelumnya;
        document.documentElement.style.overflow = htmlKunciSebelumnya;
        window.setTimeout(function () {
            latar.hidden = true;
            akar.appendChild(latar);
            if (pemicu && document.contains(pemicu)) pemicu.focus({ preventScroll: true });
        }, 220);
    }
    tombolBuka.addEventListener('click', buka);
    latar.addEventListener('click', function (e) {
        if (e.target === latar || e.target.closest('[data-metode-tutup]')) { tutup(); return; }
        var pilihan = e.target.closest('[data-metode-pilih]');
        if (pilihan) pilih(pilihan);
    });
    ringkas.addEventListener('change', sinkronPanel);
    document.addEventListener('keydown', function (e) {
        if (!latar.hidden && e.key === 'Escape') tutup();
    });
    var seret = null;
    latar.addEventListener('pointerdown', function (e) {
        if (latar.hidden || !e.target.closest('[data-metode-seret]') || e.target.closest('[data-metode-tutup]')) return;
        seret = { id: e.pointerId, y: e.clientY, mulai: performance.now(), dy: 0 };
        panel.classList.add('menyeret');
        panel.setPointerCapture(e.pointerId);
    });
    latar.addEventListener('pointermove', function (e) {
        if (!seret || e.pointerId !== seret.id) return;
        seret.dy = Math.max(0, e.clientY - seret.y);
        panel.style.transform = 'translateY(' + seret.dy + 'px)';
        latar.style.opacity = String(Math.max(.35, 1 - seret.dy / 420));
    });
    function akhiriSeret(e) {
        if (!seret || e.pointerId !== seret.id) return;
        var cepat = seret.dy > 34 && performance.now() - seret.mulai < 260;
        var tutupPanel = seret.dy > 90 || cepat;
        seret = null;
        panel.classList.remove('menyeret');
        if (tutupPanel) tutup();
        else { panel.style.transform = ''; latar.style.opacity = ''; }
    }
    latar.addEventListener('pointerup', akhiriSeret);
    latar.addEventListener('pointercancel', akhiriSeret);
    sinkronPanel();
})();
</script>
