{{-- Kartu ringkas statistik akun, semua angka dari server. Uang besar diringkas supaya tidak keluar kotak. --}}
@php
    $hematPenuh = \App\Support\Uang::penuh($statistik['hematNego']);
    $hematRingkas = \App\Support\Uang::ringkas($statistik['hematNego']);
@endphp
<div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
    <a href="/toko/pesanan" class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4">
        <p class="tnum font-display break-words text-2xl font-bold leading-tight text-lp-ink">{{ $statistik['jumlahPesanan'] }}</p>
        <p class="mt-0.5 break-words text-xs font-medium leading-snug text-slate-500">Pesanan ({{ $statistik['jumlahSelesai'] }} selesai)</p>
    </a>
    <div class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4" title="Hemat nego pesanan selesai: {{ $hematPenuh }}">
        <p class="tnum font-display whitespace-nowrap {{ \App\Support\Uang::kelasUkuran($hematRingkas) }} font-bold leading-tight text-lp-deep" aria-label="{{ $hematPenuh }}">{{ $hematRingkas }}</p>
        <p class="mt-0.5 break-words text-xs font-medium leading-snug text-slate-500">Hemat nego pesanan selesai</p>
        @if ($hematRingkas !== $hematPenuh)
            <p class="tnum mt-0.5 whitespace-nowrap {{ strlen($hematPenuh) > 16 ? 'text-[10px]' : 'text-[11px]' }} leading-snug text-slate-400">{{ $hematPenuh }}</p>
        @endif
    </div>
    <div class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4">
        <p class="tnum font-display break-words text-2xl font-bold leading-tight text-lp-ink">{{ $statistik['jumlahUlasan'] }}</p>
        <p class="mt-0.5 break-words text-xs font-medium leading-snug text-slate-500">Ulasan yang kamu tulis</p>
    </div>
    <a href="/toko/wishlist" class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4">
        <p class="tnum font-display break-words text-2xl font-bold leading-tight text-lp-ink">{{ $statistik['jumlahWishlist'] }}</p>
        <p class="mt-0.5 break-words text-xs font-medium leading-snug text-slate-500">Produk di wishlist</p>
    </a>
</div>
