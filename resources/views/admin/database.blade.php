@extends('layouts.admin')
@section('judul', 'Database')
@section('isi')
<style>
.db-cari{display:flex;gap:9px;flex-wrap:wrap;margin-top:20px}
.db-cari input{flex:1;min-width:min(280px,100%);font:inherit;font-size:16px;color:var(--ink);background:var(--kartu);border:1px solid var(--garis);border-radius:999px;padding:11px 17px;outline:none}
.db-petunjuk{display:flex;align-items:center;gap:8px;margin-top:18px;color:var(--redup);font-size:12.5px;font-weight:750}
.db-petunjuk::before{content:"↕";display:grid;place-items:center;width:24px;height:24px;border-radius:999px;background:var(--langit-lembut);color:var(--biru-tua);font-size:14px}
body.gelap .db-petunjuk::before{color:var(--langit)}
.db-area-scroll,.db-scroll{overflow:auto;overscroll-behavior:contain;-webkit-overflow-scrolling:touch;touch-action:pan-x pan-y;scrollbar-gutter:stable;scrollbar-width:auto;scrollbar-color:#2563eb var(--langit-lembut)}
.db-area-scroll::-webkit-scrollbar,.db-scroll::-webkit-scrollbar{width:14px;height:14px}
.db-area-scroll::-webkit-scrollbar-track,.db-scroll::-webkit-scrollbar-track{background:var(--langit-lembut);border-radius:999px}
.db-area-scroll::-webkit-scrollbar-thumb,.db-scroll::-webkit-scrollbar-thumb{background:#2563eb;border:3px solid var(--langit-lembut);border-radius:999px;min-height:48px;min-width:48px}
.db-area-scroll::-webkit-scrollbar-thumb:hover,.db-scroll::-webkit-scrollbar-thumb:hover{background:var(--biru-tua)}
.db-area-scroll{max-height:min(64dvh,760px);margin-top:12px;padding:4px 24px 18px 2px;border:1px solid var(--garis);border-radius:22px;background:color-mix(in srgb,var(--kartu) 72%,var(--langit-lembut))}
.db-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:14px;padding:10px 2px 2px}
.db-tabel{display:block;background:var(--kartu);border:1px solid var(--garis);border-radius:20px;padding:18px;box-shadow:var(--bayang);transition:transform .18s ease,box-shadow .18s ease}
.db-tabel:hover{transform:translateY(-2px);box-shadow:0 16px 34px rgba(30,64,175,.13)}
.db-tabel .nama{font-family:Sora,sans-serif;font-size:17px;font-weight:800;color:var(--ink);overflow-wrap:anywhere}
.db-tabel .teknis{font-family:'JetBrains Mono',monospace;font-size:12px;color:var(--redup);margin-top:3px;overflow-wrap:anywhere}
.db-tabel .ket-tabel{font-size:13px;line-height:1.55;color:var(--teks);margin-top:9px}
.db-scroll table{font-size:13.5px}
.db-tabel .meta{display:flex;gap:7px;flex-wrap:wrap;margin-top:13px}
.db-scroll{padding:0 18px 18px 0;max-height:min(58dvh,620px);margin-top:16px;border:1px solid var(--garis);border-radius:18px;background:var(--kartu)}
.db-scroll table{border-collapse:separate;border-spacing:0;width:max-content;min-width:100%;font-size:13px}
.db-scroll th{position:sticky;top:0;z-index:3;background:var(--langit-lembut);color:var(--biru-tua);text-align:left;font-size:11.5px;letter-spacing:.04em;padding:12px 13px;white-space:nowrap;box-shadow:0 1px 0 var(--garis),0 8px 16px rgba(30,64,175,.08)}
.db-scroll th:first-child,.db-scroll td:first-child{position:sticky;left:0;background:var(--kartu);box-shadow:1px 0 0 var(--garis)}
.db-scroll th:first-child{z-index:4;background:var(--langit-lembut)}
body.gelap .db-scroll th{color:var(--langit)}
.db-scroll td{padding:10px 13px;border-top:1px solid var(--garis);color:var(--teks);vertical-align:top;max-width:340px;overflow-wrap:anywhere;white-space:pre-wrap}
.db-scroll td.kosong{color:var(--redup);font-style:italic}
.db-scroll td.samar{color:var(--redup);letter-spacing:.12em}
.db-mono{font-family:'JetBrains Mono',monospace;font-size:12.5px}
.db-scroll-wrap{position:relative;min-width:0;margin-top:14px}
.db-scroll-wrap .db-area-scroll,.db-scroll-wrap .db-scroll{margin-top:0}
.db-scroll-siap{scrollbar-width:none}
.db-scroll-siap::-webkit-scrollbar{display:none}
.db-rel{position:absolute;z-index:12;background:var(--langit-lembut);border:1px solid var(--garis);border-radius:999px;touch-action:none}
.db-rel-vertikal{top:10px;right:5px;bottom:22px;width:12px}
.db-rel-horizontal{left:10px;right:22px;bottom:5px;height:12px}
.db-rel .db-jempol{position:absolute;background:#2563eb;border-radius:999px;cursor:grab;box-shadow:0 2px 8px rgba(37,99,235,.35)}
.db-rel .db-jempol:active{cursor:grabbing;background:var(--biru-tua)}
.db-rel-vertikal .db-jempol{left:1px;right:1px;min-height:48px}
.db-rel-horizontal .db-jempol{top:1px;bottom:1px;min-width:48px}
.db-rel[hidden]{display:none}
@media(min-width:861px){.db-grid{grid-template-columns:repeat(auto-fill,minmax(260px,1fr))}.db-area-scroll{max-height:calc(100dvh - 300px);min-height:320px}.db-scroll{max-height:calc(100dvh - 280px);min-height:360px;padding-bottom:26px}.db-scroll td{min-width:150px;max-width:420px}.db-scroll th{position:sticky;top:0}}
@media(max-width:860px){.db-grid{grid-template-columns:1fr}.db-cari .tombol{flex:1;justify-content:center}.db-area-scroll{max-height:62dvh;padding-right:8px}.db-scroll{max-height:56dvh}.db-scroll td{max-width:240px}.db-area-scroll::-webkit-scrollbar,.db-scroll::-webkit-scrollbar{width:16px;height:16px}}
</style>
@php
$labelTabel = [
 'users'=>'Pengguna','stores'=>'Toko','products'=>'Produk','orders'=>'Pesanan','reviews'=>'Ulasan',
 'conversations'=>'Percakapan chat','messages'=>'Pesan chat','approvals'=>'Persetujuan penjual',
 'laporan_moderasi'=>'Laporan moderasi','refund_requests'=>'Refund dan retur','pengumuman_platform'=>'Pengumuman platform',
 'pengumuman_dibaca'=>'Pembaca pengumuman','audit_admin_platform'=>'Audit log admin','catatans'=>'Catatan toko',
 'kupons'=>'Kupon','guardrails'=>'Batasan Nara','sambungan_toko'=>'Sambungan toko','agen_chats'=>'Chat agen',
 'agen_chat_pesan'=>'Pesan chat agen','agent_logs'=>'Log agen','jobs'=>'Antrean proses','failed_jobs'=>'Antrean gagal',
 'sessions'=>'Sesi masuk','cache'=>'Cache','migrations'=>'Migrasi database','product_media'=>'Media produk',
 'pengaturan_platform'=>'Pengaturan platform','peringatans'=>'Peringatan harga','toko_diikuti'=>'Toko diikuti',
];
$ketTabel = [
 'reviews'=>'Ulasan pembeli untuk produk, bintang dan isi ulasan.',
 'users'=>'Akun pembeli, penjual, staf, dan admin platform.',
 'stores'=>'Toko penjual beserta keadaan dan pengaturannya.',
 'products'=>'Produk, harga publik, stok, dan keadaan tayang.',
 'orders'=>'Pesanan pembeli dan status pembayarannya.',
 'laporan_moderasi'=>'Laporan pembeli dan hasil tinjauan moderasi.',
 'refund_requests'=>'Pengajuan refund, retur, dan sengketa.',
 'pengumuman_platform'=>'Pengumuman banner dan notifikasi platform.',
];
$namaManusia = fn ($nama) => $labelTabel[$nama] ?? ucwords(str_replace('_',' ',$nama));
@endphp
@if($mode === 'daftar')
<div class="kepala-atas">
  <div>
    <span class="eyebrow">Khusus Pengelola Utama</span>
    <h1>Database</h1>
    <p class="subjudul">{{ number_format($totalTabel, 0, ',', '.') }} tabel khusus Pengelola Utama. Bukan read-only murni: tidak ada SQL bebas dan tidak ada hapus data, tetapi di detail tabel satu sel non-sensitif bisa diedit dengan alasan, konfirmasi, dan backup terenkripsi. Tabel sistem dan kolom password, token, peran, email, serta 2FA terkunci dan tersamar. Setiap akses tercatat di audit log.</p>
  </div>
</div>
<form class="db-cari" method="get" action="/admin/database" role="search">
  <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama tabel, contoh users atau orders" aria-label="Cari nama tabel">
  <button class="tombol primer" type="submit">Cari tabel</button>
  @if($q !== '')
    <a class="tombol" href="/admin/database">Semua tabel</a>
  @endif
</form>
<div class="saring">
  @foreach(['semua'=>'Semua','pengguna'=>'Pengguna','toko'=>'Toko','produk'=>'Produk','transaksi'=>'Transaksi','sistem'=>'Sistem'] as $kunciKelompok => $labelKelompok)
    <a href="/admin/database?kelompok={{ $kunciKelompok }}" class="{{ ($kelompok ?? 'semua') === $kunciKelompok ? 'aktif' : '' }}">{{ $labelKelompok }}</a>
  @endforeach
</div>
<div id="db-terakhir" class="deret-chip" style="margin-top:14px"></div>
<p class="db-petunjuk">Geser daftar tabel ke bawah, scrollbar biru di kanan menunjukkan posisi. Ketuk bintang untuk favorit.</p>
<div class="db-area-scroll" tabindex="0" aria-label="Daftar tabel database, bisa digeser ke bawah">
<div class="db-grid">
  @forelse($daftar as $item)
    <a class="db-tabel" href="/admin/database/{{ $item['nama'] }}" data-tabel="{{ $item['nama'] }}" data-label="{{ $namaManusia($item['nama']) }}">
      <span class="db-bintang" data-bintang="{{ $item['nama'] }}" role="button" aria-label="Favoritkan tabel {{ $namaManusia($item['nama']) }}" style="float:right;font-size:18px;color:var(--redup)">☆</span>
      <div class="nama">{{ $namaManusia($item['nama']) }}</div>
      <div class="teknis">{{ $item['nama'] }}</div>
      @if(!empty($ketTabel[$item['nama']]))<p class="ket-tabel">{{ $ketTabel[$item['nama']] }}</p>@endif
      <div class="meta">
        <span class="badge hijau">{{ $item['baris'] === null ? 'baris tidak terbaca' : number_format($item['baris'], 0, ',', '.') . ' baris' }}</span>
        <span class="badge">{{ $item['kolom'] }} kolom</span>
      </div>
    </a>
  @empty
    <p class="kosong">Tidak ada tabel yang cocok dengan pencarian itu.</p>
  @endforelse
</div>
</div>
<section class="kartu">
  <div class="kepala"><div class="judul"><h2>Riwayat edit database</h2><p class="bantu">Dari audit log, nilai sensitif tidak ditampilkan.</p></div></div>
  <div class="daftar-scroll daftar-dalam-scroll" tabindex="0" aria-label="Daftar riwayat edit database, dapat digulir">
  @forelse($riwayatEdit ?? [] as $riwayat)
    <div class="baris"><div class="isi"><div class="nama" style="white-space:normal">{{ $riwayat->aksi }}</div>
    <div class="ket">{{ $riwayat->created_at }}{{ $riwayat->alasan ? ' · ' . $riwayat->alasan : '' }}</div></div></div>
  @empty
    <p class="kosong">Belum ada riwayat edit database.</p>
  @endforelse
  </div>
</section>
<script>
(function(){
  var fav=[];try{fav=JSON.parse(localStorage.getItem('lp-db-favorit')||'[]')}catch(e){}
  var akhir=[];try{akhir=JSON.parse(localStorage.getItem('lp-db-terakhir')||'[]')}catch(e){}
  var wadah=document.getElementById('db-terakhir');
  function chip(judul,daftar){
    if(!daftar.length)return;
    var label=document.createElement('span');label.className='badge';label.textContent=judul;wadah.appendChild(label);
    daftar.slice(0,6).forEach(function(nama){
      var a=document.createElement('a');a.className='badge hijau';a.href='/admin/database/'+nama;a.textContent=nama;wadah.appendChild(a);
    });
  }
  chip('Favorit',fav);chip('Terakhir dibuka',akhir);
  document.querySelectorAll('[data-bintang]').forEach(function(b){
    var nama=b.getAttribute('data-bintang');
    if(fav.indexOf(nama)>-1){b.textContent='★';b.style.color='#1d4ed8';}
    b.addEventListener('click',function(e){
      e.preventDefault();e.stopPropagation();
      var i=fav.indexOf(nama);
      if(i>-1){fav.splice(i,1);b.textContent='☆';b.style.color='';}
      else{fav.unshift(nama);b.textContent='★';b.style.color='#1d4ed8';}
      localStorage.setItem('lp-db-favorit',JSON.stringify(fav.slice(0,20)));
    });
  });
  document.querySelectorAll('.db-tabel').forEach(function(a){
    a.addEventListener('click',function(){
      var nama=a.getAttribute('data-tabel');
      akhir=[nama].concat(akhir.filter(function(x){return x!==nama;}));
      localStorage.setItem('lp-db-terakhir',JSON.stringify(akhir.slice(0,10)));
    });
  });
})();
</script>
@else
<div class="kepala-atas">
  <div>
    <span class="eyebrow">Database khusus Pengelola Utama</span>
    <h1 style="overflow-wrap:anywhere">{{ $namaManusia($tabel) }}</h1>
    <p class="db-mono" style="color:var(--redup);margin-top:4px">{{ $tabel }}</p>
    <p class="subjudul">{{ number_format($baris->total(), 0, ',', '.') }} baris{{ $q !== '' ? ' cocok dengan pencarian' : '' }}. Kolom sensitif tampil tersamar dan tidak ikut dicari. Ekspor CSV mengikuti pencarian ini, maksimal 5.000 baris terbaru, jadi persempit pencarian bila hasil lebih dari itu. Edit dan lihat key hanya Pengelola Utama dengan pagar di bawah.</p>
  </div>
  <span style="margin-left:auto;display:flex;gap:8px;flex-wrap:wrap">
    <a class="tombol primer" href="/admin/database/{{ $tabel }}/ekspor-csv{{ $q !== '' ? '?q=' . urlencode($q) : '' }}">Ekspor CSV</a>
    <a class="tombol" href="/admin/database">Semua tabel</a>
  </span>
</div>
<section class="kartu">
  <div class="kepala"><div class="judul"><h2>Struktur tabel</h2><p class="bantu">{{ $kolom->count() }} kolom{{ $indeks ? ', ' . count($indeks) . ' indeks' : '' }}.</p></div></div>
  <p class="db-petunjuk">Geser struktur ke bawah atau samping, judul kolom tetap terlihat.</p>
  <div class="db-scroll" tabindex="0" aria-label="Struktur tabel {{ $tabel }}, bisa digeser ke bawah dan samping">
    <table>
      <thead><tr><th>Kolom</th><th>Tipe</th><th>Boleh kosong</th><th>Nilai bawaan</th><th>Keterangan</th></tr></thead>
      <tbody>
      @foreach($kolom as $k)
        <tr>
          <td class="db-mono">{{ $k['nama'] }}</td>
          <td class="db-mono">{{ $k['tipe'] }}</td>
          <td>{{ $k['boleh_kosong'] ? 'Ya' : 'Tidak' }}</td>
          <td class="{{ $k['bawaan'] === null ? 'kosong' : '' }}">{{ $k['bawaan'] ?? 'NULL' }}</td>
          <td>
            @if($k['auto_increment'])<span class="badge">auto increment</span>@endif
            @if($k['sensitif'])<span class="badge kuat">tersamar</span>@endif
          </td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
  @if($indeks)
    <p class="ket" style="margin-top:14px;font-size:12.5px;color:var(--redup);line-height:1.8">
      Indeks:
      @foreach($indeks as $i)
        <span class="db-mono">{{ $i['nama'] }}</span> ({{ $i['kolom'] }}{{ $i['utama'] ? ', utama' : '' }}{{ $i['unik'] ? ', unik' : '' }}){{ $loop->last ? '' : ' · ' }}
      @endforeach
    </p>
  @endif
</section>
<section class="kartu">
  <div class="kepala"><div class="judul"><h2>Isi tabel</h2><p class="bantu">25 baris per halaman, urut terbaru bila ada kolom id.</p></div></div>
  <form class="db-cari" method="get" action="/admin/database/{{ $tabel }}" role="search">
    <input type="search" name="q" value="{{ $q }}" maxlength="100" placeholder="Cari isi baris di kolom yang tidak sensitif" aria-label="Cari isi tabel {{ $tabel }}">
    <button class="tombol primer" type="submit">Cari isi</button>
    @if($q !== '')
      <a class="tombol" href="/admin/database/{{ $tabel }}">Reset</a>
    @endif
  </form>
  <p class="db-petunjuk">Geser isi tabel ke bawah atau samping, judul kolom dan kolom pertama tetap terlihat.</p>
  <div class="db-scroll" tabindex="0" aria-label="Isi tabel {{ $tabel }}, bisa digeser ke bawah dan samping">
    <table>
      <thead><tr>@foreach($kolom as $k)<th>{{ $k['nama'] }}</th>@endforeach</tr></thead>
      <tbody>
      @forelse($baris as $item)
        <tr>
          @foreach($kolom as $k)
            @php $nilai = $item[$k['nama']] ?? null; @endphp
            <td class="{{ $nilai === null ? 'kosong' : ($k['sensitif'] ? 'samar' : '') }}">{{ $nilai ?? 'NULL' }}</td>
          @endforeach
        </tr>
      @empty
        <tr><td colspan="{{ max(1, $kolom->count()) }}" class="kosong">Tidak ada baris yang cocok.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  {{ $baris->links() }}
</section>

<section class="kartu">
  <div class="kepala"><div class="judul"><h2>Edit isi tabel</h2>
  <p class="bantu">Khusus Pengelola Utama. Satu sel per edit, wajib alasan dan konfirmasi, backup baris terenkripsi dibuat sebelum ubah, tercatat di audit. Tabel sistem dan kolom sensitif, peran, email, serta 2FA tidak bisa diedit.</p></div></div>
  <form class="form-aksi" method="post" action="/admin/database/{{ $tabel }}/ubah" style="margin-top:16px">
    @csrf
    <label>Nomor baris (id)<input type="number" name="baris_id" min="1" required></label>
    <label>Kolom
      <select name="kolom" required>
        @foreach($kolom as $k)
          @unless($k['sensitif'] || in_array($k['nama'], ['id','created_at','updated_at','role','admin_tingkat','admin_izin','admin_demo_baca','admin_akses_sampai','email']))
            <option value="{{ $k['nama'] }}">{{ $k['nama'] }} ({{ $k['tipe'] }})</option>
          @endunless
        @endforeach
      </select>
    </label>
    <label>Nilai baru, kosongkan untuk NULL bila kolom boleh kosong
      <input type="text" name="nilai" maxlength="20000">
    </label>
    <label>Alasan, tercatat di audit
      <input type="text" name="alasan" required minlength="5" maxlength="300">
    </label>
    <label class="cek"><input type="checkbox" name="konfirmasi" value="1" required><span>Saya paham edit database langsung, backup dibuat sebelum ubah.</span></label>
    <div><button type="submit" class="tombol bahaya">Edit sel ini</button></div>
  </form>
</section>
<section class="kartu">
  <div class="kepala"><div class="judul"><h2>Lihat key</h2>
  <p class="bantu">Khusus Pengelola Utama, wajib kata sandi dan kode 2FA segar. Nilai tampil sekali selama 20 detik lalu tersamar lagi. Audit mencatat siapa dan kolom apa, tanpa nilai key.</p></div></div>
  <form class="form-aksi" id="db-lihat-key" method="post" action="/admin/database/{{ $tabel }}/lihat-key" style="margin-top:16px">
    @csrf
    <label>Nomor baris (id)<input type="number" name="baris_id" min="1" required></label>
    <label>Kolom key
      <select name="kolom" required>
        @foreach($kolom as $k)
          @if($k['sensitif'])<option value="{{ $k['nama'] }}">{{ $k['nama'] }}</option>@endif
        @endforeach
      </select>
    </label>
    <label>Kata sandi Pengelola Utama<input type="password" name="password" required autocomplete="current-password"></label>
    <label>Kode 2FA saat ini<input type="text" name="kode_2fa" required inputmode="numeric" autocomplete="one-time-code" maxlength="6"></label>
    <div><button type="submit" class="tombol primer">Lihat key 20 detik</button></div>
    <div id="db-key-hasil" class="kunci-akses" hidden aria-live="polite"></div>
  </form>
</section>
<script>
(function(){
  var form=document.getElementById('db-lihat-key');if(!form)return;
  var hasil=document.getElementById('db-key-hasil'),timer=null;
  form.addEventListener('submit',function(e){
    e.preventDefault();
    fetch(form.action,{method:'POST',body:new FormData(form),headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}})
      .then(function(r){return r.json().then(function(d){return{ok:r.ok,d:d}})})
      .then(function(x){
        hasil.hidden=false;
        if(!x.ok){hasil.textContent=x.d.pesan||'Gagal membuka key.';return;}
        hasil.textContent=x.d.nilai;
        clearTimeout(timer);
        timer=setTimeout(function(){hasil.textContent='•••••••• Key tersamar lagi.';},(x.d.tampil_detik||20)*1000);
      })
      .catch(function(){hasil.hidden=false;hasil.textContent='Gagal membuka key.';});
  });
})();
</script>
@endif
<script>
document.querySelectorAll('.db-area-scroll,.db-scroll').forEach(function(el){
  var wrap=document.createElement('div');wrap.className='db-scroll-wrap';
  el.parentNode.insertBefore(wrap,el);wrap.appendChild(el);el.classList.add('db-scroll-siap');
  function buatRel(kelas){var rel=document.createElement('div');rel.className='db-rel '+kelas;rel.setAttribute('aria-hidden','true');var jempol=document.createElement('div');jempol.className='db-jempol';rel.appendChild(jempol);wrap.appendChild(rel);return {rel:rel,jempol:jempol};}
  var vertikal=buatRel('db-rel-vertikal'),horizontal=buatRel('db-rel-horizontal');
  function segarkan(){
    var bisaY=el.scrollHeight>el.clientHeight+2,bisaX=el.scrollWidth>el.clientWidth+2;
    vertikal.rel.hidden=!bisaY;horizontal.rel.hidden=!bisaX;
    if(bisaY){var tinggiRel=vertikal.rel.clientHeight,tinggi=Math.max(48,tinggiRel*el.clientHeight/el.scrollHeight),maks=tinggiRel-tinggi,rasio=el.scrollTop/(el.scrollHeight-el.clientHeight);vertikal.jempol.style.height=tinggi+'px';vertikal.jempol.style.top=(maks*rasio)+'px';}
    if(bisaX){var lebarRel=horizontal.rel.clientWidth,lebar=Math.max(48,lebarRel*el.clientWidth/el.scrollWidth),maksX=lebarRel-lebar,rasioX=el.scrollLeft/(el.scrollWidth-el.clientWidth);horizontal.jempol.style.width=lebar+'px';horizontal.jempol.style.left=(maksX*rasioX)+'px';}
  }
  function seret(rel,jempol,tegak){
    jempol.addEventListener('pointerdown',function(e){e.preventDefault();jempol.setPointerCapture(e.pointerId);var awal=tegak?e.clientY:e.clientX,scrollAwal=tegak?el.scrollTop:el.scrollLeft,ruang=(tegak?rel.clientHeight-jempol.offsetHeight:rel.clientWidth-jempol.offsetWidth),jarak=tegak?el.scrollHeight-el.clientHeight:el.scrollWidth-el.clientWidth;
      function gerak(ev){var delta=(tegak?ev.clientY:ev.clientX)-awal;if(tegak)el.scrollTop=scrollAwal+delta*jarak/Math.max(1,ruang);else el.scrollLeft=scrollAwal+delta*jarak/Math.max(1,ruang);}
      function lepas(){jempol.removeEventListener('pointermove',gerak);jempol.removeEventListener('pointerup',lepas);jempol.removeEventListener('pointercancel',lepas);}
      jempol.addEventListener('pointermove',gerak);jempol.addEventListener('pointerup',lepas);jempol.addEventListener('pointercancel',lepas);});
    rel.addEventListener('pointerdown',function(e){if(e.target!==rel)return;var kotak=rel.getBoundingClientRect(),rasio=tegak?(e.clientY-kotak.top)/kotak.height:(e.clientX-kotak.left)/kotak.width;if(tegak)el.scrollTop=rasio*(el.scrollHeight-el.clientHeight);else el.scrollLeft=rasio*(el.scrollWidth-el.clientWidth);});
  }
  seret(vertikal.rel,vertikal.jempol,true);seret(horizontal.rel,horizontal.jempol,false);
  el.addEventListener('scroll',segarkan,{passive:true});
  if(window.ResizeObserver)new ResizeObserver(segarkan).observe(el);
  window.addEventListener('resize',segarkan);requestAnimationFrame(segarkan);
});
</script>
@endsection
