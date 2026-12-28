@extends('layouts.admin')
@section('judul', 'Chat Raka')
@section('isi')
<span class="eyebrow">AI admin khusus</span>
<h1>Chat dengan Raka</h1>
<p class="subjudul">Raka hanya meringkas agregat anonim dan mengusulkan tindakan. Eksekusi selalu konfirmasi manusia. Lampiran privat hanya milik akun adminmu, maksimal 5 MB.</p>

<div class="raka-shell">
  <aside class="kartu raka-riwayat">
    <div class="kepala">
      <div class="judul"><h2>Riwayat chat</h2><p class="bantu">Hanya chat akun adminmu.</p></div>
    </div>
    <form method="post" action="/admin/ai/chat/baru" id="raka-baru" style="margin-top:14px">
      @csrf
      <button type="submit" class="tombol primer" style="width:100%;justify-content:center">Chat baru</button>
    </form>
    @forelse($riwayat as $item)
      <a class="raka-riwayat-item {{ $chat && $chat->id === $item->id ? 'aktif' : '' }}" href="/admin/ai/chat?chat={{ $item->id }}">
        <span>{{ $item->judul }}</span>
        <small>{{ $item->updated_at?->diffForHumans() }}</small>
      </a>
    @empty
      <p class="kosong">Belum ada chat. Mulai chat baru atau kirim pesan pertama.</p>
    @endforelse
  </aside>

  <section class="kartu raka-ruang">
    <div class="raka-kepala">
      <img src="/images/raka/raka-bundaran.gif" alt="Raka" onerror="this.onerror=null;this.src='/images/raka/raka-bundaran.jpg'">
      <div>
        <h2>Raka</h2>
        <p class="bantu">{{ $pengaturanRaka['aktif'] ? 'Aktif, ringkas dan usul saja' : 'Sedang dimatikan di Pengaturan Raka' }}</p>
      </div>
      <a class="aksi" href="/admin/ai" style="margin-left:auto">Pengaturan</a>
    </div>

    <div class="raka-chip">
      <button type="button" data-chip="Ringkas laporan menunggu dan prioritasnya">Laporan prioritas</button>
      <button type="button" data-chip="Ringkas sengketa refund yang menua">Sengketa menua</button>
      <button type="button" data-chip="Ada anomali atau error sambungan apa?">Anomali dan error</button>
      <button type="button" data-chip="Buatkan tabel grafik diagram agregat platform">Tabel grafik diagram</button>
    </div>

    <div class="raka-pesan" id="raka-pesan">
      @if(! $chat || $chat->pesan->isEmpty())
        <div style="text-align:center;padding:10px">
          <img src="/images/raka/raka-full.jpg" alt="Raka, AI admin LapakPilot" style="width:min(300px,85%);border-radius:22px" onerror="this.style.display='none'">
          <p class="kosong">Halo, aku Raka. Tanya laporan, sengketa, anomali, atau minta tabel agregat. Aku usul saja, kamu yang memutuskan.</p>
        </div>
      @endif
      @if($chat)
        @foreach($chat->pesan as $pesan)
          <article class="gelembung {{ $pesan->peran === 'admin' ? 'saya' : 'raka' }}" data-isi="{{ $pesan->isi }}">
            @if($pesan->kutipan)
              <blockquote>{{ $pesan->kutipan }}</blockquote>
            @endif
            <div class="isi-md" data-md>{{ $pesan->isi }}</div>
            @if($pesan->lampiran_nama)
              <a class="lampiran" href="/admin/ai/chat/lampiran/{{ $pesan->id }}">Lampiran: {{ $pesan->lampiran_nama }}</a>
            @endif
            <div class="gelembung-aksi">
              <button type="button" data-balas="{{ $pesan->id }}" data-kutipan="{{ \Illuminate\Support\Str::limit($pesan->isi, 120) }}">Balas</button>
              <button type="button" data-bacakan>Bacakan</button>
              <button type="button" data-ekspor-md>Ekspor Markdown</button>
            </div>
          </article>
        @endforeach
      @endif
    </div>

    <div class="raka-kanvas">
      <div class="kepala">
        <div class="judul">
          <h2>Kanvas agregat</h2>
          <p class="bantu">Tabel, grafik, dan diagram dari angka server yang sama.</p>
        </div>
      </div>
      <div class="raka-tabel-wrap">
        <table class="raka-tabel">
          <thead><tr><th>Bagian</th><th>Jumlah</th></tr></thead>
          <tbody>
            <tr><td>Laporan menunggu</td><td>{{ $agregat['laporan']['menunggu'] }}</td></tr>
            <tr><td>Laporan risiko tinggi</td><td>{{ $agregat['laporan']['risiko_tinggi'] ?? 0 }}</td></tr>
            <tr><td>Sengketa terbuka</td><td>{{ $agregat['sengketa']['terbuka'] }}</td></tr>
            <tr><td>Sengketa menua 7 hari</td><td>{{ $agregat['sengketa']['menua_7_hari'] ?? 0 }}</td></tr>
            <tr><td>Refund menunggu toko</td><td>{{ $agregat['sengketa']['refund_menunggu'] }}</td></tr>
            <tr><td>Sambungan bermasalah</td><td>{{ $agregat['pantau']['sambungan_bermasalah'] }}</td></tr>
            <tr><td>Antrean gagal</td><td>{{ $agregat['pantau']['antrean_gagal'] }}</td></tr>
          </tbody>
        </table>
      </div>
      <canvas id="raka-grafik" width="720" height="300" aria-label="Grafik agregat platform"></canvas>
      <div id="raka-diagram"></div>
      <div class="aksi-baris">
        <button type="button" class="tombol" data-unduh-csv>Unduh tabel CSV</button>
        <button type="button" class="tombol" data-unduh-png>Unduh grafik PNG</button>
        <button type="button" class="tombol" data-unduh-svg>Unduh diagram SVG</button>
      </div>
    </div>

    <div id="raka-balas-bar" class="raka-balas-bar" hidden>
      <span id="raka-balas-teks"></span>
      <button type="button" id="raka-balas-batal">Batal balas</button>
    </div>
    <form class="raka-form" id="raka-form" method="post" action="/admin/ai/chat/kirim" enctype="multipart/form-data" data-chat-ai>
      @csrf
      <input type="hidden" name="chat_id" value="{{ $chat?->id }}">
      <input type="hidden" name="balas_id" id="raka-balas-id" value="">
      <label class="raka-lampir" title="Lampirkan berkas">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M21 12.5l-8.5 8.5a5.5 5.5 0 0 1-7.8-7.8L13 5a3.7 3.7 0 0 1 5.2 5.2l-8.2 8.2a1.8 1.8 0 0 1-2.6-2.6L15 8.3"/></svg>
        <input type="file" name="lampiran" accept=".txt,.md,.csv,.json,.jpg,.jpeg,.png,.webp,.pdf" hidden>
      </label>
      <textarea name="pesan" id="raka-input" rows="2" maxlength="4000" required placeholder="Tanya Raka soal laporan, sengketa, anomali..."></textarea>
      <button type="button" class="raka-ikon" id="raka-mic" aria-label="Input suara">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/></svg>
      </button>
      <button type="button" class="raka-ikon" id="raka-stop" aria-label="Berhenti membacakan" hidden>
        <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><rect x="6" y="6" width="12" height="12" rx="2"/></svg>
      </button>
      <button type="submit" class="tombol primer">Kirim</button>
    </form>
    <p class="ket" id="raka-lampir-nama" style="font-size:12.5px;color:var(--redup);margin-top:8px"></p>
  </section>
