@extends('layouts.admin')
@section('judul', 'Pengumuman')
@section('isi')
<span class="eyebrow">Pengumuman</span>
<h1>Pengumuman platform</h1>
<p class="subjudul">Tampil sebagai banner lembut untuk pembeli, penjual, atau semua. Jadwal mulai dan selesai opsional.</p>

<section class="kartu" data-lipat="tutup">
  <div class="kepala">
    <div class="judul">
      <h2>Buat pengumuman</h2>
      <p class="bantu">Bahasa manusia, singkat, dan jelas siapa sasarannya.</p>
    </div>
  </div>
  <form class="form-aksi" method="post" action="/admin/pengumuman" enctype="multipart/form-data" style="margin-top:16px" id="form-pengumuman">
    @csrf
    <label>Judul
      <input type="text" name="judul" id="umum-judul" required maxlength="140" placeholder="Misalnya Pemeliharaan terjadwal malam ini">
    </label>
    <label>Isi pengumuman
      <input type="text" name="isi" id="umum-isi" required maxlength="2000" placeholder="Isi singkat yang mudah dipahami">
    </label>
    <label>Sasaran
      <select name="sasaran" required>
        <option value="semua">Semua pengguna</option>
        <option value="pembeli">Pembeli saja</option>
        <option value="penjual">Penjual saja</option>
      </select>
    </label>
    <label>Jenis
      <select name="jenis" id="umum-jenis">
        <option value="info">Info</option>
        <option value="pemeliharaan">Pemeliharaan</option>
        <option value="penting">Penting</option>
      </select>
    </label>
    <label>Tautan internal, opsional
      <input type="text" name="tautan" placeholder="/toko/promo atau /konsol">
    </label>
    <label>Label tombol, opsional
      <input type="text" name="label_tombol" maxlength="60" placeholder="Lihat selengkapnya">
    </label>
    <label>Gambar, GIF, atau video, opsional
      <input type="file" name="media" id="umum-media" accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm">
      <span style="font-size:12px;color:var(--redup)">Gambar maks 5 MB dikompres dan dibuat varian HP tablet desktop. GIF maks 3 MB. Video maks 10 MB, tidak autoplay bersuara.</span>
    </label>
    <label>Mulai tayang, opsional
      <span class="roda-jadwal" data-roda="mulai_pada"></span>
    </label>
    <label>Selesai tayang, opsional
      <span class="roda-jadwal" data-roda="selesai_pada"></span>
    </label>
    <div style="grid-column:1/-1">
      <div style="font-size:12.5px;font-weight:850;color:var(--redup);margin-bottom:8px">Pratinjau banner dan notifikasi</div>
      <div id="umum-pratinjau" style="display:flex;gap:14px;align-items:flex-start;background:#e3f2fd;border:1px solid #bae6fd;border-radius:18px;padding:14px 18px;color:#172554">
        <div id="umum-pratinjau-media"></div>
        <div style="flex:1;min-width:0">
          <div id="umum-pratinjau-jenis" style="font-size:11px;font-weight:850;letter-spacing:.1em;text-transform:uppercase;color:#1d4ed8">Info</div>
          <div id="umum-pratinjau-judul" style="font-weight:800;font-size:14px;margin-top:2px">Judul pengumuman</div>
          <div id="umum-pratinjau-isi" style="font-size:13px;line-height:1.6;color:#33445e;margin-top:2px">Isi pengumuman tampil di banner beranda pembeli, konsol penjual, dan notifikasi masing masing.</div>
        </div>
      </div>
    </div>
    <label class="cek">
      <input type="checkbox" name="konfirmasi" value="1" required>
      <span>Saya yakin menerbitkan pengumuman ini.</span>
    </label>
    <div><button type="submit" class="tombol primer">Terbitkan pengumuman</button></div>
  </form>
</section>

<section class="kartu">
  <div class="kepala">
    <div class="judul">
      <h2>Pengumuman tercatat</h2>
      <p class="bantu">Nonaktifkan kapan saja, tercatat di audit.</p>
    </div>
  </div>
  @forelse($daftar as $pengumuman)
    <article class="laporan">
      <div class="laporan-atas">
        <span class="badge">{{ $pengumuman->sasaranLabel() }}</span>
        <span class="badge">{{ $pengumuman->jenisLabel() }}</span>
        @if($pengumuman->aktif)
          <span class="badge hijau">Aktif</span>
        @else
          <span class="badge kuat">Nonaktif</span>
        @endif
        <span class="waktu">{{ $pengumuman->created_at?->diffForHumans() }}</span>
      </div>
      <div class="isi">{{ $pengumuman->judul }}</div>
      <p class="ket">
        {{ $pengumuman->isi }}
        <br>Oleh {{ $pengumuman->pembuat?->name ?? 'Admin' }}
        @if($pengumuman->mulai_pada)
          · mulai {{ $pengumuman->mulai_pada->format('d M Y H:i') }}
        @endif
        @if($pengumuman->selesai_pada)
          · selesai {{ $pengumuman->selesai_pada->format('d M Y H:i') }}
        @endif
      </p>
      <details class="rincian">
        <summary>Detail pengumuman</summary>
        <div class="rincian-isi"><dl class="rincian-grid">
          <div><dt>Sasaran</dt><dd>{{ $pengumuman->sasaranLabel() }}</dd></div>
          <div><dt>Keadaan</dt><dd>{{ $pengumuman->aktif ? 'Aktif' : 'Nonaktif' }}</dd></div>
          <div><dt>Dibuat oleh</dt><dd>{{ $pengumuman->pembuat?->name ?? 'Admin' }}</dd></div>
          <div><dt>Mulai tayang</dt><dd>{{ $pengumuman->mulai_pada?->format('d M Y H:i') ?: 'Langsung' }}</dd></div>
          <div><dt>Selesai tayang</dt><dd>{{ $pengumuman->selesai_pada?->format('d M Y H:i') ?: 'Tanpa batas' }}</dd></div>
          <div><dt>Dibaca</dt><dd>{{ $pengumuman->jumlahDibaca() }} pengguna</dd></div>
          @if($pengumuman->tautan)<div><dt>Tautan</dt><dd>{{ $pengumuman->tautan }}</dd></div>@endif
        </dl></div>
      </details>
      @include('admin._form-aksi', [
        'label' => $pengumuman->aktif ? 'Nonaktifkan pengumuman' : 'Aktifkan pengumuman',
        'url' => '/admin/pengumuman/' . $pengumuman->id . '/saklar',
        'bahaya' => $pengumuman->aktif,
      ])
    </article>
  @empty
    <p class="kosong">Belum ada pengumuman.</p>
  @endforelse
  @if(method_exists($daftar, 'links'))
    {{ $daftar->links() }}
  @endif
