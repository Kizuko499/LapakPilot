@extends('layouts.console')
@section('content')
@php
    $labelStatus = ['created' => 'Dibuat', 'paid' => 'Dibayar', 'packed' => 'Dikemas', 'shipped' => 'Dikirim', 'done' => 'Selesai', 'cancelled' => 'Dibatalkan'];
    $badgeStatus = [
        'done' => 'border-lp-green bg-lp-green/20 text-lp-deep',
        'cancelled' => 'border-slate-300 bg-slate-50 text-slate-500',
    ];
    $labelSumber = ['agent' => 'oleh Nara', 'approval' => 'persetujuan pemilik', 'human' => 'checkout langsung'];
    $chips = ['semua' => 'Semua', 'agen' => 'Oleh Nara', 'selesai' => 'Selesai', 'batal' => 'Dibatalkan'];
    $menuLain = [
        ['/kotak-masuk', 'Kotak Masuk', 'M21 11.5a8.38 8.38 0 01-8.5 8.5 8.5 8.5 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 018.5-8.5 8.38 8.38 0 013.8.9l.7.3a8.38 8.38 0 013 2.4 8.4 8.4 0 011 5.5z'],
        ['/konsol?nara=1&perintah=Statistik%20Nara', 'Statistik Nara', 'M4 20V10M10 20V4M16 20v-7M22 20H2'],
        ['/persetujuan', 'Persetujuan', 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
        ['/pesanan', 'Pesanan', 'M9 5h11M9 12h11M9 19h11M4 5h.01M4 12h.01M4 19h.01'],
        ['/katalog', 'Katalog & Stok', 'M21 8l-9-5-9 5v8l9 5 9-5V8zM3 8l9 5 9-5M12 13v8'],
        ['/margin', 'Audit Margin', 'M4 20V10M10 20V4M16 20v-7M22 20H2'],
        ['/pemasok', 'Pemasok', 'M3 7h11v10H3zM14 10h4l3 3v4h-7zM5.5 20a1.8 1.8 0 100-3.6 1.8 1.8 0 000 3.6zM17.5 20a1.8 1.8 0 100-3.6 1.8 1.8 0 000 3.6z'],
        ['/pengaturan-nara?tab=lanjutan#pagar-harga', 'Pagar Nara', 'M12 3l7 3v5c0 4.6-3 7.7-7 9-4-1.3-7-4.4-7-9V6l7-3z'],
        ['/rekap-optimasi', 'Rekap dan Optimasi', 'M8 6h13M8 12h13M8 18h13M3.5 6h.01M3.5 12h.01M3.5 18h.01'],
        ['/cara-pakai', 'Cara Pakai', 'M12 8h.01M11 12h1v4h1M12 21a9 9 0 100-18 9 9 0 000 18z'],
        ['/', 'Etalase Toko', 'M4 7l1.5-3h13L20 7M4 7h16M4 7v13h16V7M9 20v-6h6v6'],
    ];
@endphp
{{-- Kepala toko dan kartu omzet, pola halaman akun marketplace --}}
<div class="rise rounded-2xl bg-white p-6 shadow-sm">
    <div class="flex items-center gap-3">
        @include('partials.avatar-toko', ['toko' => $toko, 'class' => 'flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-lp-sky text-lg font-bold text-lp-deep'])
        <div class="min-w-0 flex-1">
            <p class="font-display font-semibold">Halo, {{ $toko->name ?? 'Toko kamu' }}</p>
            <p class="text-sm text-slate-500">{{ $toko->city ?? '' }} · Jam kerja Nara {{ $labelJamNara ?? $toko->jamKerjaLabel() }} <span class="ml-1 inline-flex translate-y-0.5 items-center gap-1.5 rounded-full {{ $agenAktif ? 'bg-lp-green/25' : 'bg-lp-sky/25' }} px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap text-lp-deep"><span class="h-2 w-2 rounded-full {{ $agenAktif ? 'bg-lp-green' : 'bg-lp-sky' }}"></span>{{ $statusNara ?? ($agenAktif ? 'Nara aktif' : 'Di luar jam kerja') }}</span></p>
        </div>
    </div>
    <div class="lp-hero-singkat mt-5 rounded-xl bg-lp-sky/15 p-5" data-metrik>
        <p class="text-sm text-slate-500">Omzet simulasi 30 hari</p>
        <p class="tnum font-display mt-1 text-3xl font-bold text-slate-900 sm:text-4xl" data-count-up="{{ $omzet }}" data-format="rp" data-teks-akhir="Rp{{ number_format($omzet, 0, ',', '.') }}">Rp{{ number_format($omzet, 0, ',', '.') }}</p>
        <span class="lp-bar-isi" style="--isi:100%" aria-hidden="true"><span></span></span>
        <p class="tnum mt-1 text-sm text-slate-500">dari {{ $pesanan }} pesanan · {{ $produk }} produk aktif</p>
    </div>
    {{-- Baris statistik cepat dengan ikon, pola baris voucher marketplace --}}
    <div class="mt-5 grid grid-cols-4 divide-x divide-slate-100">
        <a href="/katalog" class="group px-2 text-center">
            <svg class="mx-auto h-6 w-6 text-lp-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8l-9-5-9 5v8l9 5 9-5V8zM3 8l9 5 9-5M12 13v8"/></svg>
            <p class="tnum mt-1.5 text-xl font-bold">{{ $produk }}</p>
            <p class="flex min-h-8 items-start justify-center text-xs leading-tight text-slate-500 group-hover:text-lp-deep">Produk aktif</p>
        </a>
        <a href="/pesanan" class="group px-2 text-center">
            <svg class="mx-auto h-6 w-6 text-lp-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5h11M9 12h11M9 19h11M4 5h.01M4 12h.01M4 19h.01"/></svg>
            <p class="tnum mt-1.5 text-xl font-bold">{{ $pesanan }}</p>
            <p class="flex min-h-8 items-start justify-center text-xs leading-tight text-slate-500 group-hover:text-lp-deep">Pesanan 30 hari</p>
        </a>
        <a href="/katalog" class="group px-2 text-center">
            <svg class="mx-auto h-6 w-6 text-lp-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3L2 20h20L12 3zM12 10v4M12 17.5h.01"/></svg>
            <p class="tnum mt-1.5 text-xl font-bold">{{ $stokKritisCount }}</p>
            <p class="flex min-h-8 items-start justify-center text-xs leading-tight text-slate-500 group-hover:text-lp-deep">Stok kritis</p>
        </a>
        <a href="/persetujuan" class="group relative px-2 text-center">
            <svg class="mx-auto h-6 w-6 text-lp-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <p class="tnum mt-1.5 text-xl font-bold">{{ $menungguCount }}</p>
            <p class="flex min-h-8 items-start justify-center text-xs leading-tight text-slate-500 group-hover:text-lp-deep">Menunggu keputusan</p>
            @if ($menungguCount > 0)<span class="absolute right-3 top-0 h-2.5 w-2.5 rounded-full bg-lp-deep"></span>@endif
        </a>
    </div>
</div>
{{-- Banner perhatian, pola strip voucher akan hangus --}}
@if ($menungguCount > 0)
    <a href="/persetujuan" class="rise mt-4 flex items-center justify-between gap-3 rounded-xl bg-lp-sky/25 px-4 py-3 text-sm font-medium text-lp-deep" style="--d:60ms">
        <span>Ada <b>{{ $menungguCount }} keputusan</b> menunggu persetujuanmu. Nara berhenti dan chat membeku sampai kamu memutuskan.</span>
        <span class="shrink-0 font-semibold">Lihat antrean →</span>
    </a>
@elseif ($stokKritisCount === 0)
    <div class="rise mt-4 rounded-xl bg-white px-4 py-3 text-sm text-slate-500 shadow-sm" style="--d:60ms">Semua terkendali. Tidak ada yang menunggu keputusan atau tindak lanjut saat ini.</div>
@endif
{{-- Statistik agen dari data pesanan dan eskalasi toko sendiri --}}
<div class="rise mt-4 rounded-xl bg-white p-6 shadow-sm" style="--d:90ms">
    <div class="flex items-center justify-between gap-3">
        <div>
            <p class="font-display font-semibold text-lp-deep">Statistik Nara</p>
            <p class="mt-1 text-sm text-slate-500">Hasil nego, eskalasi, dan hemat pembeli dari data asli toko ini.</p>
        </div>
        <a href="/konsol?nara=1&perintah=Statistik%20Nara" data-buka-nara data-perintah-nara="Statistik Nara" class="shrink-0 text-sm font-medium text-lp-primary hover:underline">Lihat detail</a>
    </div>
    <div class="lp-bento lp-stat-nara mt-4 grid grid-cols-2 items-stretch gap-3 lg:grid-cols-4">
        <div class="lp-stat-kartu rounded-xl bg-lp-bg p-4" data-metrik>
            <p class="lp-stat-label">Nego berhasil</p>
            <p class="lp-stat-angka tnum font-display" data-count-up="{{ $statistikAgen['nego_berhasil'] }}" data-teks-akhir="{{ number_format($statistikAgen['nego_berhasil'], 0, ',', '.') }}">{{ number_format($statistikAgen['nego_berhasil'], 0, ',', '.') }}</p>
            <span class="lp-bar-isi" style="--isi:{{ min(100, max(0, $statistikAgen['nego_berhasil_persen'] ?? 0)) }}%" role="progressbar" aria-label="Nego berhasil dari pesanan agen" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $statistikAgen['nego_berhasil_persen'] ?? 0 }}"><span></span></span>
            <p class="lp-stat-sub">{{ number_format($statistikAgen['nego_berhasil_persen'] ?? 0, 1, ',', '.') }}% dari {{ number_format($statistikAgen['total_pesanan_agen'] ?? 0, 0, ',', '.') }} pesanan agen</p>
        </div>
        <div class="lp-stat-kartu rounded-xl bg-lp-bg p-4" data-metrik>
            <p class="lp-stat-label">Rata-rata diskon</p>
            <p class="lp-stat-angka tnum font-display" data-count-up="{{ $statistikAgen['rata_rata_diskon_persen'] }}" data-format="persen" data-desimal="1" data-teks-akhir="{{ number_format($statistikAgen['rata_rata_diskon_persen'], 1, ',', '.') }}%">{{ number_format($statistikAgen['rata_rata_diskon_persen'], 1, ',', '.') }}%</p>
            <span class="lp-bar-isi" style="--isi:{{ min(100, max(0, $statistikAgen['rata_rata_diskon_persen'])) }}%" role="progressbar" aria-label="Rata-rata diskon dari harga katalog" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $statistikAgen['rata_rata_diskon_persen'] }}"><span></span></span>
            <p class="lp-stat-sub">dari harga katalog</p>
        </div>
        <div class="lp-stat-kartu rounded-xl bg-lp-bg p-4" data-metrik>
            <p class="lp-stat-label">Eskalasi</p>
            <p class="lp-stat-angka tnum font-display" data-count-up="{{ $statistikAgen['eskalasi'] }}" data-teks-akhir="{{ number_format($statistikAgen['eskalasi'], 0, ',', '.') }}">{{ number_format($statistikAgen['eskalasi'], 0, ',', '.') }}</p>
            <span class="lp-bar-isi" style="--isi:{{ min(100, max(0, $statistikAgen['eskalasi_menunggu_persen'] ?? 0)) }}%" role="progressbar" aria-label="Eskalasi yang masih menunggu" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $statistikAgen['eskalasi_menunggu_persen'] ?? 0 }}"><span></span></span>
            <p class="lp-stat-sub">{{ number_format($statistikAgen['eskalasi_menunggu'], 0, ',', '.') }} menunggu keputusan</p>
        </div>
        <div class="lp-stat-kartu rounded-xl bg-lp-green/15 p-4" data-metrik>
            <p class="lp-stat-label">Hemat pembeli</p>
            <p class="lp-stat-angka tnum font-display" data-count-up="{{ $statistikAgen['hemat_pembeli'] }}" data-format="rp" data-teks-akhir="Rp{{ number_format($statistikAgen['hemat_pembeli'], 0, ',', '.') }}">Rp{{ number_format($statistikAgen['hemat_pembeli'], 0, ',', '.') }}</p>
            <span class="lp-bar-isi" style="--isi:{{ min(100, max(0, $statistikAgen['hemat_pembeli_persen'] ?? 0)) }}%" role="progressbar" aria-label="Hemat pembeli dari total harga katalog nego" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $statistikAgen['hemat_pembeli_persen'] ?? 0 }}"><span></span></span>
            <p class="lp-stat-sub">{{ number_format($statistikAgen['hemat_pembeli_persen'] ?? 0, 1, ',', '.') }}% dari harga katalog</p>
        </div>
    </div>
