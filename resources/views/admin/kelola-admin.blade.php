@extends('layouts.admin')
@section('judul', 'Kelola Admin')
@section('isi')
<span class="eyebrow">Keamanan</span>
<h1>Kelola admin platform</h1>
<p class="subjudul">Hanya Pengelola Utama yang bisa membuka halaman ini. Admin biasa tidak bisa mengubah akses Head Admin maupun aksesnya sendiri, dan aksesmu sendiri terkunci dari halaman ini. Semua ditegakkan server, bukan hanya tampilan.</p>

<div class="kelola-atas-grid">
<section class="kartu kartu-2fa">
  <div class="kepala"><div class="judul">
    <h2>Kepastian 2FA administrator</h2>
    <p class="bantu">Status tiap admin dicek dari server. Yang belum diatur wajib mengatur 2FA saat masuk berikutnya, dashboard tidak terbuka sebelum aktif. Demo hanya baca memang tanpa 2FA dan berumur pendek.</p>
  </div></div>
  <div class="deret-chip chip-2fa">
    <span class="badge">{{ $daftar->count() }} admin platform</span>
    <span class="badge hijau">{{ $daftar->filter(fn ($a) => $a->two_factor_secret && $a->two_factor_confirmed_at)->count() }} dengan 2FA aktif</span>
    <span class="badge kuat">{{ $daftar->filter(fn ($a) => ! $a->adminDemoBaca() && ! ($a->two_factor_secret && $a->two_factor_confirmed_at))->count() }} 2FA belum diatur</span>
    <span class="badge">{{ $daftar->filter(fn ($a) => $a->adminDemoBaca())->count() }} demo hanya baca, tanpa 2FA</span>
  </div>
</section>

