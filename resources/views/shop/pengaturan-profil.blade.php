@extends('layouts.shop')
@section('content')
<div class="mx-auto max-w-2xl">
@include('partials.tombol-kembali', ['href' => ($user?->penjual() ? '/konsol' : ($user?->akunPenjual() ? '/buka-toko' : '/toko/pengaturan')), 'label' => ($user?->penjual() ? 'Konsol' : ($user?->akunPenjual() ? 'Buka toko' : 'Pengaturan'))])
<p class="font-display mt-3 text-xl font-semibold text-lp-ink">Profil</p>
@auth
<div class="mt-4">
    {{-- Kepala profil ringkas --}}
    <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-100">
      <div class="flex items-center gap-4">
        <span class="relative shrink-0">
            @include('partials.avatar', ['user' => $user, 'class' => 'h-16 w-16 text-2xl'])
            <button type="button" id="tombol-edit-avatar" aria-expanded="false" aria-controls="panel-avatar" aria-label="Edit foto profil"
                class="btn-press absolute -bottom-1 -right-1 flex h-7 w-7 items-center justify-center rounded-full bg-lp-primary text-white ring-2 ring-white">
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16.9 4.6a2.1 2.1 0 013 3L8 19.5 3.5 21l1.5-4.5Z"/></svg>
            </button>
        </span>
        <div class="min-w-0">
            <p class="font-display truncate text-lg font-semibold text-lp-ink">{{ $user->name }}</p>
            <p class="mt-0.5 flex flex-wrap items-center gap-2 text-[13px] text-slate-500">
                <span class="rounded-full bg-lp-sky/20 px-2.5 py-0.5 text-xs font-semibold text-lp-deep">{{ $user->akunPenjual() ? 'Penjual' : 'Pembeli' }} di LapakPilot</span>
                <span class="truncate">{{ $user->email }}</span>
            </p>
            <button type="button" id="tombol-ganti-foto" class="btn-press mt-2.5 rounded-full bg-lp-sky/15 px-3.5 py-1.5 text-xs font-semibold text-lp-deep">Ganti foto profil</button>
        </div>
      </div>
      <div id="panel-avatar" class="{{ $errors->has('foto') ? '' : 'hidden' }} overflow-hidden transition-all duration-300">
        <div class="mt-5 border-t border-slate-100 pt-4">
            @if ($akunPenjual)
            <p class="text-sm font-semibold text-lp-ink">PP penjual khusus</p>
            <p class="mt-0.5 text-[13px] text-slate-500">Toko baru otomatis mendapat satu PP penjual secara random. Ketuk pilihan lain untuk menggantinya.</p>
            <div class="mt-3 grid grid-cols-4 gap-3 sm:grid-cols-8">
                @foreach (\App\Support\AvatarPreset::penjual() as $id => $preset)
                    <form method="POST" action="/toko/akun/avatar">@csrf
                        <input type="hidden" name="preset" value="{{ $id }}">
                        <button class="group w-full text-center" aria-label="Pakai {{ $preset['nama'] }}">
                            <span class="mx-auto block h-14 w-14 overflow-hidden rounded-full ring-2 {{ \App\Support\AvatarPreset::idResmi(str_starts_with($user->avatar ?? '', 'preset:') ? substr($user->avatar, 7) : null) === $id ? 'ring-lp-primary' : 'ring-transparent group-hover:ring-lp-sky' }}">
                                @include('partials.avatar', ['user' => (object) ['name' => $preset['nama'], 'avatar' => 'preset:' . $id], 'class' => 'h-14 w-14'])
                            </span>
                            <span class="mt-1 block text-[11px] font-medium text-slate-500">{{ str_replace('Penjual ', '', $preset['nama']) }}</span>
                        </button>
                    </form>
                @endforeach
            </div>
            @endif
            <p class="{{ $akunPenjual ? 'mt-5' : '' }} text-sm font-semibold text-lp-ink">Pilih karakter bawaan</p>
            <p class="mt-0.5 text-[13px] text-slate-500">Ketuk karakter untuk langsung memakai.</p>
            <div class="mt-3 grid grid-cols-4 gap-3 sm:grid-cols-8">
                @foreach (\App\Support\AvatarPreset::karakter() as $id => $preset)
                    <form method="POST" action="/toko/akun/avatar">@csrf
                        <input type="hidden" name="preset" value="{{ $id }}">
                        <button class="group w-full text-center" aria-label="Pakai avatar {{ $preset['nama'] }}">
                            <span class="mx-auto block h-14 w-14 overflow-hidden rounded-full ring-2 {{ \App\Support\AvatarPreset::idResmi(str_starts_with($user->avatar ?? '', 'preset:') ? substr($user->avatar, 7) : null) === $id ? 'ring-lp-primary' : 'ring-transparent group-hover:ring-lp-sky' }}">
                                @include('partials.avatar', ['user' => (object) ['name' => $preset['nama'], 'avatar' => 'preset:' . $id], 'class' => 'h-14 w-14'])
                            </span>
                            <span class="mt-1 block text-[11px] font-medium text-slate-500">{{ $preset['nama'] }}</span>
                        </button>
                    </form>
                @endforeach
            </div>
            <p class="mt-5 text-sm font-semibold text-lp-ink">Pilih avatar anonim</p>
            <p class="mt-0.5 text-[13px] text-slate-500">Tanpa foto pun profilmu memakai avatar anonim, bukan huruf awal.</p>
            <div class="mt-3 grid grid-cols-4 gap-3 sm:grid-cols-8">
                @foreach (\App\Support\AvatarPreset::anonim() as $id => $preset)
                    <form method="POST" action="/toko/akun/avatar">@csrf
                        <input type="hidden" name="preset" value="{{ $id }}">
                        <button class="group w-full text-center" aria-label="Pakai avatar {{ $preset['nama'] }}">
                            <span class="mx-auto block h-14 w-14 overflow-hidden rounded-full ring-2 {{ \App\Support\AvatarPreset::idResmi(str_starts_with($user->avatar ?? '', 'preset:') ? substr($user->avatar, 7) : null) === $id ? 'ring-lp-primary' : 'ring-transparent group-hover:ring-lp-sky' }}">
                                @include('partials.avatar', ['user' => (object) ['name' => $preset['nama'], 'avatar' => 'preset:' . $id], 'class' => 'h-14 w-14'])
                            </span>
                            <span class="mt-1 block text-[11px] font-medium text-slate-500">{{ str_replace('Anonim ', '', $preset['nama']) }}</span>
                        </button>
                    </form>
                @endforeach
            </div>
            <div class="mt-5 rounded-3xl border border-lp-sky/40 bg-lp-sky/10 p-4">
                <p class="flex items-center gap-2 text-sm font-semibold text-lp-ink">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-white text-lp-deep shadow-sm">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16.9 4.6a2.1 2.1 0 013 3L8 19.5 3.5 21l1.5-4.5Z"/></svg>
                    </span>
                    Custom avatar sendiri
                </p>
                <p class="mt-1.5 text-[13px] leading-relaxed text-slate-500">Pakai fotomu sendiri dari album, atau ambil foto sekarang lewat kamera.</p>
                <div class="mt-3 grid grid-cols-2 gap-2.5">
                    <form method="POST" action="/toko/akun/avatar" enctype="multipart/form-data">@csrf
                        <label class="btn-press flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-3 py-3 text-center text-[13px] font-semibold text-lp-deep shadow-sm transition hover:border-lp-sky">
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="8.5" cy="10" r="1.5"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 16l-5-5-9 9"/></svg>
                            Dari album foto
                            <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="sr-only" data-foto-avatar>
                        </label>
                    </form>
                    <form method="POST" action="/toko/akun/avatar" enctype="multipart/form-data" id="form-foto-kamera">@csrf
                        <button type="button" id="tombol-ambil-foto" class="btn-press flex min-h-11 w-full cursor-pointer items-center justify-center gap-2 rounded-2xl bg-lp-primary px-3 py-3 text-center text-[13px] font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 8h3l2-3h6l2 3h3a1 1 0 011 1v10a1 1 0 01-1 1H4a1 1 0 01-1-1V9a1 1 0 011-1z"/><circle cx="12" cy="14" r="3.5"/></svg>
                            Ambil foto sekarang
                        </button>
                        <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" capture="user" class="sr-only" data-foto-avatar aria-label="Ambil foto lewat kamera perangkat">
                    </form>
                </div>
                <p class="mt-2.5 text-xs leading-relaxed text-slate-400">JPG, PNG, atau WebP. Foto kamera dikecilkan otomatis sebelum diunggah, jadi foto HP yang besar tetap bisa dipakai.</p>
                @error('foto')<p class="mt-2 rounded-2xl bg-lp-sky/20 px-3 py-2 text-[13px] font-semibold text-lp-deep" role="alert">{{ $message }}</p>@enderror
                <div id="status-kamera" class="mt-3 hidden rounded-2xl border border-lp-sky/50 bg-white p-3" aria-live="polite">
                    <p id="pesan-kamera" class="text-[13px] font-medium leading-relaxed text-slate-600"></p>
                    <button type="button" id="tombol-berkas-kamera" class="btn-press mt-2 hidden rounded-full bg-lp-sky/20 px-3.5 py-1.5 text-xs font-semibold text-lp-deep">Pilih berkas dari kamera atau album</button>
                </div>
                <style>
