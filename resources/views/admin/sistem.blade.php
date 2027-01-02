@extends('layouts.admin')
@section('judul', 'Kesehatan Sistem')
@section('isi')
<span class="eyebrow">Pantau</span>
<h1>Kesehatan sistem</h1>
<p class="subjudul">Keadaan server, antrean gagal, backup database, mode pemeliharaan, dan kata terlarang. Semua tindakan wajib alasan dan konfirmasi, tercatat di audit log. Ekspor dan unduhan dibatasi rate limit.</p>

@if($kesehatan['pemeliharaan'])
  <div class="kabar gagal">Mode pemeliharaan sedang menyala. Pengunjung melihat halaman pemeliharaan, admin yang membuka tautan rahasia tetap bisa masuk.</div>
@endif

<section class="statistik">
  <div class="stat">
    <div class="angka">{{ $kesehatan['db_ok'] ? 'Sehat' : 'Bermasalah' }}</div>
    <div class="label">Database {{ $kesehatan['db_ms'] !== null ? '· ' . $kesehatan['db_ms'] . ' ms' : '' }}</div>
  </div>
  <div class="stat">
    <div class="angka">{{ $kesehatan['antrean_menunggu'] }}</div>
    <div class="label">Antrean menunggu</div>
    <div class="label">{{ $kesehatan['antrean_gagal'] }} antrean gagal</div>
  </div>
  <div class="stat">
    <div class="angka">{{ $kesehatan['disk_bebas_label'] }}</div>
    <div class="label">Disk bebas{{ $kesehatan['disk_total_label'] ? ' dari ' . $kesehatan['disk_total_label'] . ' (' . $kesehatan['disk_persen_bebas'] . '%)' : ', kuota hosting bersama' }}</div>
    <div class="label">Penyimpanan {{ $kesehatan['storage_tulis'] ? 'bisa ditulis' : 'tidak bisa ditulis' }}</div>
  </div>
  @if($utama)
  <div class="stat">
    <div class="angka" style="font-size:19px;padding-top:7px">PHP {{ $kesehatan['php'] }}</div>
    <div class="label">Laravel {{ $kesehatan['laravel'] }}</div>
  </div>
  @endif
</section>

<div class="kartu-grid-rapi">
<section class="kartu">
  <div class="kepala"><div class="judul"><h2>Grafik antrean gagal 7 hari</h2>
  <p class="bantu">Dihitung dari antrean gagal server per hari.</p></div></div>
  @if($kesehatan['antrean_gagal'] >= $ambangAntrean)
    <div class="kabar gagal" role="status"><strong>Peringatan Raka:</strong> antrean gagal {{ $kesehatan['antrean_gagal'] }} melewati ambang {{ $ambangAntrean }}. Raka hanya menandai, periksa penyebabnya lalu ulangi atau hapus dengan konfirmasi.</div>
  @endif
  <div class="grafik-batang">
    @php $maksBatang = max(1, collect($grafikAntrean)->max('jumlah')); @endphp
    @foreach($grafikAntrean as $titik)
      <div class="kolom-batang">
        <span class="label-batang">{{ $titik['jumlah'] }}</span>
        <div class="batang" style="height:{{ max(4, (int) round($titik['jumlah'] / $maksBatang * 92)) }}px"></div>
        <span class="label-batang">{{ $titik['label'] }}</span>
      </div>
    @endforeach
  </div>
</section>

