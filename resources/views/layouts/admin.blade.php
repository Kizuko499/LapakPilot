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
.paginasi{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin:16px 0;font-size:13px}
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
/* AI Admin enak dipakai */
body.admin-ai .statistik{grid-template-columns:repeat(4,1fr)}
@media(max-width:860px){body.admin-ai .statistik{grid-template-columns:1fr 1fr}}
body.admin-ai .stat{display:block}
body.admin-ai .deret-chip{display:flex;flex-wrap:wrap;gap:8px}

.form-aksi label:has(textarea),.form-aksi label:has(input[name=alasan]){grid-column:1/-1}
.form-aksi textarea{width:100%;min-height:150px;resize:vertical;box-sizing:border-box}
.form-aksi input[type=text]{width:100%;box-sizing:border-box}

.roda-jadwal{display:flex;gap:6px;align-items:stretch}
.roda-jadwal select{flex:1;min-width:0;height:96px;overflow-y:auto;scroll-snap-type:y mandatory;text-align:center;border:1px solid var(--garis);border-radius:12px;background:var(--isian);color:var(--ink);font:inherit;font-size:13px;padding:6px 2px}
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
.produk-aksi{display:flex;gap:8px}.produk-aksi>*{flex:1}
.sesi-scroll{max-height:320px;overflow-y:auto;display:grid;gap:8px;padding-right:4px}
body.kepadatan-rapat .kartu{padding:16px}
body.kepadatan-lega .kartu{padding:30px}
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
      @if(auth()->user()?->pengelolaUtama())
      <a class="nav-item {{ request()->is('admin/kelola-admin') ? 'aktif' : '' }}" href="/admin/kelola-admin"><!-- Ikon Lucide (ISC License) --><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10" cy="8" r="3.5"/><path d="M3.5 20c.7-3.3 3.2-5 6.5-5 1.2 0 2.3.2 3.2.7"/><circle cx="17.5" cy="17.5" r="3"/><path d="M17.5 15.8v3.4M15.8 17.5h3.4"/></svg>Kelola Admin</a>
      <a class="nav-item {{ request()->is('admin/profil') ? 'aktif' : '' }}" href="/admin/profil"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>Profil Keamanan</a>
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
  var bulan=['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
  var nama=wadah.getAttribute('data-roda');var sekarang=new Date();
  var kolom=[['hari',1,31,1],['bulan',0,11,1],['tahun',sekarang.getFullYear(),sekarang.getFullYear()+2,1],['jam',0,23,1],['menit',0,55,5]];
  var tersembunyi=document.createElement('input');tersembunyi.type='hidden';tersembunyi.name=nama;wadah.appendChild(tersembunyi);
  var pilih={};
  kolom.forEach(function(k){var sel=document.createElement('select');sel.size=4;sel.setAttribute('aria-label',k[0]);
    var kosong=document.createElement('option');kosong.value='';kosong.textContent='-';sel.appendChild(kosong);
    for(var v=k[1];v<=k[2];v+=k[3]){var o=document.createElement('option');o.value=v;o.textContent=k[0]==='bulan'?bulan[v]:String(v).padStart(2,'0');sel.appendChild(o);}
    sel.addEventListener('change',perbarui);wadah.appendChild(sel);pilih[k[0]]=sel;});
  function perbarui(){if(!pilih.hari.value||pilih.bulan.value===''||!pilih.tahun.value){tersembunyi.value='';return;}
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

(function(){
  // Mode terang gelap admin, tersimpan.
  function labelTema(){
    var gelap=document.body.classList.contains('gelap');
    document.querySelectorAll('[data-tema-toggle]').forEach(function(b){
      var label=b.querySelector('[data-tema-label]'); if(label)label.textContent=gelap?'Mode terang':'Mode gelap'; else b.textContent=gelap?'Mode terang':'Mode gelap';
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
    detAmbang.appendChild(el('summary',null,'Ambang peringatan dan briefing'));
    var isiAmbang=el('div','raka-panel-alat-isi');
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
        document.getElementById('raka-panel-aktif').textContent=d.aktif?'Aktif':'Mati';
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
        renderAlat(d);
        renderDaftar(d);
        document.getElementById('raka-panel-isi').scrollTop=0;
      })
      .catch(function(){
        document.getElementById('raka-panel-data').innerHTML='<p class="kosong">Panel Raka gagal dimuat. Buka chat Raka penuh.</p>';
      });
  }
  function kirimPanel(pesan,tambahan){
    if(demo||mengirim||!String(pesan||'').trim())return;
    mengirim=true;
    var tombolKirim=document.getElementById('raka-panel-kirim');
    tombolKirim.disabled=true;tombolKirim.textContent='Raka mikir...';
    var kutipanTampil=balasId?balasKutipan:null;
    var barisSaya=gelembung({peran:'admin',isi:pesan,kutipan:kutipanTampil},false);
    statusEl.textContent='Raka mikir...';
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
        statusEl.textContent='';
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
      .catch(function(){statusEl.textContent='';gelembung({peran:'raka',isi:'Pesan gagal dikirim. Periksa sambungan lalu coba lagi.'},false);})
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
</body>
</html>