</div>
{{-- Mode Rencana hanya pemilik dan Admin, staf lain tidak mengubah harga lewat Nara --}}
@if (auth()->user()?->adminToko())
<div class="rise mt-4 rounded-xl bg-white p-6 shadow-sm" style="--d:120ms">
    <p class="font-display font-semibold text-lp-deep">Perintah ke Nara</p>
    <p class="teks-baca mt-1 text-sm text-slate-500">Perintah satu kalimat lewat Nara, Nara memecahnya jadi langkah yang tampil dan tercatat di jurnal. Contoh: "Naikkan harga Sepatu Court Putih 5000, cek stok kritis, lalu buatkan promo bundel".</p>
    <form data-form-nara class="mt-3 flex gap-2">
        @csrf
        <input name="perintah" required placeholder="Tulis perintah untuk Nara..." value="{{ session('perintah_terakhir') }}" class="min-w-0 flex-1 rounded-full border border-slate-300 px-4 py-2.5 text-sm">
        <button class="btn-press shrink-0 rounded-full bg-lp-primary px-5 py-2.5 font-semibold text-white hover:bg-lp-deep">Jalankan</button>
    </form>
    @if (session('rencana'))
        <div class="mt-4 space-y-2">
            @foreach (session('rencana') as $l)
                <div class="flex gap-3 rounded-lg bg-lp-bg px-3 py-2 text-sm">
                    <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-semibold {{ $l['status'] === 'selesai' ? 'bg-lp-green/40 text-lp-deep' : ($l['status'] === 'gagal' ? 'bg-lp-deep text-white' : 'bg-lp-sky/40 text-lp-deep') }}">{{ $loop->iteration }}</span>
                    <p><span class="font-semibold">{{ $l['judul'] }}.</span> {{ $l['detail'] }}</p>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endif
