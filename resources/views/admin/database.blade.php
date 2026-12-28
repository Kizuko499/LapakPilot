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
.db-tabel .nama{font-family:'JetBrains Mono',monospace;font-size:14px;font-weight:800;color:var(--ink);overflow-wrap:anywhere}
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
@media(max-width:860px){.db-grid{grid-template-columns:1fr}.db-cari .tombol{flex:1;justify-content:center}.db-area-scroll{max-height:62dvh;padding-right:8px}.db-scroll{max-height:56dvh}.db-scroll td{max-width:240px}.db-area-scroll::-webkit-scrollbar,.db-scroll::-webkit-scrollbar{width:16px;height:16px}}
</style>
@if($mode === 'daftar')
<div class="kepala-atas">
  <div>
    <span class="eyebrow">Khusus Pengelola Utama</span>
    <h1>Database</h1>
    <p class="subjudul">Penampil read-only {{ number_format($totalTabel, 0, ',', '.') }} tabel. Tidak ada SQL bebas, tidak bisa mengubah atau menghapus data, kolom password dan token disamarkan, setiap akses tercatat di audit log.</p>
  </div>
</div>
<form class="db-cari" method="get" action="/admin/database" role="search">
  <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama tabel, contoh users atau orders" aria-label="Cari nama tabel">
  <button class="tombol primer" type="submit">Cari tabel</button>
  @if($q !== '')
    <a class="tombol" href="/admin/database">Semua tabel</a>
  @endif
</form>
<p class="db-petunjuk">Geser daftar tabel ke bawah, scrollbar biru di kanan menunjukkan posisi.</p>
<div class="db-area-scroll" tabindex="0" aria-label="Daftar tabel database, bisa digeser ke bawah">
<div class="db-grid">
  @forelse($daftar as $item)
    <a class="db-tabel" href="/admin/database/{{ $item['nama'] }}">
      <div class="nama">{{ $item['nama'] }}</div>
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
@else
<div class="kepala-atas">
  <div>
    <span class="eyebrow">Database read-only</span>
    <h1 class="db-mono" style="overflow-wrap:anywhere">{{ $tabel }}</h1>
    <p class="subjudul">{{ number_format($baris->total(), 0, ',', '.') }} baris{{ $q !== '' ? ' cocok dengan pencarian' : '' }}. Kolom sensitif tampil tersamar dan tidak ikut dicari.</p>
  </div>
  <a class="tombol" href="/admin/database" style="margin-left:auto">Semua tabel</a>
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
