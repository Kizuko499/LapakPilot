<!doctype html>
<html lang="{{ session('admin_bahasa', 'id') }}">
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
.form-aksi .cek,label.cek{display:flex;gap:10px;align-items:center;font-size:13px;font-weight:600;color:var(--teks);line-height:1.5;cursor:pointer}
.form-aksi .cek input[type=checkbox],label.cek input[type=checkbox]{flex:none;width:18px;height:18px;margin:0;accent-color:#1d4ed8}
.form-aksi .cek>span,label.cek>span{flex:1;min-width:0;line-height:1.45}
.form-aksi .cek-risiko-2fa{align-items:center;gap:10px;min-height:44px;padding:10px 12px;border:1px solid var(--garis);border-radius:12px;background:var(--isian);cursor:pointer;box-sizing:border-box}
.form-aksi .cek-risiko-2fa input[type=checkbox]{flex:none;width:18px;height:18px;margin:0;accent-color:#1d4ed8}
.form-aksi .cek-risiko-2fa span{line-height:1.45}
.aksi-baris{display:flex;gap:9px;flex-wrap:wrap;margin-top:12px}
.saring{display:flex;gap:8px;flex-wrap:wrap;margin-top:18px}
.saring a{font-size:13px;font-weight:800;padding:8px 15px;border-radius:999px;border:1px solid var(--garis);background:var(--kartu);color:var(--teks)}
.saring a.aktif{background:var(--biru);border-color:var(--biru);color:#fff}
nav[aria-label="Pagination"]{margin-top:18px;font-size:13px}
nav[aria-label="Pagination"] a,nav[aria-label="Pagination"] span{color:var(--biru)}
.latar-drawer{display:none}
.raka-bundaran{position:fixed;right:22px;bottom:22px;z-index:58;display:flex;align-items:center;gap:10px;background:var(--kartu);border:1px solid var(--garis);border-radius:999px;padding:7px 16px 7px 7px;box-shadow:0 16px 40px rgba(30,64,175,.22);font-size:13px;font-weight:800;color:var(--ink)}
.raka-bundaran img{width:46px;height:46px;border-radius:999px;object-fit:cover;object-position:center;background:#bae6fd}.raka-bundaran-wrap{position:relative;flex:none;display:block}.raka-bundaran-titik{position:absolute;right:0;bottom:0;width:12px;height:12px;border-radius:999px;background:#4ade80;border:2px solid var(--kartu)}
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

/* ===== Sistem desktop admin 30 Des 2026: satu layout semua tab ===== */
.shell{grid-template-columns:248px minmax(0,1fr)}
.sidebar{overflow-y:auto;overflow-x:hidden;min-width:0}
.sidebar nav{min-width:0}
.nav-item{min-width:0}.nav-item .hitung{flex:none}
.utama{width:100%;max-width:1600px;margin-inline:auto;padding:32px clamp(20px,3vw,44px) 64px;min-width:0}
.subjudul{max-width:780px}
.kabar,.catatan{width:100%}
.kepala-atas{align-items:center;flex-wrap:wrap}
.kepala-atas>div:first-child{flex:1 1 320px;min-width:0}
.kepala-atas .cari{flex:0 1 480px;width:auto;margin-left:auto}
.kepala-atas>a.tombol{margin-left:auto;flex:none}
/* Bar filter dan cari: semua kontrol muat, tidak terpotong kanan. */
.cari{width:100%;max-width:100%;min-width:0;flex-wrap:wrap;border-radius:20px;padding:10px 12px;gap:10px}
.cari label{display:flex;align-items:center;gap:8px;flex:0 1 auto;min-width:0;font-size:12.5px;font-weight:800;color:var(--redup)}
.cari select,.cari input[type=date]{min-height:44px;max-width:100%;border:1px solid var(--garis);border-radius:12px;background:var(--isian);color:var(--ink);font:inherit;font-size:13.5px;font-weight:650;padding:9px 12px;outline:none}
.cari input[type=search],.cari>input:not([type=hidden]){flex:1 1 220px;min-width:0;min-height:44px;border:1px solid var(--garis);border-radius:12px;background:var(--isian);padding:9px 14px}
.cari button{flex:none;min-height:44px;padding:10px 20px}
.cari select:focus,.cari input:focus{border-color:var(--langit);box-shadow:0 0 0 3px rgba(125,211,252,.35)}
/* Grid kartu daftar semua tab: toko, produk, pengguna, sengketa, moderasi. */
@media(min-width:1100px){
  section.kartu:has(article.laporan){display:grid;grid-template-columns:repeat(auto-fill,minmax(380px,1fr));gap:14px;align-items:start}
  section.kartu:has(article.laporan)>.kepala,section.kartu:has(article.laporan)>nav,
  section.kartu:has(article.laporan)>.kosong,section.kartu:has(article.laporan)>p{grid-column:1/-1}
  section.kartu:has(article.laporan)>.isi-bagian{display:contents}
  section.kartu:has(article.laporan)>.isi-bagian[hidden]{display:none}
  section.kartu:has(article.laporan) article.laporan{margin-top:0;min-width:0}
  .form-aksi{grid-template-columns:repeat(auto-fit,minmax(250px,1fr))}
  .form-aksi .cek,.form-aksi>div{grid-column:1/-1}
  .kolom{grid-template-columns:minmax(0,1.6fr) minmax(0,1fr)}
}
/* Kartu daftar dan tindakan: hierarki jelas, tombol tidak bertumpuk aneh. */
.laporan{min-width:0;overflow-wrap:anywhere}
.laporan .isi{font-size:16px}
.laporan details.rincian>summary{min-height:44px}
.laporan details.aksi-detail{display:inline-block;vertical-align:top;margin:12px 8px 0 0;max-width:100%}
.laporan details.aksi-detail[open]{display:block;margin-right:0}
.laporan .form-aksi{background:var(--isian)}
.baris{flex-wrap:wrap}
.raka-kosong-img{width:112px;height:112px;border-radius:999px;object-fit:cover;background:#bae6fd;border:3px solid var(--garis)}
/* Kartu akun bawah sidebar: semua di dalam sidebar. */
.sidebar-kaki{width:100%;max-width:100%;min-width:0;overflow:hidden;flex:none;box-sizing:border-box}
.sidebar-kaki .nama{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.sidebar-kaki .peran{overflow-wrap:anywhere;line-height:1.45}
.sidebar-kaki-aksi{display:flex;flex-wrap:wrap;gap:6px;margin-top:12px;align-items:center}
.sidebar-kaki-aksi form{display:inline-flex;margin:0}
.sidebar-kaki .kaki-tombol{display:inline-flex;align-items:center;justify-content:center;min-height:38px;padding:7px 12px;border:1px solid var(--garis);border-radius:999px;background:var(--kartu);color:var(--biru-tua);font:inherit;font-size:12px;font-weight:850;cursor:pointer;margin:0}
body.gelap .sidebar-kaki .kaki-tombol{color:var(--langit)}
.sidebar-kaki .kaki-keluar{width:100%;margin-top:8px;background:linear-gradient(135deg,#1e40af,#1d4ed8);border-color:#1d4ed8;color:#fff}
.raka-buka-sidebar{width:100%;min-height:46px;margin-top:14px;border:0;border-radius:14px;background:linear-gradient(135deg,#172554,#1d4ed8);color:#fff;font:inherit;font-size:13px;font-weight:850;cursor:pointer;box-shadow:0 10px 24px rgba(30,64,175,.25)}
.tema-toggle{margin-left:auto;flex:none;min-height:44px;padding:9px 15px;border:1px solid var(--garis);border-radius:999px;background:var(--kartu);color:var(--ink);font:inherit;font-size:12.5px;font-weight:850;cursor:pointer;box-shadow:var(--bayang)}
/* Panel kanan full AI Raka semua tab desktop. */
.raka-panel-kanan{display:none;background:var(--kartu);border-left:1px solid var(--garis);min-width:0}
body.raka-terbuka .raka-panel-kanan{display:flex;flex-direction:column;position:sticky;top:0;height:100dvh;overflow:hidden}
@media(min-width:1025px){body.raka-terbuka .shell{grid-template-columns:248px minmax(0,1fr) 392px}}
@media(max-width:1024px){
  body.raka-terbuka .raka-panel-kanan{position:fixed;top:0;right:0;bottom:0;width:min(420px,94vw);z-index:80;box-shadow:-24px 0 60px rgba(11,22,38,.35)}
}
@media(max-width:860px){.raka-buka-sidebar{display:none}}
.raka-panel-kepala{background:linear-gradient(135deg,#172554,#1e40af 72%,#1d4ed8);color:#fff;padding:16px 18px;display:flex;gap:12px;align-items:center;flex:none}
.raka-panel-kepala img{width:46px;height:46px;border-radius:999px;object-fit:cover;background:#bae6fd;border:2px solid rgba(125,211,252,.7);flex:none}
.raka-panel-kepala .judul{flex:1;min-width:0}
.raka-panel-kepala h2{font-size:16px;color:#fff}
.raka-panel-kepala p{font-size:12px;color:#bfdbfe;line-height:1.45;margin-top:2px;overflow-wrap:anywhere}
.raka-panel-tutup{flex:none;width:40px;height:40px;border-radius:12px;border:1px solid rgba(255,255,255,.35);background:rgba(255,255,255,.14);color:#fff;font:inherit;font-size:16px;font-weight:850;cursor:pointer}
.raka-panel-isi{flex:1;overflow-y:auto;padding:16px 18px;display:grid;gap:14px;align-content:start;min-height:0}
.raka-panel-blok{border:1px solid var(--garis);border-radius:16px;background:var(--isian);padding:14px}
.raka-panel-blok h3{font-size:13px;color:var(--ink);margin-bottom:8px}
.raka-panel-blok p{font-size:13px;line-height:1.65;color:var(--teks);overflow-wrap:anywhere;white-space:pre-wrap}
.raka-panel-stat{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.raka-panel-stat div{border:1px solid var(--garis);border-radius:14px;background:var(--kartu);padding:12px}
.raka-panel-stat b{display:block;font-family:Sora,sans-serif;font-size:20px;color:var(--ink)}
.raka-panel-stat span{font-size:11.5px;font-weight:750;color:var(--redup);line-height:1.4}
.raka-panel-usul{display:grid;gap:8px}
.raka-panel-usul a{display:block;border:1px solid var(--garis);border-radius:12px;background:var(--kartu);padding:10px 12px;font-size:12.5px;line-height:1.55;color:var(--teks);overflow-wrap:anywhere}
.raka-panel-usul a b{color:var(--biru)}
body.gelap .raka-panel-usul a b{color:var(--langit)}
.raka-panel-chip{display:flex;gap:7px;flex-wrap:wrap}
.raka-panel-chip button{min-height:38px;padding:8px 12px;border-radius:999px;border:1px solid var(--garis);background:var(--kartu);color:var(--teks);font:inherit;font-size:12px;font-weight:800;cursor:pointer}
.raka-panel-pesan{display:grid;gap:10px}
.raka-panel-gelembung{max-width:94%;padding:12px 14px;border-radius:16px;border:1px solid var(--garis);background:var(--isian);font-size:13px;line-height:1.65;color:var(--teks);overflow-wrap:anywhere;white-space:pre-wrap}
.raka-panel-gelembung.saya{justify-self:end;background:linear-gradient(135deg,#1e40af,#1d4ed8);color:#fff;border-color:#1d4ed8}
.raka-panel-status{min-height:20px;font-size:12px;font-weight:750;color:var(--redup);padding:0 18px;flex:none}
.raka-panel-form{display:flex;gap:9px;align-items:center;padding:12px 16px 16px;border-top:1px solid var(--garis);background:var(--kartu);flex:none}
.raka-panel-form textarea{flex:1;min-width:0;min-height:48px;max-height:110px;resize:none;border:1px solid var(--garis);border-radius:999px;background:var(--isian);color:var(--ink);font:inherit;font-size:13.5px;line-height:1.45;padding:13px 16px;outline:none}
.raka-panel-form textarea:focus{border-color:var(--langit);box-shadow:0 0 0 3px rgba(125,211,252,.35)}
.raka-panel-form button{flex:none;min-height:48px}
.raka-panel-penuh{display:block;text-align:center;font-size:12.5px;font-weight:850;color:var(--biru);padding:4px}
body.gelap .raka-panel-penuh{color:var(--langit)}
@media(max-width:860px){
  .utama{max-width:100%;padding:16px 14px 96px}
  .kepala-atas .cari{flex:1 1 100%;width:100%;margin-left:0}
  .cari label{flex:1 1 140px}.cari select,.cari input[type=date]{flex:1;min-width:0}
  .statistik{grid-template-columns:1fr 1fr}
}

/* Halaman form panjang: grid dua kolom desktop, tutup buka tetap. */
@media(min-width:1400px){
  body.admin-operasional main.utama,body.admin-profil main.utama,body.admin-sistem main.utama,
  body.admin-pengumuman main.utama,body.admin-ai:not(.admin-ai-chat) main.utama{display:grid;grid-template-columns:1fr 1fr;gap:16px;align-items:start}
  body.admin-operasional main.utama>*,body.admin-profil main.utama>*,body.admin-sistem main.utama>*,
  body.admin-pengumuman main.utama>*,body.admin-ai:not(.admin-ai-chat) main.utama>*{min-width:0}
  body.admin-operasional main.utama>.eyebrow,body.admin-operasional main.utama>h1,body.admin-operasional main.utama>.subjudul,
  body.admin-profil main.utama>.eyebrow,body.admin-profil main.utama>h1,body.admin-profil main.utama>.subjudul,
  body.admin-sistem main.utama>.eyebrow,body.admin-sistem main.utama>h1,body.admin-sistem main.utama>.subjudul,
  body.admin-pengumuman main.utama>.eyebrow,body.admin-pengumuman main.utama>h1,body.admin-pengumuman main.utama>.subjudul,
  body.admin-ai main.utama>.eyebrow,body.admin-ai main.utama>h1,body.admin-ai main.utama>.subjudul,
  main.utama>.kabar,main.utama>.catatan,main.utama>.statistik,main.utama>.alat-bagian,main.utama>.kepala-atas{grid-column:1/-1}
  body.admin-operasional main.utama>.kartu,body.admin-profil main.utama>.kartu,body.admin-sistem main.utama>.kartu,
  body.admin-pengumuman main.utama>.kartu,body.admin-ai:not(.admin-ai-chat) main.utama>.kartu{margin-top:0}
}
.cari label{flex-direction:column;align-items:stretch;gap:5px}
.cari label select,.cari label input[type=date]{width:100%}
@media(max-width:860px){.cari label{flex:1 1 140px}}

/* Bundaran Raka: avatar utuh, titik aktif rapi, label jelas. */
.raka-bundaran{padding:6px 18px 6px 6px;gap:11px;border-radius:999px;background:linear-gradient(135deg,var(--kartu),var(--langit-lembut));border:1px solid var(--garis)}
.raka-bundaran img{width:48px;height:48px;object-fit:cover;object-position:center;border:2px solid #fff;box-shadow:0 6px 16px rgba(30,64,175,.2)}
body.gelap .raka-bundaran img{border-color:rgba(125,211,252,.55)}
.raka-bundaran-titik{right:1px;bottom:1px;width:13px;height:13px;border:2.5px solid var(--kartu);z-index:1}
.raka-bundaran span:last-child{font-size:13.5px;letter-spacing:.01em}
@media(max-width:860px){.raka-bundaran{padding:5px}.raka-bundaran img{width:54px;height:54px}}

/* Elemen melayang HP: tidak terpotong tepi, tidak menimpa composer. */
@media(max-width:860px){
  .raka-bundaran{right:max(14px,env(safe-area-inset-right));bottom:max(14px,env(safe-area-inset-bottom));max-width:calc(100vw - 28px)}
  body.admin-ai .raka-bundaran{display:none}
  .utama{padding-bottom:110px}
}

body.raka-terbuka .raka-bundaran{display:none}
.kepala{flex-wrap:wrap}.kepala .judul{min-width:150px}
.cari>button{flex:none}
.cari .lp-tanggal-pill{background:linear-gradient(180deg,#fff,#eef6ff);color:#172554;border:1px solid #bfdbfe;min-height:44px;padding:8px 11px}
body.gelap .cari .lp-tanggal-pill{background:linear-gradient(180deg,#16233c,#101c31);color:#e9effa;border-color:#2a4a7f}
.cari .lp-tanggal-fallback-tombol{background:transparent;color:#1d4ed8;padding:8px 2px;min-height:44px}
body.gelap .cari .lp-tanggal-fallback-tombol{color:#7dd3fc}
.eyebrow{width:max-content;max-width:100%}

@media(max-width:860px){
  .shell{grid-template-columns:minmax(0,1fr)}
  body.raka-terbuka .shell{grid-template-columns:minmax(0,1fr)}
  .utama{width:100%;max-width:100%}
}

/* ===== Poles kartu akun sidebar + panel full AI Raka pola Nara 30 Des 2026 ===== */
.sidebar-kaki{padding:14px;border-radius:20px;background:linear-gradient(160deg,rgba(255,255,255,.82),rgba(227,242,253,.62));border:1px solid rgba(255,255,255,.9);box-shadow:0 12px 28px rgba(30,64,175,.12);backdrop-filter:blur(8px)}
body.gelap .sidebar-kaki{background:linear-gradient(160deg,rgba(125,211,252,.16),rgba(23,37,84,.55));border-color:rgba(125,211,252,.28);box-shadow:0 12px 28px rgba(0,0,0,.35)}
.kaki-identitas{display:flex;align-items:center;gap:11px;min-width:0}
.kaki-avatar{flex:none;width:42px;height:42px;border-radius:14px;display:grid;place-items:center;font-family:Sora,sans-serif;font-size:15px;font-weight:850;color:#fff;background:linear-gradient(135deg,#1e40af,#1d4ed8 60%,#38bdf8);box-shadow:0 8px 18px rgba(29,78,216,.35);position:relative}
.kaki-avatar::after{content:"";position:absolute;right:-2px;bottom:-2px;width:11px;height:11px;border-radius:999px;background:#4ade80;border:2.5px solid #eaf4fe}
body.gelap .kaki-avatar::after{border-color:#16305c}
.kaki-siapa{flex:1;min-width:0}
.sidebar-kaki .nama{font-size:14px;line-height:1.3}
.sidebar-kaki .peran{margin-top:1px;font-size:11.5px;font-weight:750;letter-spacing:.02em}
.sidebar-kaki-aksi{display:grid;grid-template-columns:auto minmax(0,1fr);gap:7px;margin-top:13px;align-items:stretch}
.kaki-bahasa{display:flex;padding:3px;gap:2px;border:1px solid var(--garis);border-radius:999px;background:rgba(255,255,255,.65)}
body.gelap .kaki-bahasa{background:rgba(11,22,38,.45)}
.kaki-bahasa form{display:flex}
.sidebar-kaki .kaki-bahasa .kaki-tombol{min-height:34px;min-width:36px;padding:6px 9px;border:0;background:transparent;color:var(--redup);box-shadow:none}
.sidebar-kaki .kaki-bahasa .kaki-tombol.aktif{background:linear-gradient(135deg,#1e40af,#1d4ed8);color:#fff;box-shadow:0 6px 14px rgba(29,78,216,.35)}
.sidebar-kaki .kaki-tema{display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:42px;min-width:0;padding:8px 9px;font-size:12px;border-radius:999px;border:1px solid var(--garis);background:rgba(255,255,255,.75);color:var(--biru-tua);font:inherit;font-size:12px;font-weight:850;cursor:pointer;white-space:nowrap;transition:transform .16s ease,background .16s ease}
body.gelap .sidebar-kaki .kaki-tema{background:rgba(125,211,252,.14);color:var(--langit)}
.sidebar-kaki .kaki-tema:hover{transform:translateY(-1px)}
.kaki-tema svg{width:16px;height:16px;flex:none}
.sidebar-kaki .kaki-keluar{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;min-height:42px;margin-top:8px;border-radius:14px;font-size:12.5px;box-shadow:0 10px 22px rgba(30,64,175,.28);transition:transform .16s ease}
.sidebar-kaki .kaki-keluar:hover{transform:translateY(-1px)}
.kaki-keluar svg{width:16px;height:16px;flex:none}
@media(max-width:860px){.sidebar-kaki{padding:13px}.kaki-avatar{width:40px;height:40px}}
@media(prefers-reduced-motion:reduce){.sidebar-kaki .kaki-tema,.sidebar-kaki .kaki-keluar{transition:none}}

/* Panel Raka: pola panel Nara, identitas admin. */
.raka-panel-kanan{position:relative;background:var(--bg2)}
.raka-panel-kepala{padding:14px 16px;gap:11px;background:linear-gradient(135deg,#172554,#1e40af 70%,#1d4ed8)}
.raka-panel-avatar-wrap{position:relative;flex:none}
.raka-panel-kepala img{width:46px;height:46px;border:2px solid rgba(125,211,252,.85)}
.raka-panel-titik{position:absolute;right:0;bottom:0;width:13px;height:13px;border-radius:999px;background:#4ade80;border:2.5px solid #1e40af}
.raka-panel-kepala h2{display:flex;align-items:center;gap:8px;font-size:16px;white-space:nowrap}
.raka-panel-aktif{font-family:'Plus Jakarta Sans',sans-serif;font-size:10.5px;font-weight:850;letter-spacing:.04em;padding:3px 9px;border-radius:999px;background:rgba(74,222,128,.2);color:#86efac;border:1px solid rgba(74,222,128,.45)}
.raka-panel-kepala p{font-size:11.5px;color:#bae6fd;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.raka-panel-aksi-bar{display:flex;gap:6px;flex:none;align-items:center}
.raka-panel-aksi{display:inline-flex;align-items:center;justify-content:center;min-height:36px;padding:7px 11px;border-radius:999px;border:1px solid rgba(255,255,255,.35);background:rgba(255,255,255,.1);color:#fff;font:inherit;font-size:12px;font-weight:850;cursor:pointer;text-decoration:none;white-space:nowrap}
.raka-panel-aksi:hover,.raka-panel-aksi[aria-expanded="true"]{background:#fff;color:#172554}
.raka-panel-aksi.ikon{width:36px;padding:0}
.raka-panel-aksi svg{width:16px;height:16px}
.raka-panel-daftar{position:absolute;inset:74px 12px 12px;z-index:6;display:flex;flex-direction:column;gap:10px;padding:14px;border:1px solid var(--garis);border-radius:18px;background:var(--kartu);color:var(--ink);box-shadow:0 22px 50px rgba(23,37,84,.28)}
.raka-panel-daftar[hidden]{display:none}
.raka-panel-daftar-kepala{display:flex;align-items:flex-start;justify-content:space-between;gap:12px}
.raka-panel-daftar-kepala h3{font-size:15px}
.raka-panel-daftar-kepala p{font-size:12px;color:var(--redup);margin-top:2px}
.raka-panel-daftar-isi{overflow-y:auto;display:grid;gap:4px;align-content:start}
.raka-panel-chat-item{display:block;width:100%;text-align:left;border:0;background:transparent;border-radius:13px;padding:10px 11px;cursor:pointer;color:var(--ink);font:inherit}
.raka-panel-chat-item:hover{background:var(--langit-lembut)}
.raka-panel-chat-item.aktif{background:var(--langit-lembut)}
.raka-panel-chat-item b{display:block;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.raka-panel-chat-item span{display:block;font-size:11.5px;color:var(--redup);margin-top:2px}
.raka-panel-isi{padding:16px;gap:12px;background:linear-gradient(180deg,var(--bg2),var(--bg))}
.raka-panel-pesan{gap:12px}
.raka-panel-baris{display:flex;gap:9px;max-width:94%;align-items:flex-start}
.raka-panel-baris.saya{align-self:flex-end;flex-direction:row-reverse}
.raka-panel-baris .avatar-raka{flex:none;width:34px;height:34px;border-radius:999px;object-fit:cover;background:#bae6fd;border:1px solid var(--garis);margin-top:2px}
.raka-panel-gelembung{max-width:100%;padding:12px 14px;border-radius:6px 18px 18px 18px;background:var(--kartu);box-shadow:var(--bayang);white-space:normal}
.raka-panel-baris.saya .raka-panel-gelembung{border-radius:18px 6px 18px 18px;background:linear-gradient(135deg,#1e40af,#1d4ed8);color:#fff;border-color:#1d4ed8}
.raka-panel-gelembung p{margin:0 0 8px}.raka-panel-gelembung p:last-child{margin-bottom:0}
.raka-panel-gelembung ul,.raka-panel-gelembung ol{margin:0 0 8px;padding-left:19px}
.raka-panel-gelembung code{font-family:ui-monospace,monospace;font-size:12px;background:var(--langit-lembut);padding:1px 6px;border-radius:6px;overflow-wrap:anywhere}
.raka-panel-baris.saya .raka-panel-gelembung code{background:rgba(255,255,255,.2)}
.raka-panel-tabel-wrap{overflow-x:auto;margin:8px 0;border:1px solid var(--garis);border-radius:12px}
.raka-panel-tabel{border-collapse:collapse;width:100%;font-size:12.5px}
.raka-panel-tabel th,.raka-panel-tabel td{padding:8px 10px;border-bottom:1px solid var(--garis);text-align:left;white-space:nowrap}
.raka-panel-tabel th{background:var(--langit-lembut);color:var(--biru-tua)}
body.gelap .raka-panel-tabel th{color:var(--langit)}
.raka-panel-kutipan{border-left:3px solid var(--langit);background:var(--isian);border-radius:0 10px 10px 0;padding:8px 10px;font-size:12px;color:var(--redup);margin-bottom:8px;overflow-wrap:anywhere}
.raka-panel-baris.saya .raka-panel-kutipan{background:rgba(255,255,255,.16);color:#dbeafe;border-color:#7dd3fc}
.raka-panel-kutipan b{display:block;font-size:10.5px;text-transform:uppercase;letter-spacing:.05em;margin-bottom:2px}
.raka-panel-aksi-pesan{display:flex;flex-wrap:wrap;gap:4px;margin-top:9px}
.raka-panel-aksi-pesan button{border:0;background:transparent;color:var(--biru);font:inherit;font-size:11.5px;font-weight:850;padding:5px 7px;border-radius:8px;cursor:pointer}
body.gelap .raka-panel-aksi-pesan button{color:var(--langit)}
.raka-panel-aksi-pesan button:hover{background:var(--langit-lembut)}
.raka-panel-baris.saya .raka-panel-aksi-pesan button{color:#bfdbfe}
.raka-panel-lampiran{display:inline-block;margin-top:8px;font-size:12px;font-weight:850;color:var(--biru);text-decoration:underline}
.raka-panel-baris.saya .raka-panel-lampiran{color:#fff}
.raka-panel-grafik{margin-top:10px;border:1px solid var(--garis);border-radius:14px;background:var(--isian);padding:12px}
.raka-panel-grafik h4{font-size:12px;margin-bottom:8px;color:var(--ink)}
.raka-panel-grafik svg{width:100%;height:auto;display:block}
.raka-panel-kaki{flex:none;border-top:1px solid var(--garis);background:var(--kartu);padding:11px 14px calc(12px + env(safe-area-inset-bottom,0px))}
.raka-panel-chip{display:flex;gap:6px;flex-wrap:nowrap;overflow-x:auto;padding:0 0 10px;scrollbar-width:none}
.raka-panel-chip::-webkit-scrollbar{display:none}
.raka-panel-chip button{flex:none;min-height:36px;background:var(--isian)}
.raka-panel-chip button:hover{background:var(--langit-lembut);border-color:var(--langit)}
.raka-panel-konteks-chip{display:flex;align-items:center;gap:8px;margin-bottom:9px;padding:8px 12px;border-radius:999px;background:var(--langit-lembut);font-size:12px;font-weight:750;color:var(--teks)}
.raka-panel-konteks-chip[hidden]{display:none}
.raka-panel-konteks-chip span{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.raka-panel-konteks-chip button{border:0;background:none;color:var(--biru);font:inherit;font-size:12px;font-weight:850;cursor:pointer;flex:none}
body.gelap .raka-panel-konteks-chip button{color:var(--langit)}
.raka-panel-balas-bar{display:flex;align-items:center;gap:10px;margin-bottom:9px;padding:9px 12px;border-radius:14px;background:var(--langit-lembut);font-size:12.5px;color:var(--teks)}
.raka-panel-balas-bar[hidden]{display:none}
.raka-panel-balas-bar span{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.raka-panel-balas-bar button{border:0;background:none;color:var(--biru);font:inherit;font-weight:850;cursor:pointer;flex:none}
body.gelap .raka-panel-balas-bar button{color:var(--langit)}
.raka-panel-lampiran-bar{display:flex;align-items:center;gap:10px;margin-bottom:9px;padding:9px 12px;border:1px dashed var(--langit);border-radius:14px;font-size:12.5px;font-weight:750;color:var(--teks);overflow-wrap:anywhere}
.raka-panel-lampiran-bar[hidden]{display:none}
.raka-panel-lampiran-bar span{flex:1;min-width:0}
.raka-panel-lampiran-bar button{border:0;background:none;color:var(--biru);font:inherit;font-weight:850;cursor:pointer;flex:none}
body.gelap .raka-panel-lampiran-bar button{color:var(--langit)}
.raka-panel-form{display:flex;gap:8px;align-items:center;padding:0;border:0;background:transparent}
.raka-panel-form textarea{flex:1;min-width:0;height:48px;min-height:48px;max-height:96px;overflow-y:auto;border-radius:24px;padding:13px 16px;background:var(--isian);line-height:1.35}
.raka-panel-ikon{flex:none;width:44px;height:44px;border-radius:999px;border:1px solid var(--garis);background:var(--isian);color:var(--biru-tua);display:grid;place-items:center;cursor:pointer;padding:0}
body.gelap .raka-panel-ikon{color:var(--langit)}
.raka-panel-ikon:hover{background:var(--langit-lembut)}
.raka-panel-ikon.merekam{background:linear-gradient(135deg,#1e40af,#1d4ed8);color:#fff;border-color:#1d4ed8}
.raka-panel-ikon svg{width:19px;height:19px}
.raka-panel-ikon:disabled,.raka-panel-form button:disabled{opacity:.55;cursor:not-allowed}
.raka-panel-form .kirim{flex:none;min-height:48px;padding:0 20px;border:0;border-radius:999px;background:linear-gradient(135deg,#1e40af,#1d4ed8);color:#fff;font:inherit;font-size:13px;font-weight:850;cursor:pointer;box-shadow:0 10px 22px rgba(29,78,216,.3)}
.raka-panel-catatan{margin-top:9px;font-size:11px;line-height:1.5;color:var(--redup)}
.raka-panel-status{padding:0 2px;min-height:0}
.raka-panel-status:not(:empty){padding:8px 2px 0}
.raka-panel-alat{display:grid;gap:10px;margin-top:2px}
.raka-panel-alat details{border:1px solid var(--garis);border-radius:16px;background:var(--kartu);overflow:hidden}
.raka-panel-alat summary{cursor:pointer;list-style:none;padding:13px 15px;font-size:13px;font-weight:850;color:var(--ink);display:flex;align-items:center;gap:8px}
.raka-panel-alat summary::-webkit-details-marker{display:none}
.raka-panel-alat summary::after{content:"";margin-left:auto;width:8px;height:8px;border-right:2px solid currentColor;border-bottom:2px solid currentColor;transform:rotate(45deg);transition:transform .2s ease}
.raka-panel-alat details[open] summary::after{transform:rotate(225deg)}
.raka-panel-alat-isi{padding:0 15px 15px;display:grid;gap:10px}
.raka-panel-alat label{display:grid;gap:6px;font-size:12px;font-weight:800;color:var(--redup)}
.raka-panel-alat input[type=number],.raka-panel-alat input[type=date]{width:100%;min-height:44px;border:1px solid var(--garis);border-radius:12px;background:var(--isian);color:var(--ink);font:inherit;padding:9px 12px}
.raka-panel-alat .baris-dua{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.raka-panel-alat .cek{display:flex;align-items:center;gap:8px;font-size:12.5px;color:var(--teks)}
.raka-panel-unduh{display:flex;gap:8px;flex-wrap:wrap}
.raka-panel-unduh a,.raka-panel-unduh button{display:inline-flex;align-items:center;min-height:40px;padding:8px 14px;border-radius:999px;border:1px solid var(--garis);background:var(--isian);color:var(--biru-tua);font:inherit;font-size:12px;font-weight:850;cursor:pointer;text-decoration:none}
body.gelap .raka-panel-unduh a,body.gelap .raka-panel-unduh button{color:var(--langit)}
@media(max-width:480px){.raka-panel-kepala{padding:12px}.raka-panel-kepala img{width:40px;height:40px}.raka-panel-aksi{padding:7px 9px}.raka-panel-daftar{inset:68px 8px 8px}.raka-panel-alat .baris-dua{grid-template-columns:1fr}}
@media(prefers-reduced-motion:reduce){.raka-panel-alat summary::after{transition:none}}


/* Sidebar admin tutup buka seperti sisi penjual, keadaan tersimpan */
#alih-sidebar{display:none}
@media(min-width:861px){
#alih-sidebar{display:grid;place-items:center;position:absolute;top:20px;right:14px;width:34px;height:34px;border:1px solid var(--garis);border-radius:10px;background:var(--kartu);color:var(--biru);cursor:pointer;z-index:2}
#alih-sidebar svg{width:18px;height:18px;transition:transform .25s ease}
.sidebar{position:sticky}
.shell{transition:grid-template-columns .3s cubic-bezier(.22,1,.36,1)}
html.sidebar-admin-tertutup .shell{grid-template-columns:76px minmax(0,1fr)}
html.sidebar-admin-tertutup body.raka-terbuka .shell{grid-template-columns:76px minmax(0,1fr) 392px}
html.sidebar-admin-tertutup .sidebar{padding:22px 10px}
html.sidebar-admin-tertutup .logo,html.sidebar-admin-tertutup .logo-sub,html.sidebar-admin-tertutup .nav-label,html.sidebar-admin-tertutup .raka-buka-sidebar,html.sidebar-admin-tertutup .kaki-siapa,html.sidebar-admin-tertutup .sidebar-kaki-aksi,html.sidebar-admin-tertutup .kaki-keluar{display:none}
html.sidebar-admin-tertutup #alih-sidebar{position:static;margin:0 auto 10px}
html.sidebar-admin-tertutup #alih-sidebar svg{transform:rotate(180deg)}
html.sidebar-admin-tertutup .nav-item{justify-content:center;gap:0;font-size:0;padding:11px 0;position:relative}
html.sidebar-admin-tertutup .nav-item:hover{transform:none}
html.sidebar-admin-tertutup .nav-item svg{width:20px;height:20px}
html.sidebar-admin-tertutup .nav-item .hitung{position:absolute;top:2px;right:2px;margin:0;min-width:18px;padding:0 4px;font-size:10px;line-height:16px}
html.sidebar-admin-tertutup .sidebar-kaki{padding:12px 6px}
html.sidebar-admin-tertutup .kaki-identitas{justify-content:center}
}
/* Bar filter lurus sejajar */
.cari{align-items:end}
.cari>label{display:flex;flex-direction:column;align-items:stretch;gap:6px;justify-content:flex-end}
.cari>label>select,.cari>label>input,.cari>label>.lp-tanggal-pill{height:44px;min-height:44px;box-sizing:border-box}
.cari>input[type=search],.cari>input:not([type=hidden]){height:44px;box-sizing:border-box;align-self:flex-end}
.cari>button{height:44px;box-sizing:border-box;align-self:flex-end;display:inline-flex;align-items:center;justify-content:center}
/* Grid kartu tidak meregang, tombol sejajar */
section.kartu:has(article.laporan){align-items:start}
.aksi-baris{align-items:stretch}
.aksi-baris .tombol,.aksi-baris details.aksi-detail>summary{min-height:42px;display:inline-flex;align-items:center}
.laporan details.aksi-detail{margin-top:12px}
/* Bundaran tidak terpotong */
.raka-bundaran{right:max(18px,env(safe-area-inset-right));bottom:max(18px,env(safe-area-inset-bottom));max-width:calc(100vw - 36px)}
/* Pagination */
.paginasi{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin:16px 0 0;font-size:13px}
#audit-daftar{height:auto;min-height:0;align-self:start}
#audit-daftar .paginasi{margin-top:14px;padding-top:14px;border-top:1px solid var(--garis)}
.paginasi-info{color:var(--redup);margin-right:auto;font-weight:650}
.paginasi a,.paginasi span.halaman{display:inline-flex;align-items:center;gap:5px;min-height:38px;padding:7px 12px;border:1px solid var(--garis);border-radius:10px;background:var(--kartu);color:var(--ink);font-weight:700}
.paginasi span.halaman.aktif{background:var(--biru);border-color:var(--biru);color:#fff}
.paginasi span.halaman.mati{opacity:.45}
.paginasi svg{width:16px;height:16px;flex:none}
nav[role="navigation"] svg{width:18px;height:18px}
/* Kartu produk bergambar */
.produk-foto{width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:16px;border:1px solid var(--garis);background:var(--isian);margin-bottom:12px}
.produk-aksi{display:flex;gap:9px;flex-wrap:wrap;align-items:stretch;margin-top:12px}
.produk-aksi details{flex:1 1 140px;margin:0}
.produk-aksi details>summary{width:100%;justify-content:center;min-height:42px;box-sizing:border-box}
.produk-aksi .form-aksi{margin-top:10px}

/* Grid produk bergambar: area scroll sendiri, halaman tidak terlalu panjang */
section.kartu:has(.produk-foto){display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:14px;align-items:start;max-height:min(74vh,920px);overflow-y:auto;overscroll-behavior:contain;scrollbar-width:thin;scrollbar-color:#7dd3fc transparent;padding-right:18px}
section.kartu:has(.produk-foto)::-webkit-scrollbar{width:8px}
section.kartu:has(.produk-foto)::-webkit-scrollbar-thumb{background:linear-gradient(180deg,#7dd3fc,#1d4ed8);border-radius:999px}
section.kartu:has(.produk-foto)::-webkit-scrollbar-track{background:transparent}
section.kartu:has(.produk-foto) article.laporan{margin-top:0;min-width:0}
section.kartu:has(.produk-foto) .paginasi,section.kartu:has(.produk-foto)>nav{grid-column:1/-1;position:sticky;bottom:0;background:var(--kartu);padding:10px 4px;margin:0}
@media(max-width:860px){section.kartu:has(.produk-foto){grid-template-columns:1fr;max-height:70vh}}

/* Form tindakan ringkas: tidak memanjangkan kartu berlebihan */
.form-aksi{gap:10px;padding:14px}
.form-aksi label{display:grid;gap:6px}
.form-aksi select{width:100%}
@media(min-width:861px){
.form-aksi{grid-template-columns:1fr 1fr;align-items:end}
.form-aksi .cek{grid-column:1/-1}
.form-aksi>div{grid-column:1/-1;display:flex;justify-content:flex-end}
}
.form-aksi .tombol{min-height:42px}

/* Daftar panjang admin: area scroll sendiri, scrollbar rapi */
.daftar-scroll{max-height:min(62vh,560px);overflow-y:auto;overscroll-behavior:contain;scrollbar-width:thin;scrollbar-color:#7dd3fc transparent}
.daftar-scroll::-webkit-scrollbar{width:8px}
.daftar-scroll::-webkit-scrollbar-thumb{background:linear-gradient(180deg,#7dd3fc,#1d4ed8);border-radius:999px}
.daftar-scroll::-webkit-scrollbar-track{background:transparent}
.daftar-scroll>.kepala{position:sticky;top:-26px;background:var(--kartu);padding:8px 0 12px;z-index:2}
@media(max-width:860px){.daftar-scroll{max-height:58vh}.daftar-scroll>.kepala{top:-18px}}
/* Toko terbaru ringkasan: daftar scroll sendiri, scrollbar selalu terlihat rapi */
.toko-terbaru-scroll{max-height:min(46vh,312px);overflow-y:scroll;padding-right:10px;margin-top:4px;scrollbar-gutter:stable}
.toko-terbaru-scroll:focus-visible{outline:2px solid #7dd3fc;outline-offset:3px;border-radius:12px}
.toko-terbaru-scroll .baris:last-child{border-bottom:0}
@media(max-width:860px){.toko-terbaru-scroll{max-height:min(52vh,340px);padding-right:8px}}
/* Kelola Admin rapi: izin tab sejajar, form sejajar, undangan scroll sendiri */
.izin-tab-bungkus{grid-column:1/-1}
.izin-tab-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;grid-column:1/-1;width:100%;box-sizing:border-box}
.form-aksi>.izin-tab-grid{display:grid;justify-content:stretch}
.form-aksi>.izin-tab-bungkus,.form-aksi>.catatan,.form-aksi>.kabar{display:block;width:100%;box-sizing:border-box;text-align:left}
#pratinjau-izin-admin{text-align:left;margin-top:0}
.form-aksi .izin-tab-grid .cek{grid-column:auto;display:flex;align-items:center;gap:9px;padding:10px 12px;border:1px solid var(--garis);border-radius:12px;background:var(--isian);min-height:44px;box-sizing:border-box;cursor:pointer}
.form-aksi .izin-tab-grid .cek input[type=checkbox]{flex:none;width:18px;height:18px;margin:0;accent-color:#1d4ed8}
.form-aksi .izin-tab-grid .cek span{flex:1;min-width:0;line-height:1.35}
.form-admin-rapi{align-items:start}
.form-admin-rapi>label{align-content:start}
.form-admin-rapi>label>input,.form-admin-rapi>label>select{min-height:44px;box-sizing:border-box}
.undangan-scroll{max-height:min(54vh,440px);overflow-y:scroll;padding-right:10px;margin-top:6px;scrollbar-gutter:stable}
.undangan-scroll:focus-visible{outline:2px solid #7dd3fc;outline-offset:3px;border-radius:12px}
@media(max-width:860px){.izin-tab-grid{grid-template-columns:1fr 1fr}}
@media(max-width:640px){.izin-tab-grid{grid-template-columns:1fr 1fr}.form-aksi .izin-tab-grid .cek{padding:9px 10px}.undangan-scroll{max-height:min(58vh,420px);padding-right:8px}}
@media(max-width:380px){.izin-tab-grid{grid-template-columns:1fr}}
/* Kepastian 2FA dan Admin aktif sejajar sama tinggi */
.kelola-atas-grid{display:grid;grid-template-columns:minmax(300px,5fr) minmax(0,7fr);gap:20px;align-items:stretch;margin-top:20px}
.kelola-atas-grid>.kartu{margin-top:0;height:100%;box-sizing:border-box;display:flex;flex-direction:column}
.chip-2fa{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:16px}
.chip-2fa .badge{justify-content:center;text-align:center;min-height:36px;box-sizing:border-box;line-height:1.35}
.admin-aktif-scroll{flex:1;min-height:0;max-height:560px;overflow-y:scroll;padding-right:10px;scrollbar-gutter:stable}
.admin-aktif-scroll:focus-visible{outline:2px solid #7dd3fc;outline-offset:3px;border-radius:12px}
.admin-aktif-scroll .laporan:first-child{margin-top:14px}
.kartu-admin-aktif .laporan-atas{align-items:center}
.kartu-admin-aktif .laporan-atas .badge{min-height:28px;box-sizing:border-box}
.kartu-admin-aktif .rincian-grid{grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px 16px}
.kartu-admin-aktif .rincian-grid>div{min-width:0}
@media(max-width:980px){.kelola-atas-grid{grid-template-columns:1fr}.admin-aktif-scroll{max-height:min(62vh,520px)}}
@media(max-width:640px){.chip-2fa{grid-template-columns:1fr 1fr}.admin-aktif-scroll{padding-right:8px}}
/* Grid kartu admin rapi sama tinggi, scroll hanya area daftar */
.kartu-grid-rapi{display:grid;grid-template-columns:1fr 1fr;gap:20px;align-items:stretch;margin-top:20px}
.kartu-grid-rapi>.kartu{margin-top:0;height:100%;box-sizing:border-box;display:flex;flex-direction:column;min-width:0}
.kartu-grid-rapi .form-aksi{width:100%;box-sizing:border-box}
.profil-grid .form-aksi{grid-template-columns:1fr}
.profil-grid .sesi-scroll{max-height:208px;overflow-y:scroll;padding-right:8px;scrollbar-gutter:stable;margin-top:12px}
.profil-grid .sesi-scroll .baris{padding:10px 0}
.analitik-scroll{max-height:min(52vh,380px);overflow-y:scroll;padding-right:10px;scrollbar-gutter:stable;margin-top:4px}
.daftar-dalam-scroll{max-height:min(50vh,400px);overflow-y:scroll;padding-right:10px;scrollbar-gutter:stable;margin-top:6px}
.analitik-scroll:focus-visible,.daftar-dalam-scroll:focus-visible,.profil-grid .sesi-scroll:focus-visible{outline:2px solid #7dd3fc;outline-offset:3px;border-radius:12px}
@media(max-width:980px){.kartu-grid-rapi{grid-template-columns:1fr}.analitik-scroll{max-height:min(58vh,420px)}}
.daftar-pendek-scroll{max-height:min(36vh,280px)}
.roda-jam-label select{scroll-snap-type:y mandatory;text-align:center}
.roda-jam-ekspor{position:relative;display:grid;grid-template-columns:1fr auto 1fr;align-items:center;width:100%;box-sizing:border-box;padding:8px;border:1px solid var(--garis);border-radius:18px;background:linear-gradient(180deg,var(--kartu),var(--isian));overflow:hidden}
.roda-jam-ekspor::before{content:"";position:absolute;left:8px;right:8px;top:50%;height:38px;transform:translateY(-50%);border-radius:12px;background:linear-gradient(135deg,rgb(125 211 252/.28),rgb(29 78 216/.14));border:1px solid rgb(125 211 252/.55);pointer-events:none}
.roda-jam-ekspor::after{content:"";position:absolute;inset:0;background:linear-gradient(180deg,var(--kartu),transparent 32%,transparent 68%,var(--kartu));opacity:.72;pointer-events:none}
.roda-jam-ekspor select{position:relative;z-index:1;min-width:0;width:100%;height:96px;overflow-y:auto;scroll-snap-type:y mandatory;text-align:center;border:0;background:transparent;color:var(--ink);font:inherit;font-size:15px;font-weight:800;padding:29px 2px;scrollbar-width:none;outline:none;box-sizing:border-box}
.roda-jam-ekspor select::-webkit-scrollbar{display:none}
.roda-jam-ekspor select:focus-visible{box-shadow:inset 0 0 0 2px #7dd3fc;border-radius:12px}
.roda-jam-ekspor select option{height:38px;line-height:38px;padding:0;scroll-snap-align:center;background:transparent;color:var(--ink)}
.roda-jam-titik{position:relative;z-index:1;font-weight:900;color:var(--biru-tua)}
/* Popup kalender roda minimalist global, ketik tanggal inline tanpa overlay bawaan browser */
.lp-tanggal-bungkus{display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin-top:4px}
.lp-tanggal-pill{display:inline-flex;min-height:44px;align-items:center;gap:6px;border:1px solid #bfdbfe;border-radius:999px;background:linear-gradient(180deg,#fff,#eef6ff);color:#172554;padding:8px 11px;font:inherit;font-size:13px;font-weight:700;cursor:pointer;max-width:100%}
.lp-tanggal-pill .lp-tanggal-status{border-radius:999px;background:#1d4ed8;color:#fff;font-size:10.5px;font-weight:800;padding:2px 8px;white-space:nowrap}
.lp-tanggal-fallback-tombol{border:0;background:transparent;color:#1d4ed8;font:inherit;font-size:12px;font-weight:700;text-decoration:underline;cursor:pointer;padding:8px 2px;min-height:44px}
.lp-tanggal-ketik{width:150px;min-height:44px;border:1px solid #bfdbfe;border-radius:999px;background:var(--isian);color:var(--ink);font:inherit;font-size:13px;font-weight:700;padding:8px 14px;box-sizing:border-box}
.lp-tanggal-ketik[aria-invalid="true"]{border-color:#1e40af;box-shadow:0 0 0 3px rgb(125 211 252/.4)}
body.gelap .lp-tanggal-pill{background:linear-gradient(180deg,#16233c,#101c31);border-color:#2a4a7f;color:#e9effa}
.lp-roda-latar{position:fixed;inset:0;z-index:160;background:rgb(15 23 42/.48);backdrop-filter:blur(3px);display:flex;align-items:flex-end;justify-content:center}
.lp-roda-kotak{width:min(100%,460px);max-height:92vh;overflow:auto;border-radius:24px 24px 0 0;background:#fff;color:#172554;padding:18px 18px calc(18px + env(safe-area-inset-bottom));box-shadow:0 -18px 50px rgb(23 37 84/.28);box-sizing:border-box}
@media(min-width:640px){.lp-roda-latar{align-items:center;padding:20px}.lp-roda-kotak{border-radius:24px}}
body.gelap .lp-roda-kotak{background:#101c31;color:#e9effa}
.lp-roda-judul{font-weight:850;font-size:16px;margin:0}.lp-roda-sub{font-size:12.5px;color:#64748b;margin:2px 0 0}
.lp-roda-kolom{display:grid;grid-template-columns:1fr 1.35fr 1fr;gap:8px;margin-top:14px;position:relative}
.lp-roda-kolom::before{content:"";position:absolute;left:0;right:0;top:109px;height:44px;border-radius:14px;background:rgb(125 211 252/.22);border:1px solid rgb(29 78 216/.35);pointer-events:none;z-index:1}
.lp-roda-label{font-size:11px;font-weight:800;letter-spacing:.04em;text-transform:uppercase;color:#64748b;text-align:center;margin:0 0 4px}
.lp-roda{height:220px;overflow-y:auto;scroll-snap-type:y mandatory;scrollbar-width:none;padding:88px 0;mask-image:linear-gradient(180deg,transparent,#000 26%,#000 74%,transparent);-webkit-mask-image:linear-gradient(180deg,transparent,#000 26%,#000 74%,transparent);position:relative;z-index:2;box-sizing:border-box}
.lp-roda::-webkit-scrollbar{display:none}
.lp-roda:focus-visible{outline:2px solid #38bdf8;outline-offset:2px;border-radius:14px}
.lp-roda-item{height:44px;display:flex;align-items:center;justify-content:center;scroll-snap-align:center;font-size:16px;font-weight:600;color:#94a3b8;cursor:pointer;border-radius:12px;user-select:none}
.lp-roda-item.pilih{color:#172554;font-weight:850;font-size:17px}
body.gelap .lp-roda-item.pilih{color:#fff}
.lp-roda-waktu{display:flex;align-items:center;gap:10px;margin-top:12px;font-size:13px;font-weight:700}
.lp-roda-aksi{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:16px}
.lp-roda-aksi button{min-height:50px;border-radius:14px;font:inherit;font-weight:800;cursor:pointer}
.lp-roda-simpan{background:#1d4ed8;color:#fff;border:0}.lp-roda-batal{background:transparent;border:1px solid #cbd5e1;color:inherit}
.lp-roda-hapus{grid-column:1/-1;background:transparent;border:0;color:#1d4ed8;text-decoration:underline;min-height:44px!important}
.roda-jam-label select option{padding:6px 0}
.token-api-blok{margin-top:16px;padding-top:16px;border-top:1px solid var(--garis);display:grid;gap:12px}
.token-api-status{font-size:13px;color:var(--redup);line-height:1.6;margin:0}
.token-api-blok .form-aksi{margin-top:0!important}
.peringatan-rapi{display:grid;gap:6px;line-height:1.6}
.peringatan-rapi p{margin:0}
.sesi-baris{align-items:flex-start;gap:11px}
.sesi-centang{flex:none;display:grid;place-items:center;width:28px;min-height:44px;cursor:pointer}
.sesi-centang input{width:19px;height:19px;margin:0;accent-color:#1d4ed8}
.sesi-centang input:disabled{opacity:.35;cursor:not-allowed}
.sesi-ikon{flex:none;width:40px;height:40px;border-radius:12px;background:var(--isian);border:1px solid var(--garis);display:grid;place-items:center;color:var(--biru-tua)}
body.gelap .sesi-ikon{color:var(--langit)}
.sesi-ikon svg{width:20px;height:20px}
.sesi-detail{margin-top:6px;font-size:12px;color:var(--redup)}
.sesi-detail summary{cursor:pointer;font-weight:750}
.sesi-detail p{margin:6px 0 0;word-break:break-all;line-height:1.55}
/* Grid seimbang, tidak terlalu lebar kosong */
.utama{max-width:1320px}
.kartu-grid-rapi,.kelola-atas-grid{grid-column:1/-1}
.kartu-grid-rapi{grid-template-columns:repeat(2,minmax(0,1fr))}
.ai-profil-penuh{grid-column:1/-1}
.pengumuman-form .roda-penuh{grid-column:1/-1}
.kartu-pengumuman-tercatat{padding-bottom:30px}
.kartu-pengumuman-tercatat .daftar-dalam-scroll{margin-bottom:6px;padding-bottom:4px}
.form-aksi .aksi-penuh{grid-column:1/-1;min-width:0}
.form-aksi .aksi-penuh select,.form-aksi .aksi-penuh input{width:100%;min-width:0;box-sizing:border-box;text-overflow:ellipsis}
.form-aksi .aksi-penuh input::placeholder{text-overflow:ellipsis}
.berkas-label input[type=file]{width:100%;box-sizing:border-box;padding:8px;border:1px dashed var(--garis);border-radius:14px;background:var(--isian);color:var(--redup);font:inherit;font-size:13px}
.raka-pill-anchor{}
.raka-pill-mikir{display:inline-flex;align-items:center;gap:10px;width:fit-content;max-width:100%;box-sizing:border-box;padding:7px 16px 7px 8px;border-radius:999px;color:#e0f2fe;background:linear-gradient(110deg,#172554 30%,#1e40af 55%,#172554 80%);background-size:220% 100%;animation:raka-pill-shimmer 2.2s linear infinite;box-shadow:0 8px 22px rgb(23 37 84/.3);border:1px solid rgb(125 211 252/.45);overflow:visible}
.raka-pill-mikir img{width:32px;height:32px;border-radius:999px;object-fit:cover;border:1px solid rgb(125 211 252/.7);flex:none}
.raka-pill-mikir .teks{font-weight:800;font-size:.88rem;white-space:nowrap;background:linear-gradient(100deg,#e0f2fe 35%,#7dd3fc 50%,#e0f2fe 65%);background-size:220% 100%;-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;color:transparent;animation:raka-pill-shimmer 1.8s linear infinite}
.raka-pill-mikir .matrik{display:grid;grid-template-columns:repeat(3,5px);gap:3px;flex:none}
.raka-pill-mikir .matrik span{width:5px;height:5px;border-radius:999px;background:#7dd3fc;opacity:.25;animation:raka-pill-titik 1.15s ease-in-out infinite;animation-delay:var(--d,0ms)}
@keyframes raka-pill-shimmer{from{background-position:120% 0}to{background-position:-120% 0}}
@keyframes raka-pill-titik{0%,100%{opacity:.22;transform:scale(.75)}45%{opacity:1;transform:scale(1.25);background:#e0f2fe}}
.raka-panel-status{overflow:visible;line-height:1.5}
#raka-panel-data[hidden]{display:none!important}
.raka-panel-mikir-bubble{padding:8px;background:transparent;border:0;box-shadow:none}
.raka-panel-mikir-bubble .raka-pill-mikir{max-width:100%}
@media(prefers-reduced-motion:reduce){.raka-pill-mikir,.raka-pill-mikir .teks,.raka-pill-mikir .matrik span{animation:none}.raka-pill-mikir .teks{-webkit-text-fill-color:#e0f2fe;color:#e0f2fe;background:none}}
.berkas-label input[type=file]::file-selector-button{margin-right:12px;padding:9px 16px;border:0;border-radius:999px;background:linear-gradient(135deg,#1e40af,#1d4ed8);color:#fff;font:inherit;font-weight:750;cursor:pointer}
.berkas-label{position:relative}
.berkas-pilih{display:flex;align-items:center;gap:12px;width:100%;box-sizing:border-box;padding:8px;border:1px dashed var(--garis);border-radius:16px;background:var(--isian);cursor:pointer}
.berkas-tombol{flex:none;padding:9px 16px;border-radius:999px;background:linear-gradient(135deg,#1e40af,#1d4ed8);color:#fff;font-weight:800;font-size:13px}
.berkas-nama{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--redup);font-size:13px}
.berkas-label input.berkas-asli{position:absolute;inset:auto auto 0 0;width:1px;height:1px;opacity:0;padding:0;border:0}
.berkas-label:focus-within .berkas-pilih{border-color:#7dd3fc;box-shadow:0 0 0 3px rgb(125 211 252/.35)}
.kanal-centang-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:8px;margin-top:8px}
.form-aksi .kanal-centang-grid .cek{grid-column:auto;display:flex;align-items:center;gap:9px;padding:10px 12px;border:1px solid var(--garis);border-radius:12px;background:var(--isian);min-height:44px;box-sizing:border-box;cursor:pointer}
.form-aksi .kanal-centang-grid .cek input{flex:none;width:18px;height:18px;margin:0;accent-color:#1d4ed8}
.roda-jam-tenang{position:relative;display:grid;grid-template-columns:1fr auto 1fr;align-items:center;width:100%;box-sizing:border-box;padding:8px;border:1px solid var(--garis);border-radius:18px;background:linear-gradient(180deg,var(--kartu),var(--isian));overflow:hidden}
.roda-jam-tenang::before{content:"";position:absolute;left:8px;right:8px;top:50%;height:38px;transform:translateY(-50%);border-radius:12px;background:linear-gradient(135deg,rgb(125 211 252/.28),rgb(29 78 216/.14));border:1px solid rgb(125 211 252/.55);pointer-events:none}
.roda-jam-tenang::after{content:"";position:absolute;inset:0;background:linear-gradient(180deg,var(--kartu),transparent 32%,transparent 68%,var(--kartu));opacity:.72;pointer-events:none}
.roda-jam-tenang select{position:relative;z-index:1;min-width:0;width:100%;height:96px;overflow-y:auto;scroll-snap-type:y mandatory;text-align:center;border:0;background:transparent;color:var(--ink);font:inherit;font-size:15px;font-weight:800;padding:29px 2px;scrollbar-width:none;outline:none;box-sizing:border-box}
.roda-jam-tenang select::-webkit-scrollbar{display:none}
.roda-jam-tenang select option{height:38px;line-height:38px;padding:0;scroll-snap-align:center;background:transparent;color:var(--ink)}
.roda-jam-tenang>span{position:relative;z-index:1;font-weight:900;color:var(--biru-tua)}
.prioritas-lipat>summary{cursor:pointer;list-style:none;display:flex;align-items:center;gap:10px}
.prioritas-lipat>summary::-webkit-details-marker{display:none}
.prioritas-lipat>summary::after{content:"";margin-left:auto;width:9px;height:9px;border-right:2px solid currentColor;border-bottom:2px solid currentColor;transform:rotate(45deg);transition:transform .2s ease;flex:none}
.prioritas-lipat[open]>summary::after{transform:rotate(225deg)}
.pengaturan-raka-form .cek{padding:10px 12px;border:1px solid var(--garis);border-radius:12px;background:var(--isian);min-height:44px;box-sizing:border-box}
.roda-jam-tenang select{height:72px;overflow-y:auto;scroll-snap-type:y mandatory;text-align:center}
.pemeliharaan-jadwal label{grid-column:1/-1}
@media(max-width:640px){.kanal-centang-grid{grid-template-columns:1fr 1fr}}
/* AI Admin enak dipakai */
body.admin-ai .statistik{grid-template-columns:repeat(4,1fr)}
@media(max-width:860px){body.admin-ai .statistik{grid-template-columns:1fr 1fr}}
body.admin-ai .stat{display:block}
body.admin-ai .deret-chip{display:flex;flex-wrap:wrap;gap:8px}

.form-aksi label:has(textarea),.form-aksi label:has(input[name=alasan]){grid-column:1/-1}
.form-aksi textarea{width:100%;min-height:150px;resize:vertical;box-sizing:border-box}
.form-aksi input[type=text]{width:100%;box-sizing:border-box}

.roda-jadwal{display:grid;grid-template-columns:.72fr 1.05fr 1.15fr .72fr .72fr;gap:6px;align-items:stretch;width:100%}
.roda-jadwal select{min-width:0;width:100%;height:96px;overflow-y:auto;scroll-snap-type:y mandatory;text-align:center;border:1px solid var(--garis);border-radius:12px;background:var(--isian);color:var(--ink);font:inherit;font-size:13px;padding:6px 2px}
.roda-jadwal select option{padding:7px 2px;scroll-snap-align:center}
.grafik-batang{display:flex;align-items:flex-end;gap:10px;height:130px;margin-top:16px}
.grafik-batang .kolom-batang{flex:1;display:grid;gap:6px;justify-items:center;align-content:end;height:100%}
.grafik-batang .batang{width:min(38px,80%);border-radius:10px 10px 4px 4px;background:linear-gradient(180deg,#7dd3fc,#1d4ed8);min-height:4px}
.grafik-batang .label-batang{font-size:11px;font-weight:750;color:var(--redup);text-align:center}

/* Chip kata terlarang dan textarea admin lebar wajar */
.chip-kata{display:flex;flex-wrap:wrap;gap:8px;grid-column:1/-1}
.chip-kata .chip{display:inline-flex;align-items:center;gap:7px;min-height:38px;padding:7px 8px 7px 14px;border-radius:999px;background:var(--langit-lembut);border:1px solid var(--garis);color:var(--biru-tua);font-size:13px;font-weight:800}
body.gelap .chip-kata .chip{color:var(--langit)}
.chip-kata .chip button{width:26px;height:26px;border:0;border-radius:999px;background:rgba(29,78,216,.14);color:inherit;font-weight:850;cursor:pointer}
.form-aksi textarea{font:inherit;font-size:14px;line-height:1.6;color:var(--ink);background:var(--isian);border:1px solid var(--garis);border-radius:12px;padding:11px 14px;outline:none}
.form-aksi label:has(textarea){grid-column:1/-1}
/* Skala UI proporsional tiap layar */
@media(max-width:480px){
  h1{font-size:24px}.utama{padding:16px 14px 96px}.kartu{padding:18px 16px;border-radius:20px}
  .tombol,.cari>button{min-height:44px}
  .nav-item{min-height:44px}
  .statistik{gap:10px}.stat{padding:15px}
  .stat .angka{font-size:22px}
}
@media(min-width:481px) and (max-width:1024px){
  h1{font-size:28px}.utama{padding:26px 24px 64px}
}
@media(min-width:1600px){
  body{font-size:15.5px}h1{font-size:34px}.utama{max-width:1680px}
  .kartu{padding:30px}
}

.sidebar-kaki-aksi{grid-template-columns:1fr!important}
.kaki-bahasa{width:100%}
.kaki-bahasa form{flex:1}
.sidebar-kaki .kaki-bahasa .kaki-tombol{width:100%}
.sidebar-kaki .kaki-tema{width:100%}

.form-aksi input[type=url],.form-aksi input[type=email],.form-aksi input[type=number],.form-aksi select{width:100%;box-sizing:border-box;font:inherit;font-size:14px;color:var(--ink);background:var(--isian);border:1px solid var(--garis);border-radius:12px;padding:11px 14px;outline:none}
.utama{padding-bottom:110px}

.raka-chip-bungkus{display:flex;align-items:center;gap:6px}
.raka-chip-panah{flex:none;width:32px;height:36px;border:1px solid var(--garis);border-radius:999px;background:var(--kartu);color:var(--biru);font-weight:850;cursor:pointer}
body.gelap .raka-chip-panah{color:var(--langit)}
.raka-panel-chip{flex:1;min-width:0;scroll-behavior:smooth;scrollbar-width:thin}

.raka-panel-usul a{display:grid;gap:8px}
.raka-panel-blok p{overflow-wrap:anywhere}

@media(max-width:860px){
  .raka-bundaran{right:max(14px,env(safe-area-inset-right))!important;bottom:calc(14px + env(safe-area-inset-bottom))!important;max-width:calc(100vw - 28px);transform:none}
  .raka-bundaran img{width:52px;height:52px}
}

/* Perbaikan 22 screenshot 30 Des */
@media(max-width:860px){
  .utama{padding-top:18px!important}
  .utama>*{margin-top:0}
  h1{margin:4px 0 8px}
  .subjudul{margin-bottom:14px}
  .rincian-grid{grid-template-columns:1fr!important}
  .produk-grid{grid-template-columns:1fr!important}
  .roda-jadwal{grid-template-columns:repeat(3,1fr)!important}
  .roda-jadwal select{min-width:0}
  select{max-width:100%;text-overflow:ellipsis}
  input[type=file]{width:100%;min-height:44px;padding:10px;border:1px dashed var(--garis);border-radius:12px;background:var(--isian);color:var(--ink);font:inherit}
  .paginasi{position:static!important;margin-top:14px}
}
.produk-aksi{display:flex;flex-wrap:wrap;gap:8px}.produk-aksi>*{flex:1 1 140px;min-width:0;box-sizing:border-box}
@media(max-width:480px){.produk-aksi>*{flex-basis:100%}}
.sesi-scroll{max-height:320px;overflow-y:auto;display:grid;gap:8px;padding-right:4px}
body.kepadatan-rapat .kartu{padding:16px}
body.kepadatan-lega .kartu{padding:30px}

/* Active admins penuh 2 kolom, scrollbar tepi kanan area seperti grid Database */
.kelola-atas-grid{grid-template-columns:1fr;gap:20px}
.kartu-2fa .chip-2fa{grid-template-columns:repeat(4,minmax(0,1fr))}
section.kartu.kartu-admin-aktif{display:flex;flex-direction:column;width:100%;box-sizing:border-box;overflow:hidden}
.kartu-admin-aktif .admin-aktif-scroll{width:auto}
.admin-aktif-scroll::-webkit-scrollbar-button{display:none;width:0;height:0}
.admin-aktif-scroll{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;align-items:start;flex:none;min-height:0;max-height:min(62vh,560px);overflow-y:auto;overflow-x:hidden;margin:14px -26px -26px 0;padding:2px 18px 26px 2px;scrollbar-gutter:stable;scrollbar-width:thin;scrollbar-color:#7dd3fc transparent}
.admin-aktif-scroll::-webkit-scrollbar{width:8px}
.admin-aktif-scroll::-webkit-scrollbar-thumb{background:linear-gradient(180deg,#7dd3fc,#1d4ed8);border-radius:999px}
.admin-aktif-scroll::-webkit-scrollbar-track{background:transparent}
.admin-aktif-scroll .laporan{margin-top:0;min-width:0;height:100%;box-sizing:border-box}
.admin-aktif-scroll .laporan:first-child{margin-top:0}
.admin-aktif-scroll .kosong{grid-column:1/-1}
.kartu-admin-aktif .laporan-atas{display:flex;flex-wrap:wrap;align-items:center;gap:8px}
.kartu-admin-aktif .laporan-atas .badge{display:inline-flex;align-items:center;flex:none;min-height:28px;box-sizing:border-box;white-space:normal;line-height:1.3}
.kartu-admin-aktif .laporan-atas .waktu{margin-left:auto;flex:none}
@media(max-width:980px){.admin-aktif-scroll{margin-right:-22px;padding-right:14px}}
@media(max-width:760px){.kartu-2fa .chip-2fa{grid-template-columns:1fr 1fr}.admin-aktif-scroll{grid-template-columns:1fr;max-height:min(64vh,560px)}}
@media(max-width:480px){.admin-aktif-scroll{margin-right:-16px;padding-right:10px;padding-bottom:18px;margin-bottom:-18px}}
/* Roda tanggal pemeliharaan: wheel date picker minimalist modern, adaptasi UI kit */
.pemeliharaan-jadwal{gap:16px}
.pemeliharaan-jadwal>label{grid-column:1/-1;display:grid;gap:8px;font-weight:750}
.roda-jadwal{position:relative;display:grid;grid-template-columns:.68fr 1fr 1.12fr .68fr .68fr;gap:0;align-items:stretch;width:100%;box-sizing:border-box;padding:10px 8px;border:1px solid var(--garis);border-radius:20px;background:linear-gradient(180deg,var(--kartu),var(--isian));box-shadow:inset 0 1px 0 rgb(255 255 255/.65),0 10px 26px rgb(30 64 175/.08);overflow:hidden}
.roda-jadwal::before{content:"";position:absolute;left:8px;right:8px;top:50%;height:38px;transform:translateY(-50%);border-radius:12px;background:linear-gradient(135deg,rgb(125 211 252/.28),rgb(29 78 216/.14));border:1px solid rgb(125 211 252/.55);pointer-events:none;z-index:1}
.roda-jadwal::after{content:"";position:absolute;inset:0;background:linear-gradient(180deg,var(--kartu) 0%,transparent 30%,transparent 70%,var(--kartu) 100%);opacity:.72;pointer-events:none;z-index:2}

.ai-atas-grid{grid-template-columns:minmax(0,7fr) minmax(0,5fr)}
.statistik-tiga{grid-template-columns:repeat(3,1fr)}
@media(max-width:860px){.ai-atas-grid{grid-template-columns:minmax(0,1fr)!important}.statistik-tiga{grid-template-columns:repeat(2,1fr)!important}}
.roda-kosong-label{grid-column:1/-1;display:flex;align-items:center;justify-content:center;gap:10px;font-size:12px;font-weight:800;color:var(--redup);padding:2px 0 6px}
.roda-kosong-label .roda-kosong-badge{border:1px dashed var(--garis);border-radius:999px;padding:3px 10px;background:var(--isian)}
.roda-kosong-label button{border:0;background:none;font:inherit;font-size:12px;font-weight:800;color:var(--biru);cursor:pointer;text-decoration:underline;padding:4px}
body.gelap .roda-kosong-label button{color:var(--langit)}
.roda-jadwal.roda-belum-dipilih select{opacity:.55}
.roda-jadwal select{position:relative;z-index:3;min-width:0;width:100%;height:132px;overflow-y:auto;scroll-snap-type:y mandatory;text-align:center;border:0;border-radius:12px;background:transparent;color:var(--ink);font:inherit;font-size:14px;font-weight:700;padding:47px 2px;scrollbar-width:none;outline:none;box-sizing:border-box}
.roda-jadwal select::-webkit-scrollbar{display:none}
.roda-jadwal select:focus-visible{box-shadow:inset 0 0 0 2px #7dd3fc}
.roda-jadwal select option{height:38px;line-height:38px;padding:0 2px;scroll-snap-align:center;background:transparent;color:var(--ink)}
.roda-jadwal select option:checked{background:transparent;color:var(--biru-tua);font-weight:850}
body.gelap .roda-jadwal{background:linear-gradient(180deg,var(--kartu),var(--isian))}
body.gelap .roda-jadwal::after{background:linear-gradient(180deg,var(--kartu) 0%,transparent 30%,transparent 70%,var(--kartu) 100%)}
body.gelap .roda-jadwal select option:checked{color:var(--langit)}
@media(max-width:860px){.roda-jadwal{grid-template-columns:.68fr 1fr 1.12fr .68fr .68fr!important;padding:8px 4px;border-radius:18px}.roda-jadwal select{height:124px;padding:43px 0;font-size:13px}}
@media(prefers-reduced-motion:reduce){.roda-jadwal select{scroll-behavior:auto}}
</style>
<script>
try{if(localStorage.getItem('lp-tema')==='gelap'||(!localStorage.getItem('lp-tema')&&matchMedia('(prefers-color-scheme: dark)').matches))document.documentElement.classList.add('awal-gelap');if(localStorage.getItem('lp-sidebar-admin')==='tertutup')document.documentElement.classList.add('sidebar-admin-tertutup')}catch(e){}
</script>
</head>
<body class="admin-{{ request()->segment(2) ?: 'ringkasan' }}{{ request()->is('admin/ai/chat') ? ' admin-ai-chat' : '' }}">
<div class="shell">
  <div class="latar-drawer" data-tutup-drawer></div>
  <aside class="sidebar" id="sidebar-admin" aria-label="Menu admin platform">
    <button type="button" id="alih-sidebar" aria-label="Tutup atau buka sidebar" title="Tutup atau buka sidebar"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m14 6-6 6 6 6"/></svg></button>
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
      <a class="nav-item {{ request()->is('admin/ai') ? 'aktif' : '' }}" href="/admin/ai"><!-- Ikon Lucide (ISC License) --><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="8" width="16" height="12" rx="2"/><path d="M12 8V4M8 4h8"/><circle cx="9" cy="14" r="1"/><circle cx="15" cy="14" r="1"/></svg>{{ __('admin.ai') }}</a>
      @endif
      <div class="nav-label">Pantau</div>
      @if(auth()->user()?->bolehTabAdmin('pantau'))
      <a class="nav-item {{ request()->is('admin/pantau') ? 'aktif' : '' }}" href="/admin/pantau"><!-- Ikon Lucide (ISC License) --><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12h4l3-8 4 16 3-8h4"/></svg>{{ __('admin.pantau') }}</a>
      @endif
      @if(auth()->user()?->bolehTabAdmin('sistem'))
      <a class="nav-item {{ request()->is('admin/sistem') ? 'aktif' : '' }}" href="/admin/sistem"><!-- Ikon Lucide (ISC License) --><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.8 0-3.4 1-4.5 2.5C10.9 4 9.3 3 7.5 3A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7z"/><path d="M4 12h4l2-3 3 6 2-3h5"/></svg>{{ __('admin.sistem') }}</a>
      @endif
      @if(auth()->user()?->pengelolaUtama())
      <a class="nav-item {{ request()->is('admin/database*') ? 'aktif' : '' }}" href="/admin/database"><!-- Ikon Lucide (ISC License) --><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14a9 3 0 0 0 18 0V5"/><path d="M3 12a9 3 0 0 0 18 0"/></svg>{{ __('admin.database') }}</a>
      @endif
      <div class="nav-label">Keamanan</div>
      @if(auth()->user()?->bolehTabAdmin('audit'))
      <a class="nav-item {{ request()->is('admin/audit') ? 'aktif' : '' }}" href="/admin/audit"><!-- Ikon Lucide (ISC License) --><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3h11a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H8"/><path d="M8 3v18M4 7h4M4 12h4M4 17h4"/></svg>{{ __('admin.audit') }}</a>
      @endif
      @if(auth()->user()?->bolehTabAdmin('operasional'))
      <a class="nav-item {{ request()->is('admin/operasional') ? 'aktif' : '' }}" href="/admin/operasional"><!-- Ikon Lucide (ISC License) --><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9l2.2 2.2M16.9 16.9l2.2 2.2M19.1 4.9l-2.2 2.2M7.1 16.9l-2.2 2.2"/></svg>{{ __('admin.operasional') }}</a>
      @endif
      @if(auth()->user()?->pengelolaUtama())
      <a class="nav-item {{ request()->is('admin/kelola-admin') ? 'aktif' : '' }}" href="/admin/kelola-admin"><!-- Ikon Lucide (ISC License) --><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10" cy="8" r="3.5"/><path d="M3.5 20c.7-3.3 3.2-5 6.5-5 1.2 0 2.3.2 3.2.7"/><circle cx="17.5" cy="17.5" r="3"/><path d="M17.5 15.8v3.4M15.8 17.5h3.4"/></svg>{{ __('admin.kelola') }}</a>
      <a class="nav-item {{ request()->is('admin/profil') ? 'aktif' : '' }}" href="/admin/profil"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>{{ __('admin.profil') }}</a>
      @endif
    </nav>
    <div class="sidebar-kaki">
      <div class="kaki-identitas">
        <span class="kaki-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()?->name ?? 'A', 0, 1)) }}</span>
        <div class="kaki-siapa">
          <div class="nama">{{ auth()->user()?->name }}</div>
          <div class="peran">{{ auth()->user()?->tingkatAdminLabel() ?? 'Admin platform' }}</div>
        </div>
      </div>
      <div class="sidebar-kaki-aksi">
        <div class="kaki-bahasa" role="group" aria-label="Bahasa admin">
          <form method="post" action="/admin/bahasa/id">@csrf<button type="submit" class="kaki-tombol {{ session('admin_bahasa', 'id') === 'id' ? 'aktif' : '' }}" aria-label="Bahasa Indonesia" aria-pressed="{{ session('admin_bahasa', 'id') === 'id' ? 'true' : 'false' }}">ID</button></form>
          <form method="post" action="/admin/bahasa/en">@csrf<button type="submit" class="kaki-tombol {{ session('admin_bahasa', 'id') === 'en' ? 'aktif' : '' }}" aria-label="English language" aria-pressed="{{ session('admin_bahasa', 'id') === 'en' ? 'true' : 'false' }}">EN</button></form>
        </div>
        <button type="button" class="kaki-tema" data-tema-toggle aria-pressed="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z"/></svg><span data-tema-label>Mode gelap</span></button>
      </div>
      <form method="post" action="/admin/keluar">
        @csrf
        <button type="submit" class="kaki-tombol kaki-keluar"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/></svg>{{ __('admin.keluar') }}</button>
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
      <button type="button" class="tema-toggle" data-tema-toggle aria-pressed="false">Mode gelap</button>
    </div>
    <main class="utama">
      @if(auth()->user()?->adminDemoBaca())
        <div class="kabar">Mode demo administrator, hanya baca. Semua tab bisa dilihat, tetapi memberi akses, mengubah data, dan mengunduh berkas sensitif ditolak server. Akses berakhir {{ auth()->user()->admin_akses_sampai?->format('d M Y H:i') }} WIB.</div>
      @endif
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

  @php
    $tabRaka = match (true) {
      request()->is('admin') => 'Ringkasan',
      request()->is('admin/moderasi') => 'Moderasi',
      request()->is('admin/toko') => 'Toko',
      request()->is('admin/produk') => 'Produk',
      request()->is('admin/pengguna') => 'Pengguna',
      request()->is('admin/laporan') => 'Laporan',
      request()->is('admin/sengketa') => 'Sengketa Refund',
      request()->is('admin/pengumuman') => 'Pengumuman',
      request()->is('admin/ai*') => 'AI Admin',
      request()->is('admin/pantau') => 'Sambungan dan Error',
      request()->is('admin/sistem') => 'Kesehatan Sistem',
      request()->is('admin/audit') => 'Audit Log',
      request()->is('admin/operasional') => 'Operasional',
      request()->is('admin/kelola-admin') => 'Kelola Admin',
      request()->is('admin/profil') => 'Profil Keamanan',
      request()->is('admin/database*') => 'Database',
      default => 'Admin Platform',
    };
  @endphp
  @unless(request()->is('admin/ai/chat'))
  <aside class="raka-panel-kanan" id="raka-panel-kanan" aria-label="Mode full AI Raka" data-konteks-tab="{{ $tabRaka }}" data-demo="{{ auth()->user()?->adminDemoBaca() ? '1' : '0' }}" hidden>
    <div class="raka-panel-kepala">
      <span class="raka-panel-avatar-wrap">
        <img src="/images/raka/raka-bundaran.gif" alt="Raka, Penjaga Platform" onerror="this.onerror=null;this.src='/images/raka/raka-bundaran.jpg'">
        <span class="raka-panel-titik" aria-hidden="true"></span>
      </span>
      <div class="judul">
        <h2>Raka <span class="raka-panel-aktif" id="raka-panel-aktif">Aktif</span></h2>
        <p title="Penjaga Platform · konteks tab aktif: {{ $tabRaka }} · agregat anonim">Penjaga Platform</p>
      </div>
      <div class="raka-panel-aksi-bar" aria-label="Aksi panel Raka">
        <a class="raka-panel-aksi ikon" href="/admin/ai/chat" title="Perbesar jadi chat Raka penuh" aria-label="Perbesar jadi chat Raka penuh"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 4H4v5M15 4h5v5M9 20H4v-5M15 20h5v-5"/></svg></a>
        <button type="button" class="raka-panel-aksi" id="raka-panel-chats" aria-expanded="false" aria-controls="raka-panel-daftar">Chats</button>
        <button type="button" class="raka-panel-aksi ikon" id="raka-panel-baru" title="Chat baru" aria-label="Chat baru" {{ auth()->user()?->adminDemoBaca() ? 'disabled' : '' }}><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></button>
        <button type="button" class="raka-panel-aksi ikon" data-tutup-raka title="Tutup panel Raka" aria-label="Tutup panel Raka"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
      </div>
    </div>
    <section class="raka-panel-daftar" id="raka-panel-daftar" hidden aria-label="Daftar chat Raka">
      <div class="raka-panel-daftar-kepala">
        <div><h3>Riwayat obrolan</h3><p>Sama dengan chat Raka penuh, hanya akun adminmu.</p></div>
        <button type="button" class="raka-panel-ikon" id="raka-panel-daftar-tutup" aria-label="Tutup daftar chat"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
      </div>
      <input type="search" id="raka-panel-cari-chat" placeholder="Cari riwayat obrolan" aria-label="Cari riwayat obrolan" style="width:100%;min-height:42px;border:1px solid var(--garis);border-radius:999px;background:var(--isian);color:var(--ink);font:inherit;padding:9px 15px">
      <div class="raka-panel-daftar-isi" id="raka-panel-daftar-isi"><p class="kosong">Memuat riwayat...</p></div>
      <button type="button" class="raka-panel-aksi" id="raka-panel-hapus-semua" style="justify-content:center" {{ auth()->user()?->adminDemoBaca() ? 'disabled' : '' }}>Hapus semua riwayat, chat pin terlindungi</button>
    </section>
    <div class="raka-panel-isi" id="raka-panel-isi">
      <div class="raka-panel-pesan" id="raka-panel-pesan" aria-live="polite"></div>
      <div id="raka-panel-data"><p class="kosong">Memuat briefing dan agregat Raka...</p></div>
      <div class="raka-panel-alat" id="raka-panel-alat"></div>
    </div>
    <div class="raka-panel-kaki">
      <p class="raka-panel-konteks-chip" id="raka-panel-konteks-chip"><span>Konteks tab aktif: {{ $tabRaka }} · agregat anonim, usul saja</span><button type="button" id="raka-panel-lepas-konteks">Lepas</button></p>
      <div class="raka-chip-bungkus"><button type="button" class="raka-chip-panah" data-chip-geser="-160" aria-label="Geser chip ke kiri">‹</button><div class="raka-panel-chip" id="raka-panel-chip" aria-label="Pertanyaan cepat Raka, bisa digeser kanan kiri">
        <button type="button" data-panel-chip="Briefing pagi">Briefing pagi</button>
        <button type="button" data-panel-chip="Ringkasan hari ini">Ringkasan hari ini</button>
        <button type="button" data-panel-chip="Sengketa menumpuk">Sengketa menumpuk</button>
        <button type="button" data-panel-chip="Toko berisiko">Toko berisiko</button>
        <button type="button" data-panel-chip="Tren 7 hari">Tren 7 hari</button>
        <button type="button" data-panel-chip="Bandingkan 7 hari ini lawan 7 hari sebelumnya">Bandingkan 7 hari</button>
        <button type="button" data-panel-chip="Buatkan tabel grafik diagram agregat">Tabel grafik diagram</button>
      </div><button type="button" class="raka-chip-panah" data-chip-geser="160" aria-label="Geser chip ke kanan">›</button></div>
      <div class="raka-panel-balas-bar" id="raka-panel-balas-bar" hidden><span id="raka-panel-balas-teks"></span><button type="button" id="raka-panel-balas-batal">Batal balas</button></div>
      <div class="raka-panel-lampiran-bar" id="raka-panel-lampiran-bar" hidden><span id="raka-panel-lampiran-nama"></span><button type="button" id="raka-panel-lampiran-batal">Hapus</button></div>
      <p class="raka-panel-status" id="raka-panel-status" role="status"></p>
      <form class="raka-panel-form" id="raka-panel-form">
        <input type="file" id="raka-panel-lampiran" accept=".txt,.md,.csv,.json,.jpg,.jpeg,.png,.webp,.pdf" hidden>
        <button type="button" class="raka-panel-ikon" id="raka-panel-lampiran-tombol" title="Lampirkan berkas aman, maksimal 5 MB" aria-label="Lampirkan berkas" {{ auth()->user()?->adminDemoBaca() ? 'disabled' : '' }}><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></button>
        <button type="button" class="raka-panel-ikon" id="raka-panel-mic" title="Input suara" aria-label="Input suara" {{ auth()->user()?->adminDemoBaca() ? 'disabled' : '' }}><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a3 3 0 0 1 3 3v5a3 3 0 0 1-6 0V6a3 3 0 0 1 3-3Z"/><path d="M5.5 11a6.5 6.5 0 0 0 13 0M12 17.5V21"/></svg></button>
        <label class="sr-only" for="raka-panel-input" style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)">Pesan untuk Raka</label>
        <textarea id="raka-panel-input" rows="1" maxlength="4000" placeholder="{{ auth()->user()?->adminDemoBaca() ? 'Mode demo hanya baca' : 'Tanya Raka...' }}" {{ auth()->user()?->adminDemoBaca() ? 'disabled' : '' }}></textarea>
        <button type="submit" class="kirim" id="raka-panel-kirim" {{ auth()->user()?->adminDemoBaca() ? 'disabled' : '' }}>Kirim</button>
      </form>
      <p class="raka-panel-catatan">Satu pintu Raka di semua tab admin. Agregat anonim, ringkas dan usul saja, eksekusi selalu konfirmasi manusia. Lampiran privat maksimal 5 MB, isi gambar dan PDF tidak dibaca Raka.</p>
    </div>
  </aside>
  @endunless
</div>
@unless(request()->is('admin/ai/chat'))
<a class="raka-bundaran lp-uiverse-denyut" data-buka-raka href="/admin/ai/chat" aria-label="Buka Raka, Penjaga Platform, chat AI admin">
  <span class="raka-bundaran-wrap"><img src="/images/raka/raka-bundaran.gif" alt="Raka, Penjaga Platform"
    onerror="this.onerror=null;this.src='/images/raka/raka-bundaran.jpg'"><span class="raka-bundaran-titik" aria-hidden="true"></span></span>
  <span>Raka</span>
</a>
@endunless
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
  var alih=document.getElementById('alih-sidebar');
  document.querySelectorAll('.sidebar .nav-item').forEach(function(el){if(!el.title)el.title=el.textContent.trim().replace(/\s+\d+$/,'')});
  if(alih)alih.addEventListener('click',function(){var t=document.documentElement.classList.toggle('sidebar-admin-tertutup');try{localStorage.setItem('lp-sidebar-admin',t?'tertutup':'terbuka')}catch(e){}});
  document.querySelectorAll('details.aksi-detail').forEach(function(d){d.addEventListener('toggle',function(){if(!d.open)return;var wadah=d.closest('article,section,main')||document;wadah.querySelectorAll('details.aksi-detail[open]').forEach(function(lain){if(lain!==d)lain.open=false;});});});
  
document.querySelectorAll('.roda-jadwal:not([data-roda-siap])').forEach(function(wadah){
  wadah.setAttribute('data-roda-siap','1');
  var en=document.documentElement.lang==='en'||'{{ session('admin_bahasa', 'id') }}'==='en';var bulan=en?['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec']:['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];var labelRoda=en?{hari:'Day of month',bulan:'Month',tahun:'Year',jam:'Hour',menit:'Minute'}:{hari:'Hari tanggal',bulan:'Bulan',tahun:'Tahun',jam:'Jam',menit:'Menit'};
  var nama=wadah.getAttribute('data-roda');
  var awalTeks=wadah.getAttribute('data-awal')||'';
  var cocokAwal=/^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2})/.exec(awalTeks);
  var dasar=new Date();
  if(cocokAwal){dasar=new Date(+cocokAwal[1],+cocokAwal[2]-1,+cocokAwal[3],+cocokAwal[4],+cocokAwal[5]);}
  else{
    var geserHari=parseInt(wadah.getAttribute('data-geser-hari')||'0',10);
    var geserJam=parseInt(wadah.getAttribute('data-geser-jam')||'0',10);
    if(geserHari)dasar.setDate(dasar.getDate()+geserHari);
    if(geserJam)dasar.setHours(dasar.getHours()+geserJam);
  }
  var tahunAwal=Math.min(dasar.getFullYear(),new Date().getFullYear());
  var tahunAkhir=Math.max(dasar.getFullYear(),new Date().getFullYear())+2;
  var kolom=[['hari',1,31,1],['bulan',0,11,1],['tahun',tahunAwal,tahunAkhir,1],['jam',0,23,1],['menit',0,55,5]];
  var tersembunyi=document.createElement('input');tersembunyi.type='hidden';tersembunyi.name=nama;wadah.appendChild(tersembunyi);
  var pilih={};
  var awalRoda={hari:dasar.getDate(),bulan:dasar.getMonth(),tahun:dasar.getFullYear(),jam:dasar.getHours(),menit:Math.floor(dasar.getMinutes()/5)*5};
  var penanda=null;
  if(wadah.hasAttribute('data-roda-opsional')){
    penanda=document.createElement('span');penanda.className='roda-kosong-label';
    penanda.innerHTML='<span class="roda-kosong-badge">'+(en?'Not selected yet, optional':'Belum dipilih, opsional')+'</span>';
    wadah.appendChild(penanda);
    wadah.classList.add('roda-belum-dipilih');
  }
  kolom.forEach(function(k){var sel=document.createElement('select');sel.size=4;sel.setAttribute('aria-label',labelRoda[k[0]]||k[0]);sel.title=labelRoda[k[0]]||k[0];
    for(var v=k[1];v<=k[2];v+=k[3]){var o=document.createElement('option');o.value=v;o.textContent=k[0]==='bulan'?bulan[v]:String(v).padStart(2,'0');if(v===awalRoda[k[0]])o.selected=true;sel.appendChild(o);}
    sel.addEventListener('change',function(){wadah.removeAttribute('data-roda-opsional');perbarui();});wadah.appendChild(sel);pilih[k[0]]=sel;});
  function rapikanHari(){
    var maks=new Date(+pilih.tahun.value,+pilih.bulan.value+1,0).getDate();
    Array.prototype.forEach.call(pilih.hari.options,function(o){o.disabled=+o.value>maks;});
    if(+pilih.hari.value>maks)pilih.hari.value=String(maks);
  }
  function tandaiKosong(){
    if(!penanda)return;
    var kosong=wadah.hasAttribute('data-roda-opsional');
    wadah.classList.toggle('roda-belum-dipilih',kosong);
    penanda.innerHTML=kosong
      ? '<span class="roda-kosong-badge">'+(en?'Not selected yet, optional':'Belum dipilih, opsional')+'</span><span>'+(en?'Move the wheel to choose':'Geser roda untuk memilih')+'</span>'
      : '<span class="roda-kosong-badge">'+(en?'Date selected':'Tanggal dipilih')+'</span><button type="button" data-roda-kosongkan>'+(en?'Clear':'Kosongkan')+'</button>';
    var tombol=penanda.querySelector('[data-roda-kosongkan]');
    if(tombol)tombol.addEventListener('click',function(){wadah.setAttribute('data-roda-opsional','1');perbarui();});
  }
  if(!wadah.hasAttribute('data-roda-opsional'))perbarui();else{rapikanHari();tandaiKosong();}
  function perbarui(){rapikanHari();tandaiKosong();if(wadah.hasAttribute('data-roda-opsional')){tersembunyi.value='';return;}
    function dua(x){return String(x||0).padStart(2,'0');}
    tersembunyi.value=pilih.tahun.value+'-'+dua(Number(pilih.bulan.value)+1)+'-'+dua(pilih.hari.value)+'T'+dua(pilih.jam.value)+':'+dua(pilih.menit.value);}
});

  document.querySelectorAll('[data-chip-geser]').forEach(function(b){b.addEventListener('click',function(){var c=document.getElementById('raka-panel-chip');if(c)c.scrollBy({left:Number(b.getAttribute('data-chip-geser')),behavior:'smooth'});});});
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
      var enLipat=document.documentElement.lang==='en';tombol.setAttribute('aria-label',(buka?(enLipat?'Close section ':'Tutup bagian '):(enLipat?'Open section ':'Buka bagian '))+judul);
      tombol.title=(buka?(enLipat?'Close ':'Tutup '):(enLipat?'Open ':'Buka '))+judul;
      if(catat){simpan[judul]=buka?'buka':'tutup';ingat();}
    }
    var awal=simpan[judul] ? simpan[judul]==='buka' : kartu.getAttribute('data-lipat')!=='tutup';
    atur(awal,false);
    tombol.addEventListener('click',function(){atur(isi.hidden,true)});
    pengatur.push(function(buka){atur(buka,true)});
  });
  if(pengatur.length>=3){
    var alat=document.createElement('div');alat.className='alat-bagian';
    var enAlat=document.documentElement.lang==='en';
    alat.innerHTML='<span class="ket-alat">'+pengatur.length+(enAlat?' sections on this page':' bagian di halaman ini')+'</span>'
      +'<button type="button" data-semua="buka">'+(enAlat?'Open all':'Buka semua')+'</button>'
      +'<button type="button" data-semua="tutup">'+(enAlat?'Close all':'Tutup semua')+'</button>';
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

(function(){
  // Mode terang gelap admin, tersimpan.
  function labelTema(){
    var gelap=document.body.classList.contains('gelap');
    document.querySelectorAll('[data-tema-toggle]').forEach(function(b){
      var label=b.querySelector('[data-tema-label]'); var enTema=document.documentElement.lang==='en';var teksTema=gelap?(enTema?'Light mode':'Mode terang'):(enTema?'Dark mode':'Mode gelap');if(label)label.textContent=teksTema; else b.textContent=teksTema;
      b.setAttribute('aria-pressed',gelap?'true':'false');
    });
  }
  labelTema();
  document.querySelectorAll('[data-tema-toggle]').forEach(function(b){
    b.addEventListener('click',function(){
      var gelap=document.body.classList.toggle('gelap');
      try{localStorage.setItem('lp-tema',gelap?'gelap':'terang')}catch(e){}
      labelTema();
    });
  });
  // Panel kanan full AI Raka semua tab, pola panel Nara, pagar admin tetap.
  var panel=document.getElementById('raka-panel-kanan');
  if(!panel) return;
  var dimuat=false, chatId=null, balasId=null, balasKutipan='', konteksAktif=true, mengirim=false, dataPanel=null;
  var demo=panel.dataset.demo==='1';
  var csrf=document.querySelector('meta[name=csrf-token]').content;
  var input=document.getElementById('raka-panel-input');
  var statusEl=document.getElementById('raka-panel-status');
  function aturPanel(buka,simpan){
    document.body.classList.toggle('raka-terbuka',buka);
    panel.hidden=!buka;
    if(simpan!==false){try{localStorage.setItem('lp-raka-panel',buka?'buka':'tutup')}catch(e){}}
    if(buka && !dimuat){dimuat=true;muatPanel();}
    if(buka && !demo && innerWidth>860 && input)input.focus();
  }
  document.querySelectorAll('[data-buka-raka]').forEach(function(el){
    el.addEventListener('click',function(e){
      if(innerWidth<=860 && el.tagName==='A') return;
      e.preventDefault();
      aturPanel(!document.body.classList.contains('raka-terbuka'));
    });
  });
  document.querySelectorAll('[data-tutup-raka]').forEach(function(el){
    el.addEventListener('click',function(){aturPanel(false)});
  });
  document.addEventListener('keydown',function(e){
    if(e.key==='Escape'&&document.body.classList.contains('raka-terbuka'))aturPanel(false);
  });
  function el(tag,kelas,teks){var n=document.createElement(tag);if(kelas)n.className=kelas;if(teks!=null)n.textContent=teks;return n;}
  function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})}
  function inlineMd(s){
    s=esc(s);
    s=s.replace(/`([^`]+)`/g,'<code>$1</code>');
    s=s.replace(/\*\*([^*]+)\*\*/g,'<strong>$1</strong>');
    s=s.replace(/(^|[^*])\*([^*\n]+)\*/g,'$1<em>$2</em>');
    s=s.replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+|\/(?!\/)[^\s)]*)\)/g,'<a href="$2" rel="noopener">$1</a>');
    return s;
  }
  function renderMd(teks){
    var baris=String(teks||'').split(/\r?\n/), html='', daftar=null, tabel=[];
    function tutupDaftar(){if(daftar){html+='</'+daftar+'>';daftar=null;}}
    function flushTabel(){
      if(!tabel.length)return;
      if(tabel.length>=2){
        html+='<div class="raka-panel-tabel-wrap"><table class="raka-panel-tabel"><thead><tr>'+tabel[0].map(function(c){return '<th>'+inlineMd(c)+'</th>'}).join('')+'</tr></thead><tbody>';
        tabel.slice(2).forEach(function(r){html+='<tr>'+r.map(function(c){return '<td>'+inlineMd(c)+'</td>'}).join('')+'</tr>'});
        html+='</tbody></table></div>';
      } else tabel.forEach(function(r){html+='<p>'+inlineMd(r.join(' | '))+'</p>'});
      tabel=[];
    }
    baris.forEach(function(b){
      var t=b.trim();
      if(/^\|.*\|$/.test(t)){tutupDaftar();tabel.push(t.replace(/^\||\|$/g,'').split('|').map(function(c){return c.trim()}));return;}
      flushTabel();
      if(!t){tutupDaftar();return;}
      var judul=t.match(/^#{1,4}\s+(.*)$/);
      if(judul){tutupDaftar();html+='<p><strong>'+inlineMd(judul[1])+'</strong></p>';return;}
      var butir=t.match(/^[-*]\s+(.*)$/), nomor=t.match(/^\d+[.)]\s+(.*)$/);
      if(butir||nomor){
        var jenis=butir?'ul':'ol';
        if(daftar!==jenis){tutupDaftar();html+='<'+jenis+'>';daftar=jenis;}
        html+='<li>'+inlineMd((butir||nomor)[1])+'</li>';return;
      }
      tutupDaftar();html+='<p>'+inlineMd(t)+'</p>';
    });
    flushTabel();tutupDaftar();
    return html||'<p></p>';
  }
  function gulirBawah(){var isi=document.getElementById('raka-panel-isi');isi.scrollTop=isi.scrollHeight;}
  function unduhBlob(blob,nama){
    var a=document.createElement('a');a.href=URL.createObjectURL(blob);a.download=nama;document.body.appendChild(a);a.click();a.remove();
    setTimeout(function(){URL.revokeObjectURL(a.href)},3000);
  }
  function grafikSvg(data,judul){
    var bersih=(data||[]).filter(function(d){return d&&isFinite(Number(d.nilai))}).slice(0,8);
    if(!bersih.length)return '';
    var maks=Math.max.apply(null,bersih.map(function(d){return Math.abs(Number(d.nilai))}).concat([1]));
    var lebar=320,tinggi=170,dasar=132,lebarBar=Math.min(34,(lebar-30)/bersih.length-10);
    var svg='<svg viewBox="0 0 '+lebar+' '+tinggi+'" role="img" aria-label="'+esc(judul||'Grafik agregat Raka')+'">';
    svg+='<line x1="14" y1="'+dasar+'" x2="'+(lebar-10)+'" y2="'+dasar+'" stroke="#94a3b8" stroke-width="1"/>';
    bersih.forEach(function(d,i){
      var nilai=Number(d.nilai),h=Math.max(3,Math.abs(nilai)/maks*96),x=20+i*((lebar-34)/bersih.length);
      svg+='<rect x="'+x+'" y="'+(dasar-h)+'" width="'+lebarBar+'" height="'+h+'" rx="6" fill="#1d4ed8"/>';
      svg+='<text x="'+(x+lebarBar/2)+'" y="'+(dasar-h-6)+'" text-anchor="middle" font-size="11" font-weight="700" fill="#1e40af">'+esc(String(nilai))+'</text>';
      svg+='<text x="'+(x+lebarBar/2)+'" y="'+(dasar+16)+'" text-anchor="middle" font-size="9.5" fill="#64748b">'+esc(String(d.label).slice(0,14))+'</text>';
    });
    return svg+'</svg>';
  }
  function diagramSvg(data){
    var bersih=(data||[]).filter(function(d){return d&&d.label}).slice(0,5);
    if(!bersih.length)return '';
    var svg='<svg viewBox="0 0 320 '+(56+bersih.length*44)+'" role="img" aria-label="Diagram agregat Raka">';
    svg+='<rect x="95" y="6" width="130" height="34" rx="17" fill="#172554"/><text x="160" y="28" text-anchor="middle" font-size="12" font-weight="800" fill="#fff">Raka · agregat</text>';
    bersih.forEach(function(d,i){
      var y=58+i*44;
      svg+='<path d="M160 40 C160 '+(y+8)+' 70 '+(y+8)+' 70 '+(y+16)+'" fill="none" stroke="#7dd3fc" stroke-width="2"/>';
      svg+='<rect x="20" y="'+y+'" width="280" height="34" rx="12" fill="#e3f2fd" stroke="#bae6fd"/>';
      svg+='<text x="34" y="'+(y+22)+'" font-size="11.5" font-weight="700" fill="#172554">'+esc(String(d.label).slice(0,34))+' · '+esc(String(d.nilai))+'</text>';
    });
    return svg+'</svg>';
  }
  function bacakan(teks,tombol){
    if(!window.speechSynthesis){statusEl.textContent='Bacakan tidak didukung browser ini.';return;}
    if(speechSynthesis.speaking){speechSynthesis.cancel();tombol.textContent='Bacakan';return;}
    var u=new SpeechSynthesisUtterance(String(teks||'').replace(/[*#|`>]/g,'').slice(0,1200));
    u.lang='id-ID';
    var suara=speechSynthesis.getVoices().find(function(v){return v.lang&&v.lang.indexOf('id')===0});
    if(suara)u.voice=suara;
    tombol.textContent='Stop';
    u.onend=u.onerror=function(){tombol.textContent='Bacakan';};
    speechSynthesis.speak(u);
  }
  function gelembung(m,mengalir){
    var saya=m.peran==='admin'||m.peran==='kamu';
    var wadah=document.getElementById('raka-panel-pesan');
    var baris=el('div','raka-panel-baris'+(saya?' saya':''));
    if(!saya){
      var img=el('img','avatar-raka');img.src='/images/raka/raka-bundaran.gif';img.alt='';img.onerror=function(){this.onerror=null;this.src='/images/raka/raka-bundaran.jpg'};baris.appendChild(img);
    }
    var g=el('div','raka-panel-gelembung');
    if(m.kutipan){
      var q=el('div','raka-panel-kutipan');
      q.appendChild(el('b',null,'Membalas'));
      q.appendChild(document.createTextNode(m.kutipan));
      g.appendChild(q);
    }
    var isiMd=el('div');
    g.appendChild(isiMd);
    if(m.lampiran_nama&&m.id){
      var a=el('a','raka-panel-lampiran','Lampiran: '+m.lampiran_nama);
      a.href='/admin/ai/chat/lampiran/'+m.id;g.appendChild(a);
    }
    (m.peringatan||[]).forEach(function(teks){
      var w=el('div','raka-panel-kutipan');
      w.appendChild(el('b',null,'Peringatan ambang'));
      w.appendChild(document.createTextNode(teks+' Raka hanya menandai, tidak mengeksekusi.'));
      g.appendChild(w);
    });
    var grafikData=(m.grafik&&m.grafik.length)?m.grafik.map(function(d){
      return {label:d.label,nilai:(d.kini!=null?d.kini:(d.nilai!=null?d.nilai:d.selisih))};
    }):null;
    if(grafikData&&grafikData.some(function(d){return isFinite(Number(d.nilai))})){
      var kotak=el('div','raka-panel-grafik');
      kotak.appendChild(el('h4',null,'Grafik dan diagram agregat server'));
      var wadahSvg=el('div');wadahSvg.innerHTML=grafikSvg(grafikData,'Grafik agregat Raka')+diagramSvg(grafikData);
      kotak.appendChild(wadahSvg);
      var unduhBar=el('div','raka-panel-unduh');
      [['CSV','csv'],['PNG grafik','png'],['SVG diagram','svg']].forEach(function(pair){
        var b=el('button',null,'Unduh '+pair[0]);b.type='button';
        b.addEventListener('click',function(){
          if(pair[1]==='csv'){
            var csv='\ufeffBagian;Jumlah\r\n'+grafikData.map(function(d){
              var l=String(d.label).replace(/^[\t\r ]*([=+\-@])/,"'$1");
              return '"'+l.replace(/"/g,'""')+'";'+String(d.nilai).replace('.',',');
            }).join('\r\n')+'\r\n';
            unduhBlob(new Blob([csv],{type:'text/csv;charset=utf-8'}),'agregat-raka.csv');
          } else if(pair[1]==='svg'){
            unduhBlob(new Blob([diagramSvg(grafikData)],{type:'image/svg+xml'}),'diagram-raka.svg');
          } else {
            var svgTeks=grafikSvg(grafikData,'Grafik agregat Raka');
            var url=URL.createObjectURL(new Blob([svgTeks],{type:'image/svg+xml'}));
            var gambar=new Image();
            gambar.onload=function(){
              var kanvas=document.createElement('canvas');kanvas.width=960;kanvas.height=510;
              var ctx=kanvas.getContext('2d');ctx.fillStyle='#ffffff';ctx.fillRect(0,0,960,510);
              ctx.drawImage(gambar,0,0,960,510);URL.revokeObjectURL(url);
              kanvas.toBlob(function(blob){if(blob)unduhBlob(blob,'grafik-raka.png')},'image/png');
            };
            gambar.src=url;
          }
        });
        unduhBar.appendChild(b);
      });
      kotak.appendChild(unduhBar);
      g.appendChild(kotak);
    }
    if(m.usul&&m.usul.length){
      var daftar=el('div','raka-panel-usul');daftar.style.marginTop='10px';
      m.usul.forEach(function(u){
        var a=el('a');a.href=u.url;a.appendChild(document.createTextNode(u.teks+' '));
        a.appendChild(el('b',null,u.label));daftar.appendChild(a);
      });
      g.appendChild(daftar);
    }
    var aksi=el('div','raka-panel-aksi-pesan');
    if(!demo&&m.id){
      var bBalas=el('button',null,'Balas');bBalas.type='button';
      bBalas.addEventListener('click',function(){
        balasId=m.id;balasKutipan=String(m.isi||'').slice(0,160);
        document.getElementById('raka-panel-balas-teks').textContent='Membalas: '+balasKutipan;
        document.getElementById('raka-panel-balas-bar').hidden=false;
        if(input)input.focus();
      });
      aksi.appendChild(bBalas);
    }
    var bBaca=el('button',null,'Bacakan');bBaca.type='button';
    bBaca.addEventListener('click',function(){bacakan(m.isi,bBaca)});
    aksi.appendChild(bBaca);
    var bUnduh=el('button',null,'Ekspor Markdown');bUnduh.type='button';
    bUnduh.addEventListener('click',function(){
      unduhBlob(new Blob([String(m.isi||'')],{type:'text/markdown;charset=utf-8'}),'jawaban-raka.md');
    });
    aksi.appendChild(bUnduh);
    if(!demo&&!saya&&m.id){
      var bPin=el('button',null,m.pin?'Lepas pin':'Pin');bPin.type='button';
      bPin.addEventListener('click',function(){
        bPin.disabled=true;
        fetch('/admin/ai/chat/pin/'+m.id,{method:'POST',credentials:'same-origin',headers:{'Accept':'application/json','X-CSRF-TOKEN':csrf}})
          .then(function(r){if(!r.ok)throw new Error('HTTP '+r.status);return r.json()})
          .then(function(h){bPin.textContent=h.pin?'Lepas pin':'Pin';statusEl.textContent=h.pin?'Jawaban Raka dipin.':'Pin jawaban Raka dilepas.';})
          .catch(function(){statusEl.textContent='Pin gagal diubah. Coba lagi.';})
          .finally(function(){bPin.disabled=false;});
      });
      aksi.appendChild(bPin);
    }
    g.appendChild(aksi);
    baris.appendChild(g);
    wadah.appendChild(baris);
    var teksPenuh=String(m.isi||'');
    if(mengalir&&!saya&&!matchMedia('(prefers-reduced-motion: reduce)').matches){
      var kata=teksPenuh.split(/(\s+)/),tampil='',i=0;
      var timer=setInterval(function(){
        tampil+=kata.slice(i,i+4).join('');i+=4;
        isiMd.innerHTML=renderMd(tampil);gulirBawah();
        if(i>=kata.length){clearInterval(timer);isiMd.innerHTML=renderMd(teksPenuh);gulirBawah();}
      },28);
    } else {
      isiMd.innerHTML=renderMd(teksPenuh);
    }
    gulirBawah();
    return baris;
  }
  function blokJudul(wadah,judul,isiNode){
    var blok=el('div','raka-panel-blok');blok.style.marginTop='12px';
    blok.appendChild(el('h3',null,judul));blok.appendChild(isiNode);wadah.appendChild(blok);
    return blok;
  }
  function renderAlat(d){
    var alat=document.getElementById('raka-panel-alat');alat.innerHTML='';
    var ambang=d.ambang||{ambang_sengketa:5,ambang_moderasi:10,briefing_aktif:true};
    var detAmbang=el('details');
    detAmbang.appendChild(el('summary',null,'Briefing pagi dan Ambang peringatan'));
    var isiAmbang=el('div','raka-panel-alat-isi');
    if(dataPanel&&dataPanel.briefing)isiAmbang.appendChild(el('p','kosong',dataPanel.briefing));
    if(demo){
      isiAmbang.appendChild(el('p','kosong','Mode demo hanya baca. Ambang sengketa '+ambang.ambang_sengketa+', ambang moderasi '+ambang.ambang_moderasi+'.'));
    } else {
      var formAmbang=el('form');
      formAmbang.innerHTML='<div class="baris-dua"><label>Ambang sengketa<input type="number" name="ambang_sengketa" min="1" max="10000" required value="'+esc(String(ambang.ambang_sengketa))+'"></label>'
        +'<label>Ambang moderasi<input type="number" name="ambang_moderasi" min="1" max="10000" required value="'+esc(String(ambang.ambang_moderasi))+'"></label></div>'
        +'<label class="cek" style="margin-top:10px"><input type="checkbox" name="briefing_aktif" value="1"'+(ambang.briefing_aktif?' checked':'')+'> Briefing pagi otomatis 07.00</label>'
        +'<button type="submit" class="tombol primer" style="margin-top:10px">Simpan ambang</button>';
      formAmbang.addEventListener('submit',function(e){
        e.preventDefault();
        var fd=new FormData(formAmbang);fd.append('_token',csrf);
        fetch('/admin/ai/chat/ambang',{method:'POST',body:fd,credentials:'same-origin',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}})
          .then(function(r){if(!r.ok)throw new Error('HTTP '+r.status);return r.json()})
          .then(function(){statusEl.textContent='Ambang peringatan Raka disimpan. Raka hanya menandai.';})
          .catch(function(){statusEl.textContent='Ambang gagal disimpan. Coba lagi.';});
      });
      isiAmbang.appendChild(formAmbang);
    }
    detAmbang.appendChild(isiAmbang);alat.appendChild(detAmbang);
    var detRentang=el('details');
    detRentang.appendChild(el('summary',null,'Tanya rentang tanggal'));
    var isiRentang=el('div','raka-panel-alat-isi');
    var hariIni=new Date().toISOString().slice(0,10);
    var formRentang=el('form');
    formRentang.innerHTML='<div class="baris-dua"><label>Dari tanggal<input type="date" name="tanggal_dari" required value="'+hariIni+'"></label>'
      +'<label>Sampai tanggal<input type="date" name="tanggal_sampai" required value="'+hariIni+'"></label></div>'
      +'<button type="submit" class="tombol primer" style="margin-top:10px"'+(demo?' disabled':'')+'>Tanya rentang tanggal</button>';
    formRentang.addEventListener('submit',function(e){
      e.preventDefault();
      var dari=formRentang.querySelector('[name=tanggal_dari]').value;
      var sampai=formRentang.querySelector('[name=tanggal_sampai]').value;
      kirimPanel('Ringkas agregat dari '+dari+' sampai '+sampai,{tanggal_dari:dari,tanggal_sampai:sampai});
    });
    isiRentang.appendChild(formRentang);detRentang.appendChild(isiRentang);alat.appendChild(detRentang);
    var detEkspor=el('details');
    detEkspor.appendChild(el('summary',null,'Ekspor ringkasan dan kanvas'));
    var isiEkspor=el('div','raka-panel-alat-isi');
    var unduhBar=el('div','raka-panel-unduh');
    var aPdf=el('a',null,'Ekspor PDF');aPdf.href='/admin/ai/chat/ekspor?format=pdf';
    var aCsv=el('a',null,'Ekspor CSV');aCsv.href='/admin/ai/chat/ekspor?format=csv';
    var bKanvas=el('button',null,'Tabel grafik diagram');bKanvas.type='button';bKanvas.disabled=demo;
    bKanvas.addEventListener('click',function(){kirimPanel('Buatkan tabel grafik diagram agregat')});
    unduhBar.appendChild(aPdf);unduhBar.appendChild(aCsv);unduhBar.appendChild(bKanvas);
    isiEkspor.appendChild(unduhBar);
    isiEkspor.appendChild(el('p','kosong','Ekspor ringkasan tanpa data pribadi. Kanvas dari angka server yang sama.'));
    detEkspor.appendChild(isiEkspor);alat.appendChild(detEkspor);
  }
  function kelolaChat(id,aksi,judul){
    if(demo)return;
    var fd=new FormData();fd.append('_token',csrf);fd.append('aksi',aksi);
    if(judul)fd.append('judul',judul);
    fetch('/admin/ai/chat/kelola/'+id,{method:'POST',body:fd,credentials:'same-origin',headers:{'Accept':'application/json'}})
      .then(function(r){return r.json().then(function(h){if(!r.ok)throw new Error(h.pesan||'Gagal');return h;})})
      .then(function(){dimuat=false;muatPanel();statusEl.textContent='Riwayat chat diperbarui.';})
      .catch(function(e){statusEl.textContent=e.message;});
  }
  function renderDaftar(d){
    var isi=document.getElementById('raka-panel-daftar-isi');isi.innerHTML='';
    var cari=(document.getElementById('raka-panel-cari-chat').value||'').toLowerCase();
    var chats=(d.chats||[]).filter(function(c){return !cari||String(c.judul||'').toLowerCase().indexOf(cari)>-1;})
      .sort(function(a,b){return (b.pin?1:0)-(a.pin?1:0);});
    if(!chats.length){isi.appendChild(el('p','kosong','Tidak ada chat yang cocok.'));return;}
    var kelompokTerakhir='';
    chats.forEach(function(c){
      var kelompok=c.arsip?'Arsip':(c.pin?'Dipin':(c.kelompok||'Riwayat'));
      if(kelompok!==kelompokTerakhir){kelompokTerakhir=kelompok;isi.appendChild(el('p','raka-retensi',kelompok));}
      var baris=el('div');baris.style.cssText='display:flex;align-items:center;gap:4px';
      var b=el('button','raka-panel-chat-item'+(chatId===c.id?' aktif':''));b.type='button';b.style.flex='1';b.style.minWidth='0';
      b.appendChild(el('b',null,(c.pin?'📌 ':'')+(c.judul||'Chat Raka')));
      b.appendChild(el('span',null,c.waktu||''));
      b.addEventListener('click',function(){bukaChat(c.id)});
      baris.appendChild(b);
      [['✎','Ganti nama',function(){var j=prompt('Nama chat baru',c.judul||'');if(j)kelolaChat(c.id,'ganti_nama',j);}],
       [c.pin?'Lepas pin':'Pin','Pin chat',function(){kelolaChat(c.id,'pin');}],
       [c.arsip?'Buka arsip':'Arsip','Arsip chat',function(){kelolaChat(c.id,'arsip');}],
       ['Hapus','Hapus chat',function(){if(confirm('Hapus chat ini? Chat berisi jawaban dipin terlindungi.'))kelolaChat(c.id,'hapus');}]]
      .forEach(function(a){
        var tombol=el('button','raka-panel-aksi',a[0]);tombol.type='button';tombol.title=a[1];tombol.disabled=demo;
        tombol.addEventListener('click',a[2]);baris.appendChild(tombol);
      });
      isi.appendChild(baris);
    });
  }
  function bukaChat(id){
    fetch('/admin/ai/chat?chat='+encodeURIComponent(id),{credentials:'same-origin',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}})
      .then(function(r){if(!r.ok)throw new Error('HTTP '+r.status);return r.json()})
      .then(function(h){
        chatId=h.chat_id||id;
        aturPemulaRaka(!(h.pesan&&h.pesan.length));
        document.getElementById('raka-panel-pesan').innerHTML='';
        (h.pesan||[]).forEach(function(m){gelembung(m,false)});
        document.getElementById('raka-panel-daftar').hidden=true;
        document.getElementById('raka-panel-chats').setAttribute('aria-expanded','false');
        if(dataPanel)renderDaftar(dataPanel);
        gulirBawah();
      })
      .catch(function(){statusEl.textContent='Riwayat chat gagal dibuka. Coba lagi.';});
  }
  function muatPanel(){
    fetch('/admin/ai/panel',{headers:{'Accept':'application/json'},credentials:'same-origin',cache:'no-store'})
      .then(function(r){if(!r.ok)throw new Error('HTTP '+r.status);return r.json()})
      .then(function(d){
        dataPanel=d;
        document.getElementById('raka-panel-pesan').innerHTML='';
        document.getElementById('raka-panel-aktif').textContent=d.aktif?'Aktif':'Mati';
        var kirimPanelBtn=document.getElementById('raka-panel-kirim');if(kirimPanelBtn)kirimPanelBtn.disabled=!d.aktif||demo;
        document.querySelectorAll('#raka-panel-chip button').forEach(function(c){c.disabled=!d.aktif||demo;});
        var wadah=document.getElementById('raka-panel-data');wadah.innerHTML='';
        gelembung({peran:'raka',isi:'Halo, saya Raka, Penjaga Platform di tab '+(panel.dataset.konteksTab||'Admin Platform')+'. Saya meringkas agregat anonim dan mengusulkan tindakan. Eksekusi selalu konfirmasi manusia.'},false);
        var stat=el('div','raka-panel-stat');
        (d.statistik||[]).forEach(function(s){
          var kotak=el('div');kotak.appendChild(el('b',null,String(s.nilai)));kotak.appendChild(el('span',null,s.label));stat.appendChild(kotak);
        });
        wadah.appendChild(stat);
        blokJudul(wadah,'Briefing hari ini',el('p',null,d.briefing||''));
        if(d.peringatan&&d.peringatan.length){
          blokJudul(wadah,'Peringatan ambang',el('p',null,d.peringatan.join(' ')+' Raka hanya menandai, tidak mengeksekusi.'));
        }
        if(d.usul&&d.usul.length){
          var daftar=el('div','raka-panel-usul');
          d.usul.forEach(function(u){
            var a=el('a');a.href=u.url;a.appendChild(document.createTextNode(u.teks+' '));
            a.appendChild(el('b',null,u.label));daftar.appendChild(a);
          });
          blokJudul(wadah,'Usul tindakan',daftar);
        }
        if(d.pin&&d.pin.length){
          var pinDaftar=el('div','raka-panel-usul');
          d.pin.forEach(function(m){
            var a=el('a',null,m.isi);a.href='/admin/ai/chat?chat='+m.chat_id;pinDaftar.appendChild(a);
          });
          blokJudul(wadah,'Jawaban dipin',pinDaftar);
        }
        if(demo)wadah.appendChild(el('p','kosong','Mode demo hanya baca. Panel bisa dilihat, chat tidak bisa dikirim.'));
        aturPemulaRaka(true);
        renderAlat(d);
        renderDaftar(d);
        document.getElementById('raka-panel-isi').scrollTop=0;
      })
      .catch(function(){
        document.getElementById('raka-panel-data').innerHTML='<p class="kosong">Panel Raka gagal dimuat. Buka chat Raka penuh.</p>';
      });
  }
  function aturPemulaRaka(tampil){
    var data=document.getElementById('raka-panel-data');
    if(data)data.hidden=!tampil;
  }
  function kirimPanel(pesan,tambahan){
    if(demo||mengirim||!String(pesan||'').trim())return;
    mengirim=true;
    aturPemulaRaka(false);
    var tombolKirim=document.getElementById('raka-panel-kirim');
    tombolKirim.disabled=true;tombolKirim.textContent='Raka mikir...';
    var kutipanTampil=balasId?balasKutipan:null;
    var barisSaya=gelembung({peran:'admin',isi:pesan,kutipan:kutipanTampil},false);
    var barisMikir=el('div','raka-panel-baris raka-panel-mikir-baris');barisMikir.setAttribute('role','status');
    var avatarMikir=el('img','avatar-raka');avatarMikir.src='/images/raka/raka-bundaran.gif';avatarMikir.alt='';avatarMikir.onerror=function(){this.onerror=null;this.src='/images/raka/raka-bundaran.jpg'};barisMikir.appendChild(avatarMikir);
    var gelembungMikir=el('div','raka-panel-gelembung raka-panel-mikir-bubble');
    gelembungMikir.innerHTML='<span class="raka-pill-mikir" aria-label="Raka sedang berpikir"><span class="teks">Raka sedang mikir</span><span class="matrik" aria-hidden="true">'+Array.from({length:9},function(_,i){return '<span style="--d:'+(i*90)+'ms"></span>'}).join('')+'</span></span>';
    barisMikir.appendChild(gelembungMikir);
    document.getElementById('raka-panel-pesan').appendChild(barisMikir);gulirBawah();
    var fd=new FormData();
    fd.append('pesan',pesan);
    if(konteksAktif)fd.append('konteks_tab',panel.dataset.konteksTab||'Admin Platform');
    if(chatId)fd.append('chat_id',chatId);
    if(balasId)fd.append('balas_id',balasId);
    if(tambahan)Object.keys(tambahan).forEach(function(k){fd.append(k,tambahan[k])});
    var berkas=document.getElementById('raka-panel-lampiran');
    if(berkas.files&&berkas.files[0])fd.append('lampiran',berkas.files[0]);
    fd.append('_token',csrf);
    fetch('/admin/ai/chat/kirim',{method:'POST',body:fd,credentials:'same-origin',cache:'no-store',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}})
      .then(function(r){return r.json().catch(function(){return{}}).then(function(d){return{ok:r.ok,d:d}})})
      .then(function(x){
        barisMikir.remove();
        if(!x.ok){gelembung({peran:'raka',isi:x.d.pesan||'Pesan gagal dikirim. Periksa lampiran maksimal 5 MB lalu coba lagi.'},false);return;}
        chatId=x.d.chat_id;
        if(x.d.pesan_admin&&x.d.pesan_admin.id){
          var aksiSaya=barisSaya.querySelector('.raka-panel-aksi-pesan');
          if(aksiSaya&&!demo){
            var bBalas=el('button',null,'Balas');bBalas.type='button';
            bBalas.addEventListener('click',function(){
              balasId=x.d.pesan_admin.id;balasKutipan=String(x.d.pesan_admin.isi||'').slice(0,160);
              document.getElementById('raka-panel-balas-teks').textContent='Membalas: '+balasKutipan;
              document.getElementById('raka-panel-balas-bar').hidden=false;
              if(input)input.focus();
            });
            aksiSaya.insertBefore(bBalas,aksiSaya.firstChild);
          }
          if(x.d.pesan_admin.lampiran_nama){
            var a=el('a','raka-panel-lampiran','Lampiran: '+x.d.pesan_admin.lampiran_nama);
            a.href='/admin/ai/chat/lampiran/'+x.d.pesan_admin.id;
            barisSaya.querySelector('.raka-panel-gelembung').insertBefore(a,barisSaya.querySelector('.raka-panel-aksi-pesan'));
          }
        }
        gelembung(x.d.pesan_raka,true);
        balasId=null;balasKutipan='';
        document.getElementById('raka-panel-balas-bar').hidden=true;
        berkas.value='';
        document.getElementById('raka-panel-lampiran-bar').hidden=true;
      })
      .catch(function(){barisMikir.remove();gelembung({peran:'raka',isi:'Pesan gagal dikirim. Periksa sambungan lalu coba lagi.'},false);})
      .finally(function(){
        mengirim=false;tombolKirim.disabled=demo;tombolKirim.textContent='Kirim';
        if(input&&innerWidth>860)input.focus({preventScroll:true});
      });
  }
  var form=document.getElementById('raka-panel-form');
  form.addEventListener('submit',function(e){
    e.preventDefault();
    var pesan=input.value;input.value='';kirimPanel(pesan);
  });
  input.addEventListener('keydown',function(e){
    if(e.key==='Enter'&&!e.shiftKey){e.preventDefault();form.requestSubmit();}
  });
  document.querySelectorAll('[data-panel-chip]').forEach(function(b){
    b.disabled=demo;
    b.addEventListener('click',function(){kirimPanel(b.dataset.panelChip)});
  });
  document.getElementById('raka-panel-balas-batal').addEventListener('click',function(){
    balasId=null;balasKutipan='';document.getElementById('raka-panel-balas-bar').hidden=true;
  });
  document.getElementById('raka-panel-lepas-konteks').addEventListener('click',function(){
    konteksAktif=false;document.getElementById('raka-panel-konteks-chip').hidden=true;
    statusEl.textContent='Konteks tab dilepas untuk chat panel ini.';
  });
  var berkasInput=document.getElementById('raka-panel-lampiran');
  document.getElementById('raka-panel-lampiran-tombol').addEventListener('click',function(){berkasInput.click()});
  berkasInput.addEventListener('change',function(){
    var f=berkasInput.files&&berkasInput.files[0];
    if(!f)return;
    if(f.size>5*1024*1024){
      statusEl.textContent='Lampiran maksimal 5 MB.';berkasInput.value='';return;
    }
    document.getElementById('raka-panel-lampiran-nama').textContent='Lampiran: '+f.name+' · privat, isi gambar dan PDF tidak dibaca Raka';
    document.getElementById('raka-panel-lampiran-bar').hidden=false;
  });
  document.getElementById('raka-panel-lampiran-batal').addEventListener('click',function(){
    berkasInput.value='';document.getElementById('raka-panel-lampiran-bar').hidden=true;
  });
  var mic=document.getElementById('raka-panel-mic'),pengenal=null;
  mic.addEventListener('click',function(){
    var SR=window.SpeechRecognition||window.webkitSpeechRecognition;
    if(!SR){statusEl.textContent='Input suara tidak didukung browser ini.';return;}
    if(pengenal){pengenal.stop();return;}
    pengenal=new SR();pengenal.lang='id-ID';pengenal.interimResults=true;
    mic.classList.add('merekam');statusEl.textContent='Mendengarkan... ketuk mic lagi untuk berhenti.';
    pengenal.onresult=function(e){
      var teks='';
      for(var i=e.resultIndex;i<e.results.length;i++)teks+=e.results[i][0].transcript;
      if(teks.trim())input.value=(input.value+' '+teks).trim();
    };
    pengenal.onerror=function(){statusEl.textContent='Input suara gagal. Periksa izin mic.';};
    pengenal.onend=function(){pengenal=null;mic.classList.remove('merekam');if(statusEl.textContent.indexOf('Mendengarkan')===0)statusEl.textContent='';};
    pengenal.start();
  });
  var tombolChats=document.getElementById('raka-panel-chats');
  tombolChats.addEventListener('click',function(){
    var daftar=document.getElementById('raka-panel-daftar');
    daftar.hidden=!daftar.hidden;
    tombolChats.setAttribute('aria-expanded',daftar.hidden?'false':'true');
  });
  document.getElementById('raka-panel-daftar-tutup').addEventListener('click',function(){
    document.getElementById('raka-panel-daftar').hidden=true;
    tombolChats.setAttribute('aria-expanded','false');
  });
  document.getElementById('raka-panel-cari-chat').addEventListener('input',function(){if(dataPanel)renderDaftar(dataPanel);});
  document.getElementById('raka-panel-hapus-semua').addEventListener('click',function(){
    if(demo||!confirm('Hapus semua riwayat chat Raka? Chat berisi jawaban dipin terlindungi dan dipertahankan.'))return;
    var fd=new FormData();fd.append('_token',csrf);
    fetch('/admin/ai/chat/hapus-riwayat',{method:'POST',body:fd,credentials:'same-origin',headers:{'Accept':'application/json'}})
      .then(function(r){if(!r.ok)throw new Error('HTTP '+r.status);return r.json()})
      .then(function(h){chatId=null;dimuat=false;muatPanel();statusEl.textContent=h.terhapus+' chat terhapus, chat pin dipertahankan.';})
      .catch(function(){statusEl.textContent='Hapus riwayat gagal. Coba lagi.';});
  });
  document.getElementById('raka-panel-baru').addEventListener('click',function(){
    if(demo)return;
    var fd=new FormData();fd.append('_token',csrf);
    fetch('/admin/ai/chat/baru',{method:'POST',body:fd,credentials:'same-origin',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}})
      .then(function(r){if(!r.ok)throw new Error('HTTP '+r.status);return r.json()})
      .then(function(h){
        chatId=h.chat_id;
        aturPemulaRaka(true);
        document.getElementById('raka-panel-pesan').innerHTML='';
        gelembung({peran:'raka',isi:'Chat baru dimulai. Tanya ringkasan, tren, sengketa, atau minta tabel grafik diagram agregat.'},false);
        statusEl.textContent='Chat baru Raka dimulai.';
        if(input)input.focus();
      })
      .catch(function(){statusEl.textContent='Chat baru gagal dibuat. Coba lagi.';});
  });
  try{document.body.classList.add('kepadatan-'+(localStorage.getItem('lp-kepadatan-admin')||'normal'));}catch(e){}
  try{
    if(innerWidth>1024&&localStorage.getItem('lp-raka-panel')==='buka')aturPanel(true,false);
  }catch(e){}
})();
</script>
<script>
(function(){
  if(document.documentElement.lang!=='en' && '{{ session('admin_bahasa', 'id') }}'!=='en')return;
  var kamusAdminEn={"Nonaktifkan pengumuman": "Deactivate announcement", "Aktifkan pengumuman": "Activate announcement", "Nonaktifkan": "Deactivate", "Pilih alasan atau tulis sendiri": "Choose a reason or write your own", "Misalnya laporan terbukti, foto menyesatkan": "For example report proven, misleading photo", "Sengketa": "Disputes", "Moderasi": "Moderation", "Antrean gagal": "Failed queue", "Briefing Raka": "Raka briefing", "Ketik tanggal": "Type date", "Sembunyikan input": "Hide input", "Pilih tanggal": "Choose date", "Minggu": "Sunday", "Senin": "Monday", "Selasa": "Tuesday", "Rabu": "Wednesday", "Kamis": "Thursday", "Jumat": "Friday", "Sabtu": "Saturday", "Hari": "Day", "Jam WIB, roda scroll": "WIB time, scroll wheel", "Ekspor audit terjadwal aktif": "Scheduled audit export active", "Jadwal ekspor disimpan.": "Export schedule saved.", "Simpan jadwal ekspor": "Save export schedule", "Email ringkasan": "Summary email", "Permanen": "Permanent", "Menampilkan": "Showing", "Sebelumnya": "Previous", "Berikutnya": "Next", "Matikan 2FA hanya lewat tombol di Profil Keamanan dengan kata sandi dan kode 2FA. Tautan langsung tidak menjalankan apa pun.": "Turning off 2FA only works through the button in Security Profile with your password and 2FA code. A direct link does not run anything.", "Pilih berkas": "Choose file", "Belum ada berkas dipilih": "No file selected", "Terbitkan pengumuman": "Publish announcement", "Admin aktif": "Active admins", "Analitik 14 hari": "14-day analytics", "Anomali dari aturan server": "Anomalies from server rules", "Antrean moderasi": "Moderation queue", "Antrean prioritas laporan": "Report priority queue", "Atur verifikasi dua langkah": "Set up two-step verification", "Audit log admin": "Admin audit log", "Audit terakhir": "Latest audit", "Backup database": "Database backup", "Banding moderasi": "Moderation appeals", "Briefing hari ini": "Today's briefing", "Buat pengumuman": "Create announcement", "Cara 1, undangan email tautan sekali pakai": "Method 1, one-time email invitation link", "Cara 2, pilih akun terdaftar": "Method 2, choose a registered account", "Cara 3, kode manual sekali pakai": "Method 3, one-time manual code", "Chat dengan Raka": "Chat with Raka", "Edit isi tabel": "Edit table contents", "Error terakhir": "Latest errors", "Ganti kata sandi": "Change password", "Grafik antrean gagal 7 hari": "Failed queue chart, 7 days", "Isi tabel": "Table contents", "Kanvas agregat": "Aggregate canvas", "Kata terlarang": "Forbidden words", "Kategori produk": "Product categories", "Kelola admin platform": "Manage platform admins", "Kepastian 2FA administrator": "Administrator 2FA status", "Kesehatan sistem": "System health", "Kode pemulihan": "Recovery codes", "Kupon platform": "Platform coupons", "Lihat key": "View key", "Log keamanan": "Security log", "Masuk admin": "Admin sign in", "Mode pemeliharaan": "Maintenance mode", "Operasional platform": "Platform operations", "Pengaturan Raka": "Raka settings", "Pengumuman platform": "Platform announcements", "Pengumuman tercatat": "Recorded announcements", "Persetujuan dua admin": "Two-admin approval", "Personalisasi tampilan": "Display personalization", "Profil keamanan admin": "Admin security profile", "Raka, AI Admin Platform": "Raka, Platform AI Admin", "Ringkasan dan usul tindakan": "Summary and suggested actions", "Ringkasan keadaan": "Situation summary", "Riwayat chat": "Chat history", "Riwayat edit database": "Database edit history", "Riwayat perubahan izin admin": "Admin permission change history", "Rotasi authenticator": "Rotate authenticator", "Sambungan admin dan perizinannya": "Admin connections and permissions", "Sambungan dan error": "Connections and errors", "Sambungan per kanal": "Connections by channel", "Sambungan perlu perhatian": "Connections needing attention", "Semua laporan": "All reports", "Semua pengguna": "All users", "Semua produk": "All products", "Semua toko": "All stores", "Sengketa refund dan retur": "Refund and return disputes", "Sesi aktif": "Active sessions", "Simulasi dampak moderasi": "Moderation impact simulation", "Status verifikasi dua langkah": "Two-step verification status", "Struktur tabel": "Table structure", "Sumber agregat Raka": "Raka aggregate sources", "Tambah admin": "Add admin", "Template moderasi, daftar pantau, catatan internal": "Moderation templates, watchlist, internal notes", "Tindakan admin tercatat": "Recorded admin actions", "Toko terbaru": "Latest stores", "Undangan admin": "Admin invitations", "Usul tindakan": "Suggested actions", "Verifikasi dua langkah": "Two-step verification", "Webhook, ekspor terjadwal, API admin": "Webhook, scheduled export, admin API", "Simpan": "Save", "Batal": "Cancel", "Cari": "Search", "Lihat semua": "View all", "Audit log": "Audit log", "Terverifikasi": "Verified", "Dibekukan": "Frozen", "Aktif": "Active", "Mati": "Off", "Gagal": "Failed", "Periksa": "Check", "Cabut": "Revoke", "Cabut terpilih": "Revoke selected", "Sesi ini": "This session", "Detail user agent": "User agent details", "Tambah": "Add", "Unduh": "Download", "Hapus": "Delete", "Ulangi antrean": "Retry queue", "Hapus antrean gagal": "Delete failed queue", "Detail antrean gagal": "Failed queue details", "Buat backup sekarang": "Create backup now", "Riwayat backup": "Backup history", "Simpan retensi": "Save retention", "Matikan pemeliharaan": "Turn off maintenance", "Nyalakan pemeliharaan": "Turn on maintenance", "Simpan jadwal pemeliharaan": "Save maintenance schedule", "Simpan kata terlarang": "Save forbidden words", "Mulai pemeliharaan terjadwal, roda tanggal dan jam": "Scheduled maintenance start, date and time wheel", "Selesai pemeliharaan terjadwal, roda tanggal dan jam": "Scheduled maintenance end, date and time wheel", "Nama admin": "Admin name", "Email terpisah": "Separate email", "Preset akses": "Access preset", "Tingkat admin": "Admin level", "Izin tab untuk Admin biasa": "Tab permissions for regular Admin", "Email penerima": "Recipient email", "Berlaku tautan, jam": "Link validity, hours", "Buat undangan tautan": "Create invitation link", "Akun terdaftar": "Registered account", "Cari akun": "Search account", "Angkat jadi admin": "Promote to admin", "Berlaku kode, jam": "Code validity, hours", "Buat kode manual": "Create manual code", "Simpan akses": "Save access", "Atur tingkat dan izin tab": "Set level and tab permissions", "Detail akses admin": "Admin access details", "Simpan perizinan sambungan": "Save connection permissions", "Jam tenang mulai, roda scroll": "Quiet hours start, scroll wheel", "Jam tenang selesai, roda scroll": "Quiet hours end, scroll wheel", "Kata sandi lama": "Old password", "Kata sandi baru": "New password", "Ulangi kata sandi baru": "Repeat new password", "Kode authenticator lama": "Old authenticator code", "Buat kunci authenticator baru": "Create new authenticator key", "Kode authenticator saat ini": "Current authenticator code", "Buat ulang kode pemulihan": "Regenerate recovery codes", "Cabut sesi lain": "Revoke other sessions", "Tema": "Theme", "Bahasa": "Language", "Kepadatan tampilan": "Display density", "Tab pintasan awal": "Initial shortcut tab", "Simpan personalisasi": "Save personalization", "Terang": "Light", "Gelap": "Dark", "Rapat": "Compact", "Normal": "Normal", "Lega": "Comfortable", "Tindakan": "Action", "ID target": "Target ID", "Simulasikan dampak": "Simulate impact", "Semua banding": "All appeals", "Menunggu": "Waiting", "Diterima": "Accepted", "Ditolak": "Rejected", "Kode kupon": "Coupon code", "Jenis": "Type", "Nilai": "Value", "Min. belanja": "Min. spend", "Buat kupon platform": "Create platform coupon", "Dari kategori": "From category", "Menjadi kategori": "To category", "Ganti kategori": "Rename category", "Simpan template": "Save template", "Tambah pantau": "Add to watchlist", "Simpan catatan internal": "Save internal note", "Simpan webhook": "Save webhook", "Buat token API admin": "Create admin API token", "Cabut token API": "Revoke API token", "Laporan menunggu": "Reports waiting", "Sengketa terbuka": "Open disputes", "Refund menunggu toko": "Refunds waiting on store", "Toko aktif": "Active stores", "Produk tayang": "Live products", "Pengguna terdaftar": "Registered users", "Database": "Database", "Antrean menunggu": "Queue waiting", "Disk bebas": "Free disk", "Sehat": "Healthy", "Bermasalah": "Problem", "Ringkas sekarang": "Summarize now", "Antrean prioritas": "Priority queue", "Profil Raka": "Raka profile", "Raka aktif": "Raka active", "Raka mati": "Raka off", "Simpan pengaturan Raka": "Save Raka settings", "Gaya jawaban": "Answer style", "Singkat": "Brief", "Detail": "Detailed", "Cari toko, produk, atau pengguna": "Search stores, products, or users", "Cari nama atau email": "Search name or email", "Cari nama atau email akun": "Search account name or email", "Pilih akun": "Choose account", "Pembeli": "Buyers", "Penjual": "Sellers", "Staf": "Staff", "Admin platform": "Platform admins", "Dibatasi": "Restricted", "Urut nama": "Sort by name", "Detail pengguna": "User details", "Atur akses di Kelola Admin": "Manage access in Manage Admins", "Buka semua": "Open all", "Tutup semua": "Close all", "25 baris per halaman, urut terbaru bila ada kolom id.": "25 rows per page, newest first when an id column exists.", "AI hanya membaca agregat anonim dari server, tanpa nama, email, nomor, alamat, harga lantai, atau modal. AI tidak pernah mengeksekusi. Setiap tindakan tetap lewat formulir alasan dan konfirmasi manusia.": "AI only reads anonymous aggregates from the server, without names, emails, numbers, addresses, price floors, or costs. AI never executes. Every action still goes through a reason form and human confirmation.", "Admin platform hanya moderasi dan pantau. Harga, stok, dan pesanan tetap milik penjual, admin tidak bisa mengubahnya dari sini. Setiap tindakan wajib alasan dan tercatat di audit log.": "Platform admins only moderate and monitor. Prices, stock, and orders remain the seller's, admins cannot change them from here. Every action requires a reason and is recorded in the audit log.", "Admin platform wajib verifikasi dua langkah sebelum dashboard terbuka. Tambahkan kunci ini ke aplikasi authenticator, lalu masukkan kode 6 angkanya.": "Platform admins must complete two-step verification before the dashboard opens. Add this key to your authenticator app, then enter its 6-digit code.", "Agregat anonim sesuai izin tabmu. Sumber mati tampil Mati, bukan nol.": "Anonymous aggregates based on your tab permissions. Disabled sources show Off, not zero.", "Akun admin platform. Aksesnya hanya diatur Pengelola Utama di Kelola Admin.": "Platform admin account. Access is managed only by the Head Admin in Manage Admins.", "Akun ini kehilangan lapisan authenticator. Semua sesi dan token API-nya dicabut.": "This account loses its authenticator layer. All of its sessions and API tokens are revoked.", "Akun pembeli terdaftar diangkat jadi admin. Akun toko tidak bisa, admin wajib terpisah. Ia wajib atur 2FA saat masuk.": "A registered buyer account is promoted to admin. Store accounts cannot, admins must be separate. They must set up 2FA when signing in.", "Akunmu kehilangan lapisan authenticator. Semua sesi dicabut, termasuk sesi ini.": "Your account loses its authenticator layer. All sessions are revoked, including this one.", "Angka dari server, kalimat diringkas AI bila kunci tersedia.": "Figures from the server, wording summarized by AI when a key is available.", "Angka langsung dari server, agregat anonim.": "Live figures from the server, anonymous aggregates.", "Audit real time aktif, baris baru muncul otomatis tiap 10 detik tanpa muat ulang.": "Real-time audit is active, new rows appear automatically every 10 seconds without reloading.", "Backup privat di server, hanya Pengelola Utama yang bisa membuat dan mengunduh. Unduhan dibatasi 5 kali per 10 menit dan tercatat di audit.": "Private server backups, only the Head Admin can create and download them. Downloads are limited to 5 per 10 minutes and recorded in the audit log.", "Bahasa manusia, singkat, dan jelas siapa sasarannya.": "Human language, brief, and clear about who it targets.", "Banding, kategori, banner terjadwal, kupon platform, analitik, log keamanan, persetujuan dua admin, template, daftar pantau, catatan internal, penugasan dan SLA, ekspor terjadwal, webhook aman, API admin, dan simulasi dampak.": "Appeals, categories, scheduled banners, platform coupons, analytics, security log, two-admin approval, templates, watchlist, internal notes, assignment and SLA, scheduled export, secure webhook, admin API, and impact simulation.", "Baru bergabung di LapakPilot.": "Recently joined LapakPilot.", "Batasi akun yang terbukti melanggar. Akun admin platform dikelola di menu Kelola Admin.": "Restrict accounts proven to violate the rules. Platform admin accounts are managed in the Manage Admins menu.", "Belum ada admin. Buat lewat env server atau perintah artisan.": "No admins yet. Create one through the server env or an artisan command.", "Belum ada backup tercatat di folder privat.": "No backups recorded in the private folder yet.", "Belum ada banding masuk.": "No appeals received yet.", "Belum ada chat. Mulai chat baru atau kirim pesan pertama.": "No chats yet. Start a new chat or send the first message.", "Belum ada jawaban dipin.": "No pinned answers yet.", "Belum ada jawaban dipin. Pin jawaban penting dari tombol Pin.": "No pinned answers yet. Pin important answers with the Pin button.", "Belum ada kategori produk.": "No product categories yet.", "Belum ada kupon platform.": "No platform coupons yet.", "Belum ada laporan pada saringan ini.": "No reports under this filter yet.", "Belum ada log keamanan.": "No security log entries yet.", "Belum ada pengumuman.": "No announcements yet.", "Belum ada permintaan persetujuan dua admin.": "No two-admin approval requests yet.", "Belum ada riwayat edit database.": "No database edit history yet.", "Belum ada riwayat perubahan izin.": "No permission change history yet.", "Belum ada sambungan toko tercatat.": "No store connections recorded yet.", "Belum ada tindakan admin tercatat.": "No admin actions recorded yet.", "Belum ada toko.": "No stores yet.", "Belum ada undangan admin.": "No admin invitations yet.", "Belum terhubung, menunggu pasangan, atau bermasalah.": "Not connected, waiting to pair, or having problems.", "Berlaku semua toko, dipakai pembeli di checkout, kuota atomik server.": "Applies to all stores, used by buyers at checkout, atomic server quota.", "Buat ulang delapan kode pemulihan. Kode lama langsung hangus, kode baru hanya tampil sekali.": "Regenerate eight recovery codes. Old codes expire immediately, new codes are shown only once.", "Bukan tebakan model, dihitung dari data menunggu dan kegagalan.": "Not a model guess, calculated from waiting and failure data.", "Cabut undangan yang belum dipakai bila salah kirim. Semua tercatat di audit.": "Revoke unused invitations sent by mistake. Everything is recorded in the audit log.", "Dari audit log, nilai sensitif tidak ditampilkan.": "From the audit log, sensitive values are not shown.", "Dari audit log, tanpa kata sandi atau token.": "From the audit log, without passwords or tokens.", "Dihitung dari antrean gagal server per hari.": "Calculated from the server failed queue per day.", "Eksekusi tetap konfirmasi manusia.": "Execution still requires human confirmation.", "Ekspor ringkasan tanpa data pribadi.": "Export a summary without personal data.", "Ganti atau gabung nama kategori semua produk sekaligus.": "Rename or merge category names for all products at once.", "Geser daftar tabel ke bawah, scrollbar biru di kanan menunjukkan posisi. Ketuk bintang untuk favorit.": "Scroll the table list down, the blue scrollbar on the right shows your position. Tap the star for favorites.", "Geser isi tabel ke bawah atau samping, judul kolom dan kolom pertama tetap terlihat.": "Scroll table contents down or sideways, column headers and the first column stay visible.", "Geser struktur ke bawah atau samping, judul kolom tetap terlihat.": "Scroll the structure down or sideways, column headers stay visible.", "Gunakan akun Pengelola Utama atau Admin yang sudah diundang.": "Use a Head Admin account or an invited Admin account.", "Halo, aku Raka. Tanya laporan, sengketa, anomali, atau minta tabel agregat. Aku usul saja, kamu yang memutuskan.": "Hi, I am Raka. Ask about reports, disputes, anomalies, or request an aggregate table. I only suggest, you decide.", "Hanya Pengelola Utama yang bisa melakukan ini. Tindakan tercatat di audit log.": "Only the Head Admin can do this. The action is recorded in the audit log.", "Hanya Pengelola Utama yang bisa membuka halaman ini. Admin biasa tidak bisa mengubah akses Head Admin maupun aksesnya sendiri, dan aksesmu sendiri terkunci dari halaman ini. Semua ditegakkan server, bukan hanya tampilan.": "Only the Head Admin can open this page. Regular admins cannot change Head Admin access or their own access, and your own access is locked on this page. Everything is enforced by the server, not just the display.", "Hanya chat akun adminmu.": "Only chats from your admin account.", "Hanya tampilan akunmu sendiri. Tema, bahasa, dan kepadatan tidak mengubah izin tab, tingkat admin, atau akses data. Server tetap memeriksa izin setiap halaman.": "Only your own account display. Theme, language, and density do not change tab permissions, admin level, or data access. The server still checks permissions on every page.", "Ia wajib mengatur ulang 2FA saat masuk berikutnya. Dashboard tidak terbuka sebelum 2FA baru aktif.": "They must set up 2FA again at the next sign-in. The dashboard will not open before the new 2FA is active.", "Ini akunmu. Tingkat, izin tab, dan masa aksesmu terkunci dan tidak bisa kamu ubah sendiri. Admin biasa juga tidak bisa mengubahnya.": "This is your account. Your level, tab permissions, and access period are locked and cannot be changed by yourself. Regular admins cannot change them either.", "Kamu wajib mengatur 2FA sebelum dashboard terbuka.": "You must set up 2FA before the dashboard opens.", "Kamu wajib mengatur ulang 2FA saat masuk berikutnya. Dashboard tidak terbuka sebelum 2FA baru aktif.": "You must set up 2FA again at the next sign-in. The dashboard will not open before the new 2FA is active.", "Keadaan sambungan semua toko dan error proses latar. Token dan kredensial tidak pernah ditampilkan di sini.": "Connection status for all stores and background process errors. Tokens and credentials are never shown here.", "Keadaan server, antrean gagal, backup database, mode pemeliharaan, dan kata terlarang. Semua tindakan wajib alasan dan konfirmasi, tercatat di audit log. Ekspor dan unduhan dibatasi rate limit.": "Server status, failed queue, database backups, maintenance mode, and forbidden words. Every action requires a reason and confirmation, recorded in the audit log. Exports and downloads are rate limited.", "Keputusan sengketa oleh admin manusia. Nominal tetap dari server dan dana tetap dikembalikan manual oleh toko, admin tidak memegang uang pembeli.": "Dispute decisions by a human admin. Amounts stay from the server and funds are still returned manually by the store, admins do not hold buyer money.", "Khusus Pengelola Utama, wajib kata sandi dan kode 2FA segar. Nilai tampil sekali selama 20 detik lalu tersamar lagi. Audit mencatat siapa dan kolom apa, tanpa nilai key.": "Head Admin only, fresh password and 2FA code required. The value is shown once for 20 seconds then masked again. The audit records who and which column, without the key value.", "Khusus Pengelola Utama. Satu sel per edit, wajib alasan dan konfirmasi, backup baris terenkripsi dibuat sebelum ubah, tercatat di audit. Tabel sistem dan kolom sensitif, peran, email, serta 2FA tidak bisa diedit.": "Head Admin only. One cell per edit, reason and confirmation required, an encrypted row backup is made before changes, recorded in the audit log. System tables and sensitive, role, email, and 2FA columns cannot be edited.", "Kode tampil sekali, sampaikan lewat jalur aman. Penerima menukar di halaman kode undangan, lalu wajib atur 2FA.": "The code is shown once, share it through a secure channel. The recipient redeems it on the invitation code page, then must set up 2FA.", "Kunci manual baru, hanya tampil di sesi ini:": "New manual key, shown only in this session:", "Laporan, pengguna, toko, dan produk baru per hari dari server.": "New reports, users, stores, and products per day from the server.", "Lihat dampak sebelum eksekusi. Simulasi tidak mengubah data apa pun.": "See the impact before execution. Simulation does not change any data.", "Masuk untuk memantau toko, laporan, sengketa, dan kesehatan platform dari satu konsol yang aman.": "Sign in to monitor stores, reports, disputes, and platform health from one secure console.", "Masuk, verifikasi, dan peristiwa keamanan akun terbaru.": "Latest account sign-in, verification, and security events.", "Masukkan kode 6 angka dari aplikasi authenticator, atau satu kode pemulihan. Wajib sekali setiap sesi admin.": "Enter the 6-digit code from your authenticator app, or one recovery code. Required once per admin session.", "Masukkan kode authenticator lama untuk membuat kunci baru. Kunci lama tetap berlaku sampai kode dari kunci baru terbukti cocok.": "Enter the old authenticator code to create a new key. The old key stays valid until a code from the new key is proven to match.", "Matikan Raka atau batasi data agregat yang boleh dirangkum. Batasan konfirmasi manusia tidak bisa dimatikan.": "Turn Raka off or limit the aggregate data it may summarize. The human confirmation limit cannot be turned off.", "Memuat briefing dan agregat Raka...": "Loading Raka briefing and aggregates...", "Memuat riwayat...": "Loading history...", "Mendampingi moderasi sesudah kamu masuk.": "Assisting moderation after you sign in.", "Minimal 12 karakter. Tindakan sensitif ini wajib verifikasi dua langkah terbaru.": "Minimum 12 characters. This sensitive action requires fresh two-step verification.", "Mode demo hanya bisa melihat status tersamar ini.": "Demo mode can only view this masked status.", "Nonaktifkan kapan saja, tercatat di audit.": "Deactivate at any time, recorded in the audit log.", "Notifikasi agregat sengketa, moderasi, antrean, dan briefing Raka. Perintah dari sambungan hanya baca dan usul, eksekusi tetap konfirmasi manusia di web. Izin tab server tetap berlaku.": "Aggregate notifications for disputes, moderation, queue, and Raka briefings. Commands from connections are read and suggest only, execution still requires human confirmation on the web. Server tab permissions still apply.", "Paling lama menunggu tampil duluan.": "Longest waiting shown first.", "Pengelola Utama bisa mengakses semua tab, kelola admin, database, backup, dan pemeliharaan. Berikan hanya ke orang yang benar benar dipercaya.": "The Head Admin can access all tabs, manage admins, database, backups, and maintenance. Grant only to people who are truly trusted.", "Pengelola Utama. Akses penuh semua tab dan tindakan admin platform.": "Head Admin. Full access to all tabs and platform admin actions.", "Penjaga Platform · agregat anonim · ringkas dan usul saja": "Platform Guardian · anonymous aggregates · summarize and suggest only", "Perintah sambungan hanya baca dan usul, eksekusi konfirmasi manusia.": "Connection commands are read and suggest only, execution requires human confirmation.", "Pilih tanggal dengan roda scroll hari, bulan, tahun. Angka agregat server.": "Pick a date with the day, month, year scroll wheel. Server aggregate figures.", "Pindai QR ini dengan aplikasi authenticator": "Scan this QR with your authenticator app", "Pratinjau izin: preset Moderator, tab terbatas sesuai centang.": "Permission preview: Moderator preset, tabs limited to the checked items.", "Raka hanya menandai, tidak mengeksekusi.": "Raka only flags, never executes.", "Raka hanya meringkas agregat anonim dan mengusulkan tindakan. Eksekusi selalu konfirmasi manusia. Lampiran privat hanya milik akun adminmu, maksimal 5 MB.": "Raka only summarizes anonymous aggregates and suggests actions. Execution always requires human confirmation. Private attachments belong only to your admin account, maximum 5 MB.", "Raka merangkum laporan, sengketa, anomali, dan kesehatan sambungan dari agregat anonim, lalu mengusulkan tindakan. Raka tidak pernah mengeksekusi, tidak memegang uang, tidak mengubah harga, stok, atau pesanan, dan tidak membaca nama, email, nomor, alamat, harga lantai, atau modal. Eksekusi selalu admin manusia lewat alasan dan konfirmasi.": "Raka summarizes reports, disputes, anomalies, and connection health from anonymous aggregates, then suggests actions. Raka never executes, does not hold money, does not change prices, stock, or orders, and does not read names, emails, numbers, addresses, price floors, or costs. Execution is always by a human admin through a reason and confirmation.", "Retensi otomatis 30 hari. Chat berisi jawaban dipin dipertahankan.": "Automatic 30-day retention. Chats with pinned answers are kept.", "Riwayat laporan pembeli dan hasil tinjauannya.": "Buyer report history and review results.", "Saat menyala, pengunjung melihat halaman pemeliharaan. Kamu menerima tautan rahasia sekali tampil agar tetap bisa masuk. Matikan sesudah perbaikan selesai.": "When on, visitors see the maintenance page. You receive a one-time secret link so you can still sign in. Turn it off after repairs are done.", "Sama dengan chat Raka penuh, hanya akun adminmu.": "Same as the full Raka chat, only your admin account.", "Sampaikan kata sandi awal lewat jalur aman di luar LapakPilot, jangan lewat chat publik.": "Share the initial password through a secure channel outside LapakPilot, not through public chat.", "Satu kata atau frasa per baris. Laporan yang mengandungnya ditandai spam dan skor risikonya naik. Tidak menghapus konten otomatis, keputusan tetap manusia.": "One word or phrase per line. Reports containing it are flagged as spam and their risk score rises. Content is not deleted automatically, decisions remain human.", "Satu pintu Raka di semua tab admin. Agregat anonim, ringkas dan usul saja, eksekusi selalu konfirmasi manusia. Lampiran privat maksimal 5 MB, isi gambar dan PDF tidak dibaca Raka.": "One Raka door on every admin tab. Anonymous aggregates, summarize and suggest only, execution always requires human confirmation. Private attachments maximum 5 MB, image and PDF contents are not read by Raka.", "Sembunyikan produk bermasalah dari pembeli. Penjual tidak bisa mengaktifkannya lagi sebelum admin memulihkan.": "Hide problem products from buyers. Sellers cannot reactivate them before an admin restores them.", "Semua sambungan terhubung. Tidak ada yang perlu perhatian.": "All connections are connected. Nothing needs attention.", "Semua tindakan admin platform, siapa, kapan, dan alasannya. Ekspor CSV ikut tercatat sebagai tindakan.": "All platform admin actions, who, when, and the reason. CSV exports are also recorded as actions.", "Sesudah undangan diterima, verifikasi dua langkah wajib diatur sebelum konsol terbuka.": "After the invitation is accepted, two-step verification must be set up before the console opens.", "Siapa melakukan apa, kapan, dan alasannya.": "Who did what, when, and the reason.", "Status tiap admin dicek dari server. Yang belum diatur wajib mengatur 2FA saat masuk berikutnya, dashboard tidak terbuka sebelum aktif. Demo hanya baca memang tanpa 2FA dan berumur pendek.": "Each admin status is checked from the server. Those not set up must set up 2FA at the next sign-in, the dashboard will not open before it is active. Read-only demo indeed has no 2FA and is short-lived.", "Sumber yang dimatikan atau tanpa izin tab tampil Mati, bukan nol palsu.": "Sources that are off or without tab permission show Off, not a fake zero.", "Tabel, grafik, dan diagram dari angka server yang sama.": "Tables, charts, and diagrams from the same server figures.", "Tampil sebagai banner lembut untuk pembeli, penjual, atau semua. Jadwal mulai dan selesai opsional.": "Shown as a soft banner for buyers, sellers, or everyone. Start and end schedule optional.", "Tanya tren, bandingkan periode, atau rentang tanggal dari chip dan panel di chat. Angka selalu agregat server.": "Ask about trends, compare periods, or pick a date range from the chips and panel in chat. Figures always come from server aggregates.", "Tautan berlaku terbatas, hanya bisa dipakai sekali, bisa dicabut sebelum dipakai. Penerima wajib atur 2FA.": "The link is valid for a limited time, can be used only once, and can be revoked before use. The recipient must set up 2FA.", "Tekan Ringkas sekarang untuk ringkasan laporan, sengketa, dan anomali terbaru.": "Press Summarize now for the latest report, dispute, and anomaly summary.", "Telegram, Discord, WhatsApp, Email, dan Google Drive semua toko.": "Telegram, Discord, WhatsApp, Email, and Google Drive for all stores.", "Template tampil di kartu laporan. Pantau dan catatan hanya terlihat admin.": "Templates appear on report cards. Watchlist and notes are visible only to admins.", "Terbaru di atas, baris baru muncul otomatis.": "Newest on top, new rows appear automatically.", "Terima banding memulihkan toko, produk, atau akun. Tolak mempertahankan tindakan.": "Accepting an appeal restores the store, product, or account. Rejecting keeps the action.", "Tidak ada anomali. Laporan, sengketa, dan sambungan dalam batas wajar.": "No anomalies. Reports, disputes, and connections are within reasonable limits.", "Tidak ada antrean gagal. Proses latar berjalan.": "No failed queue. Background processes are running.", "Tidak ada error tercatat. Semua berjalan.": "No errors recorded. Everything is running.", "Tidak ada laporan menunggu. Platform bersih, kata Raka.": "No reports waiting. The platform is clean, says Raka.", "Tidak ada pengguna yang cocok.": "No matching users.", "Tidak ada produk yang cocok.": "No matching products.", "Tidak ada refund pada saringan ini.": "No refunds under this filter.", "Tidak ada tabel yang cocok dengan pencarian itu.": "No tables match that search.", "Tidak ada toko yang cocok.": "No matching stores.", "Tidak ada yang cocok. Coba kata lain.": "Nothing matches. Try another word.", "Tindakan ini tercatat di audit log.": "This action is recorded in the audit log.", "Tindakan sensitif dieksekusi admin kedua, bukan peminta sendiri.": "Sensitive actions are executed by a second admin, not the requester.", "Token API adminmu untuk GET /api/admin/v1/ringkasan, laporan, sengketa, pantau, dan POST simulasi. Token lama langsung tidak berlaku sesudah dibuat ulang.": "Your admin API token for GET /api/admin/v1/ringkasan, laporan, sengketa, pantau, and POST simulasi. The old token stops working immediately after regeneration.", "Toko, produk, dan pengguna yang cocok.": "Matching stores, products, and users.", "Ulangi sesudah penyebabnya beres, atau hapus bila sudah tidak relevan. Detail teknis hanya di log server.": "Retry after the cause is fixed, or delete if no longer relevant. Technical details are only in the server log.", "Undangan tidak ditemukan, sudah dipakai, dicabut, atau kedaluwarsa. Minta Pengelola Utama membuat undangan baru.": "Invitation not found, already used, revoked, or expired. Ask the Head Admin to create a new invitation.", "Urutan prioritas memakai skor risiko dari aturan server: jenis target, target berulang, umur laporan, kata berbahaya, dan kata terlarang. Setiap tindakan wajib alasan dan centang konfirmasi, lalu tercatat di audit log.": "Priority order uses a risk score from server rules: target type, repeat targets, report age, dangerous words, and forbidden words. Every action requires a reason and confirmation checkbox, then is recorded in the audit log.", "Usul saja. Eksekusi selalu kamu yang memutuskan lewat konfirmasi.": "Suggestions only. Execution is always your decision through confirmation.", "Verifikasi dua langkah wajib sesudah kata sandi benar.": "Two-step verification is required after the correct password.", "Verifikasi, bekukan, atau cairkan toko. Harga dan stok tetap milik penjual.": "Verify, freeze, or unfreeze stores. Prices and stock remain the seller's.", "Webhook HTTPS bertanda tangan HMAC. API memakai token Bearer per admin, hanya baca dan simulasi.": "HMAC-signed HTTPS webhook. The API uses a per-admin Bearer token, read and simulation only.", "2FA aktif": "2FA active", "2FA belum diatur": "2FA not set up", "AI admin khusus": "AI admin only", "Admin Demo, hanya baca": "Demo Admin, read only", "Admin, tab terbatas": "Admin, limited tabs", "Admin, tab terbatas sesuai izin di bawah": "Admin, tabs limited to the permissions below", "Admin, tab terbatas sesuai preset": "Admin, tabs limited to the preset", "Agen toko ·": "Store agent ·", "Akses admin ini diubah sekarang dan tercatat di audit.": "This admin access is changed now and recorded in the audit log.", "Aksi panel Raka": "Raka panel actions", "Aktifkan authenticator baru": "Activate new authenticator", "Aktifkan verifikasi": "Activate verification", "Akun ini diangkat jadi admin sekarang.": "This account is promoted to admin now.", "Alamat": "Address", "Alasan": "Reason", "Alasan beku:": "Freeze reason:", "Alasan dibatasi:": "Restriction reason:", "Alasan keputusan": "Decision reason", "Alasan keputusan, tercatat di audit": "Decision reason, recorded in the audit log", "Alasan pembeli:": "Buyer reason:", "Alasan sembunyi:": "Hide reason:", "Alasan tindakan, tercatat di audit": "Action reason, recorded in the audit log", "Alasan, tercatat di audit": "Reason, recorded in the audit log", "Alasan:": "Reason:", "Ambang moderasi": "Moderation threshold", "Ambang sengketa": "Dispute threshold", "Antrean": "Queue", "Atur Verifikasi Admin · LapakPilot": "Set Up Admin Verification · LapakPilot", "Bacakan": "Read aloud", "Balas": "Reply", "Banding menunggu": "Appeals waiting", "Bandingkan 7 hari": "Compare 7 days", "Banner dan jadwal pengumuman": "Announcement banner and schedule", "Batal balas": "Cancel reply", "Batasi pengguna": "Restrict user", "Bekukan toko": "Freeze store", "Belum ditugaskan": "Not assigned yet", "Belum verifikasi": "Not verified yet", "Bergabung": "Joined", "Berhenti membacakan": "Stop reading", "Berlaku sampai, roda tanggal jam": "Valid until, date and time wheel", "Bisa nego": "Negotiable", "Boleh kosong": "May be empty", "Briefing pagi": "Morning briefing", "Briefing pagi dan Ambang peringatan": "Morning briefing and Warning thresholds", "Briefing pagi otomatis 07.00": "Automatic morning briefing 07.00", "Buat kode manual admin sekali pakai.": "Create a one-time manual admin code.", "Buat token API baru, tampil sekali.": "Create a new API token, shown once.", "Buka Raka, Penjaga Platform, chat AI admin": "Open Raka, Platform Guardian, admin AI chat", "Buka antrean prioritas": "Open priority queue", "Buka aplikasi": "Open app", "Buka menu admin": "Open admin menu", "Bukti pembeli": "Buyer evidence", "Cabut semua sesi lain sekarang.": "Revoke all other sessions now.", "Cabut sesi terpilih sekarang.": "Revoke selected sessions now.", "Cabut token API sekarang tanpa membuat baru.": "Revoke the API token now without creating a new one.", "Cari akun terdaftar": "Search registered accounts", "Cari alasan laporan": "Search report reasons", "Cari isi": "Search contents", "Cari isi baris di kolom yang tidak sensitif": "Search row contents in non-sensitive columns", "Cari laporan": "Search reports", "Cari nama atau kota toko": "Search store name or city", "Cari nama produk": "Search product name", "Cari nama tabel": "Search table name", "Cari nama tabel, contoh users atau orders": "Search table name, for example users or orders", "Cari pengguna": "Search users", "Cari produk": "Search products", "Cari riwayat obrolan": "Search chat history", "Cari tabel": "Search tables", "Cari tindakan": "Search actions", "Cari tindakan audit": "Search audit actions", "Cari toko": "Search stores", "Catatan internal": "Internal notes", "Catatan pantau": "Watchlist note", "Catatan sengketa:": "Dispute note:", "Catatan toko:": "Store note:", "Catatan verifikasi:": "Verification note:", "Chat baru": "New chat", "Contoh 30": "Example 30", "Daftar admin aktif, dapat digulir": "Active admin list, scrollable", "Daftar anomali, dapat digulir": "Anomaly list, scrollable", "Daftar antrean gagal, dapat digulir": "Failed queue list, scrollable", "Daftar banding, dapat digulir": "Appeal list, scrollable", "Daftar catatan internal, dapat digulir": "Internal note list, scrollable", "Daftar chat Raka": "Raka chat list", "Daftar ini dipakai saringan antrean moderasi mulai sekarang.": "This list is used by the moderation queue filter starting now.", "Daftar kata terlarang, satu per baris": "Forbidden word list, one per line", "Daftar kategori produk, dapat digulir": "Product category list, scrollable", "Daftar kupon platform, dapat digulir": "Platform coupon list, scrollable", "Daftar log keamanan, dapat digulir": "Security log list, scrollable", "Daftar pantau, dapat digulir": "Watchlist, scrollable", "Daftar pengumuman tercatat, dapat digulir": "Recorded announcement list, scrollable", "Daftar persetujuan, dapat digulir": "Approval list, scrollable", "Daftar riwayat edit database, dapat digulir": "Database edit history list, scrollable", "Daftar sesi aktif, dapat digulir": "Active session list, scrollable", "Daftar tabel database, bisa digeser ke bawah": "Database table list, can scroll down", "Daftar toko terbaru, dapat digulir": "Latest store list, scrollable", "Daftar undangan admin, dapat digulir": "Admin invitation list, scrollable", "Daftar usul tindakan, dapat digulir": "Suggested action list, scrollable", "Dari tanggal": "From date", "Database khusus Pengelola Utama": "Database for Head Admin only", "Demo hanya baca, tanpa 2FA": "Read-only demo, no 2FA", "Detail pengumuman": "Announcement details", "Detail produk": "Product details", "Detail sambungan": "Connection details", "Detail sengketa": "Dispute details", "Detail toko": "Store details", "Diabaikan": "Ignored", "Diajukan": "Submitted", "Diarsipkan penjual": "Archived by seller", "Dibaca": "Read", "Dibuat oleh": "Created by", "Diperbarui": "Updated", "Diputuskan admin": "Decided by admin", "Disembunyikan admin": "Hidden by admin", "Ditandai sengketa": "Flagged as dispute", "Ditugaskan ke saya": "Assigned to me", "Edit sel ini": "Edit this cell", "Ekspor CSV": "Export CSV", "Ekspor Excel": "Export Excel", "Ekspor Markdown": "Export Markdown", "Ekspor PDF": "Export PDF", "Email admin": "Admin email", "Gambar maks 5 MB dikompres dan dibuat varian HP tablet desktop. GIF maks 3 MB. Video maks 10 MB, tidak autoplay bersuara.": "Images max 5 MB are compressed with phone, tablet, and desktop variants. GIF max 3 MB. Video max 10 MB, no autoplay with sound.", "Gambar, GIF, atau video, opsional": "Image, GIF, or video, optional", "Geser chip ke kanan": "Scroll chips right", "Geser chip ke kiri": "Scroll chips left", "Grafik agregat platform": "Platform aggregate chart", "Grafik analitik 14 hari, dapat digulir": "14-day analytics chart, scrollable", "Hapus riwayat": "Delete history", "Hapus semua riwayat, chat pin terlindungi": "Delete all history, pinned chats protected", "Harga publik": "Public price", "Hari ini": "Today", "Indeks:": "Indexes:", "Input suara": "Voice input", "Isi pengumuman": "Announcement content", "Isi pengumuman tampil di banner beranda pembeli, konsol penjual, dan notifikasi masing masing.": "Announcement content appears in the buyer home banner, seller console, and their notifications.", "Isi singkat yang mudah dipahami": "Short content that is easy to understand", "Jadwalkan pemeliharaan dan terbitkan pengumuman otomatis ke semua pengguna.": "Schedule maintenance and publish an automatic announcement to all users.", "Jam": "Hour", "Jawaban dipin": "Pinned answers", "Jenis catatan": "Note type", "Jenis laporan": "Report type", "Jenis notifikasi agregat": "Aggregate notification types", "Jenis pantau": "Watchlist type", "Judul": "Title", "Judul pengumuman": "Announcement title", "Jumlah": "Amount", "Kamu": "You", "Kanal": "Channel", "Kanal yang diizinkan untuk akun adminmu": "Channels allowed for your admin account", "Kanvas agregat, tabel grafik diagram": "Aggregate canvas, table chart diagram", "Kata sandi": "Password", "Kata sandi Pengelola Utama": "Head Admin password", "Kata sandi admin": "Admin password", "Kata sandi akun admin": "Admin account password", "Kata sandi akunmu": "Your account password", "Kata sandi awal, minimal 12 karakter": "Initial password, minimum 12 characters", "Kata sandi kamu": "Your password", "Kategori": "Category", "Ke halaman masuk admin": "To the admin sign-in page", "Keamanan": "Security", "Keamanan akunmu": "Your account security", "Keluar saja": "Sign out only", "Kembali ke beranda": "Back to home", "Kembali ke masuk admin": "Back to admin sign in", "Keputusan admin:": "Admin decision:", "Keputusan toko": "Store decision", "Keputusan:": "Decision:", "Keterangan": "Description", "Khusus Pengelola Utama": "Head Admin only", "Khusus admin platform": "Platform admins only", "Kirim": "Send", "Kirim undangan admin ke email ini.": "Send the admin invitation to this email.", "Kode 2FA saat ini": "Current 2FA code", "Kode dari authenticator": "Code from authenticator", "Kode dari authenticator baru": "Code from the new authenticator", "Kode manual": "Manual code", "Kode pemulihan tersisa": "Recovery codes remaining", "Kode pemulihan verifikasi dua langkah, simpan sekarang:": "Two-step verification recovery codes, save them now:", "Kode proses": "Process code", "Kode verifikasi": "Verification code", "Kolom": "Column", "Kolom key": "Key column", "Koneksi": "Connection", "Konsol admin hanya terbuka sesudah kode ini benar.": "The admin console opens only after this code is correct.", "Kontak toko": "Store contact", "Kredensial sambungan, opsional, diisi di web dan disimpan terenkripsi": "Connection credential, optional, entered on the web and stored encrypted", "Kunci manual": "Manual key", "Kunci manual:": "Manual key:", "Kuota total, kosongkan tanpa batas": "Total quota, leave empty for unlimited", "Kupon platform diterbitkan sekarang.": "The platform coupon is issued now.", "Label tindakan audit dikirim bertanda tangan ke webhook ini.": "Audit action labels are sent signed to this webhook.", "Label tombol, opsional": "Button label, optional", "Lampiran:": "Attachment:", "Lampirkan berkas": "Attach file", "Lampirkan berkas aman, maksimal 5 MB": "Attach a safe file, maximum 5 MB", "Laporan": "Reports", "Laporan lewat SLA": "Reports past SLA", "Laporan risiko tinggi": "High-risk reports", "Lepas": "Detach", "Lihat bukti unggahan pembeli": "View buyer upload evidence", "Lihat key 20 detik": "View key for 20 seconds", "Lihat selengkapnya": "See more", "Masa akses": "Access period", "Masa akses sementara dari sekarang, hari. Kosongkan atau 0 untuk permanen": "Temporary access from now, days. Leave empty or 0 for permanent", "Masa akses sementara, hari. Kosongkan untuk permanen": "Temporary access, days. Leave empty for permanent", "Masa akses sementara, roda hari. Kosongkan untuk permanen": "Temporary access, day wheel. Leave empty for permanent", "Masa berlaku, hari": "Validity period, days", "Masuk Admin Platform · LapakPilot": "Platform Admin Sign In · LapakPilot", "Masuk ke konsol": "Enter console", "Matikan 2FA admin ini": "Turn off this admin's 2FA", "Matikan 2FA saya": "Turn off my 2FA", "Matikan 2FA, cabut sesi": "Turn off 2FA, revoke sessions", "Matikan 2FA, keluar dan cabut sesi": "Turn off 2FA, sign out and revoke sessions", "Matikan mode pemeliharaan": "Turn off maintenance mode", "Menit": "Minute", "Menu": "Menu", "Menu admin platform": "Platform admin menu", "Menunggu toko": "Waiting on store", "Misalnya Pemeliharaan terjadwal malam ini": "For example Scheduled maintenance tonight", "Misalnya authenticator hilang, sudah diverifikasi pemiliknya": "For example authenticator lost, owner already verified", "Mode full AI Raka": "Raka full AI mode", "Mode gelap": "Dark mode", "Moderasi laporan": "Report moderation", "Moderasi menunggu": "Moderation waiting", "Mulai tayang": "Start showing", "Mulai tayang, opsional, roda tanggal dan jam": "Start showing, optional, date and time wheel", "Nama antrean": "Queue name", "Nama, untuk akun baru": "Name, for a new account", "Nilai baru, kosongkan untuk NULL bila kolom boleh kosong": "New value, leave empty for NULL if the column may be empty", "Nilai bawaan": "Default value", "Nominal rupiah": "Rupiah amount", "Nominal server": "Server amount", "Nomor antrean": "Queue number", "Nomor baris (id)": "Row number (id)", "Nomor pengguna": "User number", "Nomor produk": "Product number", "Nomor toko": "Store number", "Nonaktif": "Inactive", "Nyalakan mode pemeliharaan": "Turn on maintenance mode", "Operasional": "Operations", "Paling lama menunggu": "Longest waiting", "Panel agregat Raka": "Raka aggregate panel", "Pantau": "Monitoring", "Pelapor:": "Reporter:", "Pembeli saja": "Buyers only", "Pembeli · Toko": "Buyer · Store", "Pemeliharaan": "Maintenance", "Penampil read-only": "Read-only viewer", "Pengaturan": "Settings", "Pengaturan ini berlaku sekarang.": "This setting applies now.", "Pengelola Utama": "Head Admin", "Pengelola Utama, akses penuh": "Head Admin, full access", "Pengelola Utama, akses penuh dan kelola admin": "Head Admin, full access and manage admins", "Pengembalian dana": "Refund", "Pengguna": "Users", "Pengumuman": "Announcements", "Penjaga Platform": "Platform Guardian", "Penjaga Platform.": "Platform Guardian.", "Penjual saja": "Sellers only", "Penting": "Important", "Penyimpanan": "Storage", "Perbesar jadi chat Raka penuh": "Expand to full Raka chat", "Peringatan Raka:": "Raka warning:", "Peringatan ambang": "Threshold warning", "Peringatan ambang:": "Threshold warning:", "Peringatan, mematikan 2FA.": "Warning, turning off 2FA.", "Pertanyaan cepat Raka": "Raka quick questions", "Pertanyaan cepat Raka, bisa digeser kanan kiri": "Raka quick questions, can scroll sideways", "Pesan untuk Raka": "Message for Raka", "Pesanan": "Orders", "Petugas": "Officer", "Petugas laporan": "Report officer", "Pratinjau banner dan notifikasi": "Banner and notification preview", "Prioritas risiko": "Risk priority", "Produk": "Products", "Punya kode undangan?": "Have an invitation code?", "Putuskan memihak pembeli": "Decide in favor of the buyer", "Putuskan memihak toko": "Decide in favor of the store", "Rentang tanggal": "Date range", "Retur": "Returns", "Ringkasan": "Summary", "Ringkasan hari ini": "Today's summary", "Ringkasan prioritas hari ini": "Today's priority summary", "Riwayat obrolan": "Chat history", "Sambungan bermasalah": "Problem connections", "Sampai tanggal": "Until date", "Saring": "Filter", "Saring admin": "Filter admins", "Saring audit": "Filter audit", "Saring jenis target": "Filter target type", "Sasaran": "Target", "Saya admin kedua dan sudah meninjau.": "I am the second admin and have reviewed this.", "Saya paham Raka tetap hanya ringkas dan usul, eksekusi konfirmasi manusia.": "I understand Raka only summarizes and suggests, execution requires human confirmation.", "Saya paham edit database langsung, backup dibuat sebelum ubah.": "I understand this edits the database directly, a backup is made before changes.", "Saya paham pengunjung akan melihat halaman pemeliharaan sampai mode ini dimatikan.": "I understand visitors will see the maintenance page until this mode is turned off.", "Saya paham risiko mematikan 2FA admin ini.": "I understand the risk of turning off this admin's 2FA.", "Saya paham risiko mematikan 2FA dan sesi dicabut.": "I understand the risk of turning off 2FA and sessions being revoked.", "Saya sudah meninjau banding ini.": "I have reviewed this appeal.", "Saya sudah meninjau bukti dan yakin memihak pembeli. Toko wajib mengembalikan dana manual.": "I have reviewed the evidence and am confident in favor of the buyer. The store must return the funds manually.", "Saya sudah meninjau bukti dan yakin memihak toko. Pengajuan refund ditolak.": "I have reviewed the evidence and am confident in favor of the store. The refund request is rejected.", "Saya sudah meninjau dan yakin menjalankan tindakan ini.": "I have reviewed this and am confident about running this action.", "Saya yakin memberi akses admin platform ke orang ini.": "I am sure about granting platform admin access to this person.", "Saya yakin menerbitkan pengumuman ini.": "I am sure about publishing this announcement.", "Selamat datang kembali, Pengelola.": "Welcome back, Manager.", "Selesai": "Done", "Selesai tayang": "Stop showing", "Selesai tayang, opsional, roda tanggal dan jam": "Stop showing, optional, date and time wheel", "Sembunyikan produk": "Hide product", "Semua": "All", "Semua admin": "All admins", "Semua jenis": "All types", "Semua petugas": "All officers", "Semua produk kategori lama diganti.": "All products in the old category are replaced.", "Semua refund": "All refunds", "Semua sambungan": "All connections", "Semua tabel": "All tables", "Semua target": "All targets", "Sengketa Refund": "Refund Disputes", "Sengketa lebih dari 3 hari": "Disputes over 3 days", "Sengketa lebih dari 7 hari": "Disputes over 7 days", "Sengketa menua 7 hari": "Disputes aging 7 days", "Sengketa menumpuk": "Disputes piling up", "Sengketa refund": "Refund disputes", "Sengketa terbuka tertua": "Oldest open dispute", "Sertakan agregat laporan": "Include report aggregates", "Sertakan agregat pantau sambungan dan error": "Include connection monitoring and error aggregates", "Sertakan agregat sengketa": "Include dispute aggregates", "Sesudah aktif, simpan": "After active, save", "Siap membantu": "Ready to help", "Simpan ambang": "Save thresholds", "Simpan retensi dan hapus backup lebih lama dari batas ini.": "Save retention and delete backups older than this limit.", "Spam / duplikat": "Spam / duplicate", "Status": "Status", "Stok": "Stock", "Sumber laporan:": "Report source:", "Sumber pantau:": "Monitoring source:", "Sumber sengketa:": "Dispute source:", "Tabel grafik diagram": "Table chart diagram", "Tambah kata atau frasa": "Add a word or phrase", "Tambah ke daftar pantau.": "Add to watchlist.", "Tanya rentang tanggal": "Ask date range", "Target": "Target", "Tautan": "Link", "Tautan authenticator": "Authenticator link", "Tautan authenticator:": "Authenticator link:", "Tautan internal, opsional": "Internal link, optional", "Tayang": "Live", "Template alasan, satu per baris": "Reason templates, one per line", "Template dipakai mulai sekarang.": "Templates apply starting now.", "Terakhir uji": "Last tested", "Terdaftar": "Registered", "Terima undangan dan jadi admin": "Accept invitation and become admin", "Terjual": "Sold", "Terlindungi 2FA": "Protected by 2FA", "Terlindungi 2FA.": "Protected by 2FA.", "Tidak ada baris yang cocok.": "No matching rows.", "Tidak ada bukti unggahan": "No upload evidence", "Tidak ada tab diizinkan": "No tabs allowed", "Tingkat": "Level", "Tinjau": "Review", "Tipe": "Type", "Token atau kunci kanal, tidak ditampilkan lagi": "Channel token or key, not shown again", "Toko": "Stores", "Toko berisiko": "At-risk stores", "Toko terkait": "Related store", "Tren 7 hari": "7-day trend", "Tugaskan kasus": "Assign case", "Tutorial Google Authenticator": "Google Authenticator tutorial", "Tutup atau buka sidebar": "Close or open sidebar", "Tutup daftar chat": "Close chat list", "Tutup menu": "Close menu", "Tutup panel Raka": "Close Raka panel", "URL webhook HTTPS, kosongkan untuk mematikan": "HTTPS webhook URL, leave empty to turn off", "Ulangi kata sandi awal": "Repeat initial password", "Ulangi kata sandi, untuk akun baru": "Repeat password, for a new account", "Undangan Admin · LapakPilot": "Admin Invitation · LapakPilot", "Unduh diagram SVG": "Download SVG diagram", "Unduh grafik PNG": "Download PNG chart", "Unduh tabel CSV": "Download CSV table", "Verifikasi Admin · LapakPilot": "Admin Verification · LapakPilot", "Verifikasi dan buka konsol": "Verify and open console", "Verifikasi toko": "Verify store", "Wajib dua admin untuk bekukan toko dan batasi akun": "Require two admins to freeze stores and restrict accounts", "Web dibuka lagi untuk semua pengunjung sekarang.": "The web is reopened for all visitors now.", "admin platform": "platform admins", "akun admin platform.": "platform admin accounts.", "akun dibatasi": "restricted accounts", "antrean gagal": "failed queue", "belum ditugaskan": "not assigned yet", "contoh: judi online": "example: online gambling", "demo hanya baca, tanpa 2FA": "read-only demo, no 2FA", "dengan 2FA aktif": "with 2FA active", "disembunyikan admin": "hidden by admin", "hari": "days", "kata sandi Pengelola Utama": "Head Admin password", "kode 2FA Pengelola Utama saat ini": "current Head Admin 2FA code", "kode 6 angka": "6-digit code", "kolom": "columns", "pengguna": "users", "produk": "products", "refund menunggu toko": "refunds waiting on store", "tersamar": "masked", "terverifikasi · dibekukan": "verified · frozen", "toko": "stores", "total": "total", "Penangan Sengketa": "Dispute Handler", "Pemantau Sistem": "System Monitor", "Admin Lengkap": "Full Admin", "Kustom, pilih tab sendiri": "Custom, choose tabs yourself", "AI Admin dan Raka": "AI Admin and Raka", "Sambungan dan Error": "Connections and Errors", "Kesehatan Sistem": "System Health", "Operasional Platform": "Platform Operations", "Hari tanggal": "Day of month", "Bulan": "Month", "Tahun": "Year", "Kosongkan jadwal": "Clear schedule", "Pemeliharaan terjadwal mulai": "Scheduled maintenance start", "Pemeliharaan terjadwal selesai": "Scheduled maintenance end", "Jadwal tersimpan:": "Saved schedule:", "tanpa batas": "no limit", "Raka sedang mikir": "Raka is thinking", "Raka sedang berpikir": "Raka is thinking", "Mode terang": "Light mode", "Hapus kata": "Remove word", "Gagal membuka key": "Failed to open key", "Key tersamar lagi": "Key masked again", "Simpan tanggal": "Save date", "Kosongkan tanggal": "Clear date", "Geser roda atau pakai panah atas bawah, lalu Simpan tanggal.": "Scroll the wheel or use the up and down arrows, then Save date.", "Tanggal": "Date", "Belum dipilih, opsional": "Not selected yet, optional", "Tanggal dipilih": "Date selected", "Geser roda untuk memilih": "Move the wheel to choose", "Kosongkan": "Clear", "Lepas pin": "Unpin", "Pin": "Pin", "Maaf, pesan gagal terkirim. Periksa koneksi, draftmu tetap di kotak chat.": "Sorry, the message failed to send. Check your connection, your draft stays in the chat box.", "Hapus semua riwayat chat Raka akunmu? Lampiran ikut terhapus.": "Delete all Raka chat history for your account? Attachments will also be deleted.", "Lihat tab terkait": "View related tab", "Gagal membuka key.": "Failed to open key.", "•••••••• Key tersamar lagi.": "•••••••• Key masked again.", "Tanya Raka...": "Ask Raka...", "Tanya Raka soal laporan, sengketa, anomali...": "Ask Raka about reports, disputes, anomalies...", "Mode demo hanya baca": "Read-only demo mode", "Raka sedang dimatikan di Pengaturan Raka": "Raka is turned off in Raka Settings"};
  var potonganAdminEn={" hari": " days", "sampai": "until", "laporan menunggu ditinjau,": "reports waiting for review,", "sengketa refund terbuka.": "open refund disputes.", "Semua tindakan moderasi tercatat di audit log, tidak ada yang berubah diam-diam.": "All moderation actions are recorded in the audit log, nothing changes quietly.", "Ganti kata sandi, rotasi authenticator, buat ulang kode pemulihan, dan cabut sesi lain untuk akunmu sendiri,": "Change your password, rotate your authenticator, regenerate recovery codes, and revoke other sessions for your own account,", "Tingkat dan izin tabmu terkunci, hanya Pengelola Utama lain yang bisa mengubahnya.": "Your level and tab permissions are locked, only another Head Admin can change them.", "Penampil read-only": "Read-only viewer", "tabel. Tidak ada SQL bebas, tidak bisa mengubah atau menghapus data, kolom password dan token disamarkan, setiap akses tercatat di audit log.": "tables. No free SQL, cannot change or delete data, password and token columns are masked, every access is recorded in the audit log.", "baris": "rows", "cocok dengan pencarian": "matching the search", "Kolom sensitif tampil tersamar dan tidak ikut dicari. Edit dan lihat key hanya Pengelola Utama dengan pagar di bawah.": "Sensitive columns are masked and not searched. Editing and viewing keys is Head Admin only with the safeguards below.", "akun admin platform.": "platform admin accounts.", "admin platform": "platform admins", "dengan 2FA aktif": "with 2FA active", "2FA belum diatur": "2FA not set up", "demo hanya baca, tanpa 2FA": "read-only demo, no 2FA", "Demo hanya baca, tanpa 2FA": "Read-only demo, no 2FA", "Akses demo berumur pendek dan tidak bisa mengubah apa pun.": "Demo access is short-lived and cannot change anything.", "2FA aktif sejak": "2FA active since", "Kode pemulihan tersisa": "Recovery codes remaining", "kode.": "codes.", "Ambangmu: sengketa": "Your thresholds: disputes", "moderasi": "moderation", "Briefing pagi otomatis": "Automatic morning briefing", "aktif 07.00": "active 07.00", "mati": "off", "Ada": "There are", "sesi lain untuk akunmu. Centang sesi lain lalu cabut terpilih, atau cabut semuanya. Sesi ini tidak bisa dipilih dan tetap masuk.": "other sessions for your account. Check other sessions then revoke selected, or revoke all. This session cannot be selected and stays signed in.", "Backup otomatis tiap hari 02.30 WIB. Retensi": "Automatic backup every day at 02.30 WIB. Retention", "backup terakhir, yang lebih lama dihapus saat jadwal disimpan.": "latest backups, older ones are deleted when the schedule is saved.", "Kredensial tersimpan terenkripsi:": "Encrypted stored credentials:", "tersamar, tidak pernah ditampilkan. Jam tenang": "masked, never shown. Quiet hours", "Mode demo hanya baca. Ambang sengketa": "Read-only demo mode. Dispute threshold", "ambang moderasi": "moderation threshold", "proses antrean gagal tercatat.": "failed queue processes recorded.", "antrean gagal melewati ambang": "failed queue exceeds the threshold", "Raka hanya menandai, periksa penyebabnya lalu ulangi atau hapus dengan konfirmasi.": "Raka only flags it, check the cause then retry or delete with confirmation.", "Jadwal tersimpan:": "Saved schedule:", "Pengumuman pemeliharaan sudah diterbitkan otomatis.": "The maintenance announcement has been published automatically.", "Token saat ini:": "Current token:", "belum ada": "none yet", "dibuat": "created", "kedaluwarsa": "expires", "terakhir dipakai": "last used", "Undangan untuk": "Invitation for", "berlaku sampai": "valid until", "Masukkan kode manual dari Pengelola Utama.": "Enter the manual code from the Head Admin.", "Akun baru isi nama dan kata sandi minimal 12 karakter. Akun terdaftar masukkan kata sandi akun itu. Sesudah menerima, kamu wajib mengatur verifikasi dua langkah.": "New accounts enter a name and a password of at least 12 characters. Registered accounts enter that account password. After accepting, you must set up two-step verification.", "Mode demo administrator, hanya baca. Semua tab bisa dilihat, tetapi memberi akses, mengubah data, dan mengunduh berkas sensitif ditolak server. Akses berakhir": "Administrator demo mode, read only. All tabs can be viewed, but granting access, changing data, and downloading sensitive files are rejected by the server. Access ends", "Gagal": "Failed", "Detail teknis hanya di log server.": "Technical details are only in the server log.", "Pengaju": "Applicant", "Diminta": "Requested by", "Keputusan:": "Decision:", "Oleh": "By", "mulai": "starts", "selesai": "ends", "Alasan dibatasi:": "Restriction reason:", "Alasan beku:": "Freeze reason:", "Catatan verifikasi:": "Verification note:", "Alasan sembunyi:": "Hide reason:", "produk tayang": "live products", "stok": "stock", "terverifikasi": "verified", "dibekukan": "frozen", "disembunyikan admin": "hidden by admin", "antrean gagal": "failed queue", "disk bebas": "free disk", "dari": "of", "kuota hosting bersama": "shared hosting quota", "Penyimpanan": "Storage", "bisa ditulis": "writable", "tidak bisa ditulis": "not writable", "Konteks tab aktif:": "Active tab context:", "agregat anonim, usul saja": "anonymous aggregates, suggestions only", "preset": "preset", "akses sampai": "access until", "terpakai": "used", "min.": "min.", "Membalas: ": "Replying to: ", "Lampiran: ": "Attachment: ", "Hapus kata ": "Remove word ", "Alasan: ": "Reason: ", " bagian di halaman ini": " sections on this page", "Tutup bagian ": "Close section ", "Buka bagian ": "Open section "};
  var kunciPotongan=Object.keys(potonganAdminEn).sort(function(a,b){return b.length-a.length;});
  function polaPotongan(k){
    var lolos=k.replace(/[.*+?^${}()|[\]\\]/g,'\\$&');
    var awal=/[A-Za-z0-9_]/.test(k.charAt(0))?'(^|[^A-Za-z0-9_])':'()';
    var akhir=/[A-Za-z0-9_]/.test(k.charAt(k.length-1))?'(?![A-Za-z0-9_])':'';
    return new RegExp(awal+'('+lolos+')'+akhir,'g');
  }
  var polaKunci=kunciPotongan.map(polaPotongan);
  function gantiPotongan(v){
    kunciPotongan.forEach(function(k,i){
      if(v.indexOf(k)===-1)return;
      v=v.replace(polaKunci[i],function(m,dep){return dep+potonganAdminEn[k];});
    });
    return v;
  }
  function terjemahTeks(n){
    var p=n.parentElement;if(!p)return;
    // Isi textarea, nama data, alasan, dan isi chat tidak diterjemahkan.
    if(p.closest('script,style,textarea,input,code,pre,blockquote,.isi-md,.gelembung,.raka-panel-gelembung,.raka-riwayat-item,.nama,.ket'))return;
    if(p.classList&&p.classList.contains('isi'))return;
    var t=n.nodeValue.trim();if(!t)return;
    if(kamusAdminEn[t]){n.nodeValue=n.nodeValue.replace(t,function(){return kamusAdminEn[t];});return;}
    // Opsi dan sel data hanya cocok persis dari kamus, tanpa potongan kata.
    if(p.tagName==='OPTION'||p.tagName==='DD'||p.tagName==='TD')return;
    var v=gantiPotongan(n.nodeValue);
    if(v!==n.nodeValue)n.nodeValue=v;
  }
  function terjemahAtribut(el){
    if(!el.getAttribute)return;
    // placeholder, title, dan aria-label adalah teks UI. Nilai input dan
    // isi textarea tidak pernah disentuh.
    ['placeholder','title','aria-label'].forEach(function(a){var v=el.getAttribute(a);if(!v)return;
      if(kamusAdminEn[v.trim()]){el.setAttribute(a,kamusAdminEn[v.trim()]);return;}
      var hasil=gantiPotongan(v);
      if(hasil!==v)el.setAttribute(a,hasil);});
  }
  function terjemahAkar(akar){
    if(!akar)return;
    if(akar.nodeType===3){terjemahTeks(akar);return;}
    if(akar.nodeType!==1)return;
    var jalan=document.createTreeWalker(akar,NodeFilter.SHOW_TEXT);
    var simpul=[];while(jalan.nextNode())simpul.push(jalan.currentNode);
    simpul.forEach(terjemahTeks);
    terjemahAtribut(akar);
    akar.querySelectorAll('[placeholder],[title],[aria-label]').forEach(terjemahAtribut);
  }
  terjemahAkar(document.body);
  var antreTerjemah=null,akarAntre=[];
  var pengamat=new MutationObserver(function(mutasi){
    mutasi.forEach(function(m){
      if(m.type==='characterData')akarAntre.push(m.target);
      m.addedNodes.forEach(function(n){akarAntre.push(n);});
      if(m.type==='attributes')akarAntre.push(m.target);
    });
    if(antreTerjemah)return;
    antreTerjemah=setTimeout(function(){
      antreTerjemah=null;var daftar=akarAntre;akarAntre=[];
      pengamat.disconnect();
      daftar.forEach(terjemahAkar);
      pengamat.observe(document.body,{childList:true,subtree:true,characterData:true,attributes:true,attributeFilter:['placeholder','title','aria-label']});
    },60);
  });
  pengamat.observe(document.body,{childList:true,subtree:true,characterData:true,attributes:true,attributeFilter:['placeholder','title','aria-label']});
})();
</script>
</body>
</html>
