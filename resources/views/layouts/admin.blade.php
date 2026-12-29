<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('judul', 'Admin Platform') · LapakPilot</title>
<style>
@font-face{font-family:Sora;src:url('/fonts/sora-var.woff2') format('woff2');font-weight:100 900;font-display:swap}
@font-face{font-family:'Plus Jakarta Sans';src:url('/fonts/plus-jakarta-sans-var.woff2') format('woff2');font-weight:100 900;font-display:swap}
*{box-sizing:border-box;margin:0;padding:0}
:root{--bg:#eef6fd;--bg2:#f7fbff;--kartu:#fff;--garis:#dcebf7;--ink:#172554;--teks:#33445e;--redup:#52627a;--biru:#1d4ed8;--biru-tua:#1e40af;--langit:#7dd3fc;--langit-lembut:#e3f2fd;--hijau:#15803d;--hijau-lembut:#e7f8ee;--isian:#f2f8fd;--bayang:0 10px 30px rgba(30,64,175,.07),0 2px 8px rgba(30,64,175,.05);--sidebar:#d9ecfd;--sidebar-teks:#1e3a6e;--sidebar-redup:#5b7ca8}
body.gelap{--bg:#0b1626;--bg2:#0e1c31;--kartu:#13233d;--garis:#24385c;--ink:#f0f6ff;--teks:#d5e2f4;--redup:#a9bdd9;--langit-lembut:#1a3358;--hijau:#4ade80;--hijau-lembut:#14332a;--isian:#0f1f36;--bayang:0 10px 30px rgba(0,0,0,.35);--sidebar:#16305c;--sidebar-teks:#c7d7f5;--sidebar-redup:#93aed6}
body{word-spacing:.055em;font-family:'Plus Jakarta Sans',system-ui,sans-serif;color:var(--ink);background:linear-gradient(180deg,var(--bg),var(--bg2) 420px);min-height:100vh;-webkit-font-smoothing:antialiased}
h1,h2{font-family:Sora,sans-serif}a{color:inherit;text-decoration:none}svg{display:block}
.shell{display:grid;grid-template-columns:248px minmax(0,1fr);min-height:100vh}
.sidebar{background:linear-gradient(180deg,var(--sidebar),color-mix(in srgb,var(--sidebar) 72%,#7dd3fc));border-right:1px solid var(--garis);color:var(--sidebar-teks);padding:26px 18px;display:flex;flex-direction:column;gap:6px;position:sticky;top:0;height:100vh;z-index:60}
.logo{font-family:Sora;font-weight:800;font-size:20px;color:var(--ink);padding:2px 12px}.logo b{color:var(--langit)}
.logo-sub{font-size:11px;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:var(--sidebar-redup);padding:4px 12px 18px}
:focus-visible{outline:3px solid var(--langit);outline-offset:2px;border-radius:8px}
button.tombol-lipat,.tombol-lipat{min-width:44px;min-height:44px}
.nav-label{font-size:10.5px;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:var(--sidebar-redup);padding:14px 12px 7px}
.nav-item{display:flex;align-items:center;gap:11px;padding:11px 12px;border-radius:14px;font-size:14px;font-weight:700;color:var(--sidebar-teks)}
.nav-item svg{width:19px;height:19px;flex:none;opacity:.85}
.nav-item .hitung{margin-left:auto;background:var(--biru);color:#fff;font-size:11.5px;font-weight:800;padding:2px 9px;border-radius:999px}
.nav-item{transition:background .18s ease,transform .18s ease}.nav-item:hover{background:rgba(255,255,255,.55);transform:translateX(2px)}body.gelap .nav-item:hover{background:rgba(125,211,252,.14)}.nav-item.aktif{background:#fff;color:var(--biru-tua);box-shadow:0 8px 20px rgba(30,64,175,.14)}body.gelap .nav-item.aktif{background:rgba(125,211,252,.2);color:#fff}.nav-item.aktif svg{color:var(--biru);opacity:1}body.gelap .nav-item.aktif svg{color:var(--langit)}
.sidebar-kaki{margin-top:auto;background:rgba(255,255,255,.55);border:1px solid rgba(255,255,255,.8);border-radius:18px;padding:15px}
body.gelap .sidebar-kaki{background:rgba(125,211,252,.12);border-color:rgba(125,211,252,.25)}
.sidebar-kaki .nama{font-size:13.5px;font-weight:800;color:var(--ink)}
.sidebar-kaki .peran{font-size:12px;color:var(--sidebar-redup);margin-top:2px}
.sidebar-kaki button{margin-top:11px;background:none;border:0;font:inherit;font-size:12.5px;font-weight:800;color:var(--biru);cursor:pointer;padding:0}
.tutup-drawer{display:none}
.utama{padding:34px 40px 64px;max-width:1180px;width:100%;min-width:0}
.bar-atas{display:none}
.eyebrow{display:inline-flex;font-size:11.5px;font-weight:800;letter-spacing:.12em;color:var(--biru-tua);text-transform:uppercase;background:var(--langit-lembut);padding:6px 12px;border-radius:999px}
body.gelap .eyebrow{color:var(--langit)}
h1{font-size:31px;font-weight:800;letter-spacing:-.02em;margin-top:15px}
.subjudul{color:var(--redup);font-size:14.5px;line-height:1.65;margin-top:8px;max-width:620px}
.kepala-atas{display:flex;align-items:flex-start;gap:20px}
.cari{margin-left:auto;display:flex;align-items:center;gap:9px;background:var(--kartu);border:1px solid var(--garis);border-radius:999px;padding:6px 8px 6px 18px;min-width:340px;box-shadow:var(--bayang)}
.cari input{flex:1;border:0;background:none;font:inherit;font-size:13.5px;color:var(--ink);outline:none;min-width:0}
.cari button{border:0;background:var(--biru);color:#fff;font:inherit;font-size:12.5px;font-weight:800;border-radius:999px;padding:8px 14px;cursor:pointer}
.statistik{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-top:28px}
.stat{transition:transform .2s ease,box-shadow .2s ease;background:var(--kartu);border:1px solid var(--garis);border-radius:22px;padding:20px;box-shadow:var(--bayang)}
.stat:hover{transform:translateY(-3px);box-shadow:0 18px 38px rgba(30,64,175,.14)}
.stat .angka{font-family:Sora;font-size:27px;font-weight:800;margin-top:6px}
.stat .label{font-size:13px;font-weight:700;color:var(--redup);margin-top:3px}
.kolom{display:grid;grid-template-columns:minmax(0,1.55fr) minmax(0,1fr);gap:20px;margin-top:20px;align-items:start}
.tumpuk{display:grid;gap:20px;min-width:0}
.kartu{background:var(--kartu);border:1px solid var(--garis);border-radius:26px;padding:26px;box-shadow:var(--bayang);margin-top:20px}
.kolom .kartu{margin-top:0}
.kepala{display:flex;align-items:center;gap:14px}
.kepala .judul{flex:1;min-width:0}.kepala h2{font-size:16.5px;font-weight:750}
.kepala .bantu{font-size:12.5px;color:var(--redup);margin-top:3px;line-height:1.5}
.aksi{font-size:13px;font-weight:800;color:var(--biru);background:var(--isian);border:1px solid var(--garis);padding:8px 14px;border-radius:999px;flex:none}
body.gelap .aksi{color:var(--langit)}
.laporan{margin-top:16px;border:1px solid var(--garis);border-radius:18px;padding:16px 18px;background:var(--isian)}
.laporan-atas{display:flex;align-items:center;gap:9px;flex-wrap:wrap}
.badge{width:fit-content;font-size:10.5px;font-weight:800;letter-spacing:.05em;text-transform:uppercase;padding:4px 10px;border-radius:999px;background:var(--langit-lembut);color:var(--biru-tua)}
body.gelap .badge{color:var(--langit)}
.badge.kuat{background:var(--biru-tua);color:#fff}
.badge.hijau{background:var(--hijau-lembut);color:var(--hijau)}
.laporan .waktu{margin-left:auto;font-size:12px;font-weight:700;color:var(--redup)}
.laporan .isi{margin-top:10px;font-size:14.5px;font-weight:750;line-height:1.5}
.laporan .ket{margin-top:4px;font-size:13px;color:var(--redup);line-height:1.6}
.baris{display:flex;align-items:center;gap:13px;padding:14px 0;border-bottom:1px solid var(--garis)}
.baris:last-child{border-bottom:0}
.avatar{width:40px;height:40px;flex:none;border-radius:13px;display:grid;place-items:center;font-family:Sora;font-weight:800;font-size:14px;background:var(--langit-lembut);color:var(--biru-tua)}
body.gelap .avatar{color:var(--langit)}
.baris .isi{flex:1;min-width:0}
.baris .nama{font-size:14px;font-weight:750;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.baris .ket{font-size:12.5px;color:var(--redup);margin-top:2px;line-height:1.5}
.tombol{display:inline-flex;align-items:center;gap:7px;font:inherit;font-size:13px;font-weight:800;border-radius:999px;padding:9px 17px;cursor:pointer;border:1px solid var(--garis);background:var(--kartu);color:var(--teks)}
.tombol.primer{background:var(--biru);border-color:var(--biru);color:#fff}
.tombol.bahaya{background:var(--langit-lembut);border-color:#bae6fd;color:var(--biru-tua);box-shadow:none;transition:background .18s ease,color .18s ease,transform .18s ease}
.tombol.bahaya:hover{background:#bae6fd;transform:translateY(-1px)}
.form-aksi .tombol.bahaya{background:linear-gradient(135deg,#2563eb,var(--biru-tua));border-color:var(--biru-tua);color:#fff;box-shadow:0 10px 22px rgba(30,64,175,.25)}
.badge.kuat{background:#dbeafe;color:var(--biru-tua);border:1px solid #bfdbfe}
body.gelap .badge.kuat{background:#1a3358;color:var(--langit);border-color:#2b4a78}
details.aksi-detail>summary{display:inline-flex;align-items:center;gap:7px;background:var(--langit-lembut);border:1px solid #bae6fd;color:var(--biru-tua);padding:8px 14px;border-radius:999px;transition:background .18s ease}
details.aksi-detail>summary:hover{background:#bae6fd}
body.gelap details.aksi-detail>summary{background:#1a3358;border-color:#2b4a78;color:var(--langit)}
:focus-visible{outline:3px solid rgba(125,211,252,.75);outline-offset:2px}
.catatan{margin-top:20px;background:var(--langit-lembut);border-radius:18px;padding:16px 18px;font-size:13px;line-height:1.65;color:var(--teks)}
.kabar{margin-top:20px;border-radius:18px;padding:15px 18px;font-size:13.5px;font-weight:700;line-height:1.6;background:var(--hijau-lembut);color:var(--hijau)}
.kabar.gagal{background:var(--langit-lembut);color:var(--biru-tua)}
body.gelap .kabar.gagal{color:var(--langit)}
.kosong{margin-top:16px;color:var(--redup);font-size:13.5px;line-height:1.6}
details.aksi-detail{margin-top:12px}
details.aksi-detail summary{cursor:pointer;font-size:13px;font-weight:800;color:var(--biru);list-style:none}
body.gelap details.aksi-detail summary{color:var(--langit)}
.form-aksi{margin-top:12px;display:grid;gap:10px;background:var(--kartu);border:1px solid var(--garis);border-radius:16px;padding:16px}
.form-aksi label{font-size:12.5px;font-weight:800;color:var(--redup)}
.form-aksi input[type=text],.form-aksi input[type=password],.form-aksi input[type=email]{width:100%;font:inherit;font-size:14px;color:var(--ink);background:var(--isian);border:1px solid var(--garis);border-radius:12px;padding:11px 14px;outline:none}
.form-aksi .cek{display:flex;gap:9px;align-items:flex-start;font-size:13px;font-weight:600;color:var(--teks);line-height:1.5}
.aksi-baris{display:flex;gap:9px;flex-wrap:wrap;margin-top:12px}
.saring{display:flex;gap:8px;flex-wrap:wrap;margin-top:18px}
.saring a{font-size:13px;font-weight:800;padding:8px 15px;border-radius:999px;border:1px solid var(--garis);background:var(--kartu);color:var(--teks)}
.saring a.aktif{background:var(--biru);border-color:var(--biru);color:#fff}
nav[aria-label="Pagination"]{margin-top:18px;font-size:13px}
nav[aria-label="Pagination"] a,nav[aria-label="Pagination"] span{color:var(--biru)}
.latar-drawer{display:none}
.raka-bundaran{position:fixed;right:22px;bottom:22px;z-index:58;display:flex;align-items:center;gap:10px;background:var(--kartu);border:1px solid var(--garis);border-radius:999px;padding:7px 16px 7px 7px;box-shadow:0 16px 40px rgba(30,64,175,.22);font-size:13px;font-weight:800;color:var(--ink)}
.raka-bundaran img{width:46px;height:46px;border-radius:999px;object-fit:cover;object-position:center;background:#bae6fd}
@media (max-width:860px){.raka-bundaran{right:16px;bottom:16px;padding:6px}.raka-bundaran span{display:none}.raka-bundaran img{width:52px;height:52px}}
@media (prefers-reduced-motion:reduce){.raka-bundaran img{content:url('/images/raka/raka-bundaran.jpg')}}
@media (max-width:860px){
  .shell{grid-template-columns:minmax(0,1fr)}
  .sidebar{position:fixed;inset:0 auto 0 0;width:min(300px,86vw);height:100dvh;transform:translateX(-105%);transition:transform .28s ease;box-shadow:0 24px 60px rgba(11,22,38,.35);overflow-y:auto}
  body.drawer-terbuka .sidebar{transform:translateX(0)}
  .latar-drawer{display:block;position:fixed;inset:0;background:rgba(11,22,38,.55);opacity:0;pointer-events:none;transition:opacity .28s ease;z-index:55}
  body.drawer-terbuka .latar-drawer{opacity:1;pointer-events:auto}
  body.drawer-terbuka{overflow:hidden}
  .tutup-drawer{display:grid;place-items:center;position:absolute;top:18px;right:16px;width:38px;height:38px;border-radius:12px;border:1px solid rgba(125,211,252,.3);background:rgba(125,211,252,.12);color:#fff;cursor:pointer}
  .bar-atas{display:flex;align-items:center;gap:13px;padding:16px 18px 0}
  .hamburger{display:grid;place-items:center;width:44px;height:44px;flex:none;border-radius:14px;border:1px solid var(--garis);background:var(--kartu);color:var(--ink);cursor:pointer;box-shadow:var(--bayang)}
  .bar-atas .merek{font-family:Sora;font-weight:800;font-size:17px}
  .bar-atas .merek b{color:var(--biru)}
  .bar-atas .peran{font-size:11px;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:var(--redup)}
  .utama{padding:18px 18px 56px}
  h1{font-size:26px}
  .kepala-atas{flex-direction:column}
  .cari{margin-left:0;min-width:0;width:100%}
  .statistik{grid-template-columns:1fr 1fr;gap:12px}
  .kolom{grid-template-columns:1fr}
  .kartu{padding:22px 20px}
}

/* Elemen adaptasi Uiverse (MIT License, https://uiverse.io), class di-scope lp-uiverse agar tidak bentrok. */
.lp-uiverse-tombol{position:relative;overflow:hidden;transition:transform .18s ease,box-shadow .18s ease}
.lp-uiverse-tombol::after{content:"";position:absolute;inset:0;background:linear-gradient(115deg,transparent 30%,rgba(255,255,255,.35) 50%,transparent 70%);transform:translateX(-120%);transition:transform .55s ease;pointer-events:none}
.lp-uiverse-tombol:hover{transform:translateY(-1px);box-shadow:0 10px 24px rgba(29,78,216,.28)}
.lp-uiverse-tombol:hover::after{transform:translateX(120%)}
.lp-uiverse-kartu{transition:transform .2s ease,box-shadow .2s ease}
.lp-uiverse-kartu:hover{transform:translateY(-3px);box-shadow:0 18px 38px rgba(30,64,175,.14),0 4px 12px rgba(30,64,175,.07)}
.lp-uiverse-denyut{animation:lp-uiverse-denyut 2.6s ease-in-out infinite}
@keyframes lp-uiverse-denyut{0%,100%{box-shadow:0 16px 40px rgba(30,64,175,.22),0 0 0 0 rgba(125,211,252,.45)}50%{box-shadow:0 16px 40px rgba(30,64,175,.22),0 0 0 10px rgba(125,211,252,0)}}
@media (prefers-reduced-motion:reduce){.lp-uiverse-denyut{animation:none}.lp-uiverse-tombol::after{display:none}}

/* Poles minimalist modern 29 Des 2026: rapat, satu bahasa bentuk, desktop dan Android. */
.utama{max-width:1120px}
.kartu{border-radius:20px;padding:22px;margin-top:16px}
.stat{border-radius:18px;padding:17px 18px}
.stat .angka{font-size:clamp(19px,2.6vw,27px);line-height:1.15;overflow-wrap:anywhere}
.laporan{border-radius:16px;padding:15px 16px;margin-top:12px}
.form-aksi input[type=number],.form-aksi input[type=datetime-local],.form-aksi input[type=date],.form-aksi select,.form-aksi textarea{width:100%;font:inherit;font-size:14px;color:var(--ink);background:var(--isian);border:1px solid var(--garis);border-radius:12px;padding:11px 14px;outline:none}
.form-aksi input:focus,.form-aksi select:focus,.form-aksi textarea:focus{border-color:var(--langit);box-shadow:0 0 0 3px rgba(125,211,252,.35)}
.kepala .tombol-lipat{margin-left:auto;flex:none;width:38px;height:38px;border-radius:12px;border:1px solid var(--garis);background:var(--isian);color:var(--biru-tua);cursor:pointer;display:grid;place-items:center;transition:background .18s ease}
body.gelap .kepala .tombol-lipat{color:var(--langit)}
.kepala .tombol-lipat:hover{background:var(--langit-lembut)}
.kepala .tombol-lipat svg{width:18px;height:18px;transition:transform .22s ease}
.kartu.tertutup .kepala .tombol-lipat svg{transform:rotate(-90deg)}
.kartu.tertutup{padding-bottom:18px}
.isi-bagian[hidden]{display:none}
.alat-bagian{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-top:20px}
.alat-bagian .ket-alat{font-size:12.5px;font-weight:700;color:var(--redup);margin-right:auto}
.alat-bagian button{font:inherit;font-size:12.5px;font-weight:800;border:1px solid var(--garis);background:var(--kartu);color:var(--teks);border-radius:999px;padding:8px 14px;cursor:pointer}
.alat-bagian button:hover{background:var(--langit-lembut)}
details.rincian{margin-top:12px;border:1px solid var(--garis);border-radius:14px;background:var(--kartu);overflow:hidden}
details.rincian>summary{cursor:pointer;list-style:none;display:flex;align-items:center;gap:8px;padding:11px 14px;font-size:13px;font-weight:800;color:var(--biru)}
body.gelap details.rincian>summary{color:var(--langit)}
details.rincian>summary::-webkit-details-marker{display:none}
details.rincian>summary::after{content:"";margin-left:auto;width:8px;height:8px;border-right:2px solid currentColor;border-bottom:2px solid currentColor;transform:rotate(45deg);transition:transform .2s ease}
details.rincian[open]>summary::after{transform:rotate(225deg)}
.rincian-isi{padding:2px 14px 14px}
.rincian-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:10px 18px}
.rincian-grid dt{font-size:11px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--redup)}
.rincian-grid dd{font-size:13.5px;font-weight:650;color:var(--teks);margin-top:2px;line-height:1.5;overflow-wrap:anywhere}
.deret-chip{display:flex;gap:6px;flex-wrap:wrap;margin-top:10px}
.deret-chip .badge{text-transform:none;letter-spacing:0;font-size:11.5px}
.kunci-akses{margin-top:12px;background:var(--langit-lembut);border-radius:14px;padding:12px 14px;font-size:13px;font-weight:700;line-height:1.6;color:var(--teks)}
details.aksi-detail>summary::after{content:"";width:7px;height:7px;border-right:2px solid currentColor;border-bottom:2px solid currentColor;transform:rotate(45deg);transition:transform .2s ease}
details.aksi-detail[open]>summary::after{transform:rotate(225deg)}
@media (max-width:860px){
  .utama{padding:16px 14px 96px}
  .kartu{padding:18px 16px;border-radius:18px}
  .statistik{gap:10px;margin-top:18px}
  .stat{padding:15px 14px}
  .baris{align-items:flex-start}
  .laporan .waktu{margin-left:0}
  .raka-bundaran{right:14px;bottom:14px}
  .kepala{align-items:flex-start}
}
@media (prefers-reduced-motion:reduce){.kepala .tombol-lipat svg,details.rincian>summary::after{transition:none}}
</style>
<script>
try{if(localStorage.getItem('lp-tema')==='gelap'||(!localStorage.getItem('lp-tema')&&matchMedia('(prefers-color-scheme: dark)').matches))document.documentElement.classList.add('awal-gelap')}catch(e){}
</script>
</head>
<body>
<div class="shell">
  <div class="latar-drawer" data-tutup-drawer></div>
  <aside class="sidebar" id="sidebar-admin" aria-label="Menu admin platform">
    <button type="button" class="tutup-drawer" data-tutup-drawer aria-label="Tutup menu">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
    </button>
    <div>
      <div class="logo">Lapak<b>Pilot</b></div>
      <div class="logo-sub">Admin Platform</div>
    </div>
    <nav>
      <div class="nav-label">Menu</div>
      @if(auth()->user()?->bolehTabAdmin('ringkasan'))
      <a class="nav-item {{ request()->is('admin') ? 'aktif' : '' }}" href="/admin"><!-- Ikon Lucide (ISC License) --><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>{{ __('admin.ringkasan') }}</a>
      @endif
      @if(auth()->user()?->bolehTabAdmin('moderasi'))
      <a class="nav-item {{ request()->is('admin/moderasi') ? 'aktif' : '' }}" href="/admin/moderasi"><!-- Ikon Lucide (ISC License) --><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-3.6 8-10V5l-8-3-8 3v7c0 6.4 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>{{ __('admin.moderasi') }}
        @if(($statistik['laporan_menunggu'] ?? 0) > 0)
          <span class="hitung">{{ $statistik['laporan_menunggu'] }}</span>
        @endif
      </a>
      @endif
      @if(auth()->user()?->bolehTabAdmin('toko'))
      <a class="nav-item {{ request()->is('admin/toko') ? 'aktif' : '' }}" href="/admin/toko"><!-- Ikon Lucide (ISC License) --><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9l1.7-5h14.6L21 9"/><path d="M4 9v11h16V9"/><path d="M9 20v-6h6v6"/></svg>{{ __('admin.toko') }}</a>
      @endif
      @if(auth()->user()?->bolehTabAdmin('produk'))
      <a class="nav-item {{ request()->is('admin/produk') ? 'aktif' : '' }}" href="/admin/produk"><!-- Ikon Lucide (ISC License) --><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 8 12 3 3 8v8l9 5 9-5z"/><path d="M3 8l9 5 9-5M12 13v8"/></svg>{{ __('admin.produk') }}</a>
      @endif
      @if(auth()->user()?->bolehTabAdmin('pengguna'))
      <a class="nav-item {{ request()->is('admin/pengguna') ? 'aktif' : '' }}" href="/admin/pengguna"><!-- Ikon Lucide (ISC License) --><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.4 3.4-5 6.5-5s5.7 1.6 6.5 5"/><path d="M16 5.5a3.5 3.5 0 0 1 0 6M18.5 15.3c1.6.7 2.6 2.2 3 4.7"/></svg>{{ __('admin.pengguna') }}</a>
      @endif
      @if(auth()->user()?->bolehTabAdmin('laporan'))
      <a class="nav-item {{ request()->is('admin/laporan') ? 'aktif' : '' }}" href="/admin/laporan"><!-- Ikon Lucide (ISC License) --><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 21V4"/><path d="M5 4h13l-2.5 4L18 12H5"/></svg>{{ __('admin.laporan') }}</a>
      @endif
      @if(auth()->user()?->bolehTabAdmin('sengketa'))
      <a class="nav-item {{ request()->is('admin/sengketa') ? 'aktif' : '' }}" href="/admin/sengketa"><!-- Ikon Lucide (ISC License) --><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v18M5 21h14"/><path d="M12 6 6 6m6 0 6 0"/><path d="m6 6-2.5 6a3.5 3.5 0 0 0 5 0L6 6zm12 0-2.5 6a3.5 3.5 0 0 0 5 0L18 6z"/></svg>Sengketa Refund
        @if(($statistik['sengketa'] ?? 0) > 0)
          <span class="hitung">{{ $statistik['sengketa'] }}</span>
        @endif
      </a>
      @endif
      @if(auth()->user()?->bolehTabAdmin('pengumuman'))
      <a class="nav-item {{ request()->is('admin/pengumuman') ? 'aktif' : '' }}" href="/admin/pengumuman"><!-- Ikon Lucide (ISC License) --><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 11 18-7v16L3 13z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/></svg>{{ __('admin.pengumuman') }}</a>
      @endif
      @if(auth()->user()?->bolehTabAdmin('ai'))
      <a class="nav-item {{ request()->is('admin/ai') ? 'aktif' : '' }}" href="/admin/ai"><!-- Ikon Lucide (ISC License) --><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="8" width="16" height="12" rx="2"/><path d="M12 8V4M8 4h8"/><circle cx="9" cy="14" r="1"/><circle cx="15" cy="14" r="1"/></svg>AI Admin</a>
      @endif
      <div class="nav-label">Pantau</div>
      @if(auth()->user()?->bolehTabAdmin('pantau'))
      <a class="nav-item {{ request()->is('admin/pantau') ? 'aktif' : '' }}" href="/admin/pantau"><!-- Ikon Lucide (ISC License) --><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12h4l3-8 4 16 3-8h4"/></svg>Sambungan dan Error</a>
      @endif
      @if(auth()->user()?->bolehTabAdmin('sistem'))
      <a class="nav-item {{ request()->is('admin/sistem') ? 'aktif' : '' }}" href="/admin/sistem"><!-- Ikon Lucide (ISC License) --><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.8 0-3.4 1-4.5 2.5C10.9 4 9.3 3 7.5 3A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7z"/><path d="M4 12h4l2-3 3 6 2-3h5"/></svg>Kesehatan Sistem</a>
      @endif
      @if(auth()->user()?->pengelolaUtama())
      <a class="nav-item {{ request()->is('admin/database*') ? 'aktif' : '' }}" href="/admin/database"><!-- Ikon Lucide (ISC License) --><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14a9 3 0 0 0 18 0V5"/><path d="M3 12a9 3 0 0 0 18 0"/></svg>Database</a>
      @endif
      <div class="nav-label">Keamanan</div>
      @if(auth()->user()?->bolehTabAdmin('audit'))
      <a class="nav-item {{ request()->is('admin/audit') ? 'aktif' : '' }}" href="/admin/audit"><!-- Ikon Lucide (ISC License) --><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3h11a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H8"/><path d="M8 3v18M4 7h4M4 12h4M4 17h4"/></svg>Audit Log</a>
      @endif
      @if(auth()->user()?->bolehTabAdmin('operasional'))
      <a class="nav-item {{ request()->is('admin/operasional') ? 'aktif' : '' }}" href="/admin/operasional"><!-- Ikon Lucide (ISC License) --><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9l2.2 2.2M16.9 16.9l2.2 2.2M19.1 4.9l-2.2 2.2M7.1 16.9l-2.2 2.2"/></svg>{{ __('admin.operasional') }}</a>
      @endif
      <a class="nav-item {{ request()->is('admin/profil') ? 'aktif' : '' }}" href="/admin/profil"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>Profil Keamanan</a>
      @if(auth()->user()?->pengelolaUtama())
      <a class="nav-item {{ request()->is('admin/kelola-admin') ? 'aktif' : '' }}" href="/admin/kelola-admin"><!-- Ikon Lucide (ISC License) --><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10" cy="8" r="3.5"/><path d="M3.5 20c.7-3.3 3.2-5 6.5-5 1.2 0 2.3.2 3.2.7"/><circle cx="17.5" cy="17.5" r="3"/><path d="M17.5 15.8v3.4M15.8 17.5h3.4"/></svg>Kelola Admin</a>
      @endif
    </nav>
    <div class="sidebar-kaki">
      <div class="nama">{{ auth()->user()?->name }}</div>
      <div class="peran">{{ auth()->user()?->tingkatAdminLabel() ?? 'Admin platform' }}</div>
      <div style="display:flex;gap:8px;margin-top:11px">
        <form method="post" action="/admin/bahasa/id" style="display:inline">@csrf<button type="submit" style="background:none;border:0;padding:6px 4px;font-size:12px;font-weight:800;color:var(--langit);cursor:pointer" aria-label="Bahasa Indonesia">ID</button></form>
        <form method="post" action="/admin/bahasa/en" style="display:inline">@csrf<button type="submit" style="background:none;border:0;padding:6px 4px;font-size:12px;font-weight:800;color:var(--langit);cursor:pointer" aria-label="English language">EN</button></form>
      </div>
      <form method="post" action="/admin/keluar">
        @csrf
        <button type="submit">{{ __('admin.keluar') }}</button>
      </form>
    </div>
  </aside>
  <div>
    <div class="bar-atas">
      <button type="button" class="hamburger" data-buka-drawer aria-label="Buka menu admin" aria-controls="sidebar-admin" aria-expanded="false">
        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
      </button>
      <div>
        <div class="merek">Lapak<b>Pilot</b></div>
        <div class="peran">Admin Platform</div>
      </div>
    </div>
    <main class="utama">
      @if(session('sukses'))
        <div class="kabar">{{ session('sukses') }}</div>
      @endif
      @if(session('gagal'))
        <div class="kabar gagal">{{ session('gagal') }}</div>
      @endif
      @if($errors->any())
        <div class="kabar gagal">{{ $errors->first() }}</div>
      @endif
      @if(session('kode_pemulihan'))
        <div class="kabar gagal">
          Kode pemulihan verifikasi dua langkah, simpan sekarang:
          <div style="margin-top:8px;font-family:monospace;font-weight:800">
            {{ implode(' · ', session('kode_pemulihan')) }}
          </div>
        </div>
      @endif
      @yield('isi')
      <div class="catatan">
        Admin platform hanya moderasi dan pantau. Harga, stok, dan pesanan tetap milik penjual,
        admin tidak bisa mengubahnya dari sini. Setiap tindakan wajib alasan dan tercatat di audit log.
      </div>
    </main>
  </div>
</div>
<a class="raka-bundaran lp-uiverse-denyut" href="/admin/ai/chat" aria-label="Chat dengan Raka, AI admin">
  <img src="/images/raka/raka-bundaran.gif" alt="Raka, AI admin LapakPilot"
    onerror="this.onerror=null;this.src='/images/raka/raka-bundaran.jpg'">
  <span>Chat Raka</span>
</a>
<script>
(function(){
  if(document.documentElement.classList.contains('awal-gelap'))document.body.classList.add('gelap');
  var tombol=document.querySelector('[data-buka-drawer]');
  function atur(buka){
    document.body.classList.toggle('drawer-terbuka',buka);
    if(tombol)tombol.setAttribute('aria-expanded',buka?'true':'false');
    if(buka){var pertama=document.querySelector('.sidebar .nav-item');if(pertama)pertama.focus();}
    else if(tombol && document.activeElement && document.activeElement.closest('.sidebar')){tombol.focus();}
  }
  if(tombol)tombol.addEventListener('click',function(){atur(true)});
  document.querySelectorAll('[data-tutup-drawer]').forEach(function(el){
    el.addEventListener('click',function(){atur(false)});
  });
  document.querySelectorAll('.sidebar .nav-item').forEach(function(el){
    el.addEventListener('click',function(){atur(false)});
  });
  document.addEventListener('keydown',function(e){if(e.key==='Escape')atur(false)});
})();

(function(){
  // Bagian bisa ditutup dan dibuka. Pilihan diingat per halaman dan judul bagian.
  var kartuList=[].slice.call(document.querySelectorAll('main .kartu')).filter(function(k){
    return k.querySelector(':scope > .kepala');
  });
  if(!kartuList.length) return;
  var kunci='lp-admin-lipat:'+location.pathname;
  var simpan={};
  try{simpan=JSON.parse(localStorage.getItem(kunci)||'{}')}catch(e){}
  function ingat(){try{localStorage.setItem(kunci,JSON.stringify(simpan))}catch(e){}}
  var pengatur=[];
  kartuList.forEach(function(kartu,idx){
    var kepala=kartu.querySelector(':scope > .kepala');
    var judulEl=kepala.querySelector('h2');
    var judul=judulEl?judulEl.textContent.trim():'Bagian '+(idx+1);
    var isi=document.createElement('div');isi.className='isi-bagian';
    var node=kepala.nextSibling;
    while(node){var berikut=node.nextSibling;isi.appendChild(node);node=berikut;}
    kartu.appendChild(isi);
    var tombol=document.createElement('button');
    tombol.type='button';tombol.className='tombol-lipat';
    tombol.innerHTML='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
    kepala.appendChild(tombol);
    function atur(buka,catat){
      isi.hidden=!buka;
      kartu.classList.toggle('tertutup',!buka);
      tombol.setAttribute('aria-expanded',buka?'true':'false');
      tombol.setAttribute('aria-label',(buka?'Tutup bagian ':'Buka bagian ')+judul);
      tombol.title=(buka?'Tutup ':'Buka ')+judul;
      if(catat){simpan[judul]=buka?'buka':'tutup';ingat();}
    }
    var awal=simpan[judul] ? simpan[judul]==='buka' : kartu.getAttribute('data-lipat')!=='tutup';
    atur(awal,false);
    tombol.addEventListener('click',function(){atur(isi.hidden,true)});
    pengatur.push(function(buka){atur(buka,true)});
  });
  if(pengatur.length>=3){
    var alat=document.createElement('div');alat.className='alat-bagian';
    alat.innerHTML='<span class="ket-alat">'+pengatur.length+' bagian di halaman ini</span>'
      +'<button type="button" data-semua="buka">Buka semua</button>'
      +'<button type="button" data-semua="tutup">Tutup semua</button>';
    var utama=document.querySelector('main.utama');
    var pertama=kartuList[0];
    // Taruh di atas kartu pertama, kecuali kartu itu di dalam kolom dua sisi.
    var kolom=pertama.closest('.kolom');
    if(utama && kolom) utama.insertBefore(alat,kolom);
    else if(utama) utama.insertBefore(alat,pertama);
    alat.querySelectorAll('button').forEach(function(b){
      b.addEventListener('click',function(){
        var buka=b.getAttribute('data-semua')==='buka';
        pengatur.forEach(function(f){f(buka)});
      });
    });
  }
})();
</script>
</body>
</html>
