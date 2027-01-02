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
  <form class="form-aksi form-admin-rapi pengumuman-form" method="post" action="/admin/pengumuman" enctype="multipart/form-data" style="margin-top:16px" id="form-pengumuman">
    @csrf
    <label>Judul
      <input type="text" name="judul" id="umum-judul" required maxlength="140" value="{{ old('judul') }}" placeholder="Misalnya Pemeliharaan terjadwal malam ini">
    </label>
    <label>Isi pengumuman
      <input type="text" name="isi" id="umum-isi" required maxlength="2000" value="{{ old('isi') }}" placeholder="Isi singkat yang mudah dipahami">
    </label>
    <label>Sasaran
      <select name="sasaran" required>
        <option value="semua" {{ old('sasaran', 'semua') === 'semua' ? 'selected' : '' }}>Semua pengguna</option>
        <option value="pembeli" {{ old('sasaran', 'semua') === 'pembeli' ? 'selected' : '' }}>Pembeli saja</option>
        <option value="penjual" {{ old('sasaran', 'semua') === 'penjual' ? 'selected' : '' }}>Penjual saja</option>
      </select>
    </label>
    <label>Jenis
      <select name="jenis" id="umum-jenis">
        <option value="info" {{ old('jenis', 'info') === 'info' ? 'selected' : '' }}>Info</option>
        <option value="pemeliharaan" {{ old('jenis', 'info') === 'pemeliharaan' ? 'selected' : '' }}>Pemeliharaan</option>
        <option value="penting" {{ old('jenis', 'info') === 'penting' ? 'selected' : '' }}>Penting</option>
      </select>
    </label>
    <label>Tautan internal, opsional
      <input type="text" name="tautan" value="{{ old('tautan') }}" placeholder="/toko/promo atau /konsol">
    </label>
    <label>Label tombol, opsional
      <input type="text" name="label_tombol" maxlength="60" value="{{ old('label_tombol') }}" placeholder="Lihat selengkapnya">
    </label>
    <label class="berkas-label">Gambar, GIF, atau video, opsional
      <span class="berkas-pilih"><span class="berkas-tombol">Pilih berkas</span><span class="berkas-nama" id="umum-media-nama">Belum ada berkas dipilih</span></span>
      <input class="berkas-asli" type="file" name="media" id="umum-media" accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm">
      <span style="font-size:12px;color:var(--redup)">Gambar maks 5 MB dikompres dan dibuat varian HP tablet desktop. GIF maks 3 MB. Video maks 10 MB, tidak autoplay bersuara.</span>
    </label>
    <label class="roda-penuh">Mulai tayang, opsional, roda tanggal dan jam
      <span class="roda-jadwal" data-roda="mulai_pada" @if(old('mulai_pada')) data-awal="{{ old('mulai_pada') }}" @else data-roda-opsional="1" @endif></span>
    </label>
    <label class="roda-penuh">Selesai tayang, opsional, roda tanggal dan jam
      <span class="roda-jadwal" data-roda="selesai_pada" @if(old('selesai_pada')) data-awal="{{ old('selesai_pada') }}" @else data-roda-opsional="1" @endif></span>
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
      <input type="checkbox" name="konfirmasi" value="1" required {{ old('konfirmasi') ? 'checked' : '' }}>
      <span>Saya yakin menerbitkan pengumuman ini.</span>
    </label>
    <div><button type="submit" class="tombol primer">Terbitkan pengumuman</button></div>
  </form>
</section>

<section class="kartu kartu-pengumuman-tercatat">
  <div class="kepala">
    <div class="judul">
      <h2>Pengumuman tercatat</h2>
      <p class="bantu">Nonaktifkan kapan saja, tercatat di audit.</p>
    </div>
  </div>
  <div class="daftar-scroll daftar-dalam-scroll" tabindex="0" aria-label="Daftar pengumuman tercatat, dapat digulir">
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
  </div>
  @if(method_exists($daftar, 'links'))
    {{ $daftar->links() }}
  @endif
</section>
<script>
(function(){
  var en=document.documentElement.lang==='en'||'{{ session('admin_bahasa', 'id') }}'==='en';
  var warna={info:['#e3f2fd','#bae6fd','#1d4ed8','Info'],pemeliharaan:['#e0f2fe','#7dd3fc','#0369a1',en?'Maintenance':'Pemeliharaan'],penting:['#dbeafe','#93c5fd','#1e40af',en?'Important':'Penting']};
  function pratinjau(){
    var j=document.getElementById('umum-jenis').value;
    var kotak=document.getElementById('umum-pratinjau');
    kotak.style.background=warna[j][0];kotak.style.borderColor=warna[j][1];
    var label=document.getElementById('umum-pratinjau-jenis');label.textContent=warna[j][3];label.style.color=warna[j][2];
    document.getElementById('umum-pratinjau-judul').textContent=document.getElementById('umum-judul').value||(en?'Announcement title':'Judul pengumuman');
    document.getElementById('umum-pratinjau-isi').textContent=document.getElementById('umum-isi').value||(en?'Announcement content appears in the banner and notifications.':'Isi pengumuman tampil di banner dan notifikasi.');
  }
  ['umum-jenis','umum-judul','umum-isi'].forEach(function(id){document.getElementById(id).addEventListener('input',pratinjau);});
  pratinjau();
  document.getElementById('umum-media').addEventListener('change',function(){
    var berkas=this.files[0];var wadah=document.getElementById('umum-pratinjau-media');wadah.innerHTML='';
    document.getElementById('umum-media-nama').textContent=berkas?berkas.name:(en?'No file selected':'Belum ada berkas dipilih');
    if(!berkas)return;
    var url=URL.createObjectURL(berkas);
    if(berkas.type.indexOf('video/')===0){wadah.innerHTML='<video src="'+url+'" controls muted playsinline preload="metadata" style="width:min(260px,42vw);aspect-ratio:16/9;object-fit:cover;border-radius:14px;background:#172554"></video>';}
    else{wadah.innerHTML='<img src="'+url+'" alt="" style="width:min(260px,42vw);aspect-ratio:16/9;object-fit:cover;border-radius:14px">';}
  });
})();
</script>
@endsection
