@extends('layouts.admin')
@section('judul', 'Operasional Platform')
@section('isi')
<span class="eyebrow">Operasional</span>
<h1>Operasional platform</h1>
<p class="subjudul">Banding, kategori, banner terjadwal, kupon platform, analitik, log keamanan, persetujuan dua admin, template, daftar pantau, catatan internal, penugasan dan SLA, ekspor terjadwal, webhook aman, API admin, dan simulasi dampak.</p>

<section class="statistik">
  <div class="stat"><div class="angka">{{ $bandingMenunggu ?? $banding->where('status', 'menunggu')->count() }}</div><div class="label">Banding menunggu</div></div>
  <div class="stat"><div class="angka">{{ $sla['lewat'] }}</div><div class="label">Laporan lewat SLA</div><div class="label">{{ $sla['belum_ditugaskan'] }} belum ditugaskan</div></div>
  <div class="stat"><div class="angka">{{ $sla['ditugaskan_saya'] }}</div><div class="label">Kasus ditugaskan ke kamu</div></div>
  <div class="stat"><div class="angka">{{ $persetujuanMenunggu ?? $persetujuan->where('status', 'menunggu')->count() }}</div><div class="label">Persetujuan dua admin menunggu</div></div>
</section>

<div class="kartu-grid-rapi operasional-grid">
<section class="kartu">
  <div class="kepala"><div class="judul"><h2>Analitik 14 hari</h2><p class="bantu">Laporan, pengguna, toko, dan produk baru per hari dari server.</p></div></div>
  <div class="daftar-scroll analitik-scroll" tabindex="0" aria-label="Grafik analitik 14 hari, dapat digulir">
  @foreach(['laporan' => 'Laporan', 'pengguna' => 'Pengguna baru', 'toko' => 'Toko baru', 'produk' => 'Produk baru'] as $kunci => $label)
    <div class="baris">
      <div class="isi">
        <div class="nama">{{ $label }}</div>
        <div style="display:flex;gap:3px;align-items:flex-end;height:64px;margin-top:10px;border-bottom:1px solid var(--garis)">
          @foreach($analitik[$kunci] as $indeksHari => $nilai)
            <span title="{{ now()->subDays(13 - $indeksHari)->translatedFormat('d M') }}: {{ $nilai }}" style="flex:1;background:linear-gradient(180deg,#7dd3fc,var(--biru));border-radius:5px 5px 0 0;height:{{ max(6, min(64, 6 + $nilai * 8)) }}px;opacity:{{ $nilai ? 1 : .25 }}"></span>
          @endforeach
        </div>
        <div style="display:flex;justify-content:space-between;font-size:11px;font-weight:750;color:var(--redup);margin-top:6px">
          <span>{{ now()->subDays(13)->translatedFormat('d M') }}</span><span>{{ now()->subDays(7)->translatedFormat('d M') }}</span><span>Hari ini</span>
        </div>
      </div>
      <span class="badge">{{ $analitik[$kunci]->sum() }} total</span>
    </div>
  @endforeach
  </div>
</section>

<section class="kartu">
  <div class="kepala"><div class="judul"><h2>Simulasi dampak moderasi</h2><p class="bantu">Lihat dampak sebelum eksekusi. Simulasi tidak mengubah data apa pun.</p></div></div>
  <form class="form-aksi form-admin-rapi" method="post" action="/admin/operasional/simulasi" style="margin-top:16px">
    @csrf
    <label>Tindakan
      <select name="aksi" style="width:100%;font:inherit;font-size:14px;color:var(--ink);background:var(--isian);border:1px solid var(--garis);border-radius:12px;padding:11px 14px">
        <option value="bekukan_toko">Bekukan toko</option>
        <option value="sembunyikan_produk">Sembunyikan produk</option>
        <option value="batasi_pengguna">Batasi pengguna</option>
      </select>
    </label>
    <label>ID target
      <input type="number" name="target_id" required min="1">
    </label>
    <div><button type="submit" class="tombol primer">Simulasikan dampak</button></div>
  </form>
  @if(session('simulasi'))
    <div class="catatan">{{ session('simulasi') }}</div>
  @endif
