@extends('layouts.admin')
@section('judul', 'AI Admin')
@section('isi')
<span class="eyebrow">AI admin khusus</span>
<h1>Ringkasan dan usul tindakan</h1>
<p class="subjudul">
  AI hanya membaca agregat anonim dari server, tanpa nama, email, nomor, alamat, harga lantai, atau modal.
  AI tidak pernah mengeksekusi. Setiap tindakan tetap lewat formulir alasan dan konfirmasi manusia.
</p>


<div class="kartu-grid-rapi ai-atas-grid">
<section class="kartu" style="background:linear-gradient(135deg,var(--kartu),var(--langit-lembut))">
  <div style="display:flex;gap:22px;flex-wrap:wrap;align-items:center">
    <img src="/images/raka/raka-bundaran.gif" alt="Raka, AI admin LapakPilot" style="width:132px;height:132px;border-radius:999px;object-fit:cover;background:#bae6fd;border:3px solid var(--garis);flex:none" onerror="this.onerror=null;this.src='/images/raka/raka-bundaran.jpg'">
    <div style="flex:1;min-width:min(240px,100%)">
      <span class="eyebrow">Profil Raka</span>
      <h2 style="font-size:24px;margin-top:10px">Raka, AI Admin Platform</h2>
      <p class="bantu" style="font-size:14px;line-height:1.7;margin-top:8px;color:var(--redup)">
        Raka merangkum laporan, sengketa, anomali, dan kesehatan sambungan dari agregat anonim,
        lalu mengusulkan tindakan. Raka tidak pernah mengeksekusi, tidak memegang uang,
        tidak mengubah harga, stok, atau pesanan, dan tidak membaca nama, email, nomor, alamat,
        harga lantai, atau modal. Eksekusi selalu admin manusia lewat alasan dan konfirmasi.
      </p>
      <div class="aksi-baris">
        <a class="tombol primer" href="/admin/ai/chat">Chat dengan Raka</a>
        <a class="tombol" href="/admin/moderasi">Antrean prioritas</a>
        <a class="tombol" href="/admin/sistem">Kesehatan sistem</a>
      </div>
    </div>
  </div>
</section>

<details class="kartu prioritas-lipat" open>
  <summary><div class="judul"><h2>Ringkasan prioritas hari ini</h2>
  <p class="bantu">Angka langsung dari server, agregat anonim.</p></div></summary>
  <div class="baris"><div class="isi"><div class="nama">Laporan menunggu</div><div class="ket">{{ $agregat['disertakan']['laporan'] ? $agregat['laporan']['target_berulang'] . ' target berulang' : 'Sumber laporan mati' }}</div></div><span class="badge kuat">{{ $agregat['disertakan']['laporan'] ? $agregat['laporan']['menunggu'] : 'Mati' }}</span></div>
  <div class="baris"><div class="isi"><div class="nama">Sengketa terbuka</div><div class="ket">{{ $agregat['disertakan']['sengketa'] ? 'Nominal Rp' . number_format($agregat['sengketa']['nominal_total'], 0, ',', '.') : 'Sumber sengketa mati' }}</div></div><span class="badge kuat">{{ $agregat['disertakan']['sengketa'] ? $agregat['sengketa']['terbuka'] : 'Mati' }}</span></div>
  <div class="baris"><div class="isi"><div class="nama">Refund menunggu toko</div><div class="ket">{{ $agregat['disertakan']['sengketa'] ? $agregat['sengketa']['menunggu_lebih_3_hari'] . ' lebih dari 3 hari' : 'Sumber sengketa mati' }}</div></div><span class="badge">{{ $agregat['disertakan']['sengketa'] ? $agregat['sengketa']['refund_menunggu'] : 'Mati' }}</span></div>
  <div class="baris"><div class="isi"><div class="nama">Sambungan perlu perhatian</div><div class="ket">{{ $agregat['disertakan']['pantau'] ? $agregat['pantau']['antrean_gagal'] . ' antrean gagal' : 'Sumber pantau mati' }}</div></div><span class="badge">{{ $agregat['disertakan']['pantau'] ? $agregat['pantau']['sambungan_bermasalah'] : 'Mati' }}</span></div>
  <div class="aksi-baris"><a class="tombol primer" href="/admin/moderasi">Buka antrean prioritas</a></div>
</details>
</div>

