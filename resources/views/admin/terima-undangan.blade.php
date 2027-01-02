<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Undangan Admin · LapakPilot</title>
@include('admin._gaya-masuk')
</head>
<body>
<main class="kartu">
  @include('admin._panel-masuk')
  <section class="form">
    <h1>{{ $cara === 'kode' ? 'Tukar kode undangan admin' : 'Terima undangan admin' }}</h1>
    @if(! $undangan)
      <p class="sub">Undangan tidak ditemukan, sudah dipakai, dicabut, atau kedaluwarsa. Minta Pengelola Utama membuat undangan baru.</p>
      <nav class="tautan">
        <a href="/admin/masuk">Ke halaman masuk admin</a>
        <a href="/">Kembali ke beranda</a>
      </nav>
    @else
      <p class="sub">
        @if($cara === 'tautan' && $undangan->email)
          Undangan untuk {{ $undangan->email }}, berlaku sampai {{ $undangan->berlaku_sampai?->format('d M Y H:i') }}.
        @else
          Masukkan kode manual dari Pengelola Utama.
        @endif
        Akun baru isi nama dan kata sandi minimal 12 karakter. Akun terdaftar masukkan kata sandi akun itu.
        Sesudah menerima, kamu wajib mengatur verifikasi dua langkah.
      </p>
      @if(session('gagal'))
        <div class="gagal">{{ session('gagal') }}</div>
      @endif
      @if($errors->any())
        <div class="gagal">{{ $errors->first() }}</div>
      @endif
      <form method="post" action="/admin/terima-undangan">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        @if($cara === 'kode')
          <label>Kode manual
            <input type="text" name="kode" required maxlength="30" autocomplete="off" placeholder="XXXX-XXXX-XXXX">
          </label>
        @endif
        <label>Nama, untuk akun baru
          <input type="text" name="name" maxlength="80" autocomplete="name">
        </label>
        <label>Email
          <input type="email" name="email" required maxlength="120" autocomplete="email" value="{{ $cara === 'tautan' ? $undangan->email : '' }}">
        </label>
        <label>Kata sandi, akun baru minimal 12 karakter, akun terdaftar kata sandi akun itu
          <input type="password" name="password" required autocomplete="current-password">
        </label>
        <label>Ulangi kata sandi, untuk akun baru
          <input type="password" name="password_confirmation" autocomplete="new-password">
        </label>
        <button type="submit" class="masuk">Terima undangan dan jadi admin</button>
      </form>
      <div class="aman">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/></svg>
        <span><b>Terlindungi 2FA.</b> Sesudah undangan diterima, verifikasi dua langkah wajib diatur sebelum konsol terbuka.</span>
      </div>
      @include('admin._tutorial-authenticator')
    @endif
  </section>
</main>
</body>
</html>