<section class="kartu">
  <div class="kepala">
    <div class="judul">
      <h2>Antrean gagal</h2>
      <p class="bantu">Ulangi sesudah penyebabnya beres, atau hapus bila sudah tidak relevan. Detail teknis hanya di log server.@if($kesehatan['antrean_gagal'] > $gagal->count()) Daftar menampilkan {{ $gagal->count() }} terbaru dari total {{ number_format($kesehatan['antrean_gagal'], 0, ',', '.') }} antrean gagal.@endif</p>
    </div>
  </div>
  <div class="daftar-scroll daftar-dalam-scroll" tabindex="0" aria-label="Daftar antrean gagal, dapat digulir">
  @forelse($gagal as $item)
    <div class="baris">
      <div class="isi">
        <div class="nama" style="white-space:normal">Antrean {{ $item->queue }} #{{ $item->id }}</div>
        <div class="ket">Gagal {{ $item->failed_at }}</div>
      </div>
      <span class="badge kuat">Gagal</span>
    </div>
    <details class="rincian">
      <summary>Detail antrean gagal</summary>
      <div class="rincian-isi"><dl class="rincian-grid">
        <div><dt>Nomor antrean</dt><dd>#{{ $item->id }}</dd></div>
        <div><dt>Nama antrean</dt><dd>{{ $item->queue }}</dd></div>
        <div><dt>Gagal pada</dt><dd>{{ $item->failed_at }}</dd></div>
        @if(! empty($item->connection))<div><dt>Koneksi</dt><dd>{{ $item->connection }}</dd></div>@endif
        @if(! empty($item->uuid))<div><dt>Kode proses</dt><dd>{{ $item->uuid }}</dd></div>@endif
      </dl></div>
    </details>
    @if($utama)
    <div class="aksi-baris">
      @include('admin._form-aksi', ['label' => 'Ulangi antrean', 'url' => '/admin/sistem/antrean/' . $item->id . '/ulang', 'bahaya' => false, 'templateLabel' => 'Alasan mengulang antrean', 'templatePilihan' => ['Penyebab gagal sudah diperbaiki, antrean aman diulang.', 'Layanan tujuan sudah pulih, coba kirim ulang.', 'Data antrean sudah dicek, tidak ada duplikasi.']])
      @include('admin._form-aksi', ['label' => 'Hapus antrean gagal', 'url' => '/admin/sistem/antrean/' . $item->id . '/hapus', 'templateLabel' => 'Alasan menghapus antrean', 'templatePilihan' => ['Antrean sudah tidak relevan dan aman dihapus.', 'Sudah ditangani manual, antrean tidak perlu diulang.', 'Antrean duplikat dari proses yang sama.']])
    </div>
    @endif
  @empty
    <p class="kosong">Tidak ada antrean gagal. Proses latar berjalan.</p>
  @endforelse
  </div>
</section>
</div>

@if($utama)
<section class="kartu" data-lipat="tutup">
  <div class="kepala">
    <div class="judul">
      <h2>Backup database</h2>
      <p class="bantu">Backup privat di server, hanya Pengelola Utama yang bisa membuat dan mengunduh. Unduhan dibatasi 5 kali per 10 menit dan tercatat di audit.</p>
    </div>
  </div>
  <p class="ket" style="margin-top:10px">Backup otomatis tiap hari 02.30 WIB. Retensi {{ $jadwalBackup['retensi'] }} backup terakhir, yang lebih lama dihapus saat jadwal disimpan.</p>
  <form class="form-aksi form-admin-rapi" method="post" action="/admin/sistem/jadwal" style="margin-top:12px">
    @csrf
    <input type="hidden" name="bagian" value="retensi">
    <label>Retensi backup, jumlah berkas
      <input type="number" name="retensi" min="1" max="30" value="{{ $jadwalBackup['retensi'] }}">
    </label>
    <label class="cek"><input type="checkbox" name="konfirmasi" value="1" required><span>Simpan retensi dan hapus backup lebih lama dari batas ini.</span></label>
    <div><button type="submit" class="tombol">Simpan retensi</button></div>
  </form>
  @include('admin._form-aksi', ['label' => 'Buat backup sekarang', 'url' => '/admin/sistem/backup', 'bahaya' => false, 'templateLabel' => 'Alasan membuat backup', 'templatePilihan' => ['Backup sebelum perubahan besar.', 'Backup rutin untuk arsip pemulihan.']])
  <h3 style="margin-top:18px;font-size:14px">Riwayat backup</h3>
  @forelse($backup as $item)
    <div class="baris">
      <div class="isi">
        <div class="nama" style="white-space:normal;word-break:break-all">{{ $item['nama'] }}</div>
        <div class="ket">{{ $item['waktu'] }} · {{ number_format($item['ukuran'] / 1024, 0, ',', '.') }} KB</div>
      </div>
      <a class="aksi" href="/admin/sistem/backup/{{ urlencode($item['nama']) }}">Unduh</a>
    </div>
  @empty
    <p class="kosong">Belum ada backup tercatat di folder privat.</p>
  @endforelse
