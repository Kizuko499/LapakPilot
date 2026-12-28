@extends('layouts.admin')
@section('judul', 'Ringkasan Admin')
@section('isi')
<div class="kepala-atas">
  <div>
    <span class="eyebrow">Khusus admin platform</span>
    <h1>Halo, {{ auth()->user()->name }}. Platform aman terkendali.</h1>
    <p class="subjudul">
      {{ $statistik['laporan_menunggu'] }} laporan menunggu ditinjau,
      {{ $statistik['sengketa'] }} sengketa refund terbuka.
      Semua tindakan moderasi tercatat di audit log, tidak ada yang berubah diam-diam.
    </p>
  </div>
  <form class="cari" method="get" action="/admin">
    <input type="search" name="q" value="{{ $q }}" placeholder="Cari toko, produk, atau pengguna" aria-label="Cari toko, produk, atau pengguna">
    <button type="submit">Cari</button>
  </form>
</div>

<section class="statistik">
  <div class="stat">
    <div class="angka">{{ number_format($statistik['toko_aktif'], 0, ',', '.') }}</div>
    <div class="label">Toko aktif</div>
    <div class="label">{{ $statistik['toko_terverifikasi'] }} terverifikasi · {{ $statistik['toko_beku'] }} dibekukan</div>
  </div>
  <div class="stat">
    <div class="angka">{{ number_format($statistik['produk_tayang'], 0, ',', '.') }}</div>
    <div class="label">Produk tayang</div>
    <div class="label">{{ $statistik['produk_sembunyi'] }} disembunyikan admin</div>
  </div>
  <div class="stat">
    <div class="angka">{{ number_format($statistik['pengguna'], 0, ',', '.') }}</div>
    <div class="label">Pengguna terdaftar</div>
    <div class="label">{{ $statistik['pengguna_dibatasi'] }} akun dibatasi</div>
  </div>
  <div class="stat">
    <div class="angka">{{ number_format($statistik['laporan_menunggu'], 0, ',', '.') }}</div>
    <div class="label">Laporan menunggu</div>
    <div class="label">{{ $statistik['refund_menunggu'] }} refund menunggu toko</div>
  </div>
</section>

@if($hasilCari)
  <section class="kartu">
    <div class="kepala">
      <div class="judul">
        <h2>Hasil cari “{{ $q }}”</h2>
        <p class="bantu">Toko, produk, dan pengguna yang cocok.</p>
      </div>
    </div>
    @forelse($hasilCari['toko'] as $toko)
      <div class="baris">
        <div class="avatar">{{ mb_strtoupper(mb_substr($toko->name, 0, 1)) }}</div>
        <div class="isi">
          <div class="nama">{{ $toko->name }}</div>
          <div class="ket">Toko · {{ $toko->city }} · {{ $toko->dibekukan_pada ? 'Dibekukan' : ($toko->is_active ? 'Aktif' : 'Nonaktif') }}</div>
        </div>
        <a class="aksi" href="/admin/toko?q={{ urlencode($toko->name) }}">Tinjau</a>
      </div>
    @empty
    @endforelse
    @forelse($hasilCari['produk'] as $produk)
      <div class="baris">
        <div class="avatar">{{ mb_strtoupper(mb_substr($produk->name, 0, 1)) }}</div>
        <div class="isi">
          <div class="nama">{{ $produk->name }}</div>
          <div class="ket">Produk · {{ $produk->store?->name }} · Rp{{ number_format($produk->price, 0, ',', '.') }}</div>
        </div>
        <a class="aksi" href="/admin/produk?q={{ urlencode($produk->name) }}">Tinjau</a>
      </div>
    @empty
    @endforelse
    @forelse($hasilCari['pengguna'] as $pengguna)
      <div class="baris">
        <div class="avatar">{{ mb_strtoupper(mb_substr($pengguna->name, 0, 1)) }}</div>
        <div class="isi">
          <div class="nama">{{ $pengguna->name }}</div>
          <div class="ket">Pengguna · {{ $pengguna->email }} · {{ $pengguna->role }}</div>
        </div>
        <a class="aksi" href="/admin/pengguna?q={{ urlencode($pengguna->email) }}">Tinjau</a>
      </div>
    @empty
    @endforelse
    @if($hasilCari['toko']->isEmpty() && $hasilCari['produk']->isEmpty() && $hasilCari['pengguna']->isEmpty())
      <p class="kosong">Tidak ada yang cocok. Coba kata lain.</p>
    @endif
  </section>
@endif

<div class="kolom">
  <section class="kartu">
    <div class="kepala">
      <div class="judul">
        <h2>Antrean moderasi</h2>
        <p class="bantu">Paling lama menunggu tampil duluan.</p>
      </div>
      <a class="aksi" href="/admin/moderasi">Lihat semua</a>
    </div>
    @forelse($antrean as $laporan)
      @include('admin._kartu-laporan', ['laporan' => $laporan])
    @empty
      <div style="text-align:center;padding:10px 0 4px">
        <img src="/images/raka/raka-full.jpg" alt="Raka, AI admin LapakPilot" loading="lazy"
          style="width:min(220px,70%);border-radius:24px;object-fit:cover">
        <p class="kosong">Tidak ada laporan menunggu. Platform bersih, kata Raka.</p>
      </div>
    @endforelse
  </section>
  <div class="tumpuk">
    <section class="kartu">
      <div class="kepala">
        <div class="judul">
          <h2>Toko terbaru</h2>
          <p class="bantu">Baru bergabung di LapakPilot.</p>
        </div>
        <a class="aksi" href="/admin/toko">Semua toko</a>
      </div>
      @forelse($tokoTerbaru as $toko)
        <div class="baris">
          <div class="avatar">{{ mb_strtoupper(mb_substr($toko->name, 0, 1)) }}</div>
          <div class="isi">
            <div class="nama">{{ $toko->name }}</div>
            <div class="ket">{{ $toko->city }} · {{ $toko->created_at?->diffForHumans() }}</div>
          </div>
          @if($toko->terverifikasi_pada)
            <span class="badge hijau">Terverifikasi</span>
          @endif
          @if($toko->dibekukan_pada)
            <span class="badge kuat">Dibekukan</span>
          @endif
        </div>
      @empty
        <p class="kosong">Belum ada toko.</p>
      @endforelse
    </section>
    <section class="kartu">
      <div class="kepala">
        <div class="judul">
          <h2>Audit terakhir</h2>
          <p class="bantu">Siapa melakukan apa, kapan, dan alasannya.</p>
        </div>
        <a class="aksi" href="/admin/audit">Audit log</a>
      </div>
      @forelse($auditTerakhir as $audit)
        <div class="baris">
          <div class="isi">
            <div class="nama" style="white-space:normal">{{ $audit->aksi }}</div>
            <div class="ket">
              {{ $audit->admin?->name ?? 'Sistem' }} · {{ $audit->created_at?->diffForHumans() }}
              @if($audit->alasan)
                · {{ $audit->alasan }}
              @endif
            </div>
          </div>
        </div>
      @empty
        <p class="kosong">Belum ada tindakan admin tercatat.</p>
      @endforelse
    </section>
  </div>
</div>
@endsection
