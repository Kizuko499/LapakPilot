@extends('layouts.admin')
@section('judul', 'Ringkasan Admin')
@section('isi')
@php
  $bolehToko = auth()->user()->bolehTabAdmin('toko');
  $bolehProduk = auth()->user()->bolehTabAdmin('produk');
  $bolehPengguna = auth()->user()->bolehTabAdmin('pengguna');
  $bolehLaporan = auth()->user()->bolehTabAdmin('laporan');
  $bolehSengketa = auth()->user()->bolehTabAdmin('sengketa');
  $bolehModerasi = auth()->user()->bolehTabAdmin('moderasi') || $bolehLaporan;
  $bolehAudit = auth()->user()->bolehTabAdmin('audit');
@endphp
<div class="kepala-atas">
  <div>
    <span class="eyebrow">Khusus admin platform</span>
    <h1>Halo, {{ auth()->user()->name }}. Platform aman terkendali.</h1>
    <p class="subjudul">
      @if($bolehLaporan){{ $statistik['laporan_menunggu'] }} laporan menunggu ditinjau. @endif
      @if($bolehSengketa){{ $statistik['sengketa'] }} sengketa refund terbuka. @endif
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
    @if($bolehToko)
      <div class="angka">{{ number_format($statistik['toko_aktif'], 0, ',', '.') }}</div>
      <div class="label">Toko aktif</div>
      <div class="label">{{ $statistik['toko_terverifikasi'] }} terverifikasi · {{ $statistik['toko_beku'] }} dibekukan</div>
    @else
      <div class="angka">—</div>
      <div class="label">Toko aktif</div>
      <div class="label"><span class="badge">Tab Toko tidak diizinkan</span></div>
    @endif
  </div>
  <div class="stat">
    @if($bolehProduk)
      <div class="angka">{{ number_format($statistik['produk_tayang'], 0, ',', '.') }}</div>
      <div class="label">Produk tayang</div>
      <div class="label">{{ $statistik['produk_sembunyi'] }} disembunyikan admin</div>
    @else
      <div class="angka">—</div>
      <div class="label">Produk tayang</div>
      <div class="label"><span class="badge">Tab Produk tidak diizinkan</span></div>
    @endif
  </div>
  <div class="stat">
    @if($bolehPengguna)
      <div class="angka">{{ number_format($statistik['pengguna'], 0, ',', '.') }}</div>
      <div class="label">Pengguna terdaftar</div>
      <div class="label">{{ $statistik['pengguna_dibatasi'] }} akun dibatasi</div>
    @else
      <div class="angka">—</div>
      <div class="label">Pengguna terdaftar</div>
      <div class="label"><span class="badge">Tab Pengguna tidak diizinkan</span></div>
    @endif
  </div>
  <div class="stat">
    @if($bolehLaporan)
      <div class="angka">{{ number_format($statistik['laporan_menunggu'], 0, ',', '.') }}</div>
      <div class="label">Laporan menunggu</div>
      <div class="label">@if($bolehSengketa){{ $statistik['refund_menunggu'] }} refund menunggu toko @else<span class="badge">Tab Sengketa tidak diizinkan</span>@endif</div>
    @else
      <div class="angka">—</div>
      <div class="label">Laporan menunggu</div>
      <div class="label"><span class="badge">Tab Laporan tidak diizinkan</span></div>
    @endif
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
      <p class="kosong">Tidak ada yang cocok pada tab yang diizinkan untuk akunmu. Coba kata lain.</p>
    @endif
    @unless($bolehToko && $bolehProduk && $bolehPengguna)
      <p class="kosong">Sebagian tab tidak diizinkan untuk akunmu, hasil dari tab itu tidak ditampilkan.</p>
    @endunless
  </section>
@endif

<div class="kolom">
  <section class="kartu">
    <div class="kepala">
      <div class="judul">
        <h2>Antrean moderasi</h2>
        <p class="bantu">Paling lama menunggu tampil duluan.</p>
      </div>
      @if($bolehModerasi)<a class="aksi" href="/admin/moderasi">Lihat semua</a>@else<span class="badge">Tab Moderasi tidak diizinkan</span>@endif
    </div>
    @if(! $bolehModerasi)
      <p class="kosong">Tab Moderasi dan Laporan tidak diizinkan untuk akunmu.</p>
    @endif
    @forelse($antrean as $laporan)
      @include('admin._kartu-laporan', ['laporan' => $laporan])
    @empty
      <div style="text-align:center;padding:10px 0 4px">
        <img class="raka-kosong-img" src="/images/raka/raka-bundaran.jpg" alt="Raka, AI admin LapakPilot" loading="lazy">
        @if($bolehModerasi)<p class="kosong">Tidak ada laporan menunggu. Platform bersih, kata Raka.</p>@endif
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
        @if($bolehToko)<a class="aksi" href="/admin/toko">Semua toko</a>@else<span class="badge">Tab Toko tidak diizinkan</span>@endif
      </div>
      <div class="daftar-scroll toko-terbaru-scroll" tabindex="0" aria-label="Daftar toko terbaru, dapat digulir">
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
        <p class="kosong">{{ $bolehToko ? 'Belum ada toko.' : 'Tab Toko tidak diizinkan untuk akunmu.' }}</p>
      @endforelse
      </div>
    </section>
    <section class="kartu">
      <div class="kepala">
        <div class="judul">
          <h2>Audit terakhir</h2>
          <p class="bantu">Siapa melakukan apa, kapan, dan alasannya.</p>
        </div>
        @if($bolehAudit)<a class="aksi" href="/admin/audit">Audit log</a>@else<span class="badge">Tab Audit Log tidak diizinkan</span>@endif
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
        <p class="kosong">{{ $bolehAudit ? 'Belum ada tindakan admin tercatat.' : 'Tab Audit Log tidak diizinkan untuk akunmu.' }}</p>
      @endforelse
    </section>
  </div>
</div>
@endsection