<div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
    <div class="rise rounded-xl bg-white p-6 shadow-sm" style="--d:180ms">
        <div class="flex items-center justify-between">
            <p class="font-display font-semibold text-lp-deep">Menunggu keputusanmu</p>
            <a href="/persetujuan" class="text-sm font-medium text-lp-primary hover:underline">Lihat antrean</a>
        </div>
        <div class="mt-3">
            @forelse ($menunggu as $a)
                <div class="flex items-center justify-between gap-3 border-b border-slate-200 py-2.5 last:border-0">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium">{{ $a->proposal }}</p>
                        <p class="truncate text-xs text-slate-500">{{ ['below_floor' => 'Di bawah batas harga terendah', 'over_limit' => 'Pesanan besar', 'refund' => 'Refund', 'complaint' => 'Komplain', 'restock' => 'Pesanan ulang stok', 'margin' => 'Audit margin', 'catalog' => 'Rapikan katalog', 'deal_approval' => 'Persetujuan deal', 'agent_reply' => 'Balasan Nara'][$a->type] ?? $a->type }} · {{ $a->conversation->buyer_name ?? '' }}</p>
                    </div>
                    <span class="tnum shrink-0 text-xs text-slate-400">{{ $a->created_at->translatedFormat('d M H:i') }}</span>
                </div>
            @empty
                <p class="py-2 text-sm text-slate-500">Tidak ada yang menunggu. Semua chat sedang ditangani Nara.</p>
            @endforelse
        </div>
    </div>
    <div class="rise rounded-xl bg-white p-6 shadow-sm" style="--d:240ms">
        <div class="flex items-center justify-between">
            <p class="font-display font-semibold text-lp-deep">Stok kritis</p>
            <a href="/katalog" class="text-sm font-medium text-lp-primary hover:underline">Kelola katalog</a>
        </div>
        <div class="mt-3">
            @forelse ($stokKritis as $p)
                <div class="flex items-center justify-between gap-3 border-b border-slate-200 py-2.5 last:border-0">
                    <p class="truncate text-sm font-medium">{{ $p->name }}</p>
                    <span class="tnum shrink-0 text-sm text-slate-500">sisa <span class="font-display font-semibold text-lp-deep">{{ $p->stock }}</span></span>
                </div>
            @empty
                <p class="py-2 text-sm text-slate-500">Tidak ada stok kritis. Aman.</p>
            @endforelse
        </div>
    </div>