</section>
@endif

@if($utama)
<section class="kartu" data-lipat="tutup">
  <div class="kepala">
    <div class="judul">
      <h2>Mode pemeliharaan</h2>
      <p class="bantu">Saat menyala, pengunjung melihat halaman pemeliharaan. Kamu menerima tautan rahasia sekali tampil agar tetap bisa masuk. Matikan sesudah perbaikan selesai.</p>
    </div>
  </div>
  @if($kesehatan['pemeliharaan'])
    <details class="aksi-detail">
      <summary>Matikan mode pemeliharaan</summary>
      <form class="form-aksi form-admin-rapi" method="post" action="/admin/sistem/pemeliharaan">
        @csrf
        <input type="hidden" name="aksi" value="matikan">
        <label>Alasan, tercatat di audit
          <input type="text" name="alasan" required minlength="5" maxlength="300">
        </label>
        <label class="cek">
          <input type="checkbox" name="konfirmasi" value="1" required>
          <span>Web dibuka lagi untuk semua pengunjung sekarang.</span>
        </label>
        <div><button type="submit" class="tombol primer">Matikan pemeliharaan</button></div>
      </form>
    </details>
  @else
    <details class="aksi-detail">
      <summary>Nyalakan mode pemeliharaan</summary>
      <form class="form-aksi form-admin-rapi" method="post" action="/admin/sistem/pemeliharaan">
        @csrf
        <input type="hidden" name="aksi" value="nyalakan">
        <label>Alasan, tercatat di audit
          <input type="text" name="alasan" required minlength="5" maxlength="300">
        </label>
        <label class="cek">
          <input type="checkbox" name="konfirmasi" value="1" required>
          <span>Saya paham pengunjung akan melihat halaman pemeliharaan sampai mode ini dimatikan.</span>
        </label>
        <div><button type="submit" class="tombol bahaya">Nyalakan pemeliharaan</button></div>
      </form>
    </details>
  @endif
  <form class="form-aksi form-admin-rapi pemeliharaan-jadwal" method="post" action="/admin/sistem/jadwal" style="margin-top:16px">
    @csrf
    <input type="hidden" name="bagian" value="pemeliharaan">
    <label>Mulai pemeliharaan terjadwal, roda tanggal dan jam
      <span class="roda-jadwal" data-roda="pemeliharaan_mulai" data-awal="{{ $jadwalPemeliharaan['mulai'] ?? '' }}" data-geser-jam="1" @if(empty($jadwalPemeliharaan['mulai'])) data-roda-opsional="1" @endif></span>
    </label>
    <label>Selesai pemeliharaan terjadwal, roda tanggal dan jam
      <span class="roda-jadwal" data-roda="pemeliharaan_selesai" data-awal="{{ $jadwalPemeliharaan['selesai'] ?? '' }}" data-geser-jam="3" @if(empty($jadwalPemeliharaan['selesai'])) data-roda-opsional="1" @endif></span>
    </label>
    @if(!empty($jadwalPemeliharaan['mulai']))
      <label class="cek" style="grid-column:1/-1"><input type="checkbox" name="kosongkan_jadwal" value="1"><span>Kosongkan jadwal pemeliharaan dan nonaktifkan pengumuman otomatisnya</span></label>
    @endif
    @if(!empty($jadwalPemeliharaan['mulai']))
      <p class="ket" style="grid-column:1/-1">Jadwal tersimpan: {{ $jadwalPemeliharaan['mulai'] }} sampai {{ $jadwalPemeliharaan['selesai'] ?: 'tanpa batas' }}. Pengumuman pemeliharaan sudah diterbitkan otomatis.</p>
    @endif
    <label class="cek"><input type="checkbox" name="konfirmasi" value="1" required><span>{{ !empty($jadwalPemeliharaan['mulai']) ? 'Simpan jadwal pemeliharaan ini, atau kosongkan bila centang kosongkan dipilih.' : 'Jadwalkan pemeliharaan dan terbitkan pengumuman otomatis ke semua pengguna. Roda yang belum dipilih berarti tidak ada jadwal.' }}</span></label>
    <div><button type="submit" class="tombol primer">Simpan jadwal pemeliharaan</button></div>
  </form>