</section>

<section class="kartu">
  <div class="kepala"><div class="judul"><h2>Banding moderasi</h2><p class="bantu">Terima banding memulihkan toko, produk, atau akun. Tolak mempertahankan tindakan.</p></div></div>
  <div class="saring">
    <a href="/admin/operasional?status_banding=semua" class="{{ ($statusBanding ?? 'semua') === 'semua' ? 'aktif' : '' }}">Semua banding</a>
    <a href="/admin/operasional?status_banding=menunggu" class="{{ ($statusBanding ?? '') === 'menunggu' ? 'aktif' : '' }}">Menunggu</a>
    <a href="/admin/operasional?status_banding=diterima" class="{{ ($statusBanding ?? '') === 'diterima' ? 'aktif' : '' }}">Diterima</a>
    <a href="/admin/operasional?status_banding=ditolak" class="{{ ($statusBanding ?? '') === 'ditolak' ? 'aktif' : '' }}">Ditolak</a>
  </div>
  <div class="daftar-scroll daftar-dalam-scroll" tabindex="0" aria-label="Daftar banding, dapat digulir">
  @forelse($banding as $item)
    <article class="laporan">
      <div class="laporan-atas">
        <span class="badge kuat">{{ ucfirst($item->jenis) }}</span>
        <span class="badge">{{ ucfirst($item->status) }}</span>
        <span class="waktu">{{ $item->created_at?->diffForHumans() }}</span>
      </div>
      <div class="isi">{{ $item->namaTarget() }}</div>
      <p class="ket">Pengaju {{ $item->pengguna?->name }} · {{ $item->alasan }}
        @if($item->keputusan)<br>Keputusan: {{ $item->keputusan }}@endif
      </p>
      @if($item->status === 'menunggu')
        @foreach(['terima' => 'Terima banding dan pulihkan', 'tolak' => 'Tolak banding'] as $nilai => $label)
          <details class="aksi-detail">
            <summary>{{ $label }}</summary>
            <form class="form-aksi form-admin-rapi" method="post" action="/admin/operasional/banding/{{ $item->id }}/putuskan">
              @csrf
              <input type="hidden" name="keputusan" value="{{ $nilai }}">
              <label>Alasan keputusan<input type="text" name="alasan" required minlength="5" maxlength="300"></label>
              <label class="cek"><input type="checkbox" name="konfirmasi" value="1" required><span>Saya sudah meninjau banding ini.</span></label>
              <div><button type="submit" class="tombol primer">{{ $label }}</button></div>
            </form>
          </details>
        @endforeach
      @endif
    </article>
  @empty
    <p class="kosong">Belum ada banding masuk.</p>
  @endforelse
  </div>
  @if(method_exists($banding, 'links')){{ $banding->links() }}@endif
</section>