<section class="kartu">
  <div class="kepala"><div class="judul"><h2>Sumber agregat Raka</h2>
  <p class="bantu">Sumber yang dimatikan atau tanpa izin tab tampil Mati, bukan nol palsu.</p></div></div>
  <div class="deret-chip" style="margin-top:14px">
    <span class="badge {{ $agregat['disertakan']['laporan'] ? 'hijau' : 'kuat' }}">Sumber laporan: {{ $agregat['disertakan']['laporan'] ? 'Aktif' : 'Mati' }}</span>
    <span class="badge {{ $agregat['disertakan']['sengketa'] ? 'hijau' : 'kuat' }}">Sumber sengketa: {{ $agregat['disertakan']['sengketa'] ? 'Aktif' : 'Mati' }}</span>
    <span class="badge {{ $agregat['disertakan']['pantau'] ? 'hijau' : 'kuat' }}">Sumber pantau: {{ $agregat['disertakan']['pantau'] ? 'Aktif' : 'Mati' }}</span>
  </div>
  @if(!empty($peringatanRaka))
    <div class="kabar gagal" role="status"><strong>Peringatan ambang:</strong> {{ implode(' ', $peringatanRaka) }} Raka hanya menandai, tidak mengeksekusi.</div>
  @endif
  @php $enRaka = session('admin_bahasa', 'id') === 'en'; @endphp
  <p class="ket" style="margin-top:12px">{{ $enRaka ? 'Your thresholds: disputes' : 'Ambangmu: sengketa' }} {{ $ambangRaka['ambang_sengketa'] }}, {{ $enRaka ? 'moderation' : 'moderasi' }} {{ $ambangRaka['ambang_moderasi'] }}. {{ $enRaka ? 'Automatic morning briefing' : 'Briefing pagi otomatis' }} {{ $ambangRaka['briefing_aktif'] ? ($enRaka ? 'active at 07.00' : 'aktif 07.00') : ($enRaka ? 'off' : 'mati') }}.</p>
</section>

@if(auth()->user()?->pengelolaUtama())
<section class="kartu" data-lipat="tutup">
  <div class="kepala">
    <div class="judul">
      <h2>Pengaturan Raka</h2>
      <p class="bantu">Matikan Raka atau batasi data agregat yang boleh dirangkum. Batasan konfirmasi manusia tidak bisa dimatikan.</p>
    </div>
    <span class="badge {{ $pengaturanRaka['aktif'] ? 'hijau' : 'kuat' }}">{{ $pengaturanRaka['aktif'] ? 'Raka aktif' : 'Raka mati' }}</span>
  </div>
  <form class="form-aksi form-admin-rapi pengaturan-raka-form" method="post" action="/admin/ai/pengaturan" style="margin-top:16px">
    @csrf
    <label class="cek"><input type="checkbox" name="aktif" value="1" {{ $pengaturanRaka['aktif'] ? 'checked' : '' }}><span>Raka aktif</span></label>
    <label class="cek"><input type="checkbox" name="sertakan_laporan" value="1" {{ $pengaturanRaka['sertakan_laporan'] ? 'checked' : '' }}><span>Sertakan agregat laporan</span></label>
    <label class="cek"><input type="checkbox" name="sertakan_sengketa" value="1" {{ $pengaturanRaka['sertakan_sengketa'] ? 'checked' : '' }}><span>Sertakan agregat sengketa</span></label>
    <label class="cek"><input type="checkbox" name="sertakan_pantau" value="1" {{ $pengaturanRaka['sertakan_pantau'] ? 'checked' : '' }}><span>Sertakan agregat pantau sambungan dan error</span></label>
    <label>Gaya jawaban
      <select name="gaya" style="width:100%;font:inherit;font-size:14px;color:var(--ink);background:var(--isian);border:1px solid var(--garis);border-radius:12px;padding:11px 14px">
        <option value="singkat" {{ $pengaturanRaka['gaya'] === 'singkat' ? 'selected' : '' }}>Singkat</option>
        <option value="detail" {{ $pengaturanRaka['gaya'] === 'detail' ? 'selected' : '' }}>Detail</option>
      </select>
    </label>
    <label class="cek"><input type="checkbox" name="konfirmasi" value="1" required><span>Saya paham Raka tetap hanya ringkas dan usul, eksekusi konfirmasi manusia.</span></label>
    <div><button type="submit" class="tombol primer">Simpan pengaturan Raka</button></div>
  </form>
</section>
@endif