<section class="kartu kartu-admin-aktif">
  <div class="kepala">
    <div class="judul">
      <h2>Admin aktif</h2>
      <p class="bantu">{{ $daftar->count() }} akun admin platform.</p>
    </div>
  </div>
  <div class="daftar-scroll admin-aktif-scroll" tabindex="0" aria-label="Daftar admin aktif, dapat digulir">
  @forelse($daftar as $admin)
    <article class="laporan">
      <div class="laporan-atas">
        @if($admin->adminDemoBaca())
          <span class="badge">Demo hanya baca, tanpa 2FA</span>
        @elseif($admin->two_factor_secret && $admin->two_factor_confirmed_at)
          <span class="badge hijau">2FA aktif</span>
        @else
          <span class="badge kuat">2FA belum diatur</span>
        @endif
        <span class="badge {{ $admin->pengelolaUtama() ? 'kuat' : '' }}">{{ $admin->tingkatAdminLabel() }}</span>
        @if($admin->id === auth()->id())
          <span class="badge">Kamu</span>
        @endif
        <span class="waktu">{{ $admin->created_at?->diffForHumans() }}</span>
      </div>
      <div class="isi">{{ $admin->name }}</div>
      <p class="ket">{{ $admin->email }}</p>
      <details class="rincian">
        <summary>Detail akses admin</summary>
        <div class="rincian-isi">
          <dl class="rincian-grid">
            <div><dt>Tingkat</dt><dd>{{ $admin->tingkatAdminLabel() }}</dd></div>
            <div><dt>Masa akses</dt><dd>{{ $admin->pengelolaUtama() || ! $admin->admin_akses_sampai ? 'Permanen' : 'Sampai ' . $admin->admin_akses_sampai->format('d M Y') }}</dd></div>
            <div><dt>Verifikasi dua langkah</dt><dd>{{ $admin->adminDemoBaca() ? 'Demo hanya baca, tanpa 2FA' : ($admin->two_factor_secret && $admin->two_factor_confirmed_at ? '2FA aktif sejak ' . $admin->two_factor_confirmed_at->format('d M Y') : '2FA belum diatur, wajib mengatur 2FA saat masuk berikutnya') }}</dd></div>
            <div><dt>Kode pemulihan tersisa</dt><dd>{{ $admin->adminDemoBaca() ? 'Tidak ada untuk demo' : count((array) $admin->two_factor_recovery_codes) . ' kode' }}</dd></div>
            <div><dt>Terdaftar</dt><dd>{{ $admin->created_at?->format('d M Y') }}</dd></div>
          </dl>
          <div class="deret-chip">
            @foreach($admin->pengelolaUtama() ? \App\Models\User::TAB_ADMIN : array_intersect_key(\App\Models\User::TAB_ADMIN, array_flip($admin->izinAdmin())) as $labelTab)
              <span class="badge">{{ $labelTab }}</span>
            @endforeach
            @if(! $admin->pengelolaUtama() && ! $admin->izinAdmin())
              <span class="badge kuat">Tidak ada tab diizinkan</span>
            @endif
          </div>
        </div>
      </details>
      @if($admin->id === auth()->id())
        <p class="kunci-akses">Ini akunmu. Tingkat, izin tab, dan masa aksesmu terkunci dan tidak bisa kamu ubah sendiri. Admin biasa juga tidak bisa mengubahnya.</p>
      @else
      <details class="aksi-detail">
        <summary>Atur tingkat dan izin tab</summary>
        <form class="form-aksi form-admin-rapi" method="post" action="/admin/kelola-admin/{{ $admin->id }}/akses">
          @csrf
          <label>Tingkat admin
            <select name="tingkat" id="tingkat-admin-{{ $admin->id }}" style="width:100%;font:inherit;font-size:14px;color:var(--ink);background:var(--isian);border:1px solid var(--garis);border-radius:12px;padding:11px 14px">
              <option value="admin" {{ ! $admin->pengelolaUtama() ? 'selected' : '' }}>Admin, tab terbatas</option>
              <option value="head" {{ $admin->pengelolaUtama() ? 'selected' : '' }}>Pengelola Utama, akses penuh</option>
            </select>
          </label>
          <div class="izin-tab-grid">
            @foreach(\App\Models\User::TAB_ADMIN as $kunci => $label)
              <label class="cek">
                <input type="checkbox" name="izin[]" value="{{ $kunci }}" {{ in_array($kunci, $admin->izinAdmin()) ? 'checked' : '' }}>
                <span>{{ $label }}</span>
              </label>
            @endforeach
          </div>
          <label>Preset akses
            <select name="preset" id="preset-admin-{{ $admin->id }}" style="width:100%;font:inherit;font-size:14px;color:var(--ink);background:var(--isian);border:1px solid var(--garis);border-radius:12px;padding:11px 14px">
              @foreach(\App\Models\User::PRESET_ADMIN as $kunci => $preset)
                <option value="{{ $kunci }}" {{ $kunci === 'kustom' ? 'selected' : '' }}>{{ $preset['label'] }}</option>
              @endforeach
            </select>
          </label>
          <label>Masa akses sementara dari sekarang, hari. Kosongkan untuk mempertahankan masa lama ({{ $admin->pengelolaUtama() || ! $admin->admin_akses_sampai ? 'permanen' : 'sampai ' . $admin->admin_akses_sampai->format('d M Y') }}), isi 0 untuk permanen
            <input type="number" name="masa_hari" min="0" max="365">
          </label>
          <label class="cek">
            <input type="checkbox" name="konfirmasi" value="1" required>
            <span>Akses admin ini diubah sekarang dan tercatat di audit.</span>
          </label>
          <div><button type="submit" class="tombol primer">Simpan akses</button></div>
        </form>
      </details>
        @unless($admin->adminDemoBaca())
        <details class="aksi-detail">
          <summary>Matikan 2FA admin ini</summary>
          <form class="form-aksi" method="post" action="/admin/kelola-admin/{{ $admin->id }}/reset-2fa">
            @csrf
            <div class="kabar gagal peringatan-rapi" style="margin-top:0">
              <p><strong>Peringatan, mematikan 2FA.</strong></p>
              <p>Akun ini kehilangan lapisan authenticator. Semua sesi dan token API-nya dicabut.</p>
              <p>Ia wajib mengatur ulang 2FA saat masuk berikutnya. Dashboard tidak terbuka sebelum 2FA baru aktif.</p>
              <p>Hanya Pengelola Utama yang bisa melakukan ini. Tindakan tercatat di audit log.</p>
            </div>
            <label>Alasan, tercatat di audit
              <input type="text" name="alasan" required minlength="5" maxlength="300" placeholder="Misalnya authenticator hilang, sudah diverifikasi pemiliknya">
            </label>
            <label>kata sandi Pengelola Utama
              <input type="password" name="password" required autocomplete="current-password">
            </label>
            <label>kode 2FA Pengelola Utama saat ini
              <input type="text" name="kode_2fa" required inputmode="numeric" autocomplete="one-time-code" maxlength="6">
            </label>
            <label class="cek"><input type="checkbox" name="paham_risiko" value="1" required><span>Saya paham risiko mematikan 2FA admin ini.</span></label>
            <label class="cek"><input type="checkbox" name="konfirmasi" value="1" required><span>Saya sudah meninjau dan yakin menjalankan tindakan ini.</span></label>
            <div><button type="submit" class="tombol bahaya">Matikan 2FA, cabut sesi</button></div>
          </form>
        </details>
        @endunless
        @include('admin._form-aksi', ['label' => 'Nonaktifkan admin', 'url' => '/admin/kelola-admin/' . $admin->id . '/nonaktifkan'])
      @endif
    </article>
  @empty
    <p class="kosong">Belum ada admin. Buat lewat env server atau perintah artisan.</p>
  @endforelse
  </div>