<section class="kartu">
  <div class="kepala"><div class="judul"><h2>Persetujuan dua admin</h2><p class="bantu">Tindakan sensitif dieksekusi admin kedua, bukan peminta sendiri.</p></div>
    <span class="badge {{ $duaAdmin ? 'hijau' : '' }}">{{ $duaAdmin ? 'Aktif' : 'Mati' }}</span>
  </div>
  @if(auth()->user()?->pengelolaUtama())
    <form class="form-aksi form-admin-rapi" method="post" action="/admin/operasional/dua-admin" style="margin-top:16px">
      @csrf
      <label class="cek"><input type="checkbox" name="aktif" value="1" {{ $duaAdmin ? 'checked' : '' }}><span>Wajib dua admin untuk bekukan toko dan batasi akun</span></label>
      <label class="cek"><input type="checkbox" name="konfirmasi" value="1" required><span>Pengaturan ini berlaku sekarang.</span></label>
      <div><button type="submit" class="tombol primer">Simpan</button></div>
    </form>
  @endif
  <div class="daftar-scroll daftar-dalam-scroll" tabindex="0" aria-label="Daftar persetujuan, dapat digulir">
  @forelse($persetujuan as $item)
    <article class="laporan">
      <div class="laporan-atas"><span class="badge kuat">{{ ucfirst($item->status) }}</span><span class="waktu">{{ $item->created_at?->diffForHumans() }}</span></div>
      <div class="isi">{{ $item->label }}</div>
      <p class="ket">Diminta {{ $item->peminta?->name }} · {{ $item->alasan }}</p>
      @if($item->status === 'menunggu' && $item->diminta_oleh !== auth()->id())
        @foreach(['setujui' => 'Setujui dan eksekusi', 'tolak' => 'Tolak'] as $nilai => $label)
          <details class="aksi-detail"><summary>{{ $label }}</summary>
            <form class="form-aksi form-admin-rapi" method="post" action="/admin/operasional/persetujuan/{{ $item->id }}/putuskan">
              @csrf<input type="hidden" name="keputusan" value="{{ $nilai }}">
              <label>Alasan<input type="text" name="alasan" required minlength="5" maxlength="300"></label>
              <label class="cek"><input type="checkbox" name="konfirmasi" value="1" required><span>Saya admin kedua dan sudah meninjau.</span></label>
              <div><button type="submit" class="tombol primer">{{ $label }}</button></div>
            </form>
          </details>
        @endforeach
      @endif
    </article>
  @empty
    <p class="kosong">Belum ada permintaan persetujuan dua admin.</p>
  @endforelse
  </div>
  @if(method_exists($persetujuan, 'links')){{ $persetujuan->links() }}@endif
</section>

@if(auth()->user()?->pengelolaUtama())
<section class="kartu">
  <div class="kepala"><div class="judul"><h2>Kupon platform</h2><p class="bantu">Berlaku semua toko, dipakai pembeli di checkout, kuota atomik server.</p></div></div>
  <form class="form-aksi form-admin-rapi" method="post" action="/admin/operasional/kupon-platform" style="margin-top:16px">
    @csrf
    <label>Kode kupon<input type="text" name="kode" required maxlength="30" placeholder="PILOT10"></label>
    <label>Jenis
      <select name="jenis" style="width:100%;font:inherit;font-size:14px;color:var(--ink);background:var(--isian);border:1px solid var(--garis);border-radius:12px;padding:11px 14px">
        <option value="persen">Persen</option><option value="nominal">Nominal rupiah</option>
      </select>
    </label>
    <label>Nilai<input type="number" name="nilai" required min="1"></label>
    <label>Min. belanja<input type="number" name="min_belanja" min="0" value="0"></label>
    <label>Kuota total, kosongkan tanpa batas<input type="number" name="kuota_total" min="1"></label>
    <label>Berlaku sampai, roda tanggal jam<span class="roda-jadwal" data-roda="berlaku_sampai" data-geser-hari="30"></span><span style="font-size:12px;color:var(--redup)">Bawaan 30 hari dari sekarang, geser roda untuk mengubah.</span></label>
    <label class="cek"><input type="checkbox" name="konfirmasi" value="1" required><span>Kupon platform diterbitkan sekarang.</span></label>
    <div><button type="submit" class="tombol primer">Buat kupon platform</button></div>
  </form>
  <div class="daftar-scroll daftar-dalam-scroll" tabindex="0" aria-label="Daftar kupon platform, dapat digulir">
  @forelse($kuponPlatform as $kupon)
    <div class="baris">
      <div class="isi"><div class="nama">{{ $kupon->kode }} · {{ $kupon->jenisLabel() }}</div>
      <div class="ket">{{ $kupon->statusLabel() }} · terpakai {{ $kupon->terpakai_count }} · min. Rp{{ number_format($kupon->min_belanja, 0, ',', '.') }}</div></div>
      <span class="badge">{{ $kupon->aktif ? 'Aktif' : 'Mati' }}</span>
    </div>
    @include('admin._form-aksi', ['label' => $kupon->aktif ? 'Nonaktifkan kupon' : 'Aktifkan kupon', 'url' => '/admin/operasional/kupon-platform/' . $kupon->id . '/saklar', 'bahaya' => false])
  @empty
    <p class="kosong">Belum ada kupon platform.</p>
  @endforelse
  </div>
</section>
@endif

