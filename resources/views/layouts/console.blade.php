<!DOCTYPE html>
<html lang="id" class="{{ (session('preferensi.mode_tampilan') ?? auth()->user()?->preferences['mode_tampilan'] ?? 'terang') === 'gelap' ? 'gelap' : '' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Konsol' }} · LapakPilot</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" media="(prefers-color-scheme: light)" content="#172554">
    <meta name="theme-color" media="(prefers-color-scheme: dark)" content="#0E1729">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="LapakPilot">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <link rel="apple-touch-icon" sizes="180x180" href="/icons/apple-touch-icon.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>try{if(localStorage.getItem('lp-kartu-sidebar-terbuka')==='0')document.documentElement.classList.add('kartu-sidebar-terlipat')}catch(e){}</script>
</head>
<body class="bg-lp-bg font-sans text-slate-800 antialiased">
@php
    $ikon = [
        'ringkasan' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'pesanan' => '<path d="M3 8l9-4.5L21 8v8l-9 4.5L3 16z"/><path d="M3 8l9 4.5L21 8"/><path d="M12 12.5V20"/>',
        'produk' => '<path d="M12 3l9 5-9 5-9-5z"/><path d="M3 13l9 5 9-5"/><path d="M12 13v8"/>',
        'antrean' => '<circle cx="12" cy="12" r="9"/><path d="M8.5 12.5l2.5 2.5 4.5-5"/>',
        'nego' => '<path d="M8 12h.01M12 12h.01M16 12h.01"/><path d="M21 11.5a8.38 8.38 0 01-8.5 8.5 8.5 8.5 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 018.5-8.5 8.38 8.38 0 013.8.9l.7.3a8.38 8.38 0 013 2.4 8.4 8.4 0 011 5.5z"/>',
        'ulasan' => '<path d="M12 3.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8-5.2-2.7-5.2 2.7 1-5.8L3.5 9.7l5.9-.9z"/>',
        'rekap' => '<path d="M4 20h16"/><path d="M6 20v-5"/><path d="M11 20V6"/><path d="M16 20v-8"/>',
        'agen' => '<path d="M12 3l7 2.8V11c0 4.2-2.9 7-7 9-4.1-2-7-4.8-7-9V5.8z"/>',
        'sambungan' => '<path d="M9 7H7a4 4 0 000 8h2"/><path d="M15 7h2a4 4 0 010 8h-2"/><path d="M8 12h8"/>',
        'kotak' => '<rect x="3" y="4" width="18" height="13" rx="2"/><path d="M8 21l3.5-4"/>',
        'catatan' => '<path d="M6 3h9l4 4v14H6z"/><path d="M15 3v4h4"/><path d="M9 12h6M9 16h6"/>',
        'chatagen' => '<rect x="4" y="7" width="16" height="11" rx="3"/><path d="M12 7V4M8.5 12.5h.01M15.5 12.5h.01"/><path d="M9.5 15.5h5"/>',
        'bantuan' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><path d="M12 7.8h.01"/>',
    ];
    $ikonAnak = [
        'Semua pesanan' => '<path d="M4 6h16M4 12h16M4 18h10"/>',
        'Menunggu bayar' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/>',
        'Dibayar' => '<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18M7 15l2 2 4-4"/>',
        'Dikemas' => '<path d="M3 8l9-4.5L21 8v8l-9 4.5L3 16z"/><path d="M3 8l9 4.5L21 8M12 12.5V20"/>',
        'Dikirim' => '<path d="M2.5 6h11v11h-11zM13.5 10h4l3.5 3.5V17h-7.5"/><circle cx="6.5" cy="18.5" r="1.8"/><circle cx="17" cy="18.5" r="1.8"/>',
        'Selesai' => '<circle cx="12" cy="12" r="9"/><path d="M8.5 12.5l2.5 2.5 4.5-5"/>',
        'Semua produk' => '<path d="M12 3l9 5-9 5-9-5z"/><path d="M3 13l9 5 9-5"/>',
        'Tambah produk' => '<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>',
        'Stok menipis' => '<path d="M12 4L2.8 20h18.4z"/><path d="M12 10v4.5M12 17.3h.01"/>',
        'Kupon Promo' => '<path d="M4 8a2 2 0 012-2h12a2 2 0 012 2v2.5a2.5 2.5 0 000 5V18a2 2 0 01-2 2H6a2 2 0 01-2-2v-2.5a2.5 2.5 0 000-5z"/><path d="M9.5 9.5l5 5M9.3 9.3h.01M14.7 14.7h.01"/>',
        'Pagar harga dan jam kerja' => '<path d="M12 3l7 2.8V11c0 4.2-2.9 7-7 9-4.1-2-7-4.8-7-9V5.8z"/><path d="M12 8v4l2.5 1.5"/>',
        'Nara' => '<path d="M21 11.5a8.38 8.38 0 01-8.5 8.5 8.5 8.5 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 018.5-8.5 8.38 8.38 0 013.8.9l.7.3a8.38 8.38 0 013 2.4 8.4 8.4 0 011 5.5z"/><path d="M8.5 11h.01M12 11h.01M15.5 11h.01"/>',
        'Statistik Nara' => '<path d="M4 20h16"/><path d="M7 20v-6M12 20V7M17 20v-9"/>',
        'Audit Margin' => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5L21 21M8 13.5v-3M10.5 13.5V8M13 13.5v-2"/>',
        'Pemasok' => '<path d="M3 21V9l9-5 9 5v12"/><path d="M3 21h18M8 21v-6h8v6M8 12h.01M12 12h.01M16 12h.01"/>',
    ];
    $lencana = $lpLencana ?? [];
    $menu = [
        ['label' => 'Ringkasan', 'url' => '/konsol', 'ikon' => 'ringkasan', 'aktif' => request()->is('konsol')],
        ['label' => 'Pesanan', 'ikon' => 'pesanan', 'badge' => $lencana['pesanan'] ?? 0, 'aktif' => request()->is('pesanan'), 'anak' => [
            ['Semua pesanan', '/pesanan'], ['Menunggu bayar', '/pesanan?status=created'],
            ['Dibayar', '/pesanan?status=paid'], ['Dikemas', '/pesanan?status=packed'],
            ['Dikirim', '/pesanan?status=shipped'], ['Selesai', '/pesanan?status=done'],
        ]],
        ['label' => 'Produk', 'ikon' => 'produk', 'badge' => $lencana['stok'] ?? 0, 'aktif' => request()->is('katalog*') || request()->is('kupon'), 'anak' => [
            ['Semua produk', '/katalog'], ['Tambah produk', '/katalog/baru'],
            ['Stok menipis', '/katalog?stok=menipis'], ['Kupon Promo', '/kupon'],
        ]],
        ['label' => 'Antrean Persetujuan', 'url' => '/persetujuan', 'ikon' => 'antrean', 'badge' => $lencana['antrean'] ?? ($lpPending ?? 0), 'aktif' => request()->is('persetujuan')],
        ['label' => 'Nego Lanjutan', 'url' => '/nego-lanjutan', 'ikon' => 'nego', 'badge' => $lencana['nego'] ?? 0, 'aktif' => request()->is('nego-lanjutan')],
        ['label' => 'Ulasan Pembeli', 'url' => '/ulasan', 'ikon' => 'ulasan', 'badge' => $lencana['ulasan'] ?? 0, 'aktif' => request()->is('ulasan')],
        ['label' => 'Rekap dan Optimasi', 'url' => '/rekap-optimasi', 'ikon' => 'rekap', 'aktif' => request()->is('rekap-optimasi') || request()->is('rekap') || request()->is('digest') || request()->is('optimasi*') || request()->is('statistik-agen')],
        ['label' => 'Pengaturan Nara', 'url' => '/pengaturan-nara?tab=lanjutan', 'ikon' => 'agen', 'aktif' => request()->is('pengaturan-nara') || request()->is('pagar') || request()->is('asisten*') || request()->is('margin') || request()->is('pemasok*')],
        ['label' => 'Catatan', 'url' => '/catatan', 'ikon' => 'catatan', 'aktif' => request()->is('catatan*')],
        ['label' => 'Sambungan', 'url' => '/sambungan', 'ikon' => 'sambungan', 'aktif' => request()->is('sambungan*')],
        ['label' => 'Kotak Masuk', 'url' => '/kotak-masuk', 'ikon' => 'kotak', 'badge' => $lencana['kotak'] ?? 0, 'aktif' => request()->is('kotak-masuk*')],
        ['label' => 'Cara Pakai', 'url' => '/cara-pakai', 'ikon' => 'bantuan', 'aktif' => request()->is('cara-pakai')],
    ];
    // Staf hanya melihat menu sesuai izin pemilik. Pemilik dan Admin melihat semua.
    $stafKonsol = auth()->user()?->keanggotaanStaf();
    if ($stafKonsol && ! $stafKonsol->admin()) {
        $izinMenu = [
            'Pesanan' => 'pesanan', 'Antrean Persetujuan' => 'persetujuan',
            'Nego Lanjutan' => 'persetujuan', 'Ulasan Pembeli' => 'ulasan',
            'Catatan' => 'catatan', 'Kotak Masuk' => 'kotak',
        ];
        $menu = array_values(array_filter($menu, function ($item) use ($stafKonsol, $izinMenu) {
            $label = $item['label'];
            if ($label === 'Pengaturan Nara' || $label === 'Sambungan') return false;
            if ($label === 'Produk') return $stafKonsol->boleh('katalog') || $stafKonsol->boleh('kupon');
            if ($label === 'Rekap dan Optimasi') return $stafKonsol->boleh('rekap');
            if (isset($izinMenu[$label])) return $stafKonsol->boleh($izinMenu[$label])
                || ($label === 'Nego Lanjutan' && $stafKonsol->boleh('kotak'));
            return true;
        }));
        foreach ($menu as &$itemMenuStaf) {
            if ($itemMenuStaf['label'] === 'Produk' && isset($itemMenuStaf['anak'])) {
                $itemMenuStaf['anak'] = array_values(array_filter($itemMenuStaf['anak'], function ($anak) use ($stafKonsol) {
                    return $anak[0] === 'Kupon Promo' ? $stafKonsol->boleh('kupon') : $stafKonsol->boleh('katalog');
                }));
            }
        }
        unset($itemMenuStaf);
    }
    $segmen = request()->segment(1) ?? '';
    $kunciAktif = match (true) {
        $segmen === 'konsol' => 'Ringkasan',
        $segmen === 'pesanan' => 'Pesanan',
        in_array($segmen, ['katalog', 'kupon'], true) => 'Produk',
        $segmen === 'persetujuan' => 'Antrean Persetujuan',
        $segmen === 'nego-lanjutan' => 'Nego Lanjutan',
        $segmen === 'ulasan' => 'Ulasan Pembeli',
        in_array($segmen, ['rekap-optimasi', 'rekap', 'digest', 'optimasi', 'statistik-agen'], true) => 'Rekap dan Optimasi',
        in_array($segmen, ['pengaturan-nara', 'pagar', 'asisten', 'margin', 'pemasok'], true) => 'Pengaturan Nara',
        $segmen === 'catatan' => 'Catatan',
        $segmen === 'chat-agen' => 'Nara, Agen Toko',
        $segmen === 'sambungan' => 'Sambungan',
        $segmen === 'kotak-masuk' => 'Kotak Masuk',
        $segmen === 'cara-pakai' => 'Cara Pakai',
        default => null,
    };
    foreach ($menu as &$itemMenu) {
        $itemMenu['aktif'] = $itemMenu['label'] === $kunciAktif;
    }
    unset($itemMenu);
    $gelap = (session('preferensi.mode_tampilan') ?? auth()->user()?->preferences['mode_tampilan'] ?? 'terang') === 'gelap';