</section>
</div>
<section class="kartu" data-lipat="tutup">
  <div class="kepala">
    <div class="judul">
      <h2>Tambah admin</h2>
      <p class="bantu">Sampaikan kata sandi awal lewat jalur aman di luar LapakPilot, jangan lewat chat publik.</p>
    </div>
  </div>
  <form class="form-aksi form-admin-rapi" method="post" action="/admin/kelola-admin" style="margin-top:16px">
    @csrf
    <label>Nama admin
      <input type="text" name="name" required maxlength="80">
    </label>
    <label>Email terpisah
      <input type="email" name="email" required maxlength="120" autocomplete="off">
    </label>
    <label>Kata sandi awal, minimal 12 karakter
      <input type="password" name="password" required minlength="12" autocomplete="new-password">
    </label>
    <label>Ulangi kata sandi awal
      <input type="password" name="password_confirmation" required minlength="12" autocomplete="new-password">
    </label>

    <label>Preset akses
      <select name="preset" id="preset-admin-baru" style="width:100%;font:inherit;font-size:14px;color:var(--ink);background:var(--isian);border:1px solid var(--garis);border-radius:12px;padding:11px 14px">
        @foreach(\App\Models\User::PRESET_ADMIN as $kunci => $preset)
          <option value="{{ $kunci }}" {{ $kunci === 'moderator' ? 'selected' : '' }}>{{ $preset['label'] }}</option>
        @endforeach
      </select>
    </label>
    <label>Masa akses sementara, roda hari. Kosongkan untuk permanen
      <select name="masa_hari" size="4" style="height:96px;text-align:center">
        <option value="">Permanen</option>
        @foreach([1,3,7,14,30,60,90,180,365] as $hariPilihan)<option value="{{ $hariPilihan }}">{{ $hariPilihan }} hari</option>@endforeach
      </select>
    </label>
    <label>Tingkat admin
      <select name="tingkat" id="tingkat-admin-baru" style="width:100%;font:inherit;font-size:14px;color:var(--ink);background:var(--isian);border:1px solid var(--garis);border-radius:12px;padding:11px 14px">
        <option value="admin" selected>Admin, tab terbatas sesuai izin di bawah</option>
        <option value="head">Pengelola Utama, akses penuh dan kelola admin</option>
      </select>
    </label>
    <div class="izin-tab-bungkus">
      <p class="ket" style="font-size:12.5px;font-weight:800;color:var(--redup);margin-bottom:8px">Izin tab untuk Admin biasa</p>
      <div class="izin-tab-grid">
        @foreach(\App\Models\User::TAB_ADMIN as $kunci => $label)
          <label class="cek">
            <input type="checkbox" name="izin[]" value="{{ $kunci }}" {{ in_array($kunci, ['ringkasan', 'moderasi', 'laporan', 'ai']) ? 'checked' : '' }}>
            <span>{{ $label }}</span>
          </label>
        @endforeach
      </div>
    </div>
    <div style="grid-column:1/-1" class="catatan" id="pratinjau-izin-admin">Pratinjau izin: preset Moderator, tab terbatas sesuai centang.</div>
    <div style="grid-column:1/-1" class="kabar gagal" id="peringatan-head" hidden>Pengelola Utama bisa mengakses semua tab, kelola admin, database, backup, dan pemeliharaan. Berikan hanya ke orang yang benar benar dipercaya.</div>
    <label class="cek">
      <input type="checkbox" name="konfirmasi" value="1" required>
      <span>Saya yakin memberi akses admin platform ke orang ini.</span>
    </label>
    <div><button type="submit" class="tombol primer">Tambah admin</button></div>
  </form>
</section>


