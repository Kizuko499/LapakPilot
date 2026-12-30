<style>
/* Ikon: Lucide (ISC, turunan Feather MIT), inline stroke 2.
   Tombol gradasi kilau: pola Uiverse Praashoo7 (MIT), ditulis ulang palet LapakPilot. */
@font-face{font-family:Sora;src:url('/fonts/sora-var.woff2') format('woff2');font-weight:100 900;font-display:swap}
@font-face{font-family:'Plus Jakarta Sans';src:url('/fonts/plus-jakarta-sans-var.woff2') format('woff2');font-weight:100 900;font-display:swap}
*{box-sizing:border-box;margin:0;padding:0}
:root{
  --teks:#152a52;--teks-lembut:#43597c;--label:#2c4568;
  --kartu:#ffffff;--garis:#d7e9f7;--input-bg:#f2f8fd;--input-garis:#c9e2f4;
  --biru:#1d4ed8;--biru-tua:#1e40af;--biru-muda:#7dd3fc;--hijau:#4ade80;
  --panel:linear-gradient(165deg,#dcf3fe 0%,#a8e4fd 45%,#38bdf8 100%);
  --panel-teks:#12305e;--panel-lembut:#1d4e79;--kaca:rgba(255,255,255,.5);--kaca-garis:rgba(255,255,255,.75);
  --latar:radial-gradient(720px 420px at 12% -6%,rgba(125,211,252,.38),transparent 62%),radial-gradient(640px 420px at 96% 108%,rgba(56,189,248,.26),transparent 60%),linear-gradient(180deg,#eef7fe,#f8fcff);
  --bayang:0 24px 60px rgba(30,64,175,.14);--aman-bg:rgba(224,242,254,.65);
}
@media(prefers-color-scheme:dark){:root{
  --teks:#f2f7ff;--teks-lembut:#b9cbe4;--label:#c9d9ef;
  --kartu:#13233d;--garis:#263d61;--input-bg:#0f1f36;--input-garis:#2c4a73;
  --panel:linear-gradient(165deg,#1b3a6b 0%,#17315c 48%,#0e2247 100%);
  --panel-teks:#f2f7ff;--panel-lembut:#a9c8ec;--kaca:rgba(125,211,252,.12);--kaca-garis:rgba(125,211,252,.32);
  --latar:radial-gradient(720px 420px at 12% -6%,rgba(29,78,216,.34),transparent 62%),radial-gradient(640px 420px at 96% 108%,rgba(14,116,233,.2),transparent 60%),linear-gradient(180deg,#0a1526,#0d1c33);
  --bayang:0 24px 60px rgba(0,0,0,.45);--aman-bg:rgba(29,78,216,.14);
}}
html.gelap{
  --teks:#f2f7ff;--teks-lembut:#b9cbe4;--label:#c9d9ef;
  --kartu:#13233d;--garis:#263d61;--input-bg:#0f1f36;--input-garis:#2c4a73;
  --panel:linear-gradient(165deg,#1b3a6b 0%,#17315c 48%,#0e2247 100%);
  --panel-teks:#f2f7ff;--panel-lembut:#a9c8ec;--kaca:rgba(125,211,252,.12);--kaca-garis:rgba(125,211,252,.32);
  --latar:radial-gradient(720px 420px at 12% -6%,rgba(29,78,216,.34),transparent 62%),radial-gradient(640px 420px at 96% 108%,rgba(14,116,233,.2),transparent 60%),linear-gradient(180deg,#0a1526,#0d1c33);
  --bayang:0 24px 60px rgba(0,0,0,.45);--aman-bg:rgba(29,78,216,.14);
}
html.terang{
  --teks:#152a52;--teks-lembut:#43597c;--label:#2c4568;
  --kartu:#ffffff;--garis:#d7e9f7;--input-bg:#f2f8fd;--input-garis:#c9e2f4;
  --panel:linear-gradient(165deg,#dcf3fe 0%,#a8e4fd 45%,#38bdf8 100%);
  --panel-teks:#12305e;--panel-lembut:#1d4e79;--kaca:rgba(255,255,255,.5);--kaca-garis:rgba(255,255,255,.75);
  --latar:radial-gradient(720px 420px at 12% -6%,rgba(125,211,252,.38),transparent 62%),radial-gradient(640px 420px at 96% 108%,rgba(56,189,248,.26),transparent 60%),linear-gradient(180deg,#eef7fe,#f8fcff);
  --bayang:0 24px 60px rgba(30,64,175,.14);--aman-bg:rgba(224,242,254,.65);
}
body{font-family:'Plus Jakarta Sans',system-ui,sans-serif;color:var(--teks);min-height:100vh;min-height:100dvh;display:grid;place-items:center;padding:28px 20px;background:var(--latar)}
.kartu{width:min(1060px,100%);background:var(--kartu);border:1px solid var(--garis);border-radius:32px;box-shadow:var(--bayang);overflow:hidden;display:grid;grid-template-columns:1.05fr .95fr}
.kotak{width:min(440px,100%);background:var(--kartu);border:1px solid var(--garis);border-radius:28px;padding:34px 32px;box-shadow:var(--bayang)}
.panel{background:var(--panel);color:var(--panel-teks);padding:42px;display:flex;flex-direction:column;position:relative;overflow:hidden}
.panel::after{content:"";position:absolute;width:340px;height:340px;border-radius:50%;background:radial-gradient(circle,rgba(255,255,255,.5),transparent 66%);top:-130px;right:-110px;pointer-events:none}
.kepala{position:relative;z-index:1}
.logo{font-family:Sora,sans-serif;font-weight:800;font-size:22px;letter-spacing:-.02em;color:var(--panel-teks);display:flex;align-items:center;gap:12px}.logo img{width:42px;height:42px;object-fit:contain;background:#fff;border-radius:14px;padding:5px;box-shadow:0 8px 20px rgba(30,64,175,.14)}
.logo b{color:var(--biru)}
html.gelap .logo b{color:var(--biru-muda)}
@media(prefers-color-scheme:dark){html:not(.terang) .logo b{color:var(--biru-muda)}}
.chip{margin-top:34px}.chip,.eyebrow{display:inline-flex;align-items:center;gap:7px;padding:7px 13px;border-radius:999px;background:var(--kaca);border:1px solid var(--kaca-garis);color:var(--panel-teks);font-size:11px;font-weight:800;letter-spacing:.13em;text-transform:uppercase;width:max-content;position:relative;z-index:1}
.chip svg{width:14px;height:14px}
.panel h2{font-family:Sora,sans-serif;font-size:44px;font-weight:800;line-height:1.08;letter-spacing:-.035em;margin-top:16px;max-width:430px;position:relative;z-index:1}
.panel>p{color:var(--panel-lembut);font-size:16px;line-height:1.65;margin-top:12px;max-width:430px;position:relative;z-index:1}
.raka{margin-top:34px;padding:16px 18px;display:flex;align-items:center;gap:16px;position:relative;z-index:1;max-width:100%;overflow:hidden;background:var(--kaca);border:1px solid var(--kaca-garis);border-radius:24px;backdrop-filter:blur(10px);box-shadow:0 14px 32px rgba(18,48,94,.14)}
.raka .avatar{position:relative;flex:0 0 auto;width:76px;height:76px}
.raka .crop{display:block;width:100%;height:100%;border-radius:50%;overflow:hidden;border:3px solid #fff;box-shadow:0 10px 24px rgba(18,48,94,.25);background:#bfe9fd}
.raka img{width:100%;height:100%;max-width:100%;object-fit:cover;object-position:center;display:block}
.raka .status{position:absolute;right:2px;bottom:4px;z-index:1;width:16px;height:16px;border-radius:50%;background:var(--hijau);border:3px solid #fff;box-shadow:0 2px 8px rgba(18,48,94,.3)}
.raka .info{flex:1 1 auto;min-width:0;overflow-wrap:break-word}
.raka .baris-nama{display:flex;align-items:center;gap:9px;flex-wrap:wrap}
.raka .nama{font-family:Sora,sans-serif;font-weight:800;font-size:19px;letter-spacing:-.01em;line-height:1.15;color:var(--panel-teks)}
.raka .siap{display:inline-flex;align-items:center;gap:5px;padding:3px 9px;border-radius:999px;background:rgba(74,222,128,.22);border:1px solid rgba(74,222,128,.55);color:#14532d;font-size:10.5px;font-weight:800;letter-spacing:.04em}
html.gelap .raka .siap{color:#bbf7d0}
@media(prefers-color-scheme:dark){html:not(.terang) .raka .siap{color:#bbf7d0}html:not(.terang) .raka .crop{border-color:rgba(125,211,252,.55)}}
.raka .siap i{width:6px;height:6px;border-radius:50%;background:var(--hijau);flex:none}
.raka .peran{color:var(--panel-lembut);font-size:13px;font-weight:600;line-height:1.55;margin-top:5px}
.raka .peran b{color:var(--panel-teks)}
.titik-fokus{display:flex;gap:10px;flex-wrap:wrap;margin-top:22px;position:relative;z-index:1}.titik-fokus span{padding:9px 12px;border-radius:999px;background:var(--kaca);border:1px solid var(--kaca-garis);color:var(--panel-teks);font-size:13px;font-weight:700}
.form{padding:46px 44px;display:flex;flex-direction:column;justify-content:center;min-width:0}
.form h1,.kotak h1{font-family:Sora,sans-serif;font-size:30px;font-weight:800;letter-spacing:-.025em;color:var(--teks)}
.sub{color:var(--teks-lembut);font-size:14.5px;line-height:1.7;margin-top:9px;max-width:44ch}
.sub a{color:var(--biru);font-weight:700}
form{margin-top:26px;display:grid;gap:16px}
label{font-size:13px;font-weight:800;color:var(--label);display:grid;gap:8px}
.bungkus{position:relative;display:block}
.bungkus>svg{position:absolute;left:16px;top:50%;transform:translateY(-50%);width:18px;height:18px;color:#5b7ba3;pointer-events:none;z-index:1}
input{font:inherit;font-size:16px;font-weight:600;color:var(--teks);background:var(--input-bg);border:1.5px solid var(--input-garis);border-radius:18px;min-height:56px;padding:14px 16px;outline:none;width:100%;transition:border-color .18s,box-shadow .18s,background .18s}
.bungkus input{padding-left:46px;padding-right:48px}
input::placeholder{color:#7d93b2;font-weight:500}
input:focus{border-color:var(--biru);box-shadow:0 0 0 4px rgba(125,211,252,.35);background:var(--kartu)}
input.kode{font-family:'JetBrains Mono',ui-monospace,monospace;font-size:20px;letter-spacing:.35em;text-align:center;padding-left:16px}
.lihat{position:absolute;right:8px;top:50%;transform:translateY(-50%);width:36px;height:36px;border:0;border-radius:12px;background:transparent;color:#5b7ba3;cursor:pointer;display:grid;place-items:center;padding:0;box-shadow:none}
.lihat:hover{background:rgba(125,211,252,.22);color:var(--biru-tua)}
.lihat svg{width:19px;height:19px}
button[type=submit].masuk,.form form>button[type=submit],.kotak form>button[type=submit]{position:relative;overflow:hidden;font:inherit;font-size:15px;font-weight:800;color:#fff;background:linear-gradient(120deg,#2563eb,#1d4ed8 55%,#1e40af);border:0;border-radius:18px;min-height:56px;padding:16px 22px;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:9px;box-shadow:0 14px 28px rgba(29,78,216,.32);transition:transform .18s,box-shadow .18s;margin-top:4px;width:100%}
button[type=submit].masuk svg{width:18px;height:18px}
button[type=submit].masuk::after{content:"";position:absolute;inset:0;background:linear-gradient(105deg,transparent 32%,rgba(255,255,255,.38) 50%,transparent 68%);transform:translateX(-120%);transition:transform .55s ease;pointer-events:none}
button[type=submit].masuk:hover{transform:translateY(-1px);box-shadow:0 18px 34px rgba(29,78,216,.38)}
button[type=submit].masuk:hover::after{transform:translateX(120%)}
button.keluar{font:inherit;font-size:13.5px;font-weight:700;background:none;border:0;color:var(--biru);padding:8px;cursor:pointer;justify-self:center}
.aman{display:flex;gap:12px;align-items:flex-start;margin-top:20px;padding:15px 16px;border-radius:18px;background:var(--aman-bg);border:1px solid var(--garis);color:var(--teks-lembut);font-size:12.5px;line-height:1.65}
.aman svg{width:17px;height:17px;flex:none;color:var(--biru);margin-top:1px}
.aman b{display:block;color:var(--teks)}
.tautan{display:flex;flex-wrap:wrap;gap:8px 22px;margin-top:20px;font-size:13px;font-weight:700}
.tautan a{color:var(--biru);text-decoration:none;display:inline-flex;align-items:center;gap:6px;min-height:32px}
.tautan a:hover{text-decoration:underline}
.tautan svg{width:15px;height:15px}
.gagal{margin-top:18px;background:#e0f2fe;color:#1e40af;border:1px solid #7dd3fc;border-radius:14px;padding:13px 16px;font-size:13.5px;font-weight:700;line-height:1.6}
.sukses{margin-top:18px;background:#e7f8ee;color:#15803d;border:1px solid #86efac;border-radius:14px;padding:13px 16px;font-size:13.5px;font-weight:700;line-height:1.6}
.kunci{margin-top:18px;background:var(--input-bg);border:1px dashed var(--biru-muda);border-radius:14px;padding:14px 16px;font-size:13px;line-height:1.7;word-break:break-all;color:var(--teks)}
:focus-visible{outline:3px solid rgba(125,211,252,.75);outline-offset:2px}
@media(min-width:761px){
  body{padding:36px 28px}
  .kartu{width:min(1120px,100%);border-radius:24px;grid-template-columns:1fr 1fr;box-shadow:0 18px 48px rgba(30,64,175,.12)}
  .panel{padding:48px;background:linear-gradient(160deg,#172554,#1e40af 68%,#2563eb);color:#fff}
  .panel::after{width:220px;height:220px;opacity:.45}
  .panel .logo,.panel h2{color:#fff}.panel>p{color:#bfdbfe}
  .panel h2{font-size:38px;line-height:1.14;max-width:400px}
  .panel>p{font-size:15px}
  .chip{margin-top:26px;background:rgba(255,255,255,.13);border-color:rgba(255,255,255,.3);color:#fff}
  .raka{margin-top:26px;background:rgba(255,255,255,.12);border-color:rgba(255,255,255,.28);border-radius:20px;box-shadow:none}
  .raka .nama{color:#fff}.raka .peran{color:#bfdbfe}.raka .peran b{color:#fff}
  .titik-fokus span{background:rgba(255,255,255,.12);border-color:rgba(255,255,255,.28);color:#fff}
  .form{padding:48px}
  .form h1{font-size:28px}
  input{min-height:52px;border-radius:14px}
  button[type=submit].masuk,.form form>button[type=submit]{min-height:52px;border-radius:14px}
}
@media(max-width:760px){
  body{padding:0;place-items:stretch;background:var(--kartu)}
  .kartu{grid-template-columns:1fr;border:0;border-radius:0;box-shadow:none;min-height:100dvh;grid-template-rows:auto 1fr}
  .panel{padding:24px 22px 42px;border-radius:0 0 36px 36px;overflow:visible;z-index:2;box-shadow:0 18px 34px rgba(30,64,175,.16),inset 0 -14px 24px rgba(255,255,255,.34)}
  .panel::before{content:"";position:absolute;left:7%;right:7%;bottom:-24px;height:52px;border-radius:50%;background:linear-gradient(180deg,rgba(125,211,252,.72),rgba(224,242,254,.94) 58%,var(--kartu));filter:blur(7px);opacity:.96;pointer-events:none;z-index:0}
  .panel::after{content:"";position:absolute;left:18%;right:18%;bottom:-17px;height:34px;border-radius:50%;background:radial-gradient(ellipse at center,rgba(255,255,255,.92),rgba(186,230,253,.55) 58%,transparent 76%);filter:blur(4px);box-shadow:0 12px 22px rgba(125,211,252,.34);pointer-events:none;z-index:0}
  html.gelap .panel{box-shadow:0 18px 34px rgba(0,0,0,.34),inset 0 -14px 24px rgba(125,211,252,.14)}
  html.gelap .panel::before{background:linear-gradient(180deg,rgba(30,64,175,.78),rgba(19,35,61,.96) 58%,var(--kartu))}
  html.gelap .panel::after{background:radial-gradient(ellipse at center,rgba(125,211,252,.34),rgba(30,64,175,.28) 58%,transparent 76%)}
  .kepala{display:block}
  .logo{font-size:20px;gap:10px}.logo img{width:38px;height:38px;border-radius:13px}
  .chip{margin-top:22px;padding:6px 10px;font-size:10px}
  .panel h2{font-size:32px;line-height:1.12;margin-top:13px;max-width:13ch}
  .panel>p{font-size:15px;line-height:1.6;margin-top:10px}
  .raka{margin-top:22px;padding:15px;border-radius:22px;gap:14px;box-shadow:0 14px 30px rgba(30,64,175,.14),inset 0 1px 0 rgba(255,255,255,.75)}
  .raka .avatar{width:62px;height:62px}
  .raka .status{width:13px;height:13px;border-width:2.5px;right:0;bottom:2px}
  .raka .nama{font-size:17px}
  .raka .peran{font-size:12.5px;margin-top:3px}
  .titik-fokus{display:none}
  .form{padding:40px 22px 34px;justify-content:flex-start;position:relative;z-index:1;background:linear-gradient(180deg,rgba(224,242,254,.72),var(--kartu) 74px)}
  html.gelap .form{background:linear-gradient(180deg,rgba(30,64,175,.28),var(--kartu) 74px)}
  .form h1{font-size:26px}
  .sub{font-size:14px;margin-top:7px}
  form{margin-top:22px;gap:16px}
  input{font-size:16px;padding-top:15px;padding-bottom:15px}
  .aman{margin-top:18px;padding:13px 15px}
  .tautan{margin-top:18px;justify-content:space-between;gap:4px 14px}
  .gagal,.sukses{margin-top:14px;padding:11px 13px}
}
@media(max-width:380px){
  .raka{padding:13px;gap:11px}
  .raka .avatar{width:54px;height:54px}
  .raka .status{width:12px;height:12px;border-width:2px;right:0;bottom:1px}
  .raka .nama{font-size:16px}
  .raka .peran{font-size:12px}
}
@media(prefers-reduced-motion:reduce){*{transition:none!important}}
</style>
<script>
try{var lpTema=localStorage.getItem('lp-tema');if(lpTema==='gelap')document.documentElement.classList.add('gelap');else if(lpTema==='terang')document.documentElement.classList.add('terang')}catch(e){}
</script>