<section class="statistik">
  <a class="stat" href="/admin/moderasi">
    <div class="angka">{{ $agregat['disertakan']['laporan'] ? $agregat['laporan']['menunggu'] : 'Mati' }}</div>
    <div class="label">Laporan menunggu</div>
    <div class="label">{{ $agregat['disertakan']['laporan'] ? $agregat['laporan']['target_berulang'] . ' target berulang' : 'Sumber laporan Mati' }}</div>
  </a>
  <a class="stat" href="/admin/sengketa">
    <div class="angka">{{ $agregat['disertakan']['sengketa'] ? $agregat['sengketa']['terbuka'] : 'Mati' }}</div>
    <div class="label">Sengketa terbuka</div>
    <div class="label">{{ $agregat['disertakan']['sengketa'] ? 'Nominal Rp' . number_format($agregat['sengketa']['nominal_total'], 0, ',', '.') : 'Sumber sengketa Mati' }}</div>
  </a>
  <a class="stat" href="/admin/sengketa?saring=menunggu">
    <div class="angka">{{ $agregat['disertakan']['sengketa'] ? $agregat['sengketa']['refund_menunggu'] : 'Mati' }}</div>
    <div class="label">Refund menunggu toko</div>
    <div class="label">{{ $agregat['disertakan']['sengketa'] ? $agregat['sengketa']['menunggu_lebih_3_hari'] . ' lebih dari 3 hari' : 'Sumber sengketa Mati' }}</div>
  </a>
  <a class="stat" href="/admin/pantau">
    <div class="angka">{{ $agregat['disertakan']['pantau'] ? $agregat['pantau']['sambungan_bermasalah'] : 'Mati' }}</div>
    <div class="label">Sambungan perlu perhatian</div>
    <div class="label">{{ $agregat['disertakan']['pantau'] ? $agregat['pantau']['antrean_gagal'] . ' antrean gagal' : 'Sumber pantau Mati' }}</div>
  </a>
</section>

<section class="kartu">
  <div class="kepala">
    <div class="judul">
      <h2>Ringkasan keadaan</h2>
      <p class="bantu">Angka dari server, kalimat diringkas AI bila kunci tersedia.</p>
    </div>
    <form method="post" action="/admin/ai/ringkas">
      @csrf
      <button type="submit" class="tombol primer">Ringkas sekarang</button>
    </form>
  </div>
  @if($ringkasan)
    <p style="margin-top:16px;font-size:14.5px;line-height:1.75;color:var(--teks)">{{ $ringkasan }}</p>
    <p class="ket" style="margin-top:10px;font-size:12.5px;color:var(--redup)">
      {{ $mesin === 'ai' ? 'Diringkas AI dari agregat anonim.' : 'Mesin lokal aktif karena kunci AI belum tersedia atau model tidak menjawab. Angka tetap dari server.' }}
    </p>
  @else
    <p class="kosong">Tekan Ringkas sekarang untuk ringkasan laporan, sengketa, dan anomali terbaru.</p>
  @endif
</section>

<section class="kartu">
  <div class="kepala">
    <div class="judul">
      <h2>Anomali dari aturan server</h2>
      <p class="bantu">Bukan tebakan model, dihitung dari data menunggu dan kegagalan.</p>
    </div>
  </div>
  <div class="daftar-scroll daftar-dalam-scroll" tabindex="0" aria-label="Daftar anomali, dapat digulir">
  @forelse($anomali as $item)
    <div class="baris">
      <div class="isi">
        <div class="nama" style="white-space:normal">{{ $item }}</div>
      </div>
      <span class="badge kuat">Periksa</span>
    </div>
  @empty
    <p class="kosong">Tidak ada anomali. Laporan, sengketa, dan sambungan dalam batas wajar.</p>
  @endforelse
  </div>
</section>

<section class="kartu">
  <div class="kepala">
    <div class="judul">
      <h2>Usul tindakan</h2>
      <p class="bantu">Usul saja. Eksekusi selalu kamu yang memutuskan lewat konfirmasi.</p>
    </div>
  </div>
  <div class="daftar-scroll daftar-dalam-scroll" tabindex="0" aria-label="Daftar usul tindakan, dapat digulir">
  @foreach($usul as $item)
    <div class="baris">
      <div class="isi">
        <div class="nama" style="white-space:normal">{{ $item['teks'] }}</div>
      </div>
      <a class="aksi" href="{{ $item['url'] }}">{{ $item['label'] }}</a>
    </div>
  @endforeach
  </div>
</section>
@endsection
