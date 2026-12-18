{{-- Kartu ringkas statistik akun, semua angka dari server. --}}
<div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
    <a href="/toko/pesanan" class="rounded-2xl border border-slate-200 bg-white p-4">
        <p class="tnum font-display text-2xl font-bold text-lp-ink">{{ $statistik['jumlahPesanan'] }}</p>
        <p class="mt-0.5 text-xs font-medium text-slate-500">Pesanan ({{ $statistik['jumlahSelesai'] }} selesai)</p>
    </a>
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <p class="tnum font-display text-2xl font-bold text-lp-deep">Rp{{ number_format($statistik['hematNego'], 0, ',', '.') }}</p>
        <p class="mt-0.5 text-xs font-medium text-slate-500">Hemat nego pesanan selesai</p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <p class="tnum font-display text-2xl font-bold text-lp-ink">{{ $statistik['jumlahUlasan'] }}</p>
        <p class="mt-0.5 text-xs font-medium text-slate-500">Ulasan yang kamu tulis</p>
    </div>
    <a href="/toko/wishlist" class="rounded-2xl border border-slate-200 bg-white p-4">
        <p class="tnum font-display text-2xl font-bold text-lp-ink">{{ $statistik['jumlahWishlist'] }}</p>
        <p class="mt-0.5 text-xs font-medium text-slate-500">Produk di wishlist</p>
    </a>
</div>
