@extends('layouts.admin')
@section('judul', 'Profil Keamanan Admin')
@section('isi')
<span class="eyebrow">Keamanan akunmu</span>
<h1>Profil keamanan admin</h1>
<p class="subjudul">Ganti kata sandi, rotasi authenticator, buat ulang kode pemulihan, dan cabut sesi lain untuk akunmu sendiri, {{ $admin->name }} ({{ $admin->tingkatAdminLabel() }}). Tingkat dan izin tabmu terkunci, hanya Pengelola Utama lain yang bisa mengubahnya.</p>

<div class="kartu-grid-rapi profil-grid">
<section class="kartu">
  <div class="kepala"><div class="judul"><h2>Status verifikasi dua langkah</h2>
  <p class="bantu">
    @if($admin->adminDemoBaca())
      Demo hanya baca, tanpa 2FA. Akses demo berumur pendek dan tidak bisa mengubah apa pun.
    @elseif($admin->two_factor_secret && $admin->two_factor_confirmed_at)
      <span class="badge hijau">2FA aktif</span> sejak {{ $admin->two_factor_confirmed_at->format('d M Y') }}.
      Kode pemulihan tersisa {{ count((array) $admin->two_factor_recovery_codes) }} kode.
    @else
      <span class="badge kuat">2FA belum diatur</span> Kamu wajib mengatur 2FA sebelum dashboard terbuka.
    @endif
  </p></div></div>
  @unless($admin->adminDemoBaca())
  <details class="aksi-detail">
    <summary>Matikan 2FA saya</summary>
    <form class="form-aksi form-admin-rapi" method="post" action="/admin/profil/matikan-2fa">
      @csrf
      <div class="kabar gagal peringatan-rapi" style="margin-top:0">
        <p><strong>Peringatan, mematikan 2FA.</strong></p>
        <p>Akunmu kehilangan lapisan authenticator. Semua sesi dicabut, termasuk sesi ini.</p>
        <p>Kamu wajib mengatur ulang 2FA saat masuk berikutnya. Dashboard tidak terbuka sebelum 2FA baru aktif.</p>
        <p>Tindakan ini tercatat di audit log.</p>
      </div>
      <label>Kata sandi kamu
        <input type="password" name="password" required autocomplete="current-password">
      </label>
      <label>Kode 2FA saat ini
        <input type="text" name="kode_2fa" required inputmode="numeric" autocomplete="one-time-code" maxlength="6">
      </label>
      <label class="cek cek-risiko-2fa"><input type="checkbox" name="paham_risiko" value="1" required><span>Saya paham risiko mematikan 2FA dan sesi dicabut.</span></label>
      <div><button type="submit" class="tombol bahaya">Matikan 2FA, keluar dan cabut sesi</button></div>
    </form>
  </details>
  @endunless
</section>

<section class="kartu">
  <div class="kepala"><div class="judul"><h2>Ganti kata sandi</h2>
  <p class="bantu">Minimal 12 karakter. Tindakan sensitif ini wajib verifikasi dua langkah terbaru.</p></div></div>
  <form class="form-aksi form-admin-rapi" method="post" action="/admin/profil/kata-sandi" style="margin-top:16px">
    @csrf
    <label>Kata sandi lama<input type="password" name="kata_sandi_lama" required autocomplete="current-password"></label>
    <label>Kata sandi baru<input type="password" name="password" required minlength="12" autocomplete="new-password"></label>
    <label>Ulangi kata sandi baru<input type="password" name="password_confirmation" required minlength="12" autocomplete="new-password"></label>
    <div><button type="submit" class="tombol primer">Ganti kata sandi</button></div>
  </form>
</section>

<section class="kartu">
  <div class="kepala"><div class="judul"><h2>Rotasi authenticator</h2>
  <p class="bantu">Masukkan kode authenticator lama untuk membuat kunci baru. Kunci lama tetap berlaku sampai kode dari kunci baru terbukti cocok.</p></div></div>
  @if(! $secretBaru)
    <form class="form-aksi form-admin-rapi" method="post" action="/admin/profil/mulai-rotasi" style="margin-top:16px">
      @csrf
      <label>Kode authenticator lama<input type="text" name="kode_lama" required inputmode="numeric" autocomplete="one-time-code" maxlength="6"></label>
      <div><button type="submit" class="tombol primer">Buat kunci authenticator baru</button></div>
    </form>
  @else
    @php $qrBaru = \App\Support\QrSvg::svg($urlBaru, 180); @endphp
    @if($qrBaru)
      <div style="display:grid;justify-items:center;gap:8px;margin:16px 0">{!! $qrBaru !!}<span class="ket">Pindai QR ini dengan aplikasi authenticator</span></div>
    @endif
    <p class="ket">Kunci manual baru, hanya tampil di sesi ini:</p>
    <p style="font-family:monospace;font-weight:800;word-break:break-all">{{ $secretBaru }}</p>
    <form class="form-aksi form-admin-rapi" method="post" action="/admin/profil/rotasi-2fa" style="margin-top:16px">
      @csrf
      <label>Kode dari authenticator baru<input type="text" name="kode_baru" required inputmode="numeric" autocomplete="one-time-code" maxlength="6"></label>
      <div><button type="submit" class="tombol primer">Aktifkan authenticator baru</button></div>
    </form>
  @endif
</section>

<section class="kartu">
  <div class="kepala"><div class="judul"><h2>Kode pemulihan</h2>
  <p class="bantu">Buat ulang delapan kode pemulihan. Kode lama langsung hangus, kode baru hanya tampil sekali.</p></div></div>
  <form class="form-aksi form-admin-rapi" method="post" action="/admin/profil/kode-pemulihan" style="margin-top:16px">
    @csrf
    <label>Kode authenticator saat ini<input type="text" name="kode" required inputmode="numeric" autocomplete="one-time-code" maxlength="6"></label>
    <div><button type="submit" class="tombol primer">Buat ulang kode pemulihan</button></div>
  </form>
