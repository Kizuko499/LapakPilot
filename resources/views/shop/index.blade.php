@extends('layouts.shop')
@section('content')
@php
    $kategoriIkon = [
        ['semua', 'Semua', 'kategori', 'M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z'],
        ['nego', (auth()->user()?->akunPenjual() ?? false) ? 'Produk nego' : 'Bisa Nego', 'nego', 'M8 12h.01M12 12h.01M16 12h.01M21 11.5a8.38 8.38 0 01-8.5 8.5 8.5 8.5 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 018.5-8.5 8.38 8.38 0 013.8.9l.7.3a8.38 8.38 0 013 2.4 8.4 8.4 0 011 5.5z'],
        ['pas', 'Harga Pas', 'nego', 'M7 7h.01M7 3h5c.5 0 1 .2 1.4.6l7 7a2 2 0 010 2.8l-5 5a2 2 0 01-2.8 0l-7-7A2 2 0 013 10V5c0-1.1.9-2 2-2h2z'],
        ['menipis', 'Stok Menipis', 'keamanan', 'M12 3l7 3v5c0 4.5-3 8.5-7 10-4-1.5-7-5.5-7-10V6l7-3zM9.5 12l2 2 3.5-4'],
        ['laris', 'Terlaris', 'asisten', 'M13 2L4.5 13.5H11L9.5 22 19 10h-6.5L13 2z'],
    ];