</div>
{{-- Pesanan terbaru, pola daftar transaksi marketplace dengan chip filter dan kartu status --}}
<div class="rise mt-4 rounded-xl bg-white p-6 shadow-sm" style="--d:300ms">
    <div class="flex items-center justify-between">
        <p class="font-display font-semibold text-lp-deep">Pesanan terbaru</p>
        <a href="/pesanan" class="text-sm font-medium text-lp-primary hover:underline">Semua pesanan</a>
    </div>
    <div class="mt-3 flex flex-nowrap gap-1.5 overflow-x-auto pb-1">
        @foreach ($chips as $kunci => $label)
            <a href="/konsol?filter={{ $kunci }}" class="shrink-0 rounded-full border px-3 py-1 text-xs font-medium whitespace-nowrap {{ $filter === $kunci ? 'border-lp-deep bg-lp-deep text-white' : 'border-slate-300 text-slate-600 hover:border-lp-deep hover:text-lp-deep' }}">{{ $label }}</a>
        @endforeach
    </div>
    <div class="mt-4 space-y-3">
        @forelse ($pesananTerbaru as $o)
            @include('partials.kartu-pesanan-penjual', ['o' => $o, 'aksi' => false])
        @empty
            <p class="py-2 text-sm text-slate-500">Belum ada pesanan pada filter ini.</p>
        @endforelse
    </div>