.kamera-studio-scrim{position:fixed;inset:0;z-index:90;display:none;align-items:center;justify-content:center;padding:20px;background:rgba(15,28,72,.42);backdrop-filter:blur(6px)}
.kamera-studio-scrim.flex{display:flex}
body.gelap .kamera-studio-scrim{background:rgba(2,6,20,.66)}
.kamera-studio{position:relative;width:min(452px,100%);height:min(800px,calc(100dvh - 40px));border-radius:44px;overflow:hidden;background:#050a1e;color:#fff;box-shadow:0 40px 90px rgba(5,15,60,.55),0 0 0 10px #f4f8ff,0 0 0 11px rgba(23,37,84,.18)}
body.gelap .kamera-studio{box-shadow:0 40px 90px rgba(0,0,0,.7),0 0 0 10px #0d1734,0 0 0 11px rgba(125,211,252,.35)}
.kamera-studio video{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.kamera-studio .vignette{position:absolute;inset:0;background:linear-gradient(180deg,rgba(4,10,34,.42),transparent 26%,transparent 58%,rgba(4,10,34,.62));pointer-events:none}
.kamera-studio .ring-wajah{position:absolute;left:50%;top:42%;transform:translate(-50%,-50%);width:min(62%,300px);aspect-ratio:1;border-radius:50%;pointer-events:none}
.kamera-studio .ring-wajah::before{content:"";position:absolute;inset:0;border-radius:50%;border:2px solid rgba(255,255,255,.92);box-shadow:0 0 0 1px rgba(23,37,84,.25),inset 0 0 40px rgba(125,211,252,.18)}
.kamera-studio .ring-wajah::after{content:"";position:absolute;inset:-14px;border-radius:50%;border:2px dashed rgba(125,211,252,.75);animation:kamera-putar 26s linear infinite}
@keyframes kamera-putar{to{transform:rotate(360deg)}}
@media (prefers-reduced-motion:reduce){.kamera-studio .ring-wajah::after{animation:none}}
.kamera-studio .tick{position:absolute;width:26px;height:26px;border:3px solid #4ade80}
.kamera-studio .tick.t1{left:-8px;top:-8px;border-right:0;border-bottom:0;border-radius:16px 0 0 0}
.kamera-studio .tick.t2{right:-8px;top:-8px;border-left:0;border-bottom:0;border-radius:0 16px 0 0}
.kamera-studio .tick.t3{left:-8px;bottom:-8px;border-right:0;border-top:0;border-radius:0 0 0 16px}
.kamera-studio .tick.t4{right:-8px;bottom:-8px;border-left:0;border-top:0;border-radius:0 0 16px 0}
.kamera-studio .atas{position:absolute;top:0;left:0;right:0;z-index:5;display:flex;align-items:center;gap:12px;padding:20px 20px 0}
.kamera-studio .btn-kaca{width:44px;height:44px;flex:none;border-radius:50%;display:grid;place-items:center;background:rgba(10,20,55,.42);border:1px solid rgba(255,255,255,.28);backdrop-filter:blur(10px);color:#fff}
.kamera-studio .btn-kaca[aria-pressed="true"]{background:rgba(74,222,128,.35);border-color:#4ade80}
.kamera-studio .btn-kaca:disabled{opacity:.45}
.kamera-studio .judul{flex:1;text-align:center}
.kamera-studio .judul h2{font-size:16px;font-weight:800;letter-spacing:.02em;text-shadow:0 2px 14px rgba(0,0,0,.45)}
.kamera-studio .judul p{font-size:11.5px;color:#cfe8ff;margin-top:2px;display:flex;align-items:center;justify-content:center;gap:6px}
.kamera-studio .judul p i{width:7px;height:7px;border-radius:50%;background:#4ade80;box-shadow:0 0 0 4px rgba(74,222,128,.28)}
.kamera-studio .hint{position:absolute;left:50%;top:104px;transform:translateX(-50%);z-index:5;white-space:nowrap;max-width:92%;overflow:hidden;text-overflow:ellipsis;font-size:12.5px;font-weight:700;color:#eaf6ff;background:rgba(10,20,55,.46);border:1px solid rgba(255,255,255,.24);padding:8px 16px;border-radius:999px;backdrop-filter:blur(10px)}
.kamera-studio .bawah{position:absolute;left:0;right:0;bottom:0;z-index:5;padding:0 26px 26px}
.kamera-studio .mode{display:flex;justify-content:center;gap:26px;font-size:12px;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:rgba(255,255,255,.62);margin-bottom:20px}
.kamera-studio .mode button{color:inherit;text-transform:uppercase;letter-spacing:.14em;font-weight:800;font-size:12px}
.kamera-studio .mode b{color:#fff;position:relative}
.kamera-studio .mode b::after{content:"";position:absolute;left:50%;bottom:-8px;transform:translateX(-50%);width:5px;height:5px;border-radius:50%;background:#4ade80}
.kamera-studio .kontrol{display:flex;align-items:center;justify-content:space-between}
.kamera-studio .thumb-album{width:54px;height:54px;border-radius:16px;overflow:hidden;border:2px solid rgba(255,255,255,.85);box-shadow:0 10px 24px rgba(0,0,0,.4);padding:0;background:#13265c;display:grid;place-items:center;color:#fff}
.kamera-studio .thumb-album img{width:100%;height:100%;object-fit:cover;display:block}
.kamera-studio .label-bawah{font-size:11px;font-weight:700;color:#dbeafe;text-align:center;margin-top:8px}
.kamera-studio .shutter{width:88px;height:88px;border-radius:50%;border:5px solid #fff;display:grid;place-items:center;background:transparent;box-shadow:0 16px 38px rgba(0,0,0,.45)}
.kamera-studio .shutter i{width:66px;height:66px;border-radius:50%;background:linear-gradient(145deg,#ffffff,#cfe6ff);display:block;box-shadow:inset 0 -6px 14px rgba(29,78,216,.25)}
.kamera-studio .shutter:active i{transform:scale(.92)}
.kamera-studio .btn-flip{width:54px;height:54px;border-radius:50%;display:grid;place-items:center;background:rgba(10,20,55,.46);border:1px solid rgba(255,255,255,.3);backdrop-filter:blur(10px);color:#fff}
.kamera-studio .fallback{margin-top:18px;text-align:center;font-size:11.5px;color:#bcd8ff}
.kamera-studio .fallback button{color:#fff;font-weight:800;text-decoration:underline;text-underline-offset:3px}
@media(max-width:640px){.kamera-studio-scrim{padding:0}.kamera-studio{width:100%;height:100dvh;border-radius:0;box-shadow:none}body.gelap .kamera-studio{box-shadow:none}}
</style>
<div id="modal-kamera" class="kamera-studio-scrim" role="dialog" aria-modal="true" aria-label="Kamera foto profil">
                    <div class="kamera-studio">
                        <video id="video-kamera" autoplay playsinline muted></video>
                        <div class="vignette"></div>
                        <div class="ring-wajah" aria-hidden="true"><span class="tick t1"></span><span class="tick t2"></span><span class="tick t3"></span><span class="tick t4"></span></div>
                        <div class="atas">
                            <button type="button" id="tombol-batal-kamera" class="btn-kaca" aria-label="Tutup kamera"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg></button>
                            <div class="judul"><h2>Ambil foto avatar</h2><p><i></i><span id="status-aktif-kamera">Kamera aktif</span></p></div>
                            <button type="button" id="tombol-lampu-kamera" class="btn-kaca" aria-label="Lampu kilat" aria-pressed="false" disabled><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M13 2 3 14h7l-1 8 10-12h-7l1-8z"/></svg></button>
                        </div>
                        <p id="pesan-modal-kamera" class="hint" aria-live="polite">Posisikan wajah di dalam lingkaran</p>
                        <div class="bawah">
                            <div class="mode"><button type="button" id="mode-album-kamera">Album</button><b>Foto</b><button type="button" id="mode-avatar-kamera">Avatar</button></div>
                            <div class="kontrol">
                                <div><button type="button" id="tombol-album-kamera" class="thumb-album" aria-label="Album"><img src="/images/avatar/perempuan-cokelat.jpg" alt=""></button><div class="label-bawah">Album</div></div>
                                <div><button type="button" id="tombol-jepret" class="shutter" aria-label="Jepret foto"><i></i></button><div class="label-bawah">Jepret foto</div></div>
                                <div><button type="button" id="tombol-ganti-kamera" class="btn-flip" aria-label="Ganti kamera"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><path d="M21 3v6h-6"/></svg></button><div class="label-bawah">Ganti kamera</div></div>
                            </div>
                            <p class="fallback">Kamera bermasalah? <button type="button" id="tombol-fallback-kamera">Pilih berkas dari kamera atau album</button></p>
                        </div>
                        <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" id="input-album-kamera" data-foto-avatar aria-label="Pilih foto dari album">
                    </div>
                </div>
            </div>
        </div>
      </div>
    </div>
    <script>
    (function () {
        var tombol = document.getElementById('tombol-edit-avatar');
        var panel = document.getElementById('panel-avatar');
        var ganti = document.getElementById('tombol-ganti-foto');
        if (tombol && panel) tombol.addEventListener('click', function () {
            var buka = panel.classList.toggle('hidden') === false;
            tombol.setAttribute('aria-expanded', buka ? 'true' : 'false');
        });
        if (ganti && panel) ganti.addEventListener('click', function () { panel.classList.remove('hidden'); if (tombol) tombol.setAttribute('aria-expanded', 'true'); panel.scrollIntoView({behavior: 'smooth', block: 'nearest'}); });

        var statusKamera = document.getElementById('status-kamera');
        var pesanKamera = document.getElementById('pesan-kamera');
        var tombolBerkas = document.getElementById('tombol-berkas-kamera');
        var formKamera = document.getElementById('form-foto-kamera');
        var inputKamera = formKamera ? formKamera.querySelector('input[type=file]') : null;
        function kabari(teks, tampilBerkas) {
            if (!statusKamera || !pesanKamera) return;
            statusKamera.classList.remove('hidden');
            pesanKamera.textContent = teks;
            if (tombolBerkas) tombolBerkas.classList.toggle('hidden', !tampilBerkas);
        }
        if (tombolBerkas && inputKamera) tombolBerkas.addEventListener('click', function () { inputKamera.click(); });

        // Kecilkan foto album/kamera perangkat sebelum unggah: foto HP sering
        // di atas batas server 2 MB dan dulu gagal diam-diam tanpa pesan.
        function kecilkan(file) {
            return new Promise(function (selesai, gagal) {
                var url = URL.createObjectURL(file);
                var img = new Image();
                img.onload = function () {
                    var sisi = Math.min(img.naturalWidth, img.naturalHeight);
                    var ukuran = Math.min(512, sisi);
                    var kanvas = document.createElement('canvas');
                    kanvas.width = ukuran; kanvas.height = ukuran;
                    kanvas.getContext('2d').drawImage(img, (img.naturalWidth - sisi) / 2, (img.naturalHeight - sisi) / 2, sisi, sisi, 0, 0, ukuran, ukuran);
                    URL.revokeObjectURL(url);
                    kanvas.toBlob(function (blob) { blob ? selesai(blob) : gagal(new Error('gagal')); }, 'image/jpeg', 0.85);
                };
                img.onerror = function () { URL.revokeObjectURL(url); gagal(new Error('format')); };
                img.src = url;
            });
        }
        function unggahBlob(blob) {
            var data = new FormData();
            data.append('_token', formKamera.querySelector('input[name=_token]').value);
            data.append('foto', blob, 'foto-profil.jpg');
            kabari('Mengunggah foto profil...', false);
            return fetch('/toko/akun/avatar', {method: 'POST', body: data, credentials: 'same-origin', headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}})
                .then(function (res) {
                    if (res.ok || res.redirected) { window.location.reload(); return; }
                    return res.json().catch(function () { return {}; }).then(function (isi) {
                        var pesan = isi && isi.errors && isi.errors.foto ? isi.errors.foto[0] : 'Foto gagal diunggah. Coba lagi atau pilih dari album.';
                        kabari(pesan, true);
                    });
                })
                .catch(function () { kabari('Koneksi gagal saat mengunggah foto. Coba lagi atau pilih dari album.', true); });
        }
        document.querySelectorAll('[data-foto-avatar]').forEach(function (input) {
            input.addEventListener('change', function () {
                if (!input.files || !input.files[0]) return;
                kecilkan(input.files[0]).then(unggahBlob).catch(function () {
                    kabari('Format foto ini tidak bisa dibaca browser, misalnya HEIC. Pilih JPG, PNG, atau WebP dari album.', true);
                });
            });
        });

        var modal = document.getElementById('modal-kamera');
        var video = document.getElementById('video-kamera');
        var pesanModal = document.getElementById('pesan-modal-kamera');
        var aliran = null;
        var arahKamera = 'user';
        var lampuNyala = false;
        function trekVideo() { return aliran ? aliran.getVideoTracks()[0] : null; }
        function segarkanLampu() {
            var tombolLampu = document.getElementById('tombol-lampu-kamera');
            var trek = trekVideo();
            var bisa = !!(trek && trek.getCapabilities && trek.getCapabilities().torch);
            if (tombolLampu) { tombolLampu.disabled = !bisa; tombolLampu.setAttribute('aria-pressed', lampuNyala && bisa ? 'true' : 'false'); }
            return bisa;
        }
        function mulaiKamera() {
            return navigator.mediaDevices.getUserMedia({video: {facingMode: {ideal: arahKamera}, width: {ideal: 720}, height: {ideal: 720}}, audio: false})
                .then(function (stream) {
                    aliran = stream;
                    video.srcObject = stream;
                    // Kamera depan dicerminkan seperti cermin, hasil jepret tetap apa adanya.
                    video.style.transform = arahKamera === 'user' ? 'scaleX(-1)' : '';
                    modal.classList.remove('hidden'); modal.classList.add('flex');
                    if (statusKamera) statusKamera.classList.add('hidden');
                    segarkanLampu();
                });
        }
        function tutupKamera() {
            if (aliran) aliran.getTracks().forEach(function (t) { t.stop(); });
            aliran = null;
            if (video) video.srcObject = null;
            if (modal) { modal.classList.add('hidden'); modal.classList.remove('flex'); }
        }
        var tombolAmbil = document.getElementById('tombol-ambil-foto');
        if (tombolAmbil) tombolAmbil.addEventListener('click', function () {
            if (!window.isSecureContext || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                kabari('Kamera langsung butuh koneksi aman dan browser yang mendukung. Pakai tombol di bawah, di HP biasanya membuka kamera, di PC membuka penjelajah berkas.', true);
                if (inputKamera) inputKamera.click();
                return;
            }
            kabari('Meminta izin kamera...', false);
            mulaiKamera()
                .catch(function (err) {
                    var ditolak = err && (err.name === 'NotAllowedError' || err.name === 'SecurityError');
                    kabari(ditolak
                        ? 'Izin kamera ditolak browser. Izinkan kamera untuk situs ini di pengaturan browser, atau pakai tombol di bawah untuk memilih berkas.'
                        : 'Kamera tidak ditemukan atau sedang dipakai aplikasi lain. Tutup aplikasi kamera lain, atau pakai tombol di bawah untuk memilih berkas.', true);
                });
        });
        var tombolBatal = document.getElementById('tombol-batal-kamera');
        if (tombolBatal) tombolBatal.addEventListener('click', tutupKamera);
        if (modal) modal.addEventListener('click', function (e) { if (e.target === modal) tutupKamera(); });
        var tombolJepret = document.getElementById('tombol-jepret');
        if (tombolJepret) tombolJepret.addEventListener('click', function () {
            if (!video || !video.videoWidth) { if (pesanModal) pesanModal.textContent = 'Kamera belum siap, tunggu sebentar lalu jepret lagi.'; return; }
            var sisi = Math.min(video.videoWidth, video.videoHeight);
            var kanvas = document.createElement('canvas');
            kanvas.width = 512; kanvas.height = 512;
            var ctx = kanvas.getContext('2d');
            if (arahKamera === 'user') { ctx.translate(512, 0); ctx.scale(-1, 1); }
            ctx.drawImage(video, (video.videoWidth - sisi) / 2, (video.videoHeight - sisi) / 2, sisi, sisi, 0, 0, 512, 512);
            kanvas.toBlob(function (blob) {
                tutupKamera();
                if (blob) unggahBlob(blob); else kabari('Foto gagal diambil. Coba lagi atau pilih dari album.', true);
            }, 'image/jpeg', 0.85);
        });

        var inputAlbum = document.getElementById('input-album-kamera');
        function bukaAlbum() { tutupKamera(); if (inputAlbum) inputAlbum.click(); }
        ['tombol-album-kamera', 'mode-album-kamera'].forEach(function (id) {
            var el = document.getElementById(id);
            if (el) el.addEventListener('click', bukaAlbum);
        });
        var modeAvatar = document.getElementById('mode-avatar-kamera');
        if (modeAvatar) modeAvatar.addEventListener('click', function () {
            tutupKamera();
            if (panel) { panel.classList.remove('hidden'); panel.scrollIntoView({behavior: 'smooth', block: 'start'}); }
        });
        var tombolFallback = document.getElementById('tombol-fallback-kamera');
        if (tombolFallback) tombolFallback.addEventListener('click', function () { tutupKamera(); if (inputKamera) inputKamera.click(); });
        var tombolGanti = document.getElementById('tombol-ganti-kamera');
        if (tombolGanti) tombolGanti.addEventListener('click', function () {
            var arahLama = arahKamera;
            arahKamera = arahKamera === 'user' ? 'environment' : 'user';
            if (pesanModal) pesanModal.textContent = arahKamera === 'user' ? 'Kamera depan' : 'Kamera belakang';
            if (aliran) aliran.getTracks().forEach(function (t) { t.stop(); });
            aliran = null; lampuNyala = false;
            mulaiKamera().catch(function () {
                arahKamera = arahLama;
                if (pesanModal) pesanModal.textContent = 'Kamera lain tidak tersedia, kembali ke kamera sebelumnya';
                mulaiKamera().catch(function () { tutupKamera(); kabari('Kamera tidak bisa dibuka lagi. Pakai tombol di bawah untuk memilih berkas.', true); });
            });
        });
        var tombolLampu = document.getElementById('tombol-lampu-kamera');
        if (tombolLampu) tombolLampu.addEventListener('click', function () {
            var trek = trekVideo();
            if (!trek || !trek.applyConstraints) return;
            lampuNyala = !lampuNyala;
            trek.applyConstraints({advanced: [{torch: lampuNyala}]}).then(segarkanLampu).catch(function () {
                lampuNyala = false; segarkanLampu();
                if (pesanModal) pesanModal.textContent = 'Lampu kilat tidak didukung kamera ini';
            });
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modal && modal.classList.contains('flex')) tutupKamera();
        });
    })();
    </script>

    @if ($akunPenjual)
        @if ($tokoNara && $statistikToko)
            <div class="mt-4">@include('partials.ringkasan-toko-profil')</div>
        @else
            <div class="mt-4 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-100">
                <p class="font-display text-base font-semibold text-lp-ink">Ringkasan toko</p>
                <p class="mt-1 text-[13px] leading-relaxed text-slate-500">Akunmu penjual, tetapi toko belum dibuka. Ringkasan pesanan, omzet, ulasan, dan produk tampil sesudah toko dibuat.</p>
                <a href="/buka-toko" class="btn-press mt-4 inline-flex rounded-2xl bg-lp-primary px-5 py-3 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">Buka toko</a>
            </div>
        @endif
    @else
        <div class="mt-4">@include('partials.lencana-level')</div>
        <div class="mt-4">@include('partials.statistik-akun')</div>
    @endif
    @if ($user->penjual())
        <section class="nara-profil-tautan" aria-labelledby="judul-tautan-nara">
            <div>
                <p>Izin Asisten AI</p>
                <h2 id="judul-tautan-nara" class="font-display">Asisten Nara</h2>
                <span>Status sekarang {{ \App\Support\BatasanNara::status($batasanNara) }}. Semua izin Nara, preset, saklar kemampuan, akses halaman, jam, nominal, dan perintah kustom ada di satu halaman Asisten Nara. Pagar, Audit Margin, dan Pemasok tetap di Pengaturan Nara terpadu.</span>
            </div>
            <a href="/toko/pengaturan/izin-ai">Buka Asisten Nara</a>
        </section>
    @elseif (! $akunPenjual)
        <section class="nara-profil-tautan" aria-labelledby="judul-tautan-bila">
            <div>
                <p>Izin Asisten AI</p>
                <h2 id="judul-tautan-bila" class="font-display">Asisten Bila</h2>
                <span>Preset, suara, notifikasi, jam aktif, nominal, cara meminta izin, dan 18 saklar kemampuan belanja sekarang satu halaman, satu simpan.</span>
            </div>
            <a href="/toko/pengaturan/izin-ai">Buka Izin Asisten AI</a>
        </section>
    @endif

    @if ($akunPenjual)
        @if ($tokoNara)
            {{-- Info toko penjual. Tidak ada alamat checkout pembeli di sini. --}}
            <form method="POST" action="/profil-toko" id="info-toko" class="mt-4 scroll-mt-24 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-100">
                @csrf
                <p class="font-display text-base font-semibold text-lp-ink">Info toko</p>
                <p class="mt-0.5 text-[13px] text-slate-500">Kontak, kota, dan alamat toko untuk pengelolaan tokomu.</p>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <label class="block">
                        <span class="text-[13px] font-medium text-slate-600">Nama toko</span>
                        <input name="name" required maxlength="120" value="{{ old('name', $tokoNara->name) }}" autocomplete="organization"
                            class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-slate-50/60 px-4 py-3 text-sm font-medium outline-none transition focus:border-lp-primary focus:bg-white focus:ring-4 focus:ring-lp-sky/25">
                    </label>
                    <label class="block">
                        <span class="text-[13px] font-medium text-slate-600">Kontak toko</span>
                        <input name="contact_phone" maxlength="30" value="{{ old('contact_phone', $tokoNara->contact_phone) }}" placeholder="0812xxxxxxx" inputmode="tel" autocomplete="tel"
                            class="tnum mt-1.5 w-full rounded-2xl border border-slate-200 bg-slate-50/60 px-4 py-3 text-sm font-medium outline-none transition focus:border-lp-primary focus:bg-white focus:ring-4 focus:ring-lp-sky/25">
                    </label>
                    <label class="block sm:col-span-2">
                        <span class="text-[13px] font-medium text-slate-600">Kota toko</span>
                        <input name="city" required maxlength="80" value="{{ old('city', $tokoNara->city) }}" placeholder="Misalnya: Semarang" autocomplete="address-level2"
                            class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-slate-50/60 px-4 py-3 text-sm font-medium outline-none transition focus:border-lp-primary focus:bg-white focus:ring-4 focus:ring-lp-sky/25">
                    </label>
                    <label class="block sm:col-span-2">
                        <span class="text-[13px] font-medium text-slate-600">Alamat toko</span>
                        <textarea name="address" rows="2" maxlength="300" placeholder="Jalan, nomor, RT/RW, kelurahan, kecamatan" autocomplete="street-address"
                            class="mt-1.5 w-full resize-none rounded-2xl border border-slate-200 bg-slate-50/60 px-4 py-3 text-sm font-medium outline-none transition focus:border-lp-primary focus:bg-white focus:ring-4 focus:ring-lp-sky/25">{{ old('address', $tokoNara->address) }}</textarea>
                    </label>
                </div>
                <button class="btn-press mt-5 w-full rounded-2xl bg-lp-primary px-4 py-3.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep sm:w-auto sm:px-8">Simpan Info Toko</button>
            </form>

            {{-- QRIS manual toko: gambar privat, bukti bayar diverifikasi penjual. --}}
            <form method="POST" action="/profil-toko/qris" enctype="multipart/form-data" class="mt-4 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-100">
                @csrf
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <p class="font-display text-base font-semibold text-lp-ink">QRIS manual toko</p>
                        <p class="mt-0.5 max-w-xl text-[13px] leading-relaxed text-slate-500">Unggah gambar QRIS tokomu. Pembeli memindai QR ini, membayar nominal persis termasuk kode unik dari server, lalu mengunggah bukti bayar yang kamu terima atau tolak di detail pesanan. Tanpa payment gateway dan tanpa biaya gateway.</p>
                    </div>
                    <span class="rounded-full px-2.5 py-1 text-[11px] font-bold {{ \App\Support\PembayaranQris::qrisSiap($tokoNara) ? 'bg-lp-green/25 text-lp-deep' : 'bg-lp-sky/20 text-lp-deep' }}">{{ \App\Support\PembayaranQris::qrisSiap($tokoNara) ? 'QRIS aktif' : 'QRIS belum aktif' }}</span>
                </div>
                <div class="mt-4 grid gap-4 sm:grid-cols-[160px_1fr] sm:items-start">
                    @if ($tokoNara->qris_image_path)
                        <img src="/profil-toko/qris/gambar" alt="QRIS {{ $tokoNara->name }}" class="mx-auto w-36 rounded-2xl border border-slate-200 bg-white p-2 sm:mx-0">
                    @else
                        <div class="mx-auto flex h-36 w-36 items-center justify-center rounded-2xl border border-dashed border-lp-sky bg-lp-bg px-3 text-center text-xs font-semibold text-lp-deep sm:mx-0">Belum ada gambar QRIS</div>
                    @endif
                    <div class="space-y-4">
                        <label class="block">
                            <span class="text-[13px] font-medium text-slate-600">Nama penerima QRIS</span>
                            <input name="qris_receiver_name" maxlength="120" value="{{ old('qris_receiver_name', $tokoNara->qris_receiver_name) }}" placeholder="Persis seperti nama yang muncul saat QR dipindai"
                                class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-slate-50/60 px-4 py-3 text-sm font-medium outline-none transition focus:border-lp-primary focus:bg-white focus:ring-4 focus:ring-lp-sky/25">
                        </label>
                        <label class="block">
                            <span class="text-[13px] font-medium text-slate-600">Gambar QRIS toko <span class="font-normal text-slate-400">(JPG, PNG, WebP, maks 3 MB)</span></span>
                            <input type="file" name="gambar" accept="image/jpeg,image/png,image/webp" class="mt-1.5 block w-full rounded-2xl border border-slate-200 bg-slate-50/60 px-4 py-3 text-sm file:mr-3 file:rounded-full file:border-0 file:bg-lp-sky/30 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-lp-deep">
                        </label>
                        <label class="flex cursor-pointer items-center gap-3 text-sm font-medium text-slate-700">
                            <input type="checkbox" name="qris_enabled" value="1" @checked(old('qris_enabled', $tokoNara->qris_enabled)) class="h-4 w-4 accent-lp-primary">
                            Aktifkan QRIS manual di checkout pembeli
                        </label>
                        @error('gambar')<p class="text-sm font-medium text-lp-deep">{{ $message }}</p>@enderror
                    </div>
                </div>
                <button class="btn-press mt-5 w-full rounded-2xl bg-lp-primary px-4 py-3.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep sm:w-auto sm:px-8">Simpan QRIS Toko</button>
            </form>
        @endif
    @else
    {{-- Info profil, label di atas field --}}
    <form method="POST" action="/toko/akun/profil" class="mt-4 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-100">
        @csrf
        <p class="font-display text-base font-semibold text-lp-ink">Info profil</p>
        <p class="mt-0.5 text-[13px] text-slate-500">Dipakai untuk checkout dan pengiriman.</p>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <label class="block">
                <span class="text-[13px] font-medium text-slate-600">Nama</span>
                <input name="name" required value="{{ old('name', $user->name) }}" autocomplete="name"
                    class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-slate-50/60 px-4 py-3 text-sm font-medium outline-none transition focus:border-lp-primary focus:bg-white focus:ring-4 focus:ring-lp-sky/25">
            </label>
            <label class="block">
                <span class="text-[13px] font-medium text-slate-600">Nomor WhatsApp</span>
                <input name="phone" value="{{ old('phone', $user->phone) }}" placeholder="0812xxxxxxx" inputmode="tel" autocomplete="tel"
                    class="tnum mt-1.5 w-full rounded-2xl border border-slate-200 bg-slate-50/60 px-4 py-3 text-sm font-medium outline-none transition focus:border-lp-primary focus:bg-white focus:ring-4 focus:ring-lp-sky/25">
            </label>
            <label class="block sm:col-span-2">
                <span class="text-[13px] font-medium text-slate-600">Kota</span>
                <input name="city" value="{{ old('city', $user->city) }}" placeholder="Misalnya: Semarang" autocomplete="address-level2"
                    class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-slate-50/60 px-4 py-3 text-sm font-medium outline-none transition focus:border-lp-primary focus:bg-white focus:ring-4 focus:ring-lp-sky/25">
            </label>
            <label class="block sm:col-span-2">
                <span class="text-[13px] font-medium text-slate-600">Alamat</span>
                <textarea name="address" rows="2" placeholder="Jalan, nomor rumah, RT/RW, kelurahan, kecamatan" autocomplete="street-address"
                    class="mt-1.5 w-full resize-none rounded-2xl border border-slate-200 bg-slate-50/60 px-4 py-3 text-sm font-medium outline-none transition focus:border-lp-primary focus:bg-white focus:ring-4 focus:ring-lp-sky/25">{{ old('address', $user->address) }}</textarea>
            </label>
        </div>
        <button class="btn-press mt-5 w-full rounded-2xl bg-lp-primary px-4 py-3.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep sm:w-auto sm:px-8">Simpan Profil</button>
    </form>

    <div class="mt-4">@include('partials.alamat-tersimpan')</div>

    @endif

    {{-- Info pribadi --}}
    <div class="mt-4 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-100">
        <p class="font-display text-base font-semibold text-lp-ink">Info pribadi</p>
        <div class="mt-3 divide-y divide-slate-100 text-sm">
            <div class="flex items-center gap-3 py-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-lp-sky/20 text-lp-deep">
                    <svg class="h-4.5 w-4.5 h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l9 6 9-6M4 5h16a1 1 0 011 1v12a1 1 0 01-1 1H4a1 1 0 01-1-1V6a1 1 0 011-1z"/></svg>
                </span>
                <span class="w-24 shrink-0 text-slate-500">Email</span>
                <span class="min-w-0 flex-1 truncate font-medium">{{ $user->email }}</span>
            </div>
            <div class="flex items-center gap-3 py-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-lp-sky/20 text-lp-deep">
                    <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 12a4 4 0 100-8 4 4 0 000 8zm-7 8a7 7 0 0114 0"/></svg>
                </span>
                <span class="w-24 shrink-0 text-slate-500">Peran</span>
                <span class="min-w-0 flex-1 font-medium">{{ $user->penjual() ? 'Penjual, mengelola ' . $tokoNara->name : ($user->akunPenjual() ? 'Penjual, toko belum dibuka' : 'Pembeli') }}</span>
            </div>
            <div class="flex items-center gap-3 py-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-lp-sky/20 text-lp-deep">
                    <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V5a2 2 0 012-2h4a2 2 0 012 2v2m-9 0h10a2 2 0 012 2v9a2 2 0 01-2 2H7a2 2 0 01-2-2V9a2 2 0 012-2z"/></svg>
                </span>
                <span class="w-24 shrink-0 text-slate-500">Bergabung</span>
                <span class="tnum min-w-0 flex-1 font-medium">{{ $user->created_at->translatedFormat('d M Y') }}</span>
            </div>
        </div>
        @if ($akunPenjual && $tokoNara)
            <div class="mt-3 divide-y divide-slate-100 text-sm">
                <div class="flex items-center gap-3 py-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-lp-sky/20 text-lp-deep">
                        <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M5 4h4l2 5-2.5 1.5a12 12 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z"/></svg>
                    </span>
                    <span class="w-24 shrink-0 text-slate-500">Kontak toko</span>
                    <span class="tnum min-w-0 flex-1 break-words font-medium">{{ $tokoNara->contact_phone ?: 'Belum diisi' }}</span>
                    <a href="#info-toko" class="btn-press shrink-0 rounded-full bg-lp-sky/15 px-3 py-1.5 text-xs font-semibold text-lp-deep">{{ $tokoNara->contact_phone ? 'Ubah' : 'Isi kontak' }}</a>
                </div>
                <div class="flex items-center gap-3 py-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-lp-sky/20 text-lp-deep">
                        <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-5.5 7-11a7 7 0 10-14 0c0 5.5 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
                    </span>
                    <span class="w-24 shrink-0 text-slate-500">Alamat toko</span>
                    <span class="min-w-0 flex-1 break-words font-medium">{{ collect([$tokoNara->address, $tokoNara->city])->filter()->implode(', ') ?: 'Belum diisi' }}</span>
                    <a href="#info-toko" class="btn-press shrink-0 rounded-full bg-lp-sky/15 px-3 py-1.5 text-xs font-semibold text-lp-deep">Ubah</a>
                </div>
            </div>
        @elseif (! $akunPenjual)
            <p class="mt-2 flex items-start gap-2 rounded-2xl bg-lp-sky/10 px-4 py-3 text-xs leading-relaxed text-slate-500">
                <svg class="mt-0.5 h-4 w-4 shrink-0 text-lp-deep" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8h.01M11 12h1v4h1m-1-9a9 9 0 100 18 9 9 0 000-18z"/></svg>
                Kota dan alamatmu terisi otomatis saat checkout, ongkir terdeteksi dari kotamu.
            </p>
        @endif
    </div>
    <div class="h-20 md:h-4"></div>
</div>
@else
<div class="mx-auto mt-6 max-w-md rounded-3xl border border-slate-200 bg-white px-4 py-8 text-center shadow-sm shadow-slate-100">
    <p class="font-display font-semibold text-lp-ink">Masuk dulu untuk mengubah profil</p>
    <p class="mx-auto mt-1 max-w-xs text-sm text-slate-500">Sebagai tamu identitasmu hanya nama di perangkat ini{{ $nama ? ', saat ini "' . $nama . '"' : '' }}.</p>
    <div class="mt-4 flex justify-center gap-2">
        <a href="/toko/masuk" class="btn-press rounded-xl bg-lp-primary px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">Masuk</a>
        <a href="/toko/daftar" class="btn-press rounded-xl border border-lp-primary px-5 py-2.5 text-sm font-semibold text-lp-deep">Daftar</a>
    </div>
</div>
@endauth
</div>
@endsection
