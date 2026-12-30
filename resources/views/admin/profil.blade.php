@extends('layouts.admin')
@section('judul', 'Profil Keamanan Admin')
@section('isi')
<span class="eyebrow">Keamanan akunmu</span>
<h1>Profil keamanan admin</h1>
<p class="subjudul">Ganti kata sandi, rotasi authenticator, buat ulang kode pemulihan, dan cabut sesi lain untuk akunmu sendiri, {{ $admin->name }} ({{ $admin->tingkatAdminLabel() }}). Tingkat dan izin tabmu terkunci, hanya Pengelola Utama lain yang bisa mengubahnya.</p>

<section class="kartu daftar-scroll">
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
    <form class="form-aksi" method="post" action="/admin/profil/matikan-2fa">
      @csrf
      <div class="kabar gagal" style="margin-top:0">
        <strong>Peringatan mematikan 2FA.</strong>
        Akunmu kehilangan lapisan authenticator dan semua sesi dicabut, termasuk sesi ini.
        Kamu wajib mengatur ulang saat masuk berikutnya dan dashboard tidak terbuka sebelum 2FA baru aktif.
        Tindakan ini tercatat di audit log.
      </div>
      <label>Kata sandi kamu
        <input type="password" name="password" required autocomplete="current-password">
      </label>
      <label>Kode 2FA saat ini
        <input type="text" name="kode_2fa" required inputmode="numeric" autocomplete="one-time-code" maxlength="6">
      </label>
      <label class="cek"><input type="checkbox" name="paham_risiko" value="1" required><span>Saya paham risiko mematikan 2FA dan sesi dicabut.</span></label>
      <div><button type="submit" class="tombol bahaya">Matikan 2FA, keluar dan cabut sesi</button></div>
    </form>
  </details>
  @endunless
</section>

<section class="kartu daftar-scroll">
  <div class="kepala"><div class="judul"><h2>Ganti kata sandi</h2>
  <p class="bantu">Minimal 12 karakter. Tindakan sensitif ini wajib verifikasi dua langkah terbaru.</p></div></div>
  <form class="form-aksi" method="post" action="/admin/profil/kata-sandi" style="margin-top:16px">
    @csrf
    <label>Kata sandi lama<input type="password" name="kata_sandi_lama" required autocomplete="current-password"></label>
    <label>Kata sandi baru<input type="password" name="password" required minlength="12" autocomplete="new-password"></label>
    <label>Ulangi kata sandi baru<input type="password" name="password_confirmation" required minlength="12" autocomplete="new-password"></label>
    <div><button type="submit" class="tombol primer">Ganti kata sandi</button></div>
  </form>
</section>

<section class="kartu daftar-scroll">
  <div class="kepala"><div class="judul"><h2>Rotasi authenticator</h2>
  <p class="bantu">Masukkan kode authenticator lama untuk membuat kunci baru. Kunci lama tetap berlaku sampai kode dari kunci baru terbukti cocok.</p></div></div>
  @if(! $secretBaru)
    <form class="form-aksi" method="post" action="/admin/profil/mulai-rotasi" style="margin-top:16px">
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
    <form class="form-aksi" method="post" action="/admin/profil/rotasi-2fa" style="margin-top:16px">
      @csrf
      <label>Kode dari authenticator baru<input type="text" name="kode_baru" required inputmode="numeric" autocomplete="one-time-code" maxlength="6"></label>
      <div><button type="submit" class="tombol primer">Aktifkan authenticator baru</button></div>
    </form>
  @endif
</section>

<section class="kartu daftar-scroll">
  <div class="kepala"><div class="judul"><h2>Kode pemulihan</h2>
  <p class="bantu">Buat ulang delapan kode pemulihan. Kode lama langsung hangus, kode baru hanya tampil sekali.</p></div></div>
  <form class="form-aksi" method="post" action="/admin/profil/kode-pemulihan" style="margin-top:16px">
    @csrf
    <label>Kode authenticator saat ini<input type="text" name="kode" required inputmode="numeric" autocomplete="one-time-code" maxlength="6"></label>
    <div><button type="submit" class="tombol primer">Buat ulang kode pemulihan</button></div>
  </form>
</section>

<section class="kartu daftar-scroll">
  <div class="kepala"><div class="judul"><h2>Sesi aktif</h2>
  <div class="sesi-scroll" aria-label="Daftar sesi aktif, bisa digeser">
    @foreach($daftarSesi ?? [] as $sesiItem)
      <div class="baris"><div class="isi"><div class="nama" style="white-space:normal">{{ $sesiItem['akun'] }}</div>
      <div class="ket">{{ $sesiItem['perangkat'] }} · {{ $sesiItem['ip'] }} · terakhir {{ $sesiItem['terakhir'] }}{{ $sesiItem['ini'] ? ' · sesi ini' : '' }}</div></div>
      @unless($sesiItem['ini'])
        <form method="post" action="/admin/profil/cabut-sesi-satu">@csrf
          <input type="hidden" name="sesi_id" value="{{ $sesiItem['id'] }}">
          <button type="submit" class="tombol kecil">Cabut</button></form>
      @endunless</div>
    @endforeach
  </div>
  <p class="bantu">Ada {{ $sesiLain }} sesi lain untuk akunmu. Cabut semuanya bila kamu masuk dari perangkat yang tidak kamu kenal. Sesi ini tetap masuk.</p></div></div>
  <form class="form-aksi" method="post" action="/admin/profil/cabut-sesi" style="margin-top:16px">
    @csrf
    <label class="cek"><input type="checkbox" name="konfirmasi" value="1" required><span>Cabut semua sesi lain sekarang.</span></label>
    <div><button type="submit" class="tombol bahaya">Cabut sesi lain</button></div>
  </form>
</section>
<section class="kartu">
  <div class="kepala"><div class="judul"><h2>Personalisasi tampilan</h2>
  <p class="bantu">Hanya tampilan akunmu sendiri. Tema, bahasa, dan kepadatan tidak mengubah izin tab, tingkat admin, atau akses data. Server tetap memeriksa izin setiap halaman.</p></div></div>
  <form class="form-aksi" method="post" action="/admin/profil/personalisasi" style="margin-top:16px">
    @csrf
    <label>Tema
      <select name="tema"><option value="terang">Terang</option><option value="gelap">Gelap</option></select></label>
    <label>Bahasa
      <select name="bahasa"><option value="id">Bahasa Indonesia</option><option value="en">English</option></select></label>
    <label>Kepadatan tampilan
      <select name="kepadatan" id="pilih-kepadatan">
        <option value="rapat">Rapat</option><option value="normal" selected>Normal</option><option value="lega">Lega</option>
      </select></label>
    <label>Tab pintasan awal
      <select name="tab_awal">
        @foreach(\App\Models\User::TAB_ADMIN as $kunciTab => $labelTab)
          <option value="{{ $kunciTab }}">{{ $labelTab }}</option>
        @endforeach
      </select></label>
    <div><button type="submit" class="tombol primer">Simpan personalisasi</button></div>
  </form>
</section>
<script>
(function(){
  var p=document.getElementById('pilih-kepadatan');if(!p)return;
  try{p.value=localStorage.getItem('lp-kepadatan-admin')||'normal';}catch(e){}
  p.addEventListener('change',function(){
    try{localStorage.setItem('lp-kepadatan-admin',p.value);}catch(e){}
    document.body.className=document.body.className.replace(/kepadatan-\w+/,'')+' kepadatan-'+p.value;
  });
})();
</script>
@endsection