</div>
<div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
    <div class="rise rounded-xl bg-white p-6 shadow-sm" style="--d:360ms">
        <div class="flex items-center justify-between">
            <p class="font-display font-semibold text-lp-deep">Aktivitas Nara terakhir</p>
            <a href="/kotak-masuk" class="text-sm font-medium text-lp-primary hover:underline">Kotak masuk</a>
        </div>
        <div class="mt-3">
            @forelse ($jejak as $log)
                <div class="border-b border-slate-200 py-2.5 last:border-0">@include('partials.jejak-agen', ['log' => $log])</div>
            @empty
                <p class="py-2 text-sm text-slate-500">Belum ada aktivitas Nara.</p>
            @endforelse
        </div>
    </div>
    {{-- Menu lainnya, pola grid menu akun marketplace --}}
    <div class="rise rounded-xl bg-white p-6 shadow-sm" style="--d:420ms">
        <p class="font-display font-semibold text-lp-deep">Menu lainnya</p>
        <div class="mt-4 grid grid-cols-4 gap-4 sm:grid-cols-5">
            @foreach ($menuLain as [$url, $label, $path])
                <a href="{{ $url }}" class="group text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-lp-sky/20 text-lp-deep transition group-hover:bg-lp-sky/40">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/></svg>
                    </span>
                    <span class="mt-1.5 block text-xs font-medium text-slate-600 group-hover:text-lp-deep">{{ $label }}</span>
                </a>
            @endforeach
        </div>
    </div>
</div>
@endsection
@section('panel-kanan')
<div class="rounded-2xl bg-white p-5 shadow-sm">
    <div class="flex items-center justify-between"><p class="font-display font-semibold text-lp-deep">Antrean Persetujuan</p><span class="tnum rounded-full bg-lp-sky/25 px-2.5 py-0.5 text-xs font-bold text-lp-deep">{{ $menungguCount }}</span></div>
    <div class="mt-3 space-y-3">
        @forelse ($menunggu->take(3) as $a)
            <a href="/persetujuan" class="block rounded-xl bg-lp-bg p-3 hover:bg-lp-sky/15">
                <p class="line-clamp-2 text-sm font-medium">{{ $a->proposal }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $a->conversation->buyer_name ?? 'Pembeli' }} · {{ $a->created_at->translatedFormat('d M H:i') }}</p>
            </a>
        @empty
            <p class="text-sm text-slate-500">Tidak ada keputusan menunggu.</p>
        @endforelse
    </div>
    <a href="/persetujuan" class="mt-4 inline-block text-sm font-semibold text-lp-primary hover:underline">Buka antrean</a>
</div>
<div class="panel-pesanan-terbaru rounded-2xl bg-white shadow-sm">
    <div class="panel-pesanan-kepala"><p class="font-display font-semibold text-lp-deep">Pesanan Terbaru</p><a href="/pesanan" class="text-sm font-semibold text-lp-primary hover:underline">Semua</a></div>
    <div class="panel-pesanan-scroll" tabindex="0" aria-label="Daftar pesanan terbaru, gulir untuk melihat lebih banyak">
        @forelse (($pesananPanel ?? $pesananTerbaru) as $o)
            <a href="/pesanan?cari={{ $o->id }}" class="panel-pesanan-item">
                <span class="min-w-0"><span class="block truncate text-sm font-medium">#{{ $o->id }} {{ $o->product->name ?? 'Produk' }}</span><span class="block truncate text-xs text-slate-500">{{ $o->buyer_name }} · {{ $labelStatus[$o->status] ?? $o->status }}</span></span>
                <span class="tnum shrink-0 text-sm font-bold text-lp-deep">Rp{{ number_format($o->final_price, 0, ',', '.') }}</span>
            </a>
        @empty
            <p class="text-sm text-slate-500">Belum ada pesanan.</p>
        @endforelse
    </div>
</div>
@endsection
