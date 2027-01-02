@extends('layouts.admin')
@section('judul', 'Pantau Sambungan dan Error')
@section('isi')
<span class="eyebrow">Pantau</span>
<h1>Sambungan dan error</h1>
<p class="subjudul">Keadaan sambungan semua toko dan error proses latar. Token dan kredensial tidak pernah ditampilkan di sini.</p>

<section class="kartu">
  <div class="kepala">
    <div class="judul">
      <h2>Sambungan per kanal</h2>
      <p class="bantu">Telegram, Discord, WhatsApp, Email, dan Google Drive semua toko.</p>
    </div>
  </div>
  <div class="daftar-scroll daftar-dalam-scroll" tabindex="0" aria-label="Daftar, dapat digulir">
  @forelse($perChannel as $baris)
    <div class="baris">
      <div class="isi">
        <div class="nama" style="text-transform:capitalize">{{ $baris->channel }}</div>
        <div class="ket">Status {{ str_replace('_', ' ', $baris->status) }}</div>
      </div>
      <span class="badge">{{ $baris->jumlah }} toko</span>
    </div>
  @empty
    <p class="kosong">Belum ada sambungan toko tercatat.</p>
  @endforelse
  </div>
</section>

<section class="kartu">
  <div class="kepala">
    <div class="judul">
      <h2>Sambungan perlu perhatian</h2>
      <p class="bantu">Belum terhubung, menunggu pasangan, atau bermasalah.</p>
    </div>
  </div>
  <div class="daftar-scroll daftar-dalam-scroll" tabindex="0" aria-label="Daftar, dapat digulir">
  @forelse($bermasalah as $sambungan)
    <div class="baris" style="flex-wrap:wrap">
      <div class="isi">
        <div class="nama" style="text-transform:capitalize">{{ $sambungan->channel }} · {{ $sambungan->store?->name }}</div>
        <div class="ket">
          Status {{ str_replace('_', ' ', $sambungan->status) }}
          · diperbarui {{ $sambungan->updated_at?->diffForHumans() }}
          @if($sambungan->terakhir_uji_pada)
            · terakhir uji {{ $sambungan->terakhir_uji_pada->diffForHumans() }}
          @endif
        </div>
      </div>
      <details class="rincian" style="flex-basis:100%">
        <summary>Detail sambungan</summary>
        <div class="rincian-isi"><dl class="rincian-grid">
          <div><dt>Kanal</dt><dd style="text-transform:capitalize">{{ $sambungan->channel }}</dd></div>
          <div><dt>Toko</dt><dd>{{ $sambungan->store?->name ?: 'Toko tidak ditemukan' }}</dd></div>
          <div><dt>Status</dt><dd>{{ str_replace('_', ' ', $sambungan->status) }}</dd></div>
          <div><dt>Diperbarui</dt><dd>{{ $sambungan->updated_at?->format('d M Y H:i') }}</dd></div>
          <div><dt>Terakhir uji</dt><dd>{{ $sambungan->terakhir_uji_pada?->format('d M Y H:i') ?: 'Belum pernah diuji' }}</dd></div>
        </dl></div>
      </details>
    </div>
  @empty
    <p class="kosong">Semua sambungan terhubung. Tidak ada yang perlu perhatian.</p>
  @endforelse
  </div>
</section>

