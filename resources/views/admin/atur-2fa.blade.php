<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Atur Verifikasi Admin · LapakPilot</title>
@include('admin._gaya-masuk')
</head>
<body>
<main class="kartu">
  @include('admin._panel-masuk')
  <section class="form">
    <h1>Atur verifikasi dua langkah</h1>
    <p class="sub">Admin platform wajib verifikasi dua langkah sebelum dashboard terbuka. Tambahkan kunci ini ke aplikasi authenticator, lalu masukkan kode 6 angkanya.</p>
    @include('admin._tutorial-authenticator')
    <style>
      .kunci .baris-salin{display:flex;align-items:center;justify-content:space-between;gap:12px}
      .kunci .tombol-salin{font:inherit;font-size:12px;font-weight:800;color:var(--biru-tua);background:var(--kartu);border:1.5px solid var(--input-garis);border-radius:999px;min-height:36px;padding:7px 14px;cursor:pointer;display:inline-flex;align-items:center;gap:6px;flex:none}
      .kunci .tombol-salin:hover{border-color:var(--biru);background:rgba(125,211,252,.18)}
      .kunci .tombol-salin svg{width:14px;height:14px}
      .kunci .nilai-salin{display:block;width:100%;margin-top:6px;font:inherit;font-size:13px;line-height:1.7;color:var(--teks);background:transparent;border:0;border-radius:8px;padding:2px 0;min-height:0;word-break:break-all;white-space:normal;user-select:all;-webkit-user-select:all}
      .kunci .nilai-salin:focus{box-shadow:0 0 0 3px rgba(125,211,252,.35);background:var(--kartu)}
      .kunci .qr-auth{display:grid;justify-items:center;gap:8px;margin:14px 0 4px;text-align:center}
      .kunci .qr-auth svg{width:180px;height:180px;max-width:100%;border-radius:12px}
      .kunci .qr-auth span{font-size:12px;color:var(--teks-lembut);font-weight:700}
      .kunci .jarak-salin{height:18px}
      .kunci textarea.nilai-salin{resize:none;field-sizing:content}
    </style>
    <div class="kunci">
      @php
        $qrAuth = \App\Support\QrSvg::svg($url, 180);
      @endphp
      @if($qrAuth)
        <div class="qr-auth">{!! $qrAuth !!}<span>Pindai QR ini dengan aplikasi authenticator</span></div>
        <div class="jarak-salin"></div>
      @endif
      <div class="baris-salin">
        <span>Kunci manual:</span>
        <button type="button" class="tombol-salin" data-salin-target="kunci-manual" aria-label="Salin kunci manual"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg><span>Salin</span></button>
      </div>
      <input class="nilai-salin" id="kunci-manual" type="text" readonly value="{{ $secret }}" aria-label="Kunci manual" style="font-weight:800">
      <div class="jarak-salin"></div>
      <div class="baris-salin">
        <span>Tautan authenticator:</span>
        <button type="button" class="tombol-salin" data-salin-target="tautan-authenticator" aria-label="Salin tautan authenticator"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg><span>Salin</span></button>
      </div>
      <textarea class="nilai-salin" id="tautan-authenticator" readonly rows="4" aria-label="Tautan authenticator">{{ $url }}</textarea>
    </div>
    <script>
    (function () {
      document.querySelectorAll('[data-salin-target]').forEach(function (tombol) {
        tombol.addEventListener('click', async function () {
          var sumber = document.getElementById(tombol.dataset.salinTarget);
          if (!sumber) return;
          var label = tombol.querySelector('span');
          var asal = label ? label.textContent : '';
          var berhasil = false;
          sumber.focus();
          sumber.select();
          if (sumber.setSelectionRange) sumber.setSelectionRange(0, sumber.value.length);
          if (window.isSecureContext && navigator.clipboard && navigator.clipboard.writeText) {
            try { await navigator.clipboard.writeText(sumber.value); berhasil = true; } catch (e) {}
          }
          if (!berhasil) {
            try { berhasil = document.execCommand('copy'); } catch (e) {}
          }
          if (label) {
            label.textContent = berhasil ? 'Tersalin' : 'Terpilih, salin manual';
            setTimeout(function () { label.textContent = asal; }, 2000);
          }
        });
      });
    })();
    </script>
    @if(session('gagal'))
      <div class="gagal">{{ session('gagal') }}</div>
    @endif
    @if($errors->any())
      <div class="gagal">{{ $errors->first() }}</div>
    @endif
    <form method="post" action="/admin/atur-2fa">
      @csrf
      <label>Kata sandi akun admin
        <input type="password" name="password" required autocomplete="current-password" placeholder="Kata sandi akunmu">
      </label>
      <label>Kode dari authenticator
        <input type="text" name="kode" class="kode" required autocomplete="one-time-code" inputmode="numeric" placeholder="000000" autofocus>
      </label>
      <button type="submit" class="masuk">Aktifkan verifikasi</button>
    </form>
    <nav class="tautan">
      <form method="post" action="/admin/keluar" style="margin:0">
        @csrf
        <button type="submit" style="font:inherit;font-size:13px;font-weight:700;color:var(--biru);background:none;border:0;box-shadow:none;width:auto;min-height:32px;padding:0;cursor:pointer;display:inline-flex;align-items:center;gap:6px"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="width:15px;height:15px"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>Kembali ke masuk admin</button>
      </form>
    </nav>
  </section>
</main>
</body>
</html>