@endphp
<style>@media (max-width:767px){#bar-kategori{display:none!important}}</style>
{{-- Bilah pencarian, pola beranda marketplace --}}
<div class="relative">
<form method="GET" action="/" class="kotak-cari flex w-full min-w-0 items-center gap-1 rounded-full border border-slate-200 bg-white p-1 shadow-sm shadow-slate-100 transition">
    <label class="flex min-w-0 flex-1 items-center gap-1.5 pl-1">
        @include('partials.ikon-menu', ['nama' => 'cari', 'class' => 'h-9 w-9 shrink-0'])
        <input id="cari-beranda" name="q" value="{{ $q }}" autocomplete="off" placeholder="Cari produk atau toko..." class="min-w-0 flex-1 bg-transparent py-2 text-sm outline-none placeholder:text-slate-400">
    </label>
    <button type="button" id="cari-suara" class="btn-press flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-lp-sky/20 text-lp-deep" aria-label="Cari dengan suara" title="Cari dengan suara">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/></svg>
    </button>
    <button type="button" id="cari-kamera" class="btn-press flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-lp-sky/20 text-lp-deep" aria-label="Cari dengan kamera" title="Cari dengan kamera">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg>
    </button>
    <input id="cari-foto" type="file" accept="image/*" class="sr-only" aria-label="Pilih foto produk">
    <button class="btn-press shrink-0 rounded-full bg-lp-primary px-5 py-2.5 text-sm font-semibold whitespace-nowrap text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">Cari</button>
</form>
<p id="kabar-cari" class="mt-1.5 hidden px-2 text-[11px] font-medium text-lp-deep" role="status"></p>
<style>
.panel-cari{margin-top:.6rem;border:1px solid #dbeafe;background:#fff;border-radius:1.4rem;padding:1rem;box-shadow:0 18px 40px -18px rgb(30 64 175/.35)}
html.gelap .panel-cari{background:linear-gradient(160deg,#1b2b4d,#121e36);border-color:#24365a;color:#f2f6ff}
.mic-bulat{position:relative;width:92px;height:92px;flex:none;display:grid;place-items:center}
.mic-bulat .cincin{position:absolute;inset:17px;border-radius:9999px;border:2px solid rgb(56 189 248/.8);opacity:0;transition:transform .09s linear,opacity .12s linear;pointer-events:none}
.mic-bulat .inti{width:54px;height:54px;border-radius:9999px;display:grid;place-items:center;background:linear-gradient(145deg,#3b82f6,#1e40af);color:#fff;box-shadow:0 10px 24px -8px rgb(29 78 216/.7)}
@media (prefers-reduced-motion:reduce){.mic-bulat .cincin{transition:none}}
</style>
<div id="panel-suara" class="panel-cari hidden" role="dialog" aria-label="Cari dengan suara">
    <div class="flex items-center gap-4">
        <div class="mic-bulat" aria-hidden="true">
            <span class="cincin" id="cincin-1"></span><span class="cincin" id="cincin-2"></span><span class="cincin" id="cincin-3"></span><span class="cincin" id="cincin-4"></span>
            <span class="inti"><svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/></svg></span>
        </div>
        <div class="min-w-0 flex-1">
            <p id="status-suara" class="text-sm font-semibold text-lp-ink">Mendengarkan...</p>
            <p id="transkrip-suara" class="mt-1 break-words text-base font-medium text-lp-deep" style="min-height:1.5rem">Sebutkan produk yang kamu cari</p>
        </div>
    </div>
    <div class="mt-4 flex gap-2">
        <button type="button" id="suara-berhenti" class="btn-press flex-1 rounded-full bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white">Berhenti dan cari</button>
        <button type="button" id="suara-batal" class="btn-press rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600">Batal</button>
    </div>
</div>
<div id="panel-kamera" class="panel-cari hidden" role="dialog" aria-label="Cari dengan kamera">
    <p class="text-sm font-semibold text-lp-ink">Cari dengan kamera</p>
    <p id="status-kamera" class="mt-0.5 text-xs text-slate-500">Arahkan kamera ke produk, lalu ambil foto. Warna dominan dikenali di perangkatmu, bukan pengenalan gambar AI.</p>
    <div class="relative mt-3 overflow-hidden rounded-2xl bg-lp-sidebar">
        <video id="video-kamera" class="aspect-video w-full object-cover" autoplay playsinline muted></video>
        <img id="foto-kamera" alt="Foto yang diambil" class="hidden aspect-video w-full object-cover">
    </div>
    <p id="hasil-kamera" class="mt-2 hidden text-sm font-medium text-lp-deep" role="status"></p>
    <div class="mt-3 flex flex-wrap gap-2">
        <button type="button" id="kamera-ambil" class="btn-press flex-1 rounded-full bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white">Ambil foto</button>
        <button type="button" id="kamera-cari" class="btn-press hidden flex-1 rounded-full bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white">Cari warna ini</button>
        <button type="button" id="kamera-ulang" class="btn-press hidden rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600">Ulangi</button>
        <button type="button" id="kamera-galeri" class="btn-press rounded-full border border-lp-primary bg-white px-4 py-2.5 text-sm font-semibold text-lp-deep">Dari galeri</button>
        <button type="button" id="kamera-batal" class="btn-press rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600">Batal</button>
    </div>
</div>
<script>
(function(){
var input=document.getElementById('cari-beranda'),kabar=document.getElementById('kabar-cari');
function info(t){kabar.textContent=t;kabar.classList.remove('hidden')}
function sembunyiKabar(){kabar.classList.add('hidden')}

/* ---------- Cari suara: panel, gelombang mengikuti suara, transkrip langsung ---------- */
var panelSuara=document.getElementById('panel-suara'),statusSuara=document.getElementById('status-suara'),
    transkrip=document.getElementById('transkrip-suara'),cincin=[1,2,3,4].map(function(i){return document.getElementById('cincin-'+i)});
var recog=null,streamSuara=null,ctxSuara=null,rafSuara=null,teksAkhir='',batalSuara=false;
var kurangiGerakSuara=window.matchMedia('(prefers-reduced-motion: reduce)').matches;
var riwayatLevel=[];
function gelombang(level){
    if(kurangiGerakSuara){cincin.forEach(function(c){c.style.transform='scale(1)';c.style.opacity='0'});return}
    /* Gelombang radio: cincin berdenyut keluar bergantian mengikuti level
       suara asli, cincin luar memakai level sesaat sebelumnya. Senyap
       di bawah ambang membuat semua cincin berhenti dan memudar. */
    var bersih=level<0.045?0:Math.min(1,(level-0.045)/0.955);
    riwayatLevel.unshift(bersih);
    if(riwayatLevel.length>24)riwayatLevel.pop();
    cincin.forEach(function(c,i){
        var tertunda=riwayatLevel[Math.min(riwayatLevel.length-1,i*5)]||0;
        var s=1+tertunda*(0.32+i*0.34);
        c.style.transform='scale('+s.toFixed(3)+')';
        c.style.opacity=tertunda<=0?'0':String(Math.max(0.08,0.85-i*0.18));
    });
}
gelombang(0);
function tutupSuara(){
    if(rafSuara)cancelAnimationFrame(rafSuara);rafSuara=null;
    if(streamSuara)streamSuara.getTracks().forEach(function(t){t.stop()});streamSuara=null;
    if(ctxSuara)ctxSuara.close().catch(function(){});ctxSuara=null;
    gelombang(0);panelSuara.classList.add('hidden');
}
function mulaiGelombang(){
    if(!navigator.mediaDevices||!navigator.mediaDevices.getUserMedia)return;
    navigator.mediaDevices.getUserMedia({audio:true}).then(function(stream){
        streamSuara=stream;
        ctxSuara=new (window.AudioContext||window.webkitAudioContext)();
        var sumber=ctxSuara.createMediaStreamSource(stream),analyser=ctxSuara.createAnalyser();
        analyser.fftSize=512;sumber.connect(analyser);
        var data=new Uint8Array(analyser.frequencyBinCount);
        (function putar(){
            analyser.getByteTimeDomainData(data);
            var jumlah=0;for(var i=0;i<data.length;i++){var v=(data[i]-128)/128;jumlah+=v*v}
            gelombang(Math.min(1,Math.sqrt(jumlah/data.length)*4));
            rafSuara=requestAnimationFrame(putar);
        })();
    }).catch(function(){/* gelombang diam, pengenalan suara tetap dicoba */});
}
document.getElementById('cari-suara').addEventListener('click',function(){
    var SR=window.SpeechRecognition||window.webkitSpeechRecognition;
    sembunyiKabar();panelKamera.classList.add('hidden');tutupKamera();
    panelSuara.classList.remove('hidden');
    teksAkhir='';batalSuara=false;
    transkrip.textContent='Sebutkan produk yang kamu cari';
    if(!SR){statusSuara.textContent='Pencarian suara belum didukung browser ini.';
        transkrip.textContent='Ketik kata carinya ya, atau coba Chrome di HP.';return}
    statusSuara.textContent='Mendengarkan...';
    recog=new SR();recog.lang='id-ID';recog.interimResults=true;recog.continuous=false;recog.maxAlternatives=1;
    recog.onresult=function(e){
        var sementara='';
        for(var i=e.resultIndex;i<e.results.length;i++){
            if(e.results[i].isFinal)teksAkhir+=e.results[i][0].transcript;
            else sementara+=e.results[i][0].transcript;
        }
        transkrip.textContent=(teksAkhir+sementara).trim()||'Sebutkan produk yang kamu cari';
    };
    recog.onerror=function(e){
        var pesan={'not-allowed':'Izin mikrofon ditolak. Izinkan mikrofon di pengaturan browser, lalu coba lagi.',
            'service-not-allowed':'Izin mikrofon ditolak. Izinkan mikrofon di pengaturan browser, lalu coba lagi.',
            'no-speech':'Tidak ada suara terdengar. Coba lagi lebih dekat ke mikrofon.',
            'audio-capture':'Mikrofon tidak ditemukan di perangkat ini.',
            'network':'Pengenalan suara butuh internet dan koneksinya bermasalah.'}[e.error]||'Suara tidak terbaca. Coba lagi atau ketik kata carinya.';
        statusSuara.textContent='Belum berhasil';transkrip.textContent=pesan;
    };
    recog.onend=function(){
        var kata=teksAkhir.trim();
        if(!batalSuara&&kata){statusSuara.textContent='Mencari...';input.value=kata;
            setTimeout(function(){tutupSuara();input.form.submit()},350);return}
        if(!batalSuara&&statusSuara.textContent==='Mendengarkan...'){
            statusSuara.textContent='Selesai mendengarkan';
            if(!kata)transkrip.textContent='Belum ada kata terbaca. Tekan mic untuk mencoba lagi.';
        }
        if(streamSuara){streamSuara.getTracks().forEach(function(t){t.stop()});streamSuara=null}
        if(rafSuara)cancelAnimationFrame(rafSuara);rafSuara=null;gelombang(0);
    };
    mulaiGelombang();
    try{recog.start()}catch(err){statusSuara.textContent='Belum berhasil';transkrip.textContent='Mikrofon sedang dipakai. Tutup aplikasi lain lalu coba lagi.'}
});
document.getElementById('suara-berhenti').addEventListener('click',function(){
    if(recog){try{recog.stop()}catch(e){}}
    else if(teksAkhir.trim()){input.value=teksAkhir.trim();tutupSuara();input.form.submit()}
});
document.getElementById('suara-batal').addEventListener('click',function(){
    batalSuara=true;teksAkhir='';
    if(recog){try{recog.abort()}catch(e){}recog=null}
    tutupSuara();input.focus();
});

/* ---------- Cari kamera: pratinjau langsung, ambil foto, warna dominan ---------- */
var panelKamera=document.getElementById('panel-kamera'),video=document.getElementById('video-kamera'),
    foto=document.getElementById('foto-kamera'),statusKamera=document.getElementById('status-kamera'),
    hasilKamera=document.getElementById('hasil-kamera'),btnAmbil=document.getElementById('kamera-ambil'),
    btnCariFoto=document.getElementById('kamera-cari'),btnUlang=document.getElementById('kamera-ulang'),
    berkasFoto=document.getElementById('cari-foto');
var streamKamera=null,kataFoto='';
function tutupKamera(){
    if(streamKamera)streamKamera.getTracks().forEach(function(t){t.stop()});streamKamera=null;
    video.srcObject=null;
}
function tampilAmbil(){
    foto.classList.add('hidden');video.classList.remove('hidden');
    btnAmbil.classList.remove('hidden');btnCariFoto.classList.add('hidden');btnUlang.classList.add('hidden');
    hasilKamera.classList.add('hidden');kataFoto='';
}
function bukaKamera(){
    sembunyiKabar();panelSuara.classList.add('hidden');
    panelKamera.classList.remove('hidden');tampilAmbil();
    if(!navigator.mediaDevices||!navigator.mediaDevices.getUserMedia){
        statusKamera.textContent='Kamera langsung belum didukung browser ini. Pakai tombol Dari galeri, kamera HP tetap bisa dipilih dari sana.';
        btnAmbil.classList.add('hidden');return;
    }
    statusKamera.textContent='Membuka kamera...';
    navigator.mediaDevices.getUserMedia({video:{facingMode:{ideal:'environment'}},audio:false}).then(function(stream){
        streamKamera=stream;video.srcObject=stream;
        statusKamera.textContent='Arahkan kamera ke produk, lalu ambil foto. Warna dominan dikenali di perangkatmu, bukan pengenalan gambar AI.';
    }).catch(function(err){
        btnAmbil.classList.add('hidden');
        statusKamera.textContent=(err&&err.name==='NotAllowedError')
            ?'Izin kamera ditolak. Izinkan kamera di pengaturan browser, atau pakai tombol Dari galeri.'
            :'Kamera tidak bisa dibuka di perangkat ini. Pakai tombol Dari galeri.';
    });
}
document.getElementById('cari-kamera').addEventListener('click',bukaKamera);
document.getElementById('kamera-batal').addEventListener('click',function(){
    tutupKamera();panelKamera.classList.add('hidden');input.focus();
});
document.getElementById('kamera-galeri').addEventListener('click',function(){berkasFoto.click()});
btnUlang.addEventListener('click',function(){tampilAmbil();if(!streamKamera)bukaKamera()});
btnCariFoto.addEventListener('click',function(){
    if(!kataFoto)return;input.value=kataFoto;tutupKamera();input.form.submit();
});
function namaWarna(r,g,b){
    var maks=Math.max(r,g,b),min=Math.min(r,g,b),selisih=maks-min;
    if(maks>208&&selisih<28)return'putih';
    if(maks<52)return'hitam';
    if(selisih<22)return'abu';
    var h;
    if(maks===r)h=((g-b)/selisih)%6;else if(maks===g)h=(b-r)/selisih+2;else h=(r-g)/selisih+4;
    h*=60;if(h<0)h+=360;
    if(h<14||h>=345)return(r>120&&g>70&&b<80&&selisih<90)?'cokelat':'merah';
    if(h<42)return(r>130&&g>85&&b<95&&maks<205)?'cokelat':'oranye';
    if(h<70)return'kuning';
    if(h<165)return'hijau';
    if(h<255)return'biru';
    if(h<300)return'ungu';
    return'pink';
}
function analisisKanvas(c){
    var x=c.getContext('2d'),d=x.getImageData(0,0,c.width,c.height).data;
    var ember={},total=0;
    for(var i=0;i<d.length;i+=16){
        var r=d[i],g=d[i+1],b=d[i+2],maks=Math.max(r,g,b),min=Math.min(r,g,b);
        var jenuh=maks===0?0:(maks-min)/maks;
        var w=namaWarna(r,g,b);
        var bobot=1+jenuh*3+(maks>235||maks<25?0.2:1);
        ember[w]=(ember[w]||0)+bobot;total+=bobot;
    }
    var urut=Object.keys(ember).sort(function(a,b){return ember[b]-ember[a]});
    return urut.length?{warna:urut[0],persen:Math.round(ember[urut[0]]/total*100)}:null;
}
function tampilHasil(kata,keterangan){
    kataFoto=kata;
    hasilKamera.textContent=keterangan;
    hasilKamera.classList.remove('hidden');
    btnAmbil.classList.add('hidden');
    btnCariFoto.textContent='Cari: '+kata;
    btnCariFoto.classList.remove('hidden');btnUlang.classList.remove('hidden');
}
btnAmbil.addEventListener('click',function(){
    if(!video.videoWidth){info('Kamera belum siap, tunggu sebentar lalu ambil lagi.');return}
    var c=document.createElement('canvas');
    var sisi=Math.min(video.videoWidth,video.videoHeight);
    c.width=96;c.height=96;
    c.getContext('2d').drawImage(video,(video.videoWidth-sisi)/2,(video.videoHeight-sisi)/2,sisi,sisi,0,0,96,96);
    foto.src=c.toDataURL('image/jpeg',0.85);
    foto.classList.remove('hidden');video.classList.add('hidden');
    var hasil=analisisKanvas(c);
    if(hasil)tampilHasil(hasil.warna,'Warna dominan terdeteksi: '+hasil.warna+' ('+hasil.persen+'% bidang foto).');
    else tampilHasil('','Warna belum dikenali, coba foto lebih dekat dan terang.');
});
berkasFoto.addEventListener('change',function(e){
    var f=e.target.files[0];if(!f)return;
    panelKamera.classList.remove('hidden');tutupKamera();
    var nama=f.name.replace(/\.[^.]+$/,'').replace(/[-_]+/g,' ').trim().toLowerCase();
    var kataDikenal=['sepatu','sandal','tas','kemeja','celana','jaket','topi','dress','hoodie','kaos','rok','jam','kacamata','dompet','ransel','sneakers','runner','kanvas','kulit','flanel','khaki','putih','hitam','merah','biru','hijau','kuning','cokelat','abu','pink','ungu','oranye'];
    var dariNama=kataDikenal.filter(function(k){return nama.includes(k)});
    var img=new Image();
    img.onload=function(){
        foto.src=img.src;foto.classList.remove('hidden');video.classList.add('hidden');
        var c=document.createElement('canvas');c.width=96;c.height=96;
        var sisi=Math.min(img.naturalWidth,img.naturalHeight);
        c.getContext('2d').drawImage(img,(img.naturalWidth-sisi)/2,(img.naturalHeight-sisi)/2,sisi,sisi,0,0,96,96);
        var hasil=null;try{hasil=analisisKanvas(c)}catch(err){}
        if(dariNama.length){
            var kata=dariNama.join(' ');
            if(hasil&&!dariNama.includes(hasil.warna))kata+=' '+hasil.warna;
            tampilHasil(kata,'Dari nama berkas dan warna foto: '+kata+'.');
        }else if(hasil){
            tampilHasil(hasil.warna,'Warna dominan terdeteksi: '+hasil.warna+' ('+hasil.persen+'% bidang foto).');
        }else{
            tampilHasil('','Foto belum dikenali. Beri nama berkas berisi nama atau warna produk, atau ketik kata carinya.');
        }
    };
    img.onerror=function(){info('Berkas itu bukan gambar yang bisa dibaca. Pilih foto lain ya.')};
    img.src=URL.createObjectURL(f);
    e.target.value='';
});
})();
</script>
@include('partials.bar-kategori', ['kelasBar' => 'lp-bar-kat-hp mt-2.5 pb-0.5'])
<div id="saran-cari" class="absolute inset-x-0 top-full z-30 mt-2 hidden overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-xl shadow-slate-200/60"></div>
<div class="mt-2 flex items-center gap-1.5 overflow-x-auto whitespace-nowrap pb-1 text-[11px] text-slate-400 [-ms-overflow-style:none] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"><span class="shrink-0">Populer:</span>
    @foreach (($kataPopuler ?? collect()) as $kata)<a href="/?q={{ urlencode($kata) }}" class="shrink-0 rounded-full bg-white px-2.5 py-1 font-medium text-lp-deep shadow-sm">{{ $kata }}</a>@endforeach
</div>
</div>
<script>
(function(){var i=document.getElementById('cari-beranda'),b=document.getElementById('saran-cari'),d=@json($saranCari ?? []);
function tampil(){var q=i.value.trim().toLowerCase();if(q.length<2){b.classList.add('hidden');return}
var h=d.filter(function(x){return x.label.toLowerCase().includes(q)}).slice(0,7);
b.textContent='';if(!h.length){var p=document.createElement('p');p.className='px-4 py-3 text-sm text-slate-500';p.textContent='Tidak ada saran, tekan Cari untuk mencari.';b.appendChild(p)}else h.forEach(function(x){var a=document.createElement('a');a.href=/^\//.test(x.url)?x.url:'/';a.className='flex items-center gap-3 px-4 py-3 hover:bg-lp-sky/10';var s=document.createElement('span');s.className='min-w-0 flex-1 truncate text-sm font-medium text-slate-700';s.textContent=x.label;var j=document.createElement('span');j.className='shrink-0 text-[11px] font-semibold text-lp-deep';j.textContent=x.jenis;a.append(s,j);b.appendChild(a)});
b.classList.remove('hidden')}
i.addEventListener('input',tampil);i.addEventListener('focus',tampil);
document.addEventListener('click',function(e){if(!b.contains(e.target)&&e.target!==i)b.classList.add('hidden')})})();
</script>
{{-- Banner hero carousel: geser sentuh dan mouse, titik indikator, otomatis berhenti saat disentuh --}}
<style>
.banner-carousel{display:flex;align-items:stretch;overflow-x:auto;overflow-y:hidden;overscroll-behavior-x:contain;touch-action:pan-x pan-y;scroll-snap-type:x mandatory;scroll-behavior:smooth;scrollbar-width:none;cursor:grab}
.banner-carousel::-webkit-scrollbar{display:none}
.banner-carousel.menyeret{scroll-behavior:auto;scroll-snap-type:none;cursor:grabbing;user-select:none}
.banner-slide{display:flex;min-width:0;flex:0 0 100%;flex-direction:column;gap:1rem;scroll-snap-align:start;scroll-snap-stop:always}
.banner-utama{min-width:0}
.banner-kartu{margin-top:auto}
@media (max-width:767px){
.banner-slide{padding:1rem}
.banner-utama>.font-display{margin-top:.65rem;font-size:1.375rem;line-height:1.22}
.banner-utama>p:nth-of-type(3){margin-top:.5rem;font-size:.8125rem;line-height:1.5}
.banner-utama .btn-press{max-width:100%;justify-content:center;padding:.65rem 1.1rem;text-align:center}
.banner-utama>div:last-child{margin-top:1rem}
.banner-kartu{margin-top:auto;padding:.85rem}
.banner-kartu .font-display{font-size:.9375rem;line-height:1.3}
.banner-slide:first-child .banner-kartu>div p{padding:.45rem .65rem;font-size:.78rem;line-height:1.35}
.banner-slide:first-child .banner-kartu>div:last-child{margin-top:.55rem;padding-top:.55rem}
}
@media (max-width:380px){
.banner-slide{padding:.9rem}
.banner-utama>.font-display{font-size:1.25rem}
.banner-utama>p:nth-of-type(3){font-size:.78rem}
.banner-utama .btn-press{width:100%;padding-inline:.8rem}
.banner-kartu{padding:.75rem}
}
@media (max-width:1023px){.banner-gambar{height:66%;object-position:center 78%}}
.banner-gradien{background:linear-gradient(180deg,rgba(23,37,84,.92) 0%,rgba(23,37,84,.72) 34%,rgba(23,37,84,.18) 62%,rgba(23,37,84,.42) 100%)}
.banner-slide .font-display,.banner-slide p{text-shadow:0 1px 12px rgba(2,6,23,.45)}
@media (min-width:1024px){.banner-slide{display:grid}.banner-kartu{margin-top:0}.banner-gambar{object-position:right center}.banner-gradien{background:linear-gradient(90deg,rgba(23,37,84,.94) 0%,rgba(23,37,84,.72) 42%,rgba(23,37,84,.18) 72%,rgba(23,37,84,.04) 100%)}}
.titik-banner{position:relative;width:8px;height:8px;flex:none;border-radius:999px;background:#cbd5e1;transition:width .25s ease,background .25s ease}
.titik-banner::after{position:absolute;inset:-10px -4px;content:""}
.titik-banner.aktif{width:26px;background:#1d4ed8}
html.gelap .titik-banner{background:#334155}
html.gelap .titik-banner.aktif{background:#7dd3fc}
@media (prefers-reduced-motion:reduce){.banner-carousel{scroll-behavior:auto}.titik-banner{transition:none}}
</style>
<div class="rise relative mt-3" style="scroll-margin-top:6rem">
<div id="banner-carousel" class="banner-carousel rounded-3xl" aria-label="Banner LapakPilot, geser untuk melihat banner lain">
<div class="banner-slide relative overflow-hidden rounded-3xl bg-lp-sidebar p-5 text-white lg:grid lg:grid-cols-12 lg:items-center lg:gap-8 lg:p-8">
    <picture class="pointer-events-none absolute inset-0 h-full w-full"><source media="(max-width: 1023px)" srcset="{{ \App\Support\BannerGambarHp::ambil('nego-agen') }}"><img src="{{ \App\Support\BannerGambar::ambil('nego-agen') }}" data-banner-gambar="nego-agen" data-banner-hp="nego-agen" alt="" aria-hidden="true" class="banner-gambar h-full w-full object-cover"></picture>
    <span aria-hidden="true" class="banner-gradien pointer-events-none absolute inset-0"></span>
    <div class="banner-utama relative lg:col-span-6">
    <p class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-bold tracking-[0.14em] text-lp-sky backdrop-blur"><span aria-hidden="true" class="h-1.5 w-1.5 rounded-full bg-lp-green"></span>AGEN TOKO 24 JAM</p>
    <p class="font-display mt-3.5 text-2xl font-bold leading-tight text-white lg:text-4xl lg:leading-[1.15]">Tawar langsung, <span class="text-lp-sky">agen toko</span> yang menjawab.</p>
    <p class="mt-2.5 max-w-md text-sm leading-relaxed text-white/75">Setiap toko punya agen AI yang bernegosiasi di dalam pagar harga pemiliknya. Kamu menawar, agen membalas saat itu juga.</p>
    <div class="mt-5 flex flex-wrap items-center gap-2.5">
        <a href="/?kategori=nego#katalog" class="btn-press inline-flex items-center gap-2 rounded-full bg-lp-sky px-6 py-3 text-sm font-bold text-lp-deep shadow-lg shadow-sky-400/25 transition hover:bg-white">Lihat produk yang bisa ditawar</a>
        @auth @if (($hematSaya ?? 0) > 0)
        <p class="inline-flex items-center gap-2.5 rounded-full border border-white/15 bg-white/10 py-1.5 pl-1.5 pr-4 backdrop-blur">
            @include('partials.ikon-menu', ['nama' => 'nego', 'class' => 'h-8 w-8 shrink-0'])
            <span class="leading-tight">
                <span class="block text-[10px] font-bold uppercase tracking-wide text-lp-sky">Hemat negomu</span>
                <b class="tnum font-display block text-sm font-bold text-white">Rp{{ number_format($hematSaya, 0, ',', '.') }}</b>
            </span>
        </p>
        @endif @endauth
    </div>
    </div>
    <div class="banner-kartu relative mt-5 rounded-2xl bg-white p-3 text-slate-800 shadow-lg shadow-black/10 lg:col-span-6 lg:mt-0">
        <div class="flex"><p id="hero-tawar" class="ml-auto max-w-[85%] rounded-2xl rounded-br-sm bg-lp-sky/20 px-3 py-2 text-[13px] text-lp-deep transition-opacity duration-300">Kak, Runner X bisa <b class="tnum">Rp180.000</b>?</p></div>
        <div class="mt-1.5 flex"><p id="hero-agen" class="max-w-[85%] rounded-2xl rounded-bl-sm bg-lp-bg px-3 py-2 text-[13px] transition-opacity duration-300">Belum bisa segitu kak, saya kasih <b class="tnum">Rp215.000</b> ya.</p></div>
        <p id="hero-ketik" class="mt-1.5 hidden text-[11px] font-medium text-slate-400">Agen sedang mengetik…</p>
        <script>
        (function(){if(matchMedia('(prefers-reduced-motion: reduce)').matches)return;
        var adegan=[['Kak, Runner X bisa <b>Rp180.000</b>?','Belum bisa segitu kak, saya kasih <b>Rp215.000</b> ya.'],
        ['Kalau <b>Rp195.000</b> gimana kak?','Sedikit lagi kak, <b>Rp205.000</b> saya lepas.'],
        ['Deal <b>Rp200.000</b> ya kak','Deal kak, pesanan saya buatkan. Harga terkunci 24 jam.']],i=0,
        a=document.getElementById('hero-tawar'),b=document.getElementById('hero-agen'),k=document.getElementById('hero-ketik');
        setInterval(function(){i=(i+1)%adegan.length;a.style.opacity=0;b.style.opacity=0;k.classList.remove('hidden');
        setTimeout(function(){a.innerHTML=adegan[i][0];a.style.opacity=1;
        setTimeout(function(){k.classList.add('hidden');b.innerHTML=adegan[i][1];b.style.opacity=1},700)},350)},4200)})();
        </script>
        <div class="mt-2.5 flex items-center gap-2 border-t border-dashed border-slate-200 pt-2.5 text-[13px]">
            <span>Sepatu Runner X</span>
            <b class="tnum font-display text-lp-sidebar">Rp200.000</b>
            <span class="ml-auto rounded-full bg-lp-green/25 px-2.5 py-0.5 text-[11px] font-bold text-lp-deep">DEAL</span>
        </div>
    </div>
</div>
@php
    $bannerLain = (auth()->user()?->akunPenjual() ?? false) ? [
        ['PRATINJAU PENJUAL', 'Lihat etalase seperti <span class="text-lp-sky">pembeli</span>.', 'Akun penjual hanya bisa pratinjau beranda, toko, dan produk. Kelola toko dari konsol.', '/konsol', 'Buka konsol', 'Mode pratinjau', 'Nego, follow, wishlist, keranjang, dan checkout tidak tersedia untuk akun penjual.', 'ikuti-toko'],
        ['KATALOG', 'Kelola produk dari <span class="text-lp-sky">katalog</span>.', 'Ubah harga, stok, foto, dan pagar nego dari konsol penjual.', '/katalog', 'Buka katalog', 'Katalog penjual', 'Perubahan katalog langsung tampil di etalase pratinjau ini.', 'kupon'],
        ['NARA', 'Tanya <span class="text-lp-sky">Nara</span> di konsol.', 'Rekap, pesanan, kupon, catatan, dan persetujuan lewat satu pintu Nara.', '/konsol', 'Buka konsol', 'Nara Agen Toko', 'Angka final selalu dari server dan pagar pemilik tetap berlaku.', 'asisten-belanja'],
        ['PESANAN', 'Pantau pesanan toko dari <span class="text-lp-sky">konsol</span>.', 'Pesanan pembeli dikelola di menu Pesanan penjual, bukan menu pembeli.', '/pesanan', 'Lihat pesanan toko', 'Pesanan toko', 'Status dan catatan pesanan tersimpan di konsol.', 'nego-lanjutan'],
    ] : [
        ['KUPON TOKO', 'Hemat lagi pakai <span class="text-lp-sky">kupon toko</span>.', 'Lihat kupon aktif dari toko peserta, pakai langsung saat checkout, potongannya dihitung server.', '/toko/kupon', 'Lihat kupon', 'PROMO', 'Potongan kupon tampil di ringkasan checkout sebelum kamu bayar.', 'kupon'],
        ['NEGO LANJUTAN', 'Deal belum jadi? <span class="text-lp-sky">Lanjut nego</span> lagi.', 'Ajukan nego lanjutan dari harga terakhir. Penjual menyetujui dulu, baru chat nego dibuka kembali.', '/toko/nego-lanjutan', 'Buka Nego Lanjutan', 'Menunggu persetujuan penjual', 'Setuju, chat nego dibuka. Tolak, kamu langsung berkabar.', 'nego-lanjutan'],
        ['IKUTI TOKO', 'Ikuti toko favoritmu, <span class="text-lp-sky">dapat kabar</span> produk baru.', 'Produk baru dari toko yang kamu ikuti muncul di Notifikasi, tanpa perlu cek satu satu.', '/semua-toko', 'Pilih toko favorit', 'Kabar produk baru', 'Muncul di Notifikasi mengikuti saklar promo kamu.', 'ikuti-toko'],
        ['ASISTEN BELANJA', 'Bingung pilih? Tanya <span class="text-lp-sky">Asisten Belanja</span>.', 'Sebut barang dan anggaranmu, asisten mencarikan dari katalog semua toko dan membantu membandingkan.', '/toko/asisten', 'Tanya asisten', 'Cari sepatu lari sekitar 200 ribu', 'Asisten menjawab dari data katalog dan akunmu sendiri.', 'asisten-belanja'],
    ];
@endphp
@foreach ($bannerLain as [$labelBanner, $judulBanner, $isiBanner, $tautanBanner, $tombolBanner, $kartuJudul, $kartuIsi, $gambarBanner])
<div class="banner-slide relative overflow-hidden rounded-3xl bg-lp-sidebar p-5 text-white lg:grid lg:grid-cols-12 lg:items-center lg:gap-8 lg:p-8">
    <picture class="pointer-events-none absolute inset-0 h-full w-full"><source media="(max-width: 1023px)" srcset="{{ \App\Support\BannerGambarHp::ambil($gambarBanner) }}"><img src="{{ \App\Support\BannerGambar::ambil($gambarBanner) }}" data-banner-gambar="{{ $gambarBanner }}" data-banner-hp="{{ $gambarBanner }}" alt="" aria-hidden="true" class="banner-gambar h-full w-full object-cover"></picture>
    <span aria-hidden="true" class="banner-gradien pointer-events-none absolute inset-0"></span>
    <div class="banner-utama relative lg:col-span-6">
        <p class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-bold tracking-[0.14em] text-lp-sky backdrop-blur"><span aria-hidden="true" class="h-1.5 w-1.5 rounded-full bg-lp-green"></span>{{ $labelBanner }}</p>
        <p class="font-display mt-3.5 text-2xl font-bold leading-tight text-white lg:text-4xl lg:leading-[1.15]">{!! $judulBanner !!}</p>
        <p class="mt-2.5 max-w-md text-sm leading-relaxed text-white/75">{{ $isiBanner }}</p>
        <div class="mt-5"><a href="{{ $tautanBanner }}" class="btn-press inline-flex items-center gap-2 rounded-full bg-lp-sky px-6 py-3 text-sm font-bold text-lp-deep shadow-lg shadow-sky-400/25 transition hover:bg-white">{{ $tombolBanner }}</a></div>
    </div>
    <div class="banner-kartu relative mt-5 rounded-2xl bg-white p-4 text-slate-800 shadow-lg shadow-black/10 lg:col-span-6 lg:mt-0">
        <p class="font-display text-base font-bold text-lp-sidebar">{{ $kartuJudul }}</p>
        <p class="mt-1.5 text-[13px] leading-relaxed text-slate-600">{{ $kartuIsi }}</p>
        <p class="mt-3 border-t border-dashed border-slate-200 pt-3 text-[11px] font-semibold uppercase tracking-wide text-lp-deep">Geser untuk banner berikutnya</p>
    </div>
</div>
@endforeach
</div>
<div class="mt-1 flex items-center justify-center gap-1.5" style="min-height:1.75rem" role="tablist" aria-label="Pilih banner">
    @for ($i = 0; $i < 5; $i++)
        <button type="button" class="titik-banner {{ $i === 0 ? 'aktif' : '' }}" data-banner-ke="{{ $i }}" aria-label="Banner {{ $i + 1 }}"></button>
    @endfor
</div>
</div>
<script>
(function(){
var wadah=document.getElementById('banner-carousel');if(!wadah)return;
var slide=wadah.children,titik=document.querySelectorAll('[data-banner-ke]'),aktif=0,jeda=false,timer=null;
var kurangGerak=matchMedia('(prefers-reduced-motion: reduce)').matches;
function tandai(){for(var i=0;i<titik.length;i++)titik[i].classList.toggle('aktif',i===aktif)}
function ke(i){aktif=(i+slide.length)%slide.length;wadah.scrollTo({left:aktif*wadah.clientWidth,behavior:kurangGerak?'auto':'smooth'});tandai()}
function mulai(){if(kurangGerak||timer)return;timer=setInterval(function(){if(!jeda&&!document.hidden)ke(aktif+1)},5200)}
function berhentiSementara(){jeda=true;clearTimeout(wadah._jeda);wadah._jeda=setTimeout(function(){jeda=false},7000)}
wadah.addEventListener('scroll',function(){
    var i=Math.round(wadah.scrollLeft/Math.max(1,wadah.clientWidth));
    if(i!==aktif&&i>=0&&i<slide.length){aktif=i;tandai()}
},{passive:true});
titik.forEach(function(t){t.addEventListener('click',function(){berhentiSementara();ke(Number(t.dataset.bannerKe))})});
['touchstart','pointerdown','mouseenter','focusin'].forEach(function(e){wadah.addEventListener(e,berhentiSementara,{passive:true})});
wadah.addEventListener('mouseleave',function(){jeda=false});
/* Seret mouse, sentuh memakai gulir bawaan */
var seret=false,awalX=0,awalKiri=0,bergerak=false;
wadah.addEventListener('pointerdown',function(e){
    if(e.pointerType!=='mouse')return;
    seret=true;bergerak=false;awalX=e.clientX;awalKiri=wadah.scrollLeft;
    wadah.classList.add('menyeret');
});
addEventListener('pointermove',function(e){
    if(!seret)return;
    var dx=e.clientX-awalX;
    if(Math.abs(dx)>6)bergerak=true;
    wadah.scrollLeft=awalKiri-dx;
});
addEventListener('pointerup',function(){
    if(!seret)return;seret=false;wadah.classList.remove('menyeret');
    ke(Math.round(wadah.scrollLeft/Math.max(1,wadah.clientWidth)));
});
wadah.addEventListener('click',function(e){if(bergerak){e.preventDefault();bergerak=false}},true);
mulai();
})();
</script>
{{-- Chip keunggulan platform, semuanya benar-benar jalan di produk ini --}}
<div class="mt-3 flex flex-wrap gap-2 text-xs font-medium">
    <span class="rounded-full bg-white px-3 py-1.5 text-lp-deep shadow-sm">COD tersedia</span>
    <span class="rounded-full bg-white px-3 py-1.5 text-lp-deep shadow-sm">Harga turun bertahap saat nego</span>
    <span class="rounded-full bg-white px-3 py-1.5 text-lp-deep shadow-sm">Agen AI di setiap toko</span>
</div>
{{-- Toko pilihan: kartu toko yang bisa digeser, pola strip toko marketplace --}}
<div class="mt-5 flex items-baseline gap-2">
    <p class="font-display text-base font-semibold text-lp-ink">Toko pilihan</p>
    <span class="text-xs text-slate-400">semua dilayani agen AI</span>
    <a href="/semua-toko" class="ml-auto shrink-0 rounded-full bg-lp-sky/15 px-3 py-1.5 text-xs font-semibold text-lp-deep">Lihat semua</a>
</div>
<div class="mt-3 grid grid-cols-2 gap-3 lg:grid-cols-4">
    @foreach ($stores as $t)
        @include('partials.kartu-toko', ['t' => $t, 'diikuti' => $diikuti ?? []])
    @endforeach
</div>
{{-- Baris ikon kategori: di posisi atas tampil besar berikon, toolbar pill ringkas hanya saat scroll menempel di bawah header --}}
<style>
.bar-saringan{transition:padding .25s ease,border-radius .25s ease,margin .25s ease,box-shadow .25s ease}
.bar-saringan .ikon-saringan{transition:width .25s ease,height .25s ease}
.bar-saringan.ringkas{top:57px;margin-left:-1.25rem;margin-right:-1.25rem;justify-content:flex-start;gap:.5rem;overflow-x:auto;border-left:0;border-right:0;border-radius:0;background:var(--lp-bar);padding:.5rem 1.25rem;box-shadow:0 6px 16px -10px rgba(30,64,175,.35);scrollbar-width:none}
.bar-saringan.ringkas::-webkit-scrollbar{display:none}
.bar-saringan.ringkas>a{flex:0 0 auto;flex-direction:row;align-items:center;gap:.375rem;border:1px solid var(--lp-pill-garis);border-radius:999px;background:var(--lp-pill);padding:.45rem .8rem}
.bar-saringan.ringkas>a.saringan-aktif{border-color:#1D4ED8;background:var(--lp-pill-aktif)}
html.gelap .bar-saringan.ringkas>a.saringan-aktif .label-saringan{color:#fff}
html.gelap .bar-saringan.ringkas>a.saringan-aktif .hitung-saringan{background:rgba(255,255,255,.25);color:#fff}
.bar-saringan.ringkas .ikon-saringan{display:none}
.ikon-svg-ringkas{display:none}
.bar-saringan.ringkas .ikon-svg-ringkas{display:block;width:18px;height:18px;flex:none;color:#1D4ED8}
.bar-saringan.ringkas>a.saringan-aktif .ikon-svg-ringkas{color:#fff}
html.gelap .bar-saringan.ringkas .ikon-svg-ringkas{color:#7DD3FC}
html.gelap .bar-saringan.ringkas>a.saringan-aktif .ikon-svg-ringkas{color:#fff}
.bar-saringan.ringkas .label-saringan{margin-top:0;font-size:12px}
.bar-saringan.ringkas .hitung-saringan{margin-top:0}
.pill-ringkas{display:none}
@media (max-width:767px){.bar-saringan.ringkas .pill-ringkas{display:flex;flex:0 0 auto;align-items:center}}
.bar-saringan.ringkas .pill-ringkas a,.bar-saringan.ringkas .pill-ringkas summary{min-height:44px}
.toolbar-kanan{display:none}
@media (min-width:768px){
.bar-saringan{padding:1rem 2.5rem}
.bar-saringan .ikon-saringan{height:2.75rem;width:2.75rem}
.bar-saringan .label-saringan{font-size:13px}
.bar-saringan.ringkas{top:68px;margin-left:-2rem;margin-right:-2rem;justify-content:flex-start;gap:.5rem;border-left:0;border-right:0;border-radius:0;background:var(--lp-bar);padding:.55rem 2rem;overflow-x:auto;overflow-y:hidden;scrollbar-width:none;cursor:grab}
.bar-saringan.ringkas::-webkit-scrollbar{display:none}
.bar-saringan.ringkas a,.bar-saringan.ringkas summary,.bar-saringan.ringkas img{-webkit-user-drag:none;user-select:none}
.bar-saringan.ringkas.menyeret{cursor:grabbing}
.bar-saringan.ringkas>a{flex:0 0 auto;flex-direction:row;align-items:center;gap:.4rem;border:1px solid var(--lp-pill-garis);border-radius:999px;background:var(--lp-pill);padding:.45rem .85rem}
.bar-saringan.ringkas>a.saringan-aktif{border-color:#1D4ED8;background:#1D4ED8}
.bar-saringan.ringkas>a.saringan-aktif .label-saringan{color:#fff}
.bar-saringan.ringkas>a.saringan-aktif .hitung-saringan{background:rgba(255,255,255,.25);color:#fff}
.bar-saringan.ringkas .ikon-saringan{display:none}
.bar-saringan.ringkas .label-saringan{margin-top:0;font-size:12.5px}
.bar-saringan.ringkas .hitung-saringan{margin-top:0}
.bar-saringan.ringkas .toolbar-kanan{display:flex}
}
@media (prefers-reduced-motion:reduce){.bar-saringan,.bar-saringan .ikon-saringan{transition:none}}
</style>
<div id="penanda-saringan" aria-hidden="true"></div>
<div id="bar-saringan" class="bar-saringan sticky top-[57px] z-10 mt-4 flex justify-around gap-1 rounded-3xl border border-slate-200/80 bg-white px-2 py-2.5 shadow-sm shadow-slate-100 md:top-[68px]">
    <span class="pill-ringkas">@include('partials.kategori-menu', ['sheet' => true])</span>
    <span class="pill-ringkas"><a href="/semua-toko" class="lp-chip-kat">@include('partials.ikon-menu', ['nama' => 'buka-toko', 'class' => 'h-6 w-6']){{ (auth()->user()?->akunPenjual() ?? false) ? 'Pratinjau toko' : 'Semua Toko' }}</a></span>
    @foreach ($kategoriIkon as [$kunci, $label, $ikon, $path])
        <a href="/?kategori={{ $kunci }}{{ $q !== '' ? '&q=' . urlencode($q) : '' }}{{ ($urut ?? 'terlaris') !== 'terlaris' ? '&urut=' . $urut : '' }}#katalog" @if ($kategori === $kunci) aria-current="page" @endif class="group flex min-w-0 flex-1 flex-col items-center rounded-2xl px-0.5 py-1.5 text-center sm:max-w-36 {{ $kategori === $kunci ? 'saringan-aktif bg-lp-sky/15' : '' }}">
            <span class="ikon-saringan relative flex h-10 w-10 items-center justify-center">
                @include('partials.ikon-menu', ['nama' => $ikon, 'class' => 'h-10 w-10 ' . ($kategori === $kunci ? 'ring-2 ring-lp-primary' : 'opacity-80')])
            </span>
            <svg class="ikon-svg-ringkas" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $path }}"/></svg>
            <span class="label-saringan mt-1.5 block max-w-full whitespace-nowrap text-[10px] leading-tight min-[400px]:text-[11px] {{ $kategori === $kunci ? 'font-bold text-lp-deep' : 'font-medium text-slate-600' }}">{{ $label }}</span>
            <span class="hitung-saringan tnum mt-1 rounded-full px-2 py-0.5 text-[10px] font-semibold leading-none {{ $kategori === $kunci ? 'bg-lp-primary text-white' : 'bg-slate-100 text-slate-500' }}">{{ $hitungBar[$kunci] ?? 0 }}</span>
        </a>
    @endforeach
    <span class="toolbar-kanan ml-auto items-center gap-1.5">
        <span class="text-xs font-medium text-slate-400">Urutkan</span>
        @foreach ([['terlaris', 'Terlaris'], ['harga-rendah', 'Harga terendah'], ['rating', 'Rating']] as [$kunciUrut, $labelUrut])
            <a href="/?kategori={{ $kategori }}{{ $q !== '' ? '&q=' . urlencode($q) : '' }}{{ $kunciUrut !== 'terlaris' ? '&urut=' . $kunciUrut : '' }}#katalog" class="rounded-full px-3 py-1.5 text-xs font-semibold whitespace-nowrap {{ ($urut ?? 'terlaris') === $kunciUrut ? 'bg-lp-primary text-white' : 'bg-slate-100 text-slate-600 hover:bg-lp-sky/15 hover:text-lp-deep' }}">{{ $labelUrut }}</a>
        @endforeach
        <span class="tnum ml-1 text-xs whitespace-nowrap text-slate-400">{{ method_exists($products, 'total') ? $products->total() : $products->count() }} produk</span>
    </span>
</div>
<div id="ruang-saringan" aria-hidden="true" style="height:0"></div>
<script>
(function(){var bar=document.getElementById('bar-saringan'),penanda=document.getElementById('penanda-saringan'),ruang=document.getElementById('ruang-saringan'),kategori=document.getElementById('bar-kategori'),ringkas=false,tunggu=false,tinggiBesar=0,bingkai=0;
function sesuaikanRuang(){ruang.style.height=Math.max(0,tinggiBesar-bar.offsetHeight)+'px'}
function animasiRuang(){cancelAnimationFrame(bingkai);var mulai=performance.now();
function langkah(kini){sesuaikanRuang();if(kini-mulai<340)bingkai=requestAnimationFrame(langkah)}
bingkai=requestAnimationFrame(langkah)}
function cek(){tunggu=false;var atas=penanda.getBoundingClientRect().top;
if(!ringkas&&atas<64){tinggiBesar=bar.offsetHeight;ringkas=true;bar.classList.add('ringkas');sesuaikanRuang();animasiRuang();if(kategori&&innerWidth<768){kategori.style.display='none';if(kategori.parentElement)kategori.parentElement.style.display='none'}}
else if(ringkas&&atas>130){ringkas=false;bar.classList.remove('ringkas');sesuaikanRuang();animasiRuang();if(kategori){kategori.style.display='';if(kategori.parentElement)kategori.parentElement.style.display=''}}}
addEventListener('scroll',function(){if(!tunggu){tunggu=true;requestAnimationFrame(cek)}},{passive:true});
addEventListener('resize',function(){if(!ringkas)tinggiBesar=bar.offsetHeight;else sesuaikanRuang()});cek();
/* Seret mouse untuk geser bar ringkas, sentuh memakai gulir bawaan */
bar.addEventListener('dragstart',function(e){e.preventDefault()});
var seret=false,awalX=0,awalKiri=0,bergerak=false;
bar.addEventListener('pointerdown',function(e){
    if(e.pointerType!=='mouse'||e.button!==0||!ringkas)return;
    seret=true;bergerak=false;awalX=e.clientX;awalKiri=bar.scrollLeft;
});
addEventListener('pointermove',function(e){
    if(!seret)return;
    var dx=e.clientX-awalX;
    if(Math.abs(dx)>6){bergerak=true;bar.classList.add('menyeret')}
    if(bergerak)bar.scrollLeft=awalKiri-dx;
});
addEventListener('pointerup',function(){
    if(!seret)return;seret=false;bar.classList.remove('menyeret');
});
bar.addEventListener('click',function(e){if(bergerak){e.preventDefault();e.stopPropagation();bergerak=false}},true);
})();
</script>
@include('shop._grid', ['tampilToko' => true, 'judulUmpan' => 'Buat kamu', 'judulKategori' => collect($kategoriIkon)->firstWhere(0, $kategori)[1] ?? ['elektronik' => 'Elektronik', 'fashion' => 'Fashion', 'olahraga' => 'Olahraga', 'rumah-tangga' => 'Rumah Tangga'][$kategori] ?? 'Produk'])

@if ($kategori === 'semua' && $q === '')
    @foreach ([['Bisa nego hari ini', $grupNego ?? collect()], ['Terlaris', $grupLaris ?? collect()]] as [$judulGrup, $daftarGrup])
        @if ($daftarGrup->isNotEmpty())
            <div class="mt-7 flex items-baseline gap-2">
                <p class="font-display text-base font-semibold text-lp-ink">{{ $judulGrup }}</p>
                <span class="tnum text-xs text-slate-400">{{ $daftarGrup->count() }} produk</span>
            </div>
            <div class="mt-3 flex gap-3 overflow-x-auto pb-1 [-ms-overflow-style:none] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden lg:grid lg:grid-cols-5 lg:overflow-visible xl:grid-cols-6">
                @foreach ($daftarGrup as $p)
                    <div class="h-full w-40 shrink-0 lg:w-auto">@include('partials.kartu-produk', ['p' => $p, 'tampilToko' => true])</div>
                @endforeach
            </div>
        @endif
    @endforeach
@endif
@endsection