<section class="kartu">
  <div class="kepala">
    <div class="judul">
      <h2>Error terakhir</h2>
      <p class="bantu">{{ $antreanGagal['jumlah'] }} proses antrean gagal tercatat.</p>
    </div>
  </div>
  <div class="daftar-scroll daftar-dalam-scroll" tabindex="0" aria-label="Daftar, dapat digulir">
  @forelse($jurnalGagal as $jurnal)
    <div class="baris">
      <div class="isi">
        <div class="nama" style="white-space:normal;text-transform:capitalize">{{ $jurnal->channel }} · {{ $jurnal->store?->name }}</div>
        <div class="ket">{{ $jurnal->aksi }} · {{ $jurnal->pesan }} · {{ $jurnal->created_at?->diffForHumans() }}</div>
      </div>
      <span class="badge kuat">{{ $jurnal->status }}</span>
    </div>
  @empty
  @endforelse
  @forelse($antreanGagal['daftar'] as $gagal)
    <div class="baris">
      <div class="isi">
        <div class="nama" style="white-space:normal">Antrean {{ $gagal->queue }}</div>
        <div class="ket">Gagal {{ $gagal->failed_at }}. Detail teknis hanya di log server.</div>
      </div>
      <span class="badge kuat">Gagal</span>
    </div>
  @empty
  @endforelse
  @forelse($errorAgen as $log)
    <div class="baris">
      <div class="isi">
        <div class="nama" style="white-space:normal">Agen toko · {{ $log->action }}</div>
        <div class="ket">{{ \Illuminate\Support\Str::limit((string) $log->result, 160) }} · {{ $log->created_at?->diffForHumans() }}</div>
      </div>
    </div>
  @empty
  @endforelse
  @if($jurnalGagal->isEmpty() && $antreanGagal['daftar']->isEmpty() && $errorAgen->isEmpty())
    <p class="kosong">Tidak ada error tercatat. Semua berjalan.</p>
  @endif
  </div>
</section>

