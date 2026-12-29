<details class="tutorial-auth">
  <summary>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/></svg>
    <span>Tutorial Google Authenticator</span>
    <svg class="panah" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
  </summary>
  <ol>
    <li>Di halaman Atur verifikasi dua langkah, ketuk <b>Salin kunci manual</b>. Jangan screenshot kunci itu dan jangan kirim ke siapa pun.</li>
    <li>Buka aplikasi <b>Google Authenticator</b> di HP, ketuk tombol tambah, lalu pilih <b>Enter manually</b>.</li>
    <li>Account name isi <b>LapakPilot Admin</b>. Secret key tempel dari salinan tadi. Type of key pilih <b>Time based</b>, lalu ketuk <b>Add</b>.</li>
    <li>Balik ke halaman ini, masukkan <b>kode 6 angka</b> dari Authenticator, plus kata sandi akunmu bila diminta, lalu aktifkan.</li>
    <li>Sesudah aktif, simpan <b>recovery code</b> yang tampil di tempat aman di luar HP. Kode itu jalan masuk kalau HP hilang.</li>
    <li>Kalau kode ditolak, atur <b>jam HP otomatis</b> dulu. Kode Authenticator sensitif waktu, lalu coba kode terbaru.</li>
  </ol>
  <style>
    .tutorial-auth{margin-top:18px;background:var(--aman-bg);border:1px solid var(--garis);border-radius:18px;color:var(--teks-lembut)}
    .tutorial-auth summary{display:flex;align-items:center;gap:9px;min-height:48px;padding:13px 16px;cursor:pointer;list-style:none;font-size:13.5px;font-weight:800;color:var(--teks)}
    .tutorial-auth summary::-webkit-details-marker{display:none}
    .tutorial-auth summary svg{width:17px;height:17px;flex:none;color:var(--biru)}
    .tutorial-auth summary .panah{margin-left:auto;transition:transform .18s}
    .tutorial-auth[open] summary .panah{transform:rotate(180deg)}
    .tutorial-auth ol{margin:0 16px 16px 34px;display:grid;gap:9px;font-size:13px;line-height:1.65}
    .tutorial-auth b{color:var(--teks)}
    @media(prefers-reduced-motion:reduce){.tutorial-auth summary .panah{transition:none}}
  </style>
</details>