</section>
@endif

@if($utama)
<section class="kartu" data-lipat="tutup">
  <div class="kepala">
    <div class="judul">
      <h2>Kata terlarang</h2>
      <p class="bantu">Satu kata atau frasa per baris. Laporan yang mengandungnya ditandai spam dan skor risikonya naik. Tidak menghapus konten otomatis, keputusan tetap manusia.</p>
    </div>
  </div>
  <form class="form-aksi form-admin-rapi" method="post" action="/admin/sistem/kata-terlarang" style="margin-top:16px">
    @csrf
    <div class="chip-kata" id="chip-kata"></div>
    <label>Tambah kata atau frasa
      <span style="display:flex;gap:8px">
        <input type="text" id="kata-baru" placeholder="contoh: judi online" style="flex:1;min-width:0">
        <button type="button" class="tombol" id="tambah-kata">Tambah</button>
      </span>
      <span style="font-size:12px;color:var(--redup)"><span id="jumlah-kata">0</span> kata terlarang. Tekan × pada chip untuk menghapus.</span>
    </label>
    <label>Daftar kata terlarang, satu per baris
      <textarea name="daftar" id="daftar-kata" rows="6" maxlength="4000" placeholder="contoh: judi online">{{ implode("\n", $kataTerlarang) }}</textarea>
    </label>
    <label class="cek">
      <input type="checkbox" name="konfirmasi" value="1" required>
      <span>Daftar ini dipakai saringan antrean moderasi mulai sekarang.</span>
    </label>
    <div><button type="submit" class="tombol primer">Simpan kata terlarang</button></div>
  </form>
</section>
@endif
<script>
(function(){
  var area=document.getElementById('daftar-kata');if(!area)return;
  var wadah=document.getElementById('chip-kata'),jumlah=document.getElementById('jumlah-kata');
  function daftar(){return area.value.split(/\n/).map(function(x){return x.trim();}).filter(Boolean);}
  function gambar(){
    var kata=daftar();wadah.innerHTML='';jumlah.textContent=kata.length;
    kata.forEach(function(k,i){
      var chip=document.createElement('span');chip.className='chip';
      chip.appendChild(document.createTextNode(k));
      var hapus=document.createElement('button');hapus.type='button';hapus.textContent='×';hapus.setAttribute('aria-label','Hapus kata '+k);
      hapus.addEventListener('click',function(){var d=daftar();d.splice(i,1);area.value=d.join('\n');gambar();});
      chip.appendChild(hapus);wadah.appendChild(chip);
    });
  }
  function tambah(){
    var input=document.getElementById('kata-baru');var k=input.value.trim().toLowerCase();
    if(k.length<2)return;
    var d=daftar();if(d.indexOf(k)===-1)d.push(k);
    area.value=d.join('\n');input.value='';gambar();input.focus();
  }
  document.getElementById('tambah-kata').addEventListener('click',tambah);
  document.getElementById('kata-baru').addEventListener('keydown',function(e){if(e.key==='Enter'){e.preventDefault();tambah();}});
  area.addEventListener('input',gambar);gambar();
})();
</script>
@endsection