</section>

<section class="kartu">
  <div class="kepala"><div class="judul"><h2>Sesi aktif</h2>
  <p class="bantu">Ada {{ $sesiLain }} sesi lain untuk akunmu. Centang sesi lain lalu cabut terpilih, atau cabut semuanya. Sesi ini tidak bisa dipilih dan tetap masuk.</p></div></div>
  <form method="post" action="/admin/profil/cabut-sesi-terpilih">
    @csrf
    <div class="sesi-scroll" tabindex="0" aria-label="Daftar sesi aktif, dapat digulir">
    @foreach($daftarSesi ?? [] as $sesiItem)
      <div class="baris sesi-baris">
        <label class="sesi-centang" aria-label="Pilih sesi {{ $sesiItem['perangkat'] }}">
          <input type="checkbox" name="sesi_ids[]" value="{{ $sesiItem['id'] }}" {{ $sesiItem['ini'] ? 'disabled' : '' }}>
        </label>
        <span class="sesi-ikon" aria-hidden="true">
          @if(($sesiItem['jenis'] ?? 'desktop') === 'hp')
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="7" y="2" width="10" height="20" rx="2"/><path d="M12 18h.01"/></svg>
          @else
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg>
          @endif
        </span>
        <div class="isi">
          <div class="nama" style="white-space:normal">{{ $sesiItem['perangkat'] }}
            @if($sesiItem['ini'])<span class="badge hijau">Sesi ini</span>@endif
          </div>
          <div class="ket">{{ $sesiItem['akun'] }} · {{ $sesiItem['ip'] }} · terakhir {{ $sesiItem['terakhir'] }}</div>
          <details class="sesi-detail"><summary>Detail user agent</summary><p>{{ $sesiItem['ua'] ?? $sesiItem['perangkat'] }}</p></details>
        </div>
      </div>
    @endforeach
    </div>
    <label class="cek" style="margin-top:14px"><input type="checkbox" name="konfirmasi" value="1" required><span>Cabut sesi terpilih sekarang.</span></label>
    <div style="margin-top:12px"><button type="submit" class="tombol bahaya">Cabut terpilih</button></div>
  </form>
  <form class="form-aksi form-admin-rapi" method="post" action="/admin/profil/cabut-sesi" style="margin-top:16px">
    @csrf
    <label class="cek"><input type="checkbox" name="konfirmasi" value="1" required><span>Cabut semua sesi lain sekarang.</span></label>
    <div><button type="submit" class="tombol bahaya">Cabut sesi lain</button></div>
  </form>
</section>
<section class="kartu">
  <div class="kepala"><div class="judul"><h2>Personalisasi tampilan</h2>
  <p class="bantu">Hanya tampilan akunmu sendiri. Tema, bahasa, dan kepadatan tidak mengubah izin tab, tingkat admin, atau akses data. Server tetap memeriksa izin setiap halaman.</p></div></div>
  <form class="form-aksi form-admin-rapi" method="post" action="/admin/profil/personalisasi" style="margin-top:16px">
    @csrf
    <label>Tema
      <select name="tema" id="pilih-tema"><option value="terang" {{ session('admin_tema', 'terang') === 'terang' ? 'selected' : '' }}>Terang</option><option value="gelap" {{ session('admin_tema', 'terang') === 'gelap' ? 'selected' : '' }}>Gelap</option></select></label>
    <label>Bahasa
      <select name="bahasa"><option value="id" {{ session('admin_bahasa', 'id') === 'id' ? 'selected' : '' }}>Bahasa Indonesia</option><option value="en" {{ session('admin_bahasa', 'id') === 'en' ? 'selected' : '' }}>English</option></select></label>
    <label>Kepadatan tampilan
      <select name="kepadatan" id="pilih-kepadatan">
        <option value="rapat" {{ session('admin_kepadatan', 'normal') === 'rapat' ? 'selected' : '' }}>Rapat</option><option value="normal" {{ session('admin_kepadatan', 'normal') === 'normal' ? 'selected' : '' }}>Normal</option><option value="lega" {{ session('admin_kepadatan', 'normal') === 'lega' ? 'selected' : '' }}>Lega</option>
      </select></label>
    <label>Tab pintasan awal
      <select name="tab_awal">
        @foreach(\App\Models\User::TAB_ADMIN as $kunciTab => $labelTab)
          <option value="{{ $kunciTab }}" {{ session('admin_tab_awal', 'ringkasan') === $kunciTab ? 'selected' : '' }}>{{ $labelTab }}</option>
        @endforeach
      </select></label>
    <div><button type="submit" class="tombol primer">Simpan personalisasi</button></div>
  </form>
</section>
</div>
<script>
(function(){
  var tema=document.getElementById('pilih-tema');
  try{var temaTampil=localStorage.getItem('lp-tema');if(tema&&(temaTampil==='gelap'||temaTampil==='terang'))tema.value=temaTampil;}catch(e){}
  if(tema)tema.addEventListener('change',function(){
    try{localStorage.setItem('lp-tema',tema.value);}catch(e){}
    document.body.classList.toggle('gelap',tema.value==='gelap');
  });
  var p=document.getElementById('pilih-kepadatan');if(!p)return;
  try{p.value=localStorage.getItem('lp-kepadatan-admin')||'normal';}catch(e){}
  p.addEventListener('change',function(){
    try{localStorage.setItem('lp-kepadatan-admin',p.value);}catch(e){}
    document.body.className=document.body.className.replace(/kepadatan-\w+/,'')+' kepadatan-'+p.value;
  });
})();
</script>
@endsection
