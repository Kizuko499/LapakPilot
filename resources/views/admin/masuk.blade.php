<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk Admin Platform · LapakPilot</title>
@include('admin._gaya-masuk')
</head>
<body>
<main class="kartu">
  @include('admin._panel-masuk')
  <section class="form">
    <h1>Masuk admin</h1>
    <p class="sub">Gunakan akun Pengelola Utama atau Admin yang sudah diundang.</p>
    @if(session('sukses'))
      <div class="sukses">{{ session('sukses') }}</div>
    @endif
    @if(session('gagal'))
      <div class="gagal">{{ session('gagal') }}</div>
    @endif
    @if($errors->any())
      <div class="gagal">{{ $errors->first() }}</div>
    @endif
    <form method="post" action="/admin/masuk">
      @csrf
      <label>Email admin
        <span class="bungkus">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
          <input type="email" name="email" value="{{ old('email') }}" required autocomplete="username" placeholder="Masukkan email admin">
        </span>
      </label>
      <label>Kata sandi
        <span class="bungkus">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
          <input type="password" name="password" id="kata-sandi" required autocomplete="current-password" placeholder="Kata sandi admin">
          <button type="button" class="lihat" id="lihat-sandi" aria-label="Lihat kata sandi" aria-pressed="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg></button>
        </span>
      </label>
      <button type="submit" class="masuk">Masuk ke konsol
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
      </button>
    </form>
    <div class="aman">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/></svg>
      <span><b>Terlindungi 2FA</b>Verifikasi dua langkah wajib sesudah kata sandi benar.</span>
    </div>
    <nav class="tautan">
      <a href="/admin/kode-undangan"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6"/><path d="m15.5 7.5 3 3L22 7l-3-3"/></svg>Punya kode undangan?</a>
      <a href="/"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>Kembali ke beranda</a>
    </nav>
  </section>
</main>
<script>
(function(){var b=document.getElementById('lihat-sandi'),i=document.getElementById('kata-sandi');if(!b||!i)return;b.addEventListener('click',function(){var lihat=i.type==='password';i.type=lihat?'text':'password';b.setAttribute('aria-pressed',lihat?'true':'false');b.setAttribute('aria-label',lihat?'Sembunyikan kata sandi':'Lihat kata sandi');i.focus()})})();
</script>
</body>
</html>
