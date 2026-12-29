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

<section class="kartu">
  <div class="kepala">
    <div class="judul">
      <h2>Antrean gagal</h2>
      <p class="bantu">Ulangi sesudah penyebabnya beres, atau hapus bila sudah tidak relevan. Detail teknis hanya di log server.</p>
    </div>
  </div>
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
      @include('admin._form-aksi', ['label' => 'Ulangi antrean', 'url' => '/admin/sistem/antrean/' . $item->id . '/ulang', 'bahaya' => false])
      @include('admin._form-aksi', ['label' => 'Hapus antrean gagal', 'url' => '/admin/sistem/antrean/' . $item->id . '/hapus'])
    </div>
    @endif
  @empty
    <p class="kosong">Tidak ada antrean gagal. Proses latar berjalan.</p>
  @endforelse
</section>

@if($utama)
<section class="kartu" data-lipat="tutup">
  <div class="kepala">
    <div class="judul">
      <h2>Backup database</h2>
      <p class="bantu">Backup privat di server, hanya Pengelola Utama yang bisa membuat dan mengunduh. Unduhan dibatasi 5 kali per 10 menit dan tercatat di audit.</p>
    </div>
  </div>
  @include('admin._form-aksi', ['label' => 'Buat backup sekarang', 'url' => '/admin/sistem/backup', 'bahaya' => false])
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
      <form class="form-aksi" method="post" action="/admin/sistem/pemeliharaan">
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
      <form class="form-aksi" method="post" action="/admin/sistem/pemeliharaan">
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
  <form class="form-aksi" method="post" action="/admin/sistem/kata-terlarang" style="margin-top:16px">
    @csrf
    <label>Daftar kata terlarang
      <textarea name="daftar" rows="6" maxlength="4000" style="width:100%;font:inherit;font-size:14px;color:var(--ink);background:var(--isian);border:1px solid var(--garis);border-radius:12px;padding:11px 14px;outline:none" placeholder="contoh: judi online">{{ implode("\n", $kataTerlarang) }}</textarea>
    </label>
    <label class="cek">
      <input type="checkbox" name="konfirmasi" value="1" required>
      <span>Daftar ini dipakai saringan antrean moderasi mulai sekarang.</span>
    </label>
    <div><button type="submit" class="tombol primer">Simpan kata terlarang</button></div>
  </form>
</section>
@endif
@endsection