<section class="kartu" data-lipat="tutup">
  <div class="kepala">
    <div class="judul">
      <h2>Cara 1, undangan email tautan sekali pakai</h2>
      <p class="bantu">Tautan berlaku terbatas, hanya bisa dipakai sekali, bisa dicabut sebelum dipakai. Penerima wajib atur 2FA.</p>
    </div>
  </div>
  <form class="form-aksi form-admin-rapi" method="post" action="/admin/kelola-admin/undangan-tautan" style="margin-top:16px">
    @csrf
    <label>Email penerima
      <input type="email" name="email" required maxlength="120" autocomplete="off">
    </label>
    @include('admin._akses-admin')
    <label>Berlaku tautan, jam
      <input type="number" name="berlaku_jam" min="1" max="168" value="48">
    </label>
    <label class="cek"><input type="checkbox" name="konfirmasi" value="1" required><span>Kirim undangan admin ke email ini.</span></label>
    <div><button type="submit" class="tombol primer">Buat undangan tautan</button></div>
  </form>
</section>

<section class="kartu" data-lipat="tutup">
  <div class="kepala">
    <div class="judul">
      <h2>Cara 2, pilih akun terdaftar</h2>
      <p class="bantu">Akun pembeli terdaftar diangkat jadi admin. Akun toko tidak bisa, admin wajib terpisah. Ia wajib atur 2FA saat masuk.</p>
    </div>
  </div>
  <form class="cari" method="get" action="/admin/kelola-admin" style="margin-top:14px">
    <input type="search" name="cari_akun" value="{{ $cariAkun ?? '' }}" placeholder="Cari nama atau email akun" aria-label="Cari akun terdaftar">
    <button type="submit">Cari akun</button>
  </form>
  <form class="form-aksi form-admin-rapi" method="post" action="/admin/kelola-admin/pilih-akun" style="margin-top:16px">
    @csrf
    <label>Akun terdaftar
      <select name="user_id" required style="width:100%;font:inherit;font-size:14px;color:var(--ink);background:var(--isian);border:1px solid var(--garis);border-radius:12px;padding:11px 14px">
        <option value="">Pilih akun</option>
        @foreach($akunTerdaftar as $akun)
          <option value="{{ $akun->id }}">{{ $akun->name }} · {{ $akun->email }}</option>
        @endforeach
      </select>
    </label>
    @include('admin._akses-admin')
    <label class="cek"><input type="checkbox" name="konfirmasi" value="1" required><span>Akun ini diangkat jadi admin sekarang.</span></label>
    <div><button type="submit" class="tombol primer">Angkat jadi admin</button></div>
  </form>
  @if(method_exists($akunTerdaftar, 'links')){{ $akunTerdaftar->links() }}@endif
</section>

<section class="kartu" data-lipat="tutup">
  <div class="kepala">
    <div class="judul">
      <h2>Cara 3, kode manual sekali pakai</h2>
      <p class="bantu">Kode tampil sekali, sampaikan lewat jalur aman. Penerima menukar di halaman kode undangan, lalu wajib atur 2FA.</p>
    </div>
  </div>
  <form class="form-aksi form-admin-rapi" method="post" action="/admin/kelola-admin/undangan-kode" style="margin-top:16px">
    @csrf
    @include('admin._akses-admin')
    <label>Berlaku kode, jam
      <input type="number" name="berlaku_jam" min="1" max="168" value="48">
    </label>
    <label class="cek"><input type="checkbox" name="konfirmasi" value="1" required><span>Buat kode manual admin sekali pakai.</span></label>
    <div><button type="submit" class="tombol primer">Buat kode manual</button></div>
  </form>
</section>