</section>
<style>
.roda-jadwal{display:flex;gap:6px;align-items:stretch}
.roda-jadwal select{flex:1;min-width:0;height:96px;overflow-y:auto;scroll-snap-type:y mandatory;text-align:center;border:1px solid var(--garis);border-radius:12px;background:var(--isian);color:var(--ink);font:inherit;font-size:13px;padding:6px 2px}
.roda-jadwal select option{padding:7px 2px;scroll-snap-align:center}
</style>
<script>
(function(){
  var bulan=['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
  document.querySelectorAll('.roda-jadwal').forEach(function(wadah){
    var nama=wadah.getAttribute('data-roda');
    var sekarang=new Date();
    var kolom=[['hari',1,31,1],['bulan',0,11,1],['tahun',sekarang.getFullYear(),sekarang.getFullYear()+2,1],['jam',0,23,1],['menit',0,55,5]];
    var tersembunyi=document.createElement('input');tersembunyi.type='hidden';tersembunyi.name=nama;wadah.appendChild(tersembunyi);
    var pilih={};
    kolom.forEach(function(k){
      var sel=document.createElement('select');sel.size=4;sel.setAttribute('aria-label',k[0]);
      var kosong=document.createElement('option');kosong.value='';kosong.textContent='-';sel.appendChild(kosong);
      for(var v=k[1];v<=k[2];v+=k[3]){var o=document.createElement('option');o.value=v;o.textContent=k[0]==='bulan'?bulan[v]:String(v).padStart(2,'0');sel.appendChild(o);}
      sel.addEventListener('change',perbarui);wadah.appendChild(sel);pilih[k[0]]=sel;
    });
    function perbarui(){
      if(!pilih.hari.value||pilih.bulan.value===''||!pilih.tahun.value){tersembunyi.value='';return;}
      function dua(x){return String(x||0).padStart(2,'0');}
      tersembunyi.value=pilih.tahun.value+'-'+dua(Number(pilih.bulan.value)+1)+'-'+dua(pilih.hari.value)+'T'+dua(pilih.jam.value)+':'+dua(pilih.menit.value);
    }
  });
  var warna={info:['#e3f2fd','#bae6fd','#1d4ed8','Info'],pemeliharaan:['#e0f2fe','#7dd3fc','#0369a1','Pemeliharaan'],penting:['#dbeafe','#93c5fd','#1e40af','Penting']};
  function pratinjau(){
    var j=document.getElementById('umum-jenis').value;
    var kotak=document.getElementById('umum-pratinjau');
    kotak.style.background=warna[j][0];kotak.style.borderColor=warna[j][1];
    var label=document.getElementById('umum-pratinjau-jenis');label.textContent=warna[j][3];label.style.color=warna[j][2];
    document.getElementById('umum-pratinjau-judul').textContent=document.getElementById('umum-judul').value||'Judul pengumuman';
    document.getElementById('umum-pratinjau-isi').textContent=document.getElementById('umum-isi').value||'Isi pengumuman tampil di banner dan notifikasi.';
  }
  ['umum-jenis','umum-judul','umum-isi'].forEach(function(id){document.getElementById(id).addEventListener('input',pratinjau);});
  document.getElementById('umum-media').addEventListener('change',function(){
    var berkas=this.files[0];var wadah=document.getElementById('umum-pratinjau-media');wadah.innerHTML='';
    if(!berkas)return;
    var url=URL.createObjectURL(berkas);
    if(berkas.type.indexOf('video/')===0){wadah.innerHTML='<video src="'+url+'" controls muted playsinline preload="metadata" style="width:min(260px,42vw);aspect-ratio:16/9;object-fit:cover;border-radius:14px;background:#172554"></video>';}
    else{wadah.innerHTML='<img src="'+url+'" alt="" style="width:min(260px,42vw);aspect-ratio:16/9;object-fit:cover;border-radius:14px">';}
  });
})();
</script>
@endsection