@if(auth()->user()?->pengelolaUtama())
<section class="kartu">
  <div class="kepala"><div class="judul"><h2>Kategori produk</h2><p class="bantu">Ganti atau gabung nama kategori semua produk sekaligus.</p></div>
    <a class="aksi" href="/admin/pengumuman">Banner dan jadwal pengumuman</a>
  </div>
  <div class="daftar-scroll daftar-dalam-scroll" tabindex="0" aria-label="Daftar kategori produk, dapat digulir">
  @forelse($kategori as $item)
    <div class="baris"><div class="isi"><div class="nama">{{ $item->category }}</div></div><span class="badge">{{ $item->jumlah }} produk</span></div>
  @empty
    <p class="kosong">Belum ada kategori produk.</p>
  @endforelse
  </div>
  <form class="form-aksi form-admin-rapi" method="post" action="/admin/operasional/kategori" style="margin-top:16px">
    @csrf
    <label>Dari kategori<input type="text" name="dari" required maxlength="80"></label>
    <label>Menjadi kategori<input type="text" name="ke" required maxlength="80"></label>
    <label class="cek"><input type="checkbox" name="konfirmasi" value="1" required><span>Semua produk kategori lama diganti.</span></label>
    <div><button type="submit" class="tombol primer">Ganti kategori</button></div>
  </form>
</section>
@endif

<section class="kartu">
  <div class="kepala"><div class="judul"><h2>Template moderasi, daftar pantau, catatan internal</h2><p class="bantu">Template tampil di kartu laporan. Pantau dan catatan hanya terlihat admin.</p></div></div>
  <form class="form-aksi form-admin-rapi" method="post" action="/admin/operasional/template" style="margin-top:16px">
    @csrf
    <label>Template alasan, satu per baris
      <textarea name="daftar" rows="5" maxlength="4000" style="width:100%;font:inherit;font-size:14px;color:var(--ink);background:var(--isian);border:1px solid var(--garis);border-radius:12px;padding:11px 14px">{{ implode("\n", $template) }}</textarea>
    </label>
    <label class="cek"><input type="checkbox" name="konfirmasi" value="1" required><span>Template dipakai mulai sekarang.</span></label>
    <div><button type="submit" class="tombol primer">Simpan template</button></div>
  </form>
  <form class="form-aksi form-admin-rapi" method="post" action="/admin/operasional/pantau" style="margin-top:16px">
    @csrf
    <label>Jenis pantau
      <select name="jenis" style="width:100%;font:inherit;font-size:14px;color:var(--ink);background:var(--isian);border:1px solid var(--garis);border-radius:12px;padding:11px 14px">
        <option value="toko">Toko</option><option value="produk">Produk</option><option value="pengguna">Pengguna</option>
      </select>
    </label>
    <label>ID target<input type="number" name="target_id" required min="1"></label>
    <label>Catatan pantau<input type="text" name="catatan" required minlength="3" maxlength="300"></label>
    <label class="cek"><input type="checkbox" name="konfirmasi" value="1" required><span>Tambah ke daftar pantau.</span></label>
    <div><button type="submit" class="tombol">Tambah pantau</button></div>
  </form>
  <div class="daftar-scroll daftar-dalam-scroll daftar-pendek-scroll" tabindex="0" aria-label="Daftar pantau, dapat digulir">
  @foreach($pantau as $item)
    <div class="baris"><div class="isi"><div class="nama" style="white-space:normal">{{ ucfirst($item->jenis) }} #{{ $item->target_id }}</div><div class="ket">{{ $item->catatan }}</div></div></div>
    @include('admin._form-aksi', ['label' => 'Hapus pantau', 'url' => '/admin/operasional/pantau/' . $item->id . '/hapus', 'bahaya' => false])
  @endforeach
  </div>
  <form class="form-aksi form-admin-rapi" method="post" action="/admin/operasional/catatan" style="margin-top:16px">
    @csrf
    <label>Jenis catatan
      <select name="jenis" style="width:100%;font:inherit;font-size:14px;color:var(--ink);background:var(--isian);border:1px solid var(--garis);border-radius:12px;padding:11px 14px">
        <option value="laporan">Laporan</option><option value="toko">Toko</option><option value="produk">Produk</option><option value="pengguna">Pengguna</option>
      </select>
    </label>
    <label>ID target<input type="number" name="target_id" required min="1"></label>
    <label>Catatan internal<textarea name="isi" rows="3" required minlength="3" maxlength="1000" style="width:100%;font:inherit;font-size:14px;color:var(--ink);background:var(--isian);border:1px solid var(--garis);border-radius:12px;padding:11px 14px"></textarea></label>
    <div><button type="submit" class="tombol">Simpan catatan internal</button></div>
  </form>
  <div class="daftar-scroll daftar-dalam-scroll daftar-pendek-scroll" tabindex="0" aria-label="Daftar catatan internal, dapat digulir">
  @foreach($catatan as $item)
    <div class="baris"><div class="isi"><div class="nama" style="white-space:normal">{{ ucfirst($item->jenis) }} #{{ $item->target_id }} · {{ $item->admin?->name }}</div><div class="ket">{{ $item->isi }}</div></div></div>
  @endforeach
  </div>
  @if(method_exists($catatan, 'links')){{ $catatan->links() }}@endif
