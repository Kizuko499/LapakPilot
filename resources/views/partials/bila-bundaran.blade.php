{{-- Bila, Teman Belanja. Bubble bundaran melayang sisi pembeli di atas tab bar
     kanan bawah, ketuk membuka Asisten Belanja. Hanya tampil sesudah login.
     Disembunyikan untuk tamu, serta di halaman Asisten, checkout, keranjang,
     dan chat agar tidak menutupi tombol bayar. --}}
@php
    $jalurBila = trim(request()->path(), '/');
    $sembunyiBila = ! auth()->check()
        || $jalurBila === 'toko/asisten'
        || str_starts_with($jalurBila, 'toko/asisten/')
        || $jalurBila === 'toko/checkout'
        || $jalurBila === 'toko/keranjang'
        || str_starts_with($jalurBila, 'toko/chat')
        || (bool) preg_match('#^toko/pesanan/\d+(/checkout)?$#', $jalurBila);
@endphp
@unless ($sembunyiBila)
@once
<style>
.lp-bila-bubble{position:fixed;right:16px;bottom:calc(92px + env(safe-area-inset-bottom));z-index:40;display:block;border-radius:50%;line-height:0;box-shadow:0 14px 32px rgb(29 78 216/.38),0 0 0 3px rgb(255 255 255/.9);transition:transform .15s}
.lp-bila-bubble:active{transform:scale(.94)}
.lp-bila-bubble .bila-avatar{box-shadow:none}
.lp-bila-bubble-dot{position:absolute;right:2px;bottom:2px;width:14px;height:14px;border-radius:50%;background:#4ade80;border:2.5px solid #fff;box-shadow:0 2px 6px rgb(2 6 23/.3)}
@media(min-width:768px){.lp-bila-bubble{right:24px;bottom:24px}}
html.gelap .lp-bila-bubble{box-shadow:0 14px 32px rgb(2 6 23/.6),0 0 0 3px rgb(125 211 252/.55)}
</style>
@endonce
<a href="/toko/asisten" class="lp-bila-bubble" aria-label="Chat Bila, Teman Belanja, buka Asisten Belanja" title="Bila, Teman Belanja">
    @include('partials.bila-avatar', ['ukuran' => 56])
    <span class="lp-bila-bubble-dot" aria-hidden="true"></span>
</a>
@endunless