<section class="kartu">
  <div class="kepala"><div class="judul"><h2>Sambungan admin dan perizinannya</h2>
  <p class="bantu">Notifikasi agregat sengketa, moderasi, antrean, dan briefing Raka. Perintah dari sambungan hanya baca dan usul, eksekusi tetap konfirmasi manusia di web. Izin tab server tetap berlaku.</p></div></div>
  <div class="deret-chip" style="margin-top:14px">
    @foreach(['telegram'=>'Telegram','discord'=>'Discord','email'=>'Email','whatsapp'=>'WhatsApp','webpush'=>'Web Push','webhook'=>'Webhook','api'=>'API'] as $kunciKanal => $labelKanal)
      <span class="badge {{ in_array($kunciKanal, $sambunganAdmin['kanal'] ?? []) ? 'hijau' : '' }}">{{ $labelKanal }}: {{ in_array($kunciKanal, $sambunganAdmin['kanal'] ?? []) ? 'Diizinkan' : 'Mati' }}</span>
    @endforeach
  </div>
  <p class="ket" style="margin-top:12px">@if(count($sambunganAdmin['kredensial_tersimpan'] ?? []) > 0)Kredensial lama tersimpan terenkripsi: {{ count($sambunganAdmin['kredensial_tersimpan']) }} tersamar, tidak pernah ditampilkan dan belum dipakai karena pengiriman nyata belum terhubung.@else Kredensial tidak dikumpulkan di sini karena pengiriman nyata sambungan admin belum terhubung. Jangan tempel token atau kunci kanal di halaman ini.@endif Jam tenang {{ $sambunganAdmin['jam_tenang_mulai'] ?? '22:00' }} sampai {{ $sambunganAdmin['jam_tenang_selesai'] ?? '06:00' }} WIB.</p>
  @php
    $formSambunganPernah = old('form_sambungan') !== null;
    $kanalTerpilih = $formSambunganPernah ? (array) old('kanal', []) : ($sambunganAdmin['kanal'] ?? []);
    $jenisTerpilih = $formSambunganPernah ? (array) old('jenis', []) : ($sambunganAdmin['jenis'] ?? []);
    $jamMulaiTerpilih = $formSambunganPernah ? old('jam_tenang_mulai', $sambunganAdmin['jam_tenang_mulai'] ?? '22:00') : ($sambunganAdmin['jam_tenang_mulai'] ?? '22:00');
    $jamSelesaiTerpilih = $formSambunganPernah ? old('jam_tenang_selesai', $sambunganAdmin['jam_tenang_selesai'] ?? '06:00') : ($sambunganAdmin['jam_tenang_selesai'] ?? '06:00');
  @endphp
  @if(auth()->user()?->adminDemoBaca())
    <p class="kosong">Mode demo hanya bisa melihat status tersamar ini.</p>
  @else
  <form class="form-aksi form-admin-rapi" method="post" action="/admin/pantau/sambungan-admin" style="margin-top:16px">
    @csrf
    <input type="hidden" name="form_sambungan" value="1">
    <label style="grid-column:1/-1">Kanal yang diizinkan untuk akun adminmu
      <span class="kanal-centang-grid">
      @foreach(['telegram'=>'Telegram','discord'=>'Discord','email'=>'Email','whatsapp'=>'WhatsApp','webpush'=>'Web Push','webhook'=>'Webhook','api'=>'API'] as $kunciKanal => $labelKanal)
        <label class="cek"><input type="checkbox" name="kanal[]" value="{{ $kunciKanal }}" {{ in_array($kunciKanal, $kanalTerpilih) ? 'checked' : '' }}><span>{{ $labelKanal }}</span></label>
      @endforeach
      </span>
    </label>
    <label style="grid-column:1/-1">Jenis notifikasi agregat
      <span class="kanal-centang-grid">
      @foreach(['sengketa'=>'Sengketa','moderasi'=>'Moderasi','antrean'=>'Antrean gagal','briefing'=>'Briefing Raka'] as $kunciJenis => $labelJenis)
        <label class="cek"><input type="checkbox" name="jenis[]" value="{{ $kunciJenis }}" {{ in_array($kunciJenis, $jenisTerpilih) ? 'checked' : '' }}><span>{{ $labelJenis }}</span></label>
      @endforeach
      </span>
    </label>
    <label>Jam tenang mulai, roda scroll<span class="roda-jam-tenang" data-roda-jam="jam_tenang_mulai" data-nilai="{{ $jamMulaiTerpilih }}"></span></label>
    <label>Jam tenang selesai, roda scroll<span class="roda-jam-tenang" data-roda-jam="jam_tenang_selesai" data-nilai="{{ $jamSelesaiTerpilih }}"></span></label>
    <p class="ket" style="grid-column:1/-1">Tidak ada kolom kredensial di sini. Pengiriman nyata belum terhubung, jadi token tidak dikumpulkan dan tidak disimpan. Yang disimpan hanya perizinan kanal, jenis notifikasi, dan jam tenang.</p>
    <label class="cek"><input type="checkbox" name="konfirmasi" value="1" required><span>Perintah sambungan hanya baca dan usul, eksekusi konfirmasi manusia.</span></label>
    <div><button type="submit" class="tombol primer">Simpan perizinan sambungan</button></div>
  </form>
  @endif
</section>
<script>
(function(){
  document.querySelectorAll('[data-roda-jam]').forEach(function(w){
    var nama=w.getAttribute('data-roda-jam'),nilai=(w.getAttribute('data-nilai')||'22:00').split(':');
    function buat(maks,langkah,terpilih,label){
      var sel=document.createElement('select');sel.setAttribute('aria-label',label);sel.size=3;
      for(var i=0;i<maks;i+=langkah){var o=document.createElement('option');o.value=String(i).padStart(2,'0');o.textContent=o.value;if(o.value===terpilih)o.selected=true;sel.appendChild(o);}
      return sel;
    }
    var jam=buat(24,1,String(nilai[0]||'22').padStart(2,'0'),'Jam'),menit=buat(60,1,String(nilai[1]||'00').padStart(2,'0'),'Menit');
    var pisah=document.createElement('span');pisah.textContent=':';
    var hidden=document.createElement('input');hidden.type='hidden';hidden.name=nama;
    function simpan(){hidden.value=jam.value+':'+menit.value;}
    jam.addEventListener('change',simpan);menit.addEventListener('change',simpan);simpan();
    w.appendChild(jam);w.appendChild(pisah);w.appendChild(menit);w.appendChild(hidden);
  });
})();
</script>
@endsection