@endphp
<div class="konsol-shell flex min-h-screen">
    <div id="latar-drawer-konsol" class="konsol-latar" aria-hidden="true"></div>
    <aside id="sidebar-konsol" class="konsol-sidebar" aria-label="Menu penjual" data-theme="{{ auth()->user()?->preferences['tema_sidebar'] ?? session('preferensi.tema_sidebar', 'navy') }}">
        <div class="konsol-kepala flex items-center gap-3 px-5 pt-6 pb-4">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-white">
                @include('partials.logo', ['class' => 'h-8 w-8'])
            </span>
            <div class="konsol-merek-teks min-w-0 flex-1">
                <p class="font-display leading-tight font-bold text-white">Lapak<span class="text-lp-sky">Pilot</span></p>
                <p class="text-xs text-sky-200/70">Konsol Penjual</p>
            </div>
            <button id="tutup-drawer-konsol" type="button" class="konsol-tombol-ikon konsol-tutup-drawer" aria-label="Tutup menu penjual" title="Tutup menu">
                <span class="konsol-tutup-x" aria-hidden="true"><svg class="lp-ikon-x" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg></span>
                <svg class="konsol-tutup-hamburger" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </div>
        @php
            $kategoriToko = Str::lower($lpStore->category ?? '');
            $ikonKategori = str_contains($kategoriToko, 'elektronik') ? 'agen'
                : (str_contains($kategoriToko, 'fashion') ? 'ulasan'
                : (str_contains($kategoriToko, 'rumah') ? 'kotak' : 'produk'));
            $ringkasanNaraKonsol = \App\Support\BatasanNara::ringkasan($lpStore ?? null);
            // Kota cukup tampil sekali: bila nama toko sudah memuat kota,
            // meta hanya kategori. Nama toko membungkus utuh saat kartu dibuka.
            $namaTokoKartu = trim((string) ($lpStore->name ?? 'Toko'));
            $kotaTokoKartu = trim((string) ($lpStore->city ?? ''));
            $metaTokoKartu = collect([
                ($kotaTokoKartu !== '' && ! Str::contains(Str::lower($namaTokoKartu), Str::lower($kotaTokoKartu))) ? $kotaTokoKartu : null,
                $lpStore->category ?? 'Toko',
            ])->filter()->implode(' · ');
            $batasanNaraKonsol = $ringkasanNaraKonsol['setelan'];
            $naraAktif = $ringkasanNaraKonsol['boleh_chat'];
        @endphp
        <div id="kartu-sidebar-konsol" class="konsol-kartu-toko konsol-kartu-gabung konsol-kartu-satu relative mx-4 rounded-[20px] border border-white/10 bg-white/5 p-3" data-kartu-sidebar>
            @auth
                <button type="button" id="lipat-kartu-sidebar" class="konsol-kartu-kepala-tombol" aria-expanded="true" aria-controls="isi-kartu-sidebar" aria-label="Tutup menu profil {{ auth()->user()->name }} dan status Nara" title="Tutup kartu">
                    <span class="konsol-kartu-avatar" aria-hidden="true">@include('partials.avatar', ['user' => auth()->user(), 'class' => 'konsol-avatar-gambar'])</span>
                    <span class="konsol-kartu-identitas">
                        <span class="konsol-kartu-nama">{{ auth()->user()->name }}</span>
                        <span class="konsol-kartu-peran">{{ auth()->user()->peranKonsolLabel() }}</span>
                    </span>
                    <span class="konsol-kartu-chevron" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 15 6-6 6 6"/></svg></span>
                </button>
            @else
                <div class="konsol-kartu-kepala-tombol konsol-kartu-kepala-tamu"><span class="konsol-kartu-nama">Toko</span></div>
            @endauth
            <div id="isi-kartu-sidebar" class="konsol-kartu-isi"><div class="konsol-kartu-isi-dalam">
                <div class="konsol-kartu-toko-bawah">
                    <div class="konsol-kartu-toko-nara text-sky-100">
                        <span class="konsol-kartu-toko-titik {{ $naraAktif ? 'aktif' : '' }}" aria-hidden="true"></span>
                        <span class="konsol-kartu-toko-nara-teks">
                            <strong>{{ $ringkasanNaraKonsol['status'] }}</strong>
                            @if ($lpStore)
                                @if (auth()->user()?->adminToko())
                                    <a href="/pengaturan-nara?tab=lanjutan" class="konsol-nara-jam tnum" title="Atur jam aktif Nara">{{ $ringkasanNaraKonsol['label_jam'] }}</a>
                                @else
                                    <span class="tnum text-sky-200/60">{{ $ringkasanNaraKonsol['label_jam'] }}</span>
                                @endif
                            @endif
                        </span>
                    </div>
                    @if (! empty($lpStore->slug))
                        <a href="/toko/{{ $lpStore->slug }}" class="konsol-lihat-toko">Lihat toko</a>
                    @endif
                </div>
                @auth
                    <nav class="konsol-kartu-menu" aria-label="Menu profil">
                        <a href="/toko/pengaturan/profil"><span>Profil pengguna</span></a>
                        @if (auth()->user()->adminToko())
                            <a href="/pengaturan-nara?tab=lanjutan"><span>Pengaturan Nara</span></a>
                        @endif
                    </nav>
                @endauth
            </div></div>
        </div>
        <nav class="konsol-nav" aria-label="Navigasi konsol">
            <span class="konsol-indikator" aria-hidden="true"></span>
            @foreach ($menu as $item)
                @if (! empty($item['anak']))
                    <details class="konsol-grup" data-accordion @if ($item['aktif']) open @endif>
                        <summary class="konsol-menu {{ $item['aktif'] ? 'aktif' : '' }}" data-label="{{ $item['label'] }}" aria-label="{{ $item['label'] }}" aria-expanded="{{ $item['aktif'] ? 'true' : 'false' }}">
                            @include('partials.ikon-sidebar', ['nama' => $item['ikon']])
                            <span class="konsol-label flex-1">{{ $item['label'] }}</span>
                            @if (($item['badge'] ?? 0) > 0)<span class="konsol-lencana tnum">{{ $item['badge'] }}</span>@endif
                            <span class="konsol-chevron" aria-hidden="true">@include('partials.ikon-dropdown', ['nama' => 'bawah', 'kelas' => 'ikon-chevron-konsol'])</span>
                        </summary>
                        <div class="konsol-submenu">
                            @foreach ($item['anak'] as $anak)
                                @php
                                    $labelAnak = $anak[0]; $urlAnak = $anak[1]; $tampilAnak = $anak[2] ?? $anak[0];
                                    $anakAktif = request()->fullUrlIs(url($urlAnak));
                                @endphp
                                <a href="{{ $urlAnak }}" class="{{ $anakAktif ? 'aktif' : '' }}" @if ($anakAktif) aria-current="page" @endif>@if ($labelAnak === 'Kupon Promo')@include('partials.ikon-sidebar', ['nama' => 'kupon', 'kelas' => 'ikon-sidebar-kecil'])@else<svg viewBox="0 0 24 24" aria-hidden="true">{!! $ikonAnak[$labelAnak] ?? '<circle cx="12" cy="12" r="4"/>' !!}</svg>@endif{{ $tampilAnak }}</a>
                            @endforeach
                        </div>
                    </details>
                @else
                    <a href="{{ $item['url'] }}" class="konsol-menu {{ $item['aktif'] ? 'aktif' : '' }}" data-label="{{ $item['label'] }}" aria-label="{{ $item['label'] }}" @if ($item['aktif']) aria-current="page" @endif>
                        @include('partials.ikon-sidebar', ['nama' => $item['ikon']])
                        <span class="konsol-label flex-1">{{ $item['label'] }}</span>
                        @if (($item['badge'] ?? 0) > 0)<span class="konsol-lencana tnum">{{ $item['badge'] }}</span>@endif
                    </a>
                @endif
            @endforeach
        </nav>
        <div class="konsol-tema" role="group" aria-label="Tema sidebar">
            <span class="konsol-tema-label">Tema sidebar</span>
            <span class="konsol-tema-pilih" data-tema-selector>
                @foreach (['navy' => 'Navy', 'langit' => 'Biru langit', 'putih' => 'Putih', 'gelap' => 'Gelap'] as $temaKunci => $temaLabel)
                    <button type="button" class="konsol-tema-titik tema-{{ $temaKunci }}" data-tema="{{ $temaKunci }}"
                        aria-label="Tema sidebar {{ $temaLabel }}" title="{{ $temaLabel }}" aria-pressed="false"></button>
                @endforeach
            </span>
        </div>
        <div class="konsol-kaki mt-auto border-t border-white/10 p-4 text-sm">
            @auth
                <form method="POST" action="/keluar" class="konsol-kaki-teks">@csrf
                    <button class="konsol-keluar">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/></svg>
                        <span>Keluar</span>
                    </button>
                </form>
            @else
                <p class="konsol-kaki-teks text-sky-200/70">Mode demo, menampilkan toko contoh.</p>
                <a href="/masuk" class="konsol-kaki-teks mt-1 inline-block font-medium text-lp-sky hover:underline">Masuk sebagai pemilik</a>
            @endauth
        </div>
    </aside>
    <div id="konsol-tooltip" class="konsol-tooltip" role="tooltip" aria-hidden="true"></div>
    <main class="min-w-0 flex-1">
        <header class="konsol-bar-atas">
            <button id="buka-drawer-konsol" type="button" class="konsol-tombol-atas" aria-label="Buka menu penjual" aria-controls="sidebar-konsol" aria-expanded="false" title="Menu penjual">
                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
            <div class="min-w-0 flex-1 lg:flex-none">
                <h1 class="font-display truncate text-lg font-bold text-slate-900">{{ $title ?? 'Konsol' }}</h1>
                <p class="hidden truncate text-xs text-slate-500 sm:block">{{ $lpStore->name ?? 'Toko' }} · keputusan sensitif selalu oleh pemilik</p>
            </div>
            <form method="GET" action="/katalog" class="konsol-cari" role="search">
                <svg class="konsol-cari-ikon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input name="q" value="{{ request('q') }}" placeholder="Cari produk di toko..." aria-label="Cari produk di toko">
            </form>
            <a href="/katalog/baru" class="konsol-tambah">+ <span>Tambah Produk</span></a>
            <div class="konsol-notif" data-notif-penjual data-csrf="{{ csrf_token() }}">
                <button type="button" class="konsol-tombol-atas relative" data-notif-tombol aria-label="Buka notifikasi{{ ($lpNotifBelum ?? 0) > 0 ? ', ' . $lpNotifBelum . ' belum dibaca' : '' }}" aria-haspopup="dialog" aria-expanded="false" aria-controls="panel-notifikasi-penjual" title="Notifikasi">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 16v-4a6 6 0 1112 0v4l1 3H5z"/><path d="M10.3 21a1.9 1.9 0 003.4 0"/></svg>
                    @if (($lpNotifBelum ?? 0) > 0)<span class="konsol-lencana-atas tnum" data-notif-badge>{{ $lpNotifBelum > 99 ? '99+' : $lpNotifBelum }}</span>@endif
                </button>
                <section id="panel-notifikasi-penjual" class="konsol-notif-panel" data-notif-panel role="dialog" aria-modal="false" aria-labelledby="judul-notifikasi-penjual" hidden>
                    <div class="konsol-notif-kepala">
                        <div class="min-w-0">
                            <h2 id="judul-notifikasi-penjual" class="font-display">Notifikasi</h2>
                            <p data-notif-ringkas>{{ ($lpNotifBelum ?? 0) > 0 ? $lpNotifBelum . ' belum dibaca' : 'Semua sudah dibaca' }}</p>
                        </div>
                        @if (($lpNotifBelum ?? 0) > 0)
                            <form method="POST" action="/notifikasi-penjual/tandai">
                                @csrf
                                <input type="hidden" name="semua" value="1">
                                <button type="submit" class="konsol-notif-semua">Tandai semua</button>
                            </form>
                        @endif
                        <button type="button" class="konsol-notif-tutup" data-notif-tutup aria-label="Tutup notifikasi"><svg class="lp-ikon-x" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
                    </div>
                    <div class="konsol-notif-daftar" data-notif-daftar aria-live="polite">
                        <div class="konsol-notif-kosong" data-notif-muat>
                            <strong>Memuat notifikasi…</strong>
                            <p>Mengambil kabar terbaru toko kamu.</p>
                        </div>
                    </div>
                </section>
            </div>
            <form method="POST" action="/toko/pengaturan/saklar">
                @csrf
                <input type="hidden" name="mode_tampilan" value="{{ $gelap ? 'terang' : 'gelap' }}">
                <button class="konsol-mode-ikon" aria-label="{{ $gelap ? 'Mode gelap aktif, ganti ke mode terang' : 'Mode terang aktif, ganti ke mode gelap' }}" title="{{ $gelap ? 'Mode gelap, klik untuk terang' : 'Mode terang, klik untuk gelap' }}">
                    @if ($gelap)
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 14.5A8.5 8.5 0 1 1 9.5 4a7 7 0 0 0 10.5 10.5z"/></svg>
                    @else
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2.5v2.5M12 19v2.5M2.5 12H5M19 12h2.5M5 5l1.8 1.8M17.2 17.2L19 19M19 5l-1.8 1.8M6.8 17.2L5 19"/></svg>
                    @endif
                </button>
            </form>
            @auth
                <a href="/toko/pengaturan/profil" class="hidden shrink-0 sm:block" aria-label="Profil pengguna {{ auth()->user()->name }}" title="Profil pengguna">@include('partials.avatar', ['user' => auth()->user(), 'class' => 'h-10 w-10 text-xs'])</a>
            @endauth
        </header>
        <div class="konsol-isi">
            <div class="min-w-0">
                @if (session('sukses'))
                    <div class="mb-4 rounded-2xl border border-lp-green/60 bg-white px-4 py-3 text-sm font-medium text-lp-deep">{{ session('sukses') }}</div>
                @endif
                @if (session('gagal'))
                    <div class="mb-4 rounded-2xl border border-lp-deep/40 bg-white px-4 py-3 text-sm font-medium text-lp-deep">{{ session('gagal') }}</div>
                @endif
                @include('partials.pengumuman-platform', ['sasaran' => 'penjual'])
                @yield('content')
            </div>
            @hasSection('panel-kanan')
                <aside class="konsol-panel-kanan" aria-label="Antrean dan pesanan terbaru">
                    @yield('panel-kanan')
                </aside>
            @endif
        </div>
    </main>