</div>

<style>
.raka-shell{display:grid;grid-template-columns:260px minmax(0,1fr);gap:20px;align-items:start}
.raka-shell .kartu{margin-top:20px}
.raka-riwayat-item{display:block;padding:12px 14px;border:1px solid var(--garis);border-radius:14px;margin-top:10px;background:var(--isian)}
.raka-riwayat-item.aktif{border-color:var(--biru);background:var(--langit-lembut)}
.raka-riwayat-item span{display:block;font-size:13.5px;font-weight:750;line-height:1.45;word-break:break-word}
.raka-riwayat-item small{font-size:12px;color:var(--redup)}
.raka-kepala{display:flex;align-items:center;gap:14px}
.raka-kepala img{width:58px;height:58px;border-radius:999px;object-fit:cover;background:#bae6fd}
.raka-chip{display:flex;gap:8px;overflow-x:auto;padding:16px 2px 4px;scrollbar-width:none}
.raka-chip button{flex:none;font:inherit;font-size:12.5px;font-weight:800;padding:8px 14px;border-radius:999px;border:1px solid var(--garis);background:var(--isian);color:var(--teks);cursor:pointer}
.raka-pesan{display:grid;gap:14px;margin-top:16px;max-height:640px;overflow-y:auto;padding-right:4px}
.gelembung{max-width:86%;padding:15px 17px;border-radius:20px;border:1px solid var(--garis);background:var(--isian);font-size:14px;line-height:1.7;color:var(--teks)}
.gelembung.saya{justify-self:end;background:var(--biru);border-color:var(--biru);color:#fff;border-bottom-right-radius:6px}
.gelembung.raka{justify-self:start;border-bottom-left-radius:6px}
.gelembung blockquote{border-left:3px solid var(--langit);padding:6px 10px;margin-bottom:9px;font-size:12.5px;opacity:.85;background:rgba(125,211,252,.14);border-radius:8px}
.gelembung .isi-md{white-space:pre-wrap;word-break:break-word}
.gelembung .isi-md table{border-collapse:collapse;margin:10px 0;font-size:13px}
.gelembung .isi-md th,.gelembung .isi-md td{border:1px solid var(--garis);padding:6px 10px;text-align:left}
.gelembung .lampiran{display:inline-block;margin-top:10px;font-size:12.5px;font-weight:800;color:var(--biru)}
.gelembung.saya .lampiran{color:#fff;text-decoration:underline}
.gelembung-aksi{display:flex;gap:12px;flex-wrap:wrap;margin-top:11px}
.gelembung-aksi button{border:0;background:none;font:inherit;font-size:12px;font-weight:800;color:inherit;opacity:.8;cursor:pointer;padding:0}
.raka-kanvas{margin-top:22px;border-top:1px solid var(--garis);padding-top:20px}
.raka-tabel-wrap{overflow-x:auto;margin-top:14px}
.raka-tabel{width:100%;border-collapse:collapse;font-size:13.5px}
.raka-tabel th,.raka-tabel td{border-bottom:1px solid var(--garis);padding:9px 10px;text-align:left}
#raka-grafik{width:100%;height:auto;margin-top:16px;background:var(--isian);border:1px solid var(--garis);border-radius:16px}
#raka-diagram{margin-top:16px;overflow-x:auto}
.raka-balas-bar{display:flex;gap:12px;align-items:center;margin-top:16px;padding:11px 14px;border-radius:14px;background:var(--langit-lembut);font-size:13px;color:var(--teks)}
.raka-balas-bar button{margin-left:auto;border:0;background:none;font:inherit;font-weight:800;color:var(--biru);cursor:pointer}
.raka-form{display:flex;gap:10px;align-items:flex-end;margin-top:16px}
.raka-form textarea{flex:1;min-width:0;font:inherit;font-size:14px;color:var(--ink);background:var(--isian);border:1px solid var(--garis);border-radius:16px;padding:12px 14px;outline:none;resize:vertical}
.raka-lampir,.raka-ikon{display:grid;place-items:center;width:46px;height:46px;flex:none;border-radius:14px;border:1px solid var(--garis);background:var(--kartu);color:var(--teks);cursor:pointer}
@media (max-width:860px){
  .raka-shell{grid-template-columns:minmax(0,1fr)}
  .gelembung{max-width:94%}
  .raka-form{flex-wrap:wrap}
  .raka-form textarea{flex-basis:calc(100% - 56px)}
}
</style>
<script>
(function(){
  var data=[
    ['Laporan menunggu',{{ $agregat['laporan']['menunggu'] }}],
    ['Risiko tinggi',{{ $agregat['laporan']['risiko_tinggi'] ?? 0 }}],
    ['Sengketa terbuka',{{ $agregat['sengketa']['terbuka'] }}],
    ['Sengketa menua',{{ $agregat['sengketa']['menua_7_hari'] ?? 0 }}],
    ['Refund menunggu',{{ $agregat['sengketa']['refund_menunggu'] }}],
    ['Sambungan bermasalah',{{ $agregat['pantau']['sambungan_bermasalah'] }}],
    ['Antrean gagal',{{ $agregat['pantau']['antrean_gagal'] }}]
  ];
  function esc(s){return s.replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})}
  function renderMdEl(el){
    var baris=el.textContent.split('\n'),html='',tabel=[];
    function tutupTabel(){
      if(!tabel.length)return;
      html+='<table>'+tabel.map(function(r,i){
        var sel=r.split('|').map(function(x){return x.trim()}).filter(Boolean);
        if(sel.every(function(x){return /^-+$/.test(x)}))return '';
        var tag=i===0?'th':'td';
        return '<tr>'+sel.map(function(x){return '<'+tag+'>'+esc(x)+'</'+tag+'>'}).join('')+'</tr>';
      }).join('')+'</table>';tabel=[];
    }
    baris.forEach(function(b){
      if(/^\s*\|.*\|\s*$/.test(b)){tabel.push(b);return}
      tutupTabel();
      var t=esc(b).replace(/\*\*([^*]+)\*\*/g,'<strong>$1</strong>').replace(/^- /,'• ');
      html+=t+'\n';
    });
    tutupTabel();el.innerHTML=html;
  }
  document.querySelectorAll('[data-md]').forEach(renderMdEl);
  var input=document.getElementById('raka-input');
  document.querySelectorAll('[data-chip]').forEach(function(b){
    b.addEventListener('click',function(){input.value=b.dataset.chip;kirimRaka();});
  });
  var balasId=document.getElementById('raka-balas-id'),balasBar=document.getElementById('raka-balas-bar'),balasTeks=document.getElementById('raka-balas-teks');
  document.addEventListener('click',function(e){
    var b=e.target.closest('[data-balas]'); if(!b)return;
    balasId.value=b.dataset.balas;balasTeks.textContent='Membalas: '+b.dataset.kutipan;balasBar.hidden=false;input.focus();
  });
  document.getElementById('raka-balas-batal').addEventListener('click',function(){balasId.value='';balasBar.hidden=true});
  var berkas=document.querySelector('input[name=lampiran]');
  berkas.addEventListener('change',function(){
    document.getElementById('raka-lampir-nama').textContent=berkas.files[0]?('Lampiran: '+berkas.files[0].name):'';
  });
  var stop=document.getElementById('raka-stop');
  function berhenti(){if(window.speechSynthesis)speechSynthesis.cancel();stop.hidden=true}
  stop.addEventListener('click',berhenti);
  document.addEventListener('click',function(e){
    var b=e.target.closest('[data-bacakan]'); if(!b)return;
    (function(){
      if(!window.speechSynthesis)return;
      berhenti();
      var teks=b.closest('.gelembung').dataset.isi.replace(/[*#|]/g,' ');
      var u=new SpeechSynthesisUtterance(teks);u.lang='id-ID';
      var suara=speechSynthesis.getVoices().find(function(v){return v.lang&&v.lang.indexOf('id')===0});
      if(suara)u.voice=suara;
      u.onend=function(){stop.hidden=true};stop.hidden=false;speechSynthesis.speak(u);
    })();
  });
  function unduh(nama,isi,jenis){
    var a=document.createElement('a');
    a.href=URL.createObjectURL(new Blob([isi],{type:jenis}));a.download=nama;a.click();
    setTimeout(function(){URL.revokeObjectURL(a.href)},2000);
  }
  document.addEventListener('click',function(e){
    var b=e.target.closest('[data-ekspor-md]'); if(!b)return;
    unduh('jawaban-raka.md',b.closest('.gelembung').dataset.isi,'text/markdown');
  });
  var kanvas=document.getElementById('raka-grafik'),ctx=kanvas.getContext('2d');
  var maks=Math.max(1,Math.max.apply(null,data.map(function(d){return d[1]})));
  ctx.fillStyle=getComputedStyle(document.body).getPropertyValue('--isian')||'#f2f8fd';ctx.fillRect(0,0,720,300);
  data.forEach(function(d,i){
    var x=28+i*98,h=Math.max(4,(d[1]/maks)*190);
    ctx.fillStyle=i%2?'#7dd3fc':'#1d4ed8';
    ctx.beginPath();ctx.roundRect(x,240-h,58,h,8);ctx.fill();
    ctx.fillStyle='#33445e';ctx.font='bold 15px sans-serif';ctx.textAlign='center';
    ctx.fillText(String(d[1]),x+29,228-h);
    ctx.font='11px sans-serif';
    d[0].split(' ').forEach(function(kata,j){ctx.fillText(kata,x+29,260+j*14)});
  });
  var svg='<svg xmlns="http://www.w3.org/2000/svg" width="720" height="220" viewBox="0 0 720 220">'
    +'<rect width="720" height="220" rx="18" fill="#e3f2fd"/>'
    +'<circle cx="110" cy="110" r="52" fill="#1d4ed8"/><text x="110" y="116" text-anchor="middle" fill="#fff" font-family="sans-serif" font-weight="bold">Raka</text>'
    +data.slice(0,4).map(function(d,i){
      var y=38+i*48;
      return '<line x1="162" y1="110" x2="300" y2="'+y+'" stroke="#7dd3fc" stroke-width="3"/>'
        +'<rect x="300" y="'+(y-18)+'" width="360" height="36" rx="12" fill="#ffffff"/>'
        +'<text x="318" y="'+(y+5)+'" font-family="sans-serif" font-size="14" fill="#172554">'+esc(d[0])+': '+d[1]+'</text>';
    }).join('')+'</svg>';
  document.getElementById('raka-diagram').innerHTML=svg;
  document.querySelector('[data-unduh-csv]').addEventListener('click',function(){
    unduh('agregat-raka.csv','\ufeffBagian;Jumlah\r\n'+data.map(function(d){var l=String(d[0]).replace(/^[\t\r ]*([=+\-@])/,\"'$1\");return '\"'+l.replace(/\"/g,'\"\"')+'\";'+String(d[1]).replace('.',',')}).join('\r\n')+'\r\n','text/csv;charset=utf-8');
  });
  document.querySelector('[data-unduh-png]').addEventListener('click',function(){
    var a=document.createElement('a');a.href=kanvas.toDataURL('image/png');a.download='grafik-raka.png';a.click();
  });
  document.querySelector('[data-unduh-svg]').addEventListener('click',function(){unduh('diagram-raka.svg',svg,'image/svg+xml')});
  var mic=document.getElementById('raka-mic');
  mic.addEventListener('click',function(){
    var SR=window.SpeechRecognition||window.webkitSpeechRecognition;
    if(!SR){input.placeholder='Browser ini belum mendukung input suara, ketik saja ya.';return}
    var r=new SR();r.lang='id-ID';r.interimResults=false;
    r.onresult=function(e){input.value=(input.value+' '+e.results[0][0].transcript).trim()};
    r.start();
  });

  // Chat Raka tanpa reload: bubble langsung, indikator berpikir, jawaban
  // mengalir kata demi kata, riwayat dan chat baru AJAX, pagar server tetap.
  var formRaka=document.getElementById('raka-form');
  var wadahPesan=document.getElementById('raka-pesan');
  var mengirimRaka=false;
  function bubbleRaka(m,mengalir){
    var kosong=wadahPesan.querySelector(':scope > div[style]');
    if(kosong)kosong.remove();
    var el=document.createElement('article');
    el.className='gelembung '+(m.peran==='admin'?'saya':'raka');
    el.dataset.isi=m.isi||'';
    if(m.kutipan){var q=document.createElement('blockquote');q.textContent=m.kutipan;el.appendChild(q);}
    var isi=document.createElement('div');isi.className='isi-md';el.appendChild(isi);
    if(m.lampiran_nama&&m.id){var a=document.createElement('a');a.className='lampiran';a.href='/admin/ai/chat/lampiran/'+m.id;a.textContent='Lampiran: '+m.lampiran_nama;el.appendChild(a);}
    var aksi=document.createElement('div');aksi.className='gelembung-aksi';
    aksi.innerHTML='<button type="button" data-balas="'+(m.id||'')+'" data-kutipan="'+esc(String(m.isi||'').slice(0,120))+'">Balas</button>'
      +'<button type="button" data-bacakan>Bacakan</button><button type="button" data-ekspor-md>Ekspor Markdown</button>';
    el.appendChild(aksi);wadahPesan.appendChild(el);
    var teks=String(m.isi||'');
    if(mengalir&&teks&&!window.matchMedia('(prefers-reduced-motion: reduce)').matches){
      var kata=teks.split(/(\s+)/),i=0,langkah=Math.max(2,Math.ceil(kata.length/45));
      var timer=setInterval(function(){
        i=Math.min(kata.length,i+langkah);
        isi.textContent=kata.slice(0,i).join('');renderMdEl(isi);
        wadahPesan.scrollTop=wadahPesan.scrollHeight;
        if(i>=kata.length)clearInterval(timer);
      },24);
    }else{isi.textContent=teks;renderMdEl(isi);}
    wadahPesan.scrollTop=wadahPesan.scrollHeight;
    return el;
  }
  function segarkanRiwayat(chatId,judul){
    var aside=document.querySelector('.raka-riwayat');
    aside.querySelectorAll('.raka-riwayat-item').forEach(function(x){x.classList.remove('aktif')});
    var ada=aside.querySelector('a[href="/admin/ai/chat?chat='+chatId+'"]');
    if(ada){ada.classList.add('aktif');if(judul)ada.querySelector('span').textContent=judul;return;}
    var kosong=aside.querySelector('.kosong');if(kosong)kosong.remove();
    var a=document.createElement('a');a.className='raka-riwayat-item aktif';a.href='/admin/ai/chat?chat='+chatId;
    a.innerHTML='<span>'+esc(judul||'Chat baru')+'</span><small>baru saja</small>';
    var formBaru=document.getElementById('raka-baru');formBaru.after(a);
  }
  function kirimRaka(){
    if(mengirimRaka)return;
    var teks=input.value.trim();if(!teks)return;
    mengirimRaka=true;
    var tombol=formRaka.querySelector('button[type=submit]');tombol.disabled=true;tombol.textContent='Raka mikir...';
    bubbleRaka({peran:'admin',isi:teks,kutipan:balasBar.hidden?null:balasTeks.textContent.replace(/^Membalas: /,'')});
    var berpikir=document.createElement('article');berpikir.className='gelembung raka';berpikir.setAttribute('role','status');
    berpikir.innerHTML='<div class="isi-md">Raka sedang berpikir<span class="animate-pulse">...</span></div>';
    wadahPesan.appendChild(berpikir);wadahPesan.scrollTop=wadahPesan.scrollHeight;
    var data=new FormData(formRaka);
    fetch(formRaka.action,{method:'POST',body:data,credentials:'same-origin',cache:'no-store',
      headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}})
    .then(function(r){if(!r.ok)throw new Error('HTTP '+r.status);return r.json();})
    .then(function(h){
      berpikir.remove();
      // Samakan bubble optimistis dengan id server untuk balas/lampiran.
      var terakhir=wadahPesan.querySelector('.gelembung.saya:last-of-type');
      if(terakhir&&h.pesan_admin){var b=terakhir.querySelector('[data-balas]');if(b)b.dataset.balas=h.pesan_admin.id;}
      bubbleRaka(h.pesan_raka,true);
      formRaka.querySelector('input[name=chat_id]').value=h.chat_id;
      history.replaceState(null,'','/admin/ai/chat?chat='+h.chat_id);
      segarkanRiwayat(h.chat_id,h.judul);
      input.value='';berkas.value='';document.getElementById('raka-lampir-nama').textContent='';
      balasId.value='';balasBar.hidden=true;
    }).catch(function(){
      berpikir.remove();
      bubbleRaka({peran:'raka',isi:'Maaf, pesan gagal terkirim. Periksa koneksi, draftmu tetap di kotak chat.'});
    }).finally(function(){mengirimRaka=false;tombol.disabled=false;tombol.textContent='Kirim';input.focus({preventScroll:true});});
  }
  formRaka.addEventListener('submit',function(e){e.preventDefault();kirimRaka();});
  input.addEventListener('keydown',function(e){
    if(e.key==='Enter'&&!e.shiftKey){e.preventDefault();kirimRaka();}
  });
  document.getElementById('raka-baru').addEventListener('submit',function(e){
    e.preventDefault();if(mengirimRaka)return;
    fetch(this.action,{method:'POST',body:new FormData(this),credentials:'same-origin',
      headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}})
    .then(function(r){return r.json();}).then(function(h){
      wadahPesan.innerHTML='';formRaka.querySelector('input[name=chat_id]').value=h.chat_id;
      history.replaceState(null,'','/admin/ai/chat?chat='+h.chat_id);
      segarkanRiwayat(h.chat_id,h.judul);input.focus();
    }).catch(function(){});
  });
  document.querySelector('.raka-riwayat').addEventListener('click',function(e){
    var a=e.target.closest('.raka-riwayat-item');if(!a||mengirimRaka)return;
    e.preventDefault();
    fetch(a.href,{credentials:'same-origin',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}})
    .then(function(r){return r.json();}).then(function(h){
      wadahPesan.innerHTML='';
      (h.pesan||[]).forEach(function(m){bubbleRaka(m,false);});
      formRaka.querySelector('input[name=chat_id]').value=h.chat_id||'';
      history.replaceState(null,'',a.href);segarkanRiwayat(h.chat_id,h.judul);
    }).catch(function(){location.href=a.href;});
  });

  wadahPesan.scrollTop=wadahPesan.scrollHeight;
})();
</script>
@endsection
