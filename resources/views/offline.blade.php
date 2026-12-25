<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#f7faff"><title>Tidak Ada Koneksi, LapakPilot</title><style>
*{box-sizing:border-box}html,body{margin:0;height:100%}
body{font-family:system-ui,-apple-system,'Segoe UI',sans-serif;background:#f7faff;color:#172554;display:grid;place-items:center;overflow:hidden}
body::before{content:'';position:fixed;width:70vmax;height:70vmax;left:-35vmax;bottom:-45vmax;border-radius:50%;background:radial-gradient(circle,rgba(125,211,252,.45),transparent 65%)}
main{position:relative;text-align:center;padding:32px 28px;animation:masuk .5s ease both}
.logo{width:104px;height:104px;object-fit:contain}
h1{font-size:30px;letter-spacing:-.02em;margin:14px 0 4px;font-weight:800}
.sub{color:#64748b;font-size:14px;margin:0}
.titik{display:flex;gap:7px;justify-content:center;margin:26px 0 14px}
.titik i{width:9px;height:9px;border-radius:50%;background:#1d4ed8;animation:lompat 1s ease-in-out infinite}
.titik i:nth-child(2){background:#38bdf8;animation-delay:.15s}.titik i:nth-child(3){background:#7dd3fc;animation-delay:.3s}
.bar{width:168px;height:4px;border-radius:99px;background:#dbeafe;margin:0 auto;overflow:hidden}
.bar i{display:block;height:100%;width:40%;border-radius:99px;background:#1d4ed8;animation:geser 1.2s ease-in-out infinite}
button{margin-top:22px;background:#1d4ed8;color:#fff;border:0;border-radius:14px;padding:13px 30px;font:600 15px system-ui;cursor:pointer;box-shadow:0 10px 24px rgba(29,78,216,.25)}
button:hover{background:#1e40af}button:focus-visible{outline:3px solid #7dd3fc;outline-offset:2px}
@keyframes lompat{0%,100%{transform:translateY(0);opacity:.55}50%{transform:translateY(-7px);opacity:1}}
@keyframes geser{0%{transform:translateX(-110%)}100%{transform:translateX(430%)}}
@keyframes masuk{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:none}}
@media(prefers-reduced-motion:reduce){*{animation:none!important}}
@media(prefers-color-scheme:dark){body{background:#0e1729;color:#f8fafc}.sub{color:#a8bdd8}.bar{background:#1e3a5f}}
</style></head>
<body><main><img class="logo" src="/icons/icon-512.png" alt="LapakPilot"><h1>Koneksimu terputus</h1>
<p class="sub" style="max-width:320px;line-height:1.6">LapakPilot butuh internet untuk katalog dan pesanan terbaru. Data tokomu aman di server.</p>
<button id="lagi">Coba lagi</button><p class="sub" id="status" style="margin-top:14px"></p></main>
<script>
document.getElementById('lagi').onclick=()=>location.reload();
addEventListener('online',()=>{document.getElementById('status').textContent='Koneksi kembali, memuat ulang…';location.reload();});
</script></body></html>