</div>
<script>
(function () {
    var sidebar = document.getElementById('sidebar-konsol');
    var latar = document.getElementById('latar-drawer-konsol');
    var hamburger = document.getElementById('buka-drawer-konsol');
    var tutup = document.getElementById('tutup-drawer-konsol');
    var tooltip = document.getElementById('konsol-tooltip');
    if (!sidebar || !latar || !hamburger) return;
    var nav = sidebar.querySelector('.konsol-nav');
    var indikator = sidebar.querySelector('.konsol-indikator');
    var diam = window.matchMedia('(prefers-reduced-motion: reduce)');
    var terbuka = false;

    function miniDesktop() { return window.innerWidth >= 768 && !terbuka; }

    function targetAktif() {
        if (!miniDesktop()) {
            var anak = nav.querySelector('.konsol-submenu a.aktif');
            if (anak && anak.offsetParent !== null) return anak;
        }
        return nav.querySelector('.konsol-menu.aktif');
    }
    function geserIndikator(el) {
        if (!indikator) return;
        if (!el) { indikator.style.opacity = '0'; return; }
        indikator.style.opacity = '1';
        indikator.style.transform = 'translateY(' + (el.offsetTop + (el.offsetHeight - 28) / 2) + 'px)';
    }
    function posisiIndikator() { geserIndikator(targetAktif()); }

    function sembunyiTooltip() { if (tooltip) tooltip.classList.remove('tampil'); }
    function tampilTooltip(el) {
        if (!tooltip || !miniDesktop() || !el.dataset.label) return;
        var r = el.getBoundingClientRect();
        tooltip.textContent = el.dataset.label;
        tooltip.style.left = (r.right + 10) + 'px';
        tooltip.style.top = (r.top + r.height / 2) + 'px';
        tooltip.classList.add('tampil');
    }

    function atur(buka, pindahFokus) {
        terbuka = buka;
        sidebar.classList.toggle('terbuka', buka);
        document.documentElement.classList.toggle('sidebar-konsol-terbuka', buka);
        latar.classList.toggle('tampil', buka);
        hamburger.setAttribute('aria-expanded', buka ? 'true' : 'false');
        hamburger.setAttribute('aria-label', buka ? 'Tutup menu penjual' : 'Buka menu penjual');
        document.body.style.overflow = buka ? 'hidden' : '';
        sembunyiTooltip();
        posisiIndikator();
        window.setTimeout(posisiIndikator, diam.matches ? 0 : 220);
        if (pindahFokus === false) return;
        if (buka && tutup) tutup.focus({ preventScroll: true });
        if (!buka && sidebar.contains(document.activeElement)) hamburger.focus({ preventScroll: true });
    }

    hamburger.addEventListener('click', function () { atur(!terbuka); });
    if (tutup) tutup.addEventListener('click', function () { atur(false); });
    latar.addEventListener('click', function () { atur(false); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && terbuka) atur(false);
    });

    // Grup submenu: di rail mini klik membuka overlay sekaligus grupnya,
    // di sidebar penuh tinggi submenu dianimasikan, chevron berputar via CSS.
    var ringkasanGrup = Array.prototype.slice.call(sidebar.querySelectorAll('.konsol-grup > summary'));
    function segarAriaGrup() {
        ringkasanGrup.forEach(function (s) { s.setAttribute('aria-expanded', s.parentElement.open ? 'true' : 'false'); });
    }
    function tutupGrupLain(grup) {
        sidebar.querySelectorAll('.konsol-grup[open]').forEach(function (lain) {
            if (lain !== grup) lain.open = false;
        });
        segarAriaGrup();
    }
    segarAriaGrup();
    ringkasanGrup.forEach(function (summary, idxGrup) {
        summary.addEventListener('keydown', function (e) {
            var tujuan = null;
            if (e.key === 'ArrowDown') tujuan = ringkasanGrup[(idxGrup + 1) % ringkasanGrup.length];
            if (e.key === 'ArrowUp') tujuan = ringkasanGrup[(idxGrup - 1 + ringkasanGrup.length) % ringkasanGrup.length];
            if (e.key === 'Home') tujuan = ringkasanGrup[0];
            if (e.key === 'End') tujuan = ringkasanGrup[ringkasanGrup.length - 1];
            if (tujuan) { e.preventDefault(); tujuan.focus(); }
        });
        summary.addEventListener('click', function (e) {
            var grup = summary.parentElement;
            var submenu = grup.querySelector('.konsol-submenu');
            if (miniDesktop()) {
                e.preventDefault();
                tutupGrupLain(grup);
                grup.open = true;
                segarAriaGrup();
                atur(true);
                return;
            }
            if (!grup.open) tutupGrupLain(grup);
            if (!submenu || diam.matches || !submenu.animate) {
                window.setTimeout(segarAriaGrup, 0);
                return;
            }
            e.preventDefault();
            if (grup.open) {
                var dari = submenu.scrollHeight;
                var animasi = submenu.animate(
                    [{ height: dari + 'px', opacity: 1 }, { height: '0px', opacity: 0 }],
                    { duration: 200, easing: 'ease-out' }
                );
                animasi.onfinish = function () { grup.open = false; segarAriaGrup(); posisiIndikator(); };
            } else {
                grup.open = true;
                segarAriaGrup();
                var ke = submenu.scrollHeight;
                submenu.animate(
                    [{ height: '0px', opacity: 0 }, { height: ke + 'px', opacity: 1 }],
                    { duration: 200, easing: 'ease-out' }
                ).onfinish = posisiIndikator;
            }
        });
    });

    // Indikator aktif bergeser vertikal mengikuti menu yang disorot atau
    // difokus, lalu kembali ke menu aktif rute ini.
    nav.querySelectorAll('.konsol-menu, .konsol-submenu a').forEach(function (el) {
        el.addEventListener('mouseenter', function () { geserIndikator(el); tampilTooltip(el); });
        el.addEventListener('mouseleave', sembunyiTooltip);
        el.addEventListener('focus', function () { geserIndikator(el); tampilTooltip(el); });
        el.addEventListener('blur', sembunyiTooltip);
    });
    nav.addEventListener('mouseleave', posisiIndikator);
    nav.addEventListener('focusout', function (e) {
        if (!nav.contains(e.relatedTarget)) posisiIndikator();
    });
    sidebar.addEventListener('scroll', sembunyiTooltip, { passive: true });
    window.addEventListener('resize', function () {
        sembunyiTooltip();
        posisiIndikator();
    });

    var awalX = null;
    sidebar.addEventListener('touchstart', function (e) { awalX = e.touches[0].clientX; }, { passive: true });
    sidebar.addEventListener('touchend', function (e) {
        if (awalX !== null && e.changedTouches[0].clientX - awalX < -56 && terbuka) atur(false);
        awalX = null;
    }, { passive: true });

    // Posisi awal indikator tanpa animasi, sesudahnya baru bergeser.
    if (indikator) indikator.style.transition = 'none';
    posisiIndikator();
    window.requestAnimationFrame(function () {
        if (indikator) indikator.style.transition = '';
        posisiIndikator();
    });
})();
</script>
<script>
(function () {
    var wadah = document.querySelector('[data-notif-penjual]');
    if (!wadah) return;
    var tombol = wadah.querySelector('[data-notif-tombol]');
    var panel = wadah.querySelector('[data-notif-panel]');
    var tutup = wadah.querySelector('[data-notif-tutup]');
    var daftar = wadah.querySelector('[data-notif-daftar]');
    var ringkas = wadah.querySelector('[data-notif-ringkas]');
    var dimuat = false;
    var ikon = {
        persetujuan: '<circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.5 2.5 4.5-5"/>',
        pesanan: '<path d="M3 8l9-4.5L21 8v8l-9 4.5L3 16z"/><path d="M3 8l9 4.5L21 8M12 12.5V20"/>',
        nego: '<path d="M21 11.5a8.38 8.38 0 0 1-8.5 8.5 8.5 8.5 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 8.5-8.5 8.38 8.38 0 0 1 3.8.9l.7.3a8.38 8.38 0 0 1 3 2.4 8.4 8.4 0 0 1 1 5.5z"/>',
        chat: '<rect x="3" y="4" width="18" height="13" rx="2"/><path d="M8 21l3.5-4"/>',
        ulasan: '<path d="m12 3.5 2.6 5.3 5.9.9-4.3 4.1 1 5.8-5.2-2.7-5.2 2.7 1-5.8L3.5 9.7l5.9-.9z"/>',
        stok: '<path d="M12 3l9 5-9 5-9-5z"/><path d="M3 13l9 5 9-5"/>'
    };
    function el(tag, kelas, teks) {
        var e = document.createElement(tag);
        if (kelas) e.className = kelas;
        if (teks !== undefined) e.textContent = teks;
        return e;
    }
    function kosong(judul, isi) {
        daftar.textContent = '';
        var kotak = el('div', 'konsol-notif-kosong');
        var ik = el('span', 'konsol-notif-ikon');
        ik.setAttribute('aria-hidden', 'true');
        ik.innerHTML = '<svg viewBox="0 0 24 24"><path d="M6 16v-4a6 6 0 1112 0v4l1 3H5z"/><path d="M10.3 21a1.9 1.9 0 003.4 0"/></svg>';
        kotak.append(ik, el('strong', '', judul), el('p', '', isi));
        daftar.appendChild(kotak);
    }
    function render(data) {
        ringkas.textContent = data.belum > 0 ? data.belum + ' belum dibaca' : 'Semua sudah dibaca';
        if (!data.item.length) {
            if (data.alasan) {
                ringkas.textContent = 'Notifikasi ditahan';
                kosong('Notifikasi ditahan', data.alasan);
            } else {
                kosong('Belum ada notifikasi', 'Persetujuan, pesanan, nego, chat, ulasan, dan stok menipis akan muncul di sini.');
            }
            return;
        }
        daftar.textContent = '';
        data.item.forEach(function (x) {
            var form = el('form', 'konsol-notif-item-form');
            form.method = 'POST';
            form.action = '/notifikasi-penjual/tandai';
            var csrf = el('input'); csrf.type = 'hidden'; csrf.name = '_token'; csrf.value = wadah.dataset.csrf;
            var kunci = el('input'); kunci.type = 'hidden'; kunci.name = 'kunci'; kunci.value = x.kunci;
            var btn = el('button', 'konsol-notif-item' + (x.belum ? ' belum' : ''));
            btn.type = 'submit';
            btn.setAttribute('aria-label', x.judul + (x.belum ? ', belum dibaca' : ', sudah dibaca'));
            var ik = el('span', 'konsol-notif-ikon jenis-' + x.jenis);
            ik.setAttribute('aria-hidden', 'true');
            ik.innerHTML = '<svg viewBox="0 0 24 24">' + (ikon[x.jenis] || ikon.stok) + '</svg>';
            var teks = el('span', 'konsol-notif-teks');
            var meta = el('span', 'konsol-notif-meta');
            meta.append(el('span', '', x.label), el('time', '', x.waktu || ''));
            teks.append(meta, el('strong', '', x.judul), el('span', 'konsol-notif-isi', x.isi));
            btn.append(ik, teks);
            if (x.belum) btn.appendChild(el('span', 'konsol-notif-titik'));
            form.append(csrf, kunci, btn);
            daftar.appendChild(form);
        });
    }
    function muat() {
        if (dimuat) return;
        dimuat = true;
        fetch('/notifikasi-penjual', { headers: { 'Accept': 'application/json' }, cache: 'no-store' })
            .then(function (r) { if (!r.ok) throw new Error('gagal'); return r.json(); })
            .then(render)
            .catch(function () {
                dimuat = false;
                kosong('Notifikasi gagal dimuat', 'Periksa koneksi lalu klik lonceng lagi.');
            });
    }
    function atur(buka, fokus) {
        panel.hidden = !buka;
        tombol.setAttribute('aria-expanded', buka ? 'true' : 'false');
        tombol.setAttribute('aria-label', buka ? 'Tutup notifikasi' : tombol.dataset.labelAwal);
        if (buka) muat();
        if (buka && fokus !== false) tutup.focus({ preventScroll: true });
        if (!buka && fokus !== false) tombol.focus({ preventScroll: true });
    }
    tombol.dataset.labelAwal = tombol.getAttribute('aria-label');
    tombol.addEventListener('click', function () { atur(panel.hidden); });
    tutup.addEventListener('click', function () { atur(false); });
    document.addEventListener('click', function (e) {
        if (!panel.hidden && !wadah.contains(e.target)) atur(false, false);
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !panel.hidden) atur(false);
    });
})();
</script>
@if (auth()->user()?->adminToko())
@include('partials.nara-bundaran')
@endif
@include('partials.poles-animasi')
@include('partials.service-worker')
</body>
</html>