<section class="kartu">
  <div class="kepala">
    <div class="judul">
      <h2>Undangan admin</h2>
      <p class="bantu">Cabut undangan yang belum dipakai bila salah kirim. Semua tercatat di audit.</p>
    </div>
  </div>
  <div class="saring">
    @foreach(['semua'=>'Semua','menunggu'=>'Menunggu dipakai','dipakai'=>'Sudah dipakai','dicabut'=>'Dicabut','kedaluwarsa'=>'Kedaluwarsa'] as $kunciStatus => $labelStatus)
      <a href="/admin/kelola-admin?status_undangan={{ $kunciStatus }}" class="{{ ($statusUndangan ?? 'semua') === $kunciStatus ? 'aktif' : '' }}">{{ $labelStatus }}</a>
    @endforeach
  </div>
  <div class="daftar-scroll undangan-scroll" tabindex="0" aria-label="Daftar undangan admin, dapat digulir">
  @forelse($undangan as $item)
    <div class="baris">
      <div class="isi">
        <div class="nama" style="white-space:normal">{{ $item->caraLabel() }} · {{ $item->email ?? 'tanpa email tujuan' }}</div>
        <div class="ket">
          {{ $item->tingkat === 'head' ? 'Pengelola Utama' : 'Admin' }} · preset {{ $item->preset ?? 'kustom' }}
          · berlaku sampai {{ $item->berlaku_sampai?->format('d M Y H:i') }}
          @if($item->akses_sampai)
            · akses sampai {{ $item->akses_sampai->format('d M Y') }}
          @endif
          · dibuat {{ $item->pembuat?->name }}
        </div>
      </div>
      <span class="badge {{ $item->masihBerlaku() ? 'hijau' : '' }}">{{ $item->statusLabel() }}</span>
    </div>
    @if($item->masihBerlaku())
      @include('admin._form-aksi', ['label' => 'Cabut undangan', 'url' => '/admin/kelola-admin/undangan/' . $item->id . '/cabut'])
    @endif
  @empty
    <p class="kosong">Belum ada undangan admin.</p>
  @endforelse
  </div>
  @if(method_exists($undangan, 'links')){{ $undangan->links() }}@endif
</section>

<section class="kartu daftar-scroll">
  <div class="kepala"><div class="judul"><h2>Riwayat perubahan izin admin</h2>
  <p class="bantu">Dari audit log, tanpa kata sandi atau token.</p></div></div>
  @forelse($riwayatIzin ?? [] as $riwayat)
    <div class="baris"><div class="isi"><div class="nama" style="white-space:normal">{{ $riwayat->aksi }}</div>
    <div class="ket">{{ $riwayat->created_at }}{{ $riwayat->alasan ? ' · ' . $riwayat->alasan : '' }}</div></div></div>
  @empty
    <p class="kosong">Belum ada riwayat perubahan izin.</p>
  @endforelse
</section>
<script>
(function(){
  var preset=document.getElementById('preset-admin-baru'),tingkat=document.getElementById('tingkat-admin-baru');
  if(!preset||!tingkat)return;
  var en=document.documentElement.lang==='en'||'{{ session('admin_bahasa', 'id') }}'==='en';
  var labelPreset=en?{moderator:'Moderator: summary, moderation, reports, stores, products, users',sengketa:'Dispute Handler: summary, disputes, reports',pantau:'System Monitor: summary, monitoring, system, audit',lengkap:'Full Admin: all operational tabs, still not Head Admin',kustom:'Custom: tabs follow the permission checkboxes below'}:{moderator:'Moderator: ringkasan, moderasi, laporan, toko, produk, pengguna',sengketa:'Penangan Sengketa: ringkasan, sengketa, laporan',pantau:'Pemantau Sistem: ringkasan, pantau, sistem, audit',lengkap:'Admin Lengkap: semua tab operasional, tetap bukan Pengelola Utama',kustom:'Kustom: tab sesuai centang izin di bawah'};
  function perbarui(){
    var kotak=document.getElementById('pratinjau-izin-admin');
    kotak.textContent=tingkat.value==='head'
      ? (en?'Permission preview: Head Admin, full access to all tabs and admin management.':'Pratinjau izin: Pengelola Utama, akses penuh semua tab dan kelola admin.')
      : (en?'Permission preview: ':'Pratinjau izin: ')+(labelPreset[preset.value]||preset.value)+'.';
    document.getElementById('peringatan-head').hidden=tingkat.value!=='head';
  }
  preset.addEventListener('change',perbarui);tingkat.addEventListener('change',perbarui);perbarui();
  var izinPreset=@json(collect(\App\Models\User::PRESET_ADMIN)->map(fn ($p) => $p['izin']));
  function sinkronCentang(pilih){
    if(!pilih||pilih.value==='kustom'||!izinPreset[pilih.value])return;
    var form=pilih.closest('form');if(!form)return;
    form.querySelectorAll('input[name="izin[]"]').forEach(function(kotak){
      kotak.checked=izinPreset[pilih.value].indexOf(kotak.value)!==-1;
    });
  }
  document.querySelectorAll('select[name="preset"]').forEach(function(pilih){
    pilih.addEventListener('change',function(){sinkronCentang(pilih);});
  });
  sinkronCentang(preset);
})();
</script>
@endsection