</section>

<section class="kartu">
  <div class="kepala"><div class="judul"><h2>Log keamanan</h2><p class="bantu">Masuk, verifikasi, dan peristiwa keamanan akun terbaru.</p></div></div>
  <div class="daftar-scroll daftar-dalam-scroll" tabindex="0" aria-label="Daftar log keamanan, dapat digulir">
  @forelse($logKeamanan as $log)
    <div class="baris">
      <div class="isi"><div class="nama" style="white-space:normal">{{ $log->jenis }}</div>
      <div class="ket">{{ $log->user?->name }} · {{ $log->created_at?->diffForHumans() }}</div></div>
    </div>
  @empty
    <p class="kosong">Belum ada log keamanan.</p>
  @endforelse
  </div>
  @if(method_exists($logKeamanan, 'links')){{ $logKeamanan->links() }}@endif
</section>

<section class="kartu">
  <div class="kepala"><div class="judul"><h2>Webhook, ekspor terjadwal, API admin</h2><p class="bantu">Webhook HTTPS bertanda tangan HMAC. API memakai token Bearer per admin, hanya baca dan simulasi.</p></div></div>
  @if(auth()->user()?->pengelolaUtama())
    <form class="form-aksi form-admin-rapi" method="post" action="/admin/operasional/webhook" style="margin-top:16px">
      @csrf
      <label style="grid-column:1/-1">URL webhook HTTPS, kosongkan untuk mematikan<input type="url" style="width:100%" name="url" maxlength="300" value="{{ $webhook['url'] ?? '' }}" placeholder="https://contoh.com/hook"></label>
      <label class="cek"><input type="checkbox" name="konfirmasi" value="1" required><span>Label tindakan audit dikirim bertanda tangan ke webhook ini.</span></label>
      <div><button type="submit" class="tombol primer">Simpan webhook</button></div>
    </form>
    <form class="form-aksi form-admin-rapi" method="post" action="/admin/operasional/ekspor-terjadwal" style="margin-top:16px">
      @csrf
      <label class="cek"><input type="checkbox" name="aktif" value="1" {{ ($eksporTerjadwal['aktif'] ?? false) ? 'checked' : '' }}><span>Ekspor audit terjadwal aktif</span></label>
      <label>Hari
        <select name="hari" required style="width:100%;font:inherit;font-size:14px;color:var(--ink);background:var(--isian);border:1px solid var(--garis);border-radius:12px;padding:11px 14px">
          @foreach(['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'] as $indeksHari => $namaHari)
            <option value="{{ $indeksHari }}" {{ ($eksporTerjadwal['hari'] ?? 1) == $indeksHari ? 'selected' : '' }}>{{ $namaHari }}</option>
          @endforeach
        </select>
      </label>
      <label class="roda-jam-label">Jam WIB, roda scroll
        <span class="roda-jam-ekspor">
          <select id="ekspor-jam" size="3" aria-label="Jam">
            @for($j=0;$j<24;$j++)<option value="{{ str_pad($j,2,'0',STR_PAD_LEFT) }}" {{ substr($eksporTerjadwal['jam'] ?? '07:00',0,2) == str_pad($j,2,'0',STR_PAD_LEFT) ? 'selected' : '' }}>{{ str_pad($j,2,'0',STR_PAD_LEFT) }}</option>@endfor
          </select>
          <span class="roda-jam-titik" aria-hidden="true">:</span><select id="ekspor-menit" size="3" aria-label="Menit">
            @for($m=0;$m<60;$m+=5)<option value="{{ str_pad($m,2,'0',STR_PAD_LEFT) }}" {{ substr($eksporTerjadwal['jam'] ?? '07:00',3,2) == str_pad($m,2,'0',STR_PAD_LEFT) ? 'selected' : '' }}>{{ str_pad($m,2,'0',STR_PAD_LEFT) }}</option>@endfor
          </select>
          <input type="hidden" name="jam" id="ekspor-jam-nilai" value="{{ $eksporTerjadwal['jam'] ?? '07:00' }}">
        </span>
      </label>
      <script>(function(){var j=document.getElementById('ekspor-jam'),m=document.getElementById('ekspor-menit'),v=document.getElementById('ekspor-jam-nilai');function u(){v.value=j.value+':'+m.value;}j.addEventListener('change',u);m.addEventListener('change',u);})();</script>
      <label>Email ringkasan<input type="email" name="email" value="{{ $eksporTerjadwal['email'] ?? '' }}"></label>
      <label class="cek"><input type="checkbox" name="konfirmasi" value="1" required><span>Jadwal ekspor disimpan.</span></label>
      <div><button type="submit" class="tombol primer">Simpan jadwal ekspor</button></div>
    </form>
  @endif
  @unless(auth()->user()?->pengelolaUtama())
    <p class="ket" style="margin-top:14px">Token API admin hanya dibuat dan dicabut Pengelola Utama, jadi formnya tidak ditampilkan untuk akunmu.</p>
  @endunless
  @if(auth()->user()?->pengelolaUtama())
  <div class="token-api-blok">
  <p class="ket token-api-status">
    Token saat ini: {{ auth()->user()->admin_api_token_hash ? 'aktif' : 'belum ada' }}
    @if(auth()->user()->admin_api_token_dibuat_pada) · dibuat {{ auth()->user()->admin_api_token_dibuat_pada->format('d M Y H:i') }} @endif
    @if(auth()->user()->admin_api_token_kedaluwarsa_pada) · kedaluwarsa {{ auth()->user()->admin_api_token_kedaluwarsa_pada->format('d M Y H:i') }} @endif
    @if(auth()->user()->admin_api_token_terakhir_dipakai_pada) · terakhir dipakai {{ auth()->user()->admin_api_token_terakhir_dipakai_pada->format('d M Y H:i') }} @endif
  </p>
  <form class="form-aksi form-admin-rapi" method="post" action="/admin/operasional/api-token" style="margin-top:16px">
    @csrf
    <p class="ket" style="font-size:13px;color:var(--redup);line-height:1.6">Token API adminmu untuk GET /api/admin/v1/ringkasan, laporan, sengketa, pantau, dan POST simulasi. Token lama langsung tidak berlaku sesudah dibuat ulang.</p>
    <label>Masa berlaku, hari<input type="number" name="masa_hari" min="1" max="365" value="90"></label>
    <label class="cek"><input type="checkbox" name="konfirmasi" value="1" required><span>Buat token API baru, tampil sekali.</span></label>
    <div><button type="submit" class="tombol">Buat token API admin</button></div>
  </form>
  @if(auth()->user()->admin_api_token_hash)
  <form class="form-aksi form-admin-rapi" method="post" action="/admin/operasional/api-token/cabut" style="margin-top:12px">
    @csrf
    <label class="cek"><input type="checkbox" name="konfirmasi" value="1" required><span>Cabut token API sekarang tanpa membuat baru.</span></label>
    <div><button type="submit" class="tombol bahaya">Cabut token API</button></div>
  </form>
  @endif
  </div>
  @endif
</section>
</div>
@endsection
