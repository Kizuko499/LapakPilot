{{-- Bila, Teman Belanja. Bundaran animasi tombol dan avatar, fallback statis untuk reduced motion. --}}
@once
<style>
.bila-avatar{position:relative;display:inline-block;flex:none;border-radius:50%;overflow:hidden;background:#e0f2fe;box-shadow:0 8px 20px rgba(30,64,175,.16)}
.bila-avatar img{width:100%;height:100%;object-fit:cover;display:block}
.bila-avatar .bila-statis{display:none}
@media(prefers-reduced-motion:reduce){.bila-avatar .bila-animasi{display:none}.bila-avatar .bila-statis{display:block}}
.bila-full{position:relative;display:inline-block;flex:none}
.bila-full img{width:100%;height:auto;display:block;object-fit:contain}
.bila-full .bila-statis{display:none}
@media(prefers-reduced-motion:reduce){.bila-full .bila-animasi{display:none}.bila-full .bila-statis{display:block}}
</style>
@endonce
@if (($jenis ?? 'bundaran') === 'full')
<span class="bila-full" style="width:{{ $lebar ?? 150 }}px" aria-hidden="true">
    <img class="bila-animasi" src="/images/bila/bila-full.gif" alt="" loading="lazy">
    <img class="bila-statis" src="/images/bila/bila-full.webp" alt="" loading="lazy">
</span>
@else
<span class="bila-avatar" style="width:{{ $ukuran ?? 52 }}px;height:{{ $ukuran ?? 52 }}px" aria-hidden="true">
    <img class="bila-animasi" src="/images/bila/bila-bundaran.gif" alt="" loading="lazy">
    <img class="bila-statis" src="/images/bila/bila-bundaran.jpg" alt="" loading="lazy">
</span>
@endif
