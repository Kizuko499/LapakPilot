@extends('layouts.admin')
@section('judul', 'AI Admin')
@section('isi')
<span class="eyebrow">AI admin khusus</span>
<h1>Ringkasan dan usul tindakan</h1>
<p class="subjudul">
  AI hanya membaca agregat anonim dari server, tanpa nama, email, nomor, alamat, harga lantai, atau modal.
  AI tidak pernah mengeksekusi. Setiap tindakan tetap lewat formulir alasan dan konfirmasi manusia.
</p>


<section class="kartu">
  <div style="display:flex;gap:22px;flex-wrap:wrap;align-items:center">
    <img src="/images/raka/raka-full.gif" alt="Raka, AI admin LapakPilot" style="width:min(190px,100%);border-radius:20px;background:#bae6fd" onerror="this.onerror=null;this.src='/images/raka/raka-full.jpg'">
    <div style="flex:1;min-width:240px">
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

@if(auth()->user()?->pengelolaUtama())
<section class="kartu" data-lipat="tutup">
  <div class="kepala">
    <div class="judul">
      <h2>Pengaturan Raka</h2>
      <p class="bantu">Matikan Raka atau batasi data agregat yang boleh dirangkum. Batasan konfirmasi manusia tidak bisa dimatikan.</p>
    </div>
    <span class="badge {{ $pengaturanRaka['aktif'] ? 'hijau' : 'kuat' }}">{{ $pengaturanRaka['aktif'] ? 'Raka aktif' : 'Raka mati' }}</span>
  </div>
  <form class="form-aksi" method="post" action="/admin/ai/pengaturan" style="margin-top:16px">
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
  <div class="stat">
    <div class="angka">{{ $agregat['laporan']['menunggu'] }}</div>
    <div class="label">Laporan menunggu</div>
    <div class="label">{{ $agregat['laporan']['target_berulang'] }} target berulang</div>
  </div>
  <div class="stat">
    <div class="angka">{{ $agregat['sengketa']['terbuka'] }}</div>
    <div class="label">Sengketa terbuka</div>
    <div class="label">Nominal Rp{{ number_format($agregat['sengketa']['nominal_total'], 0, ',', '.') }}</div>
  </div>
  <div class="stat">
    <div class="angka">{{ $agregat['sengketa']['refund_menunggu'] }}</div>
    <div class="label">Refund menunggu toko</div>
    <div class="label">{{ $agregat['sengketa']['menunggu_lebih_3_hari'] }} lebih dari 3 hari</div>
  </div>
  <div class="stat">
    <div class="angka">{{ $agregat['pantau']['sambungan_bermasalah'] }}</div>
    <div class="label">Sambungan perlu perhatian</div>
    <div class="label">{{ $agregat['pantau']['antrean_gagal'] }} antrean gagal</div>
  </div>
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
</section>

<section class="kartu">
  <div class="kepala">
    <div class="judul">
      <h2>Usul tindakan</h2>
      <p class="bantu">Usul saja. Eksekusi selalu kamu yang memutuskan lewat konfirmasi.</p>
    </div>
  </div>
  @foreach($usul as $item)
    <div class="baris">
      <div class="isi">
        <div class="nama" style="white-space:normal">{{ $item['teks'] }}</div>
      </div>
      <a class="aksi" href="{{ $item['url'] }}">{{ $item['label'] }}</a>
    </div>
  @endforeach
</section>
@endsection
