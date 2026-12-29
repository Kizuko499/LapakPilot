@extends('layouts.admin')
@section('judul', 'Profil Keamanan Admin')
@section('isi')
<span class="eyebrow">Keamanan akunmu</span>
<h1>Profil keamanan admin</h1>
<p class="subjudul">Ganti kata sandi, rotasi authenticator, buat ulang kode pemulihan, dan cabut sesi lain untuk akunmu sendiri, {{ $admin->name }} ({{ $admin->tingkatAdminLabel() }}). Tingkat dan izin tabmu terkunci, hanya Pengelola Utama lain yang bisa mengubahnya.</p>

<section class="kartu">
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

<section class="kartu">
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

<section class="kartu">
  <div class="kepala"><div class="judul"><h2>Kode pemulihan</h2>
  <p class="bantu">Buat ulang delapan kode pemulihan. Kode lama langsung hangus, kode baru hanya tampil sekali.</p></div></div>
  <form class="form-aksi" method="post" action="/admin/profil/kode-pemulihan" style="margin-top:16px">
    @csrf
    <label>Kode authenticator saat ini<input type="text" name="kode" required inputmode="numeric" autocomplete="one-time-code" maxlength="6"></label>
    <div><button type="submit" class="tombol primer">Buat ulang kode pemulihan</button></div>
  </form>
</section>

<section class="kartu">
  <div class="kepala"><div class="judul"><h2>Sesi aktif</h2>
  <p class="bantu">Ada {{ $sesiLain }} sesi lain untuk akunmu. Cabut semuanya bila kamu masuk dari perangkat yang tidak kamu kenal. Sesi ini tetap masuk.</p></div></div>
  <form class="form-aksi" method="post" action="/admin/profil/cabut-sesi" style="margin-top:16px">
    @csrf
    <label class="cek"><input type="checkbox" name="konfirmasi" value="1" required><span>Cabut semua sesi lain sekarang.</span></label>
    <div><button type="submit" class="tombol bahaya">Cabut sesi lain</button></div>
  </form>
</section>
@endsection
