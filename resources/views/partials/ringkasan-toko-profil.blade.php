{{-- Ringkasan toko profil penjual. Semua angka dari server toko sendiri. --}}
@php
    $omzetPenuh = \App\Support\Uang::penuh($statistikToko['omzet']);
    $omzetRingkas = \App\Support\Uang::ringkas($statistikToko['omzet']);
@endphp
<section aria-labelledby="judul-ringkasan-toko" class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm shadow-slate-100">
    <div class="flex flex-wrap items-center gap-3 bg-lp-sky/15 px-5 py-4">
        @include('partials.avatar-toko', ['toko' => $tokoNara, 'class' => 'flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-lp-deep font-display text-lg font-bold text-white'])
        <div class="min-w-0 flex-1 basis-44">
            <p class="text-[11px] font-bold tracking-[0.14em] text-lp-deep">RINGKASAN TOKO</p>
            <h2 id="judul-ringkasan-toko" class="font-display break-words text-base font-semibold leading-snug text-lp-ink">{{ $tokoNara->name }}</h2>
            <p class="mt-0.5 break-words text-[13px] text-slate-500">{{ collect([$tokoNara->city, $tokoNara->category])->filter()->implode(' · ') ?: 'Kota dan kategori toko belum diisi' }}</p>
        </div>
        <span class="shrink-0 rounded-full {{ $tokoNara->is_active ? 'bg-lp-green/25 text-lp-deep' : 'bg-lp-sky/25 text-lp-deep' }} px-3 py-1 text-xs font-semibold">{{ $tokoNara->is_active ? 'Toko aktif' : 'Toko nonaktif' }}</span>
    </div>
    <div class="grid grid-cols-2 gap-3 p-4 sm:grid-cols-4">
        <a href="/pesanan" class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-lp-sky">
            <p class="tnum font-display break-words text-2xl font-bold leading-tight text-lp-ink">{{ number_format($statistikToko['jumlahPesanan'], 0, ',', '.') }}</p>
            <p class="mt-0.5 break-words text-xs font-medium leading-snug text-slate-500">Pesanan toko ({{ number_format($statistikToko['jumlahSelesai'], 0, ',', '.') }} selesai)</p>
            @if ($statistikToko['perluProses'] > 0)
                <p class="mt-1 text-[11px] font-semibold text-lp-deep">{{ number_format($statistikToko['perluProses'], 0, ',', '.') }} perlu diproses</p>
            @endif
        </a>
        <a href="/rekap-optimasi?tab=penjualan" class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-lp-sky" title="Omzet toko: {{ $omzetPenuh }}">
            <p class="tnum font-display whitespace-nowrap {{ \App\Support\Uang::kelasUkuran($omzetRingkas) }} font-bold leading-tight text-lp-deep" aria-label="{{ $omzetPenuh }}">{{ $omzetRingkas }}</p>
            <p class="mt-0.5 break-words text-xs font-medium leading-snug text-slate-500">Omzet toko</p>
            @if ($omzetRingkas !== $omzetPenuh)
                <p class="tnum mt-0.5 whitespace-nowrap text-[11px] leading-snug text-slate-400">{{ $omzetPenuh }}</p>
            @endif
        </a>
        <a href="/ulasan" class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-lp-sky">
            <p class="tnum font-display break-words text-2xl font-bold leading-tight text-lp-ink">{{ number_format($statistikToko['jumlahUlasan'], 0, ',', '.') }}</p>
            <p class="mt-0.5 break-words text-xs font-medium leading-snug text-slate-500">Ulasan pembeli{{ $statistikToko['ratingRata'] !== null ? ' · rating ' . number_format($statistikToko['ratingRata'], 1, ',', '.') : '' }}</p>
        </a>
        <a href="/katalog" class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-lp-sky">
            <p class="tnum font-display break-words text-2xl font-bold leading-tight text-lp-ink">{{ number_format($statistikToko['jumlahProduk'], 0, ',', '.') }}</p>
            <p class="mt-0.5 break-words text-xs font-medium leading-snug text-slate-500">Produk aktif{{ $statistikToko['produkHabis'] > 0 ? ' · ' . number_format($statistikToko['produkHabis'], 0, ',', '.') . ' stok habis' : '' }}</p>
        </a>
    </div>
</section>
