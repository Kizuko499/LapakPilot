@extends('layouts.admin')
@section('judul', 'Pantau Sambungan dan Error')
@section('isi')
<span class="eyebrow">Pantau</span>
<h1>Sambungan dan error</h1>
<p class="subjudul">Keadaan sambungan semua toko dan error proses latar. Token dan kredensial tidak pernah ditampilkan di sini.</p>

<section class="kartu">
  <div class="kepala">
    <div class="judul">
      <h2>Sambungan per kanal</h2>
      <p class="bantu">Telegram, Discord, WhatsApp, Email, dan Google Drive semua toko.</p>
    </div>
  </div>
  @forelse($perChannel as $baris)
    <div class="baris">
      <div class="isi">
        <div class="nama" style="text-transform:capitalize">{{ $baris->channel }}</div>
        <div class="ket">Status {{ str_replace('_', ' ', $baris->status) }}</div>
      </div>
      <span class="badge">{{ $baris->jumlah }} toko</span>
    </div>
  @empty
    <p class="kosong">Belum ada sambungan toko tercatat.</p>
  @endforelse
</section>

<section class="kartu">
  <div class="kepala">
    <div class="judul">
      <h2>Sambungan perlu perhatian</h2>
      <p class="bantu">Belum terhubung, menunggu pasangan, atau bermasalah.</p>
    </div>
  </div>
  @forelse($bermasalah as $sambungan)
    <div class="baris" style="flex-wrap:wrap">
      <div class="isi">
        <div class="nama" style="text-transform:capitalize">{{ $sambungan->channel }} · {{ $sambungan->store?->name }}</div>
        <div class="ket">
          Status {{ str_replace('_', ' ', $sambungan->status) }}
          · diperbarui {{ $sambungan->updated_at?->diffForHumans() }}
          @if($sambungan->terakhir_uji_pada)
            · terakhir uji {{ $sambungan->terakhir_uji_pada->diffForHumans() }}
          @endif
        </div>
      </div>
      <details class="rincian" style="flex-basis:100%">
        <summary>Detail sambungan</summary>
        <div class="rincian-isi"><dl class="rincian-grid">
          <div><dt>Kanal</dt><dd style="text-transform:capitalize">{{ $sambungan->channel }}</dd></div>
          <div><dt>Toko</dt><dd>{{ $sambungan->store?->name ?: 'Toko tidak ditemukan' }}</dd></div>
          <div><dt>Status</dt><dd>{{ str_replace('_', ' ', $sambungan->status) }}</dd></div>
          <div><dt>Diperbarui</dt><dd>{{ $sambungan->updated_at?->format('d M Y H:i') }}</dd></div>
          <div><dt>Terakhir uji</dt><dd>{{ $sambungan->terakhir_uji_pada?->format('d M Y H:i') ?: 'Belum pernah diuji' }}</dd></div>
        </dl></div>
      </details>
    </div>
  @empty
    <p class="kosong">Semua sambungan terhubung. Tidak ada yang perlu perhatian.</p>
  @endforelse
</section>

<section class="kartu">
  <div class="kepala">
    <div class="judul">
      <h2>Error terakhir</h2>
      <p class="bantu">{{ $antreanGagal['jumlah'] }} proses antrean gagal tercatat.</p>
    </div>
  </div>
  @forelse($jurnalGagal as $jurnal)
    <div class="baris">
      <div class="isi">
        <div class="nama" style="white-space:normal;text-transform:capitalize">{{ $jurnal->channel }} · {{ $jurnal->store?->name }}</div>
        <div class="ket">{{ $jurnal->aksi }} · {{ $jurnal->pesan }} · {{ $jurnal->created_at?->diffForHumans() }}</div>
      </div>
      <span class="badge kuat">{{ $jurnal->status }}</span>
    </div>
  @empty
  @endforelse
  @forelse($antreanGagal['daftar'] as $gagal)
    <div class="baris">
      <div class="isi">
        <div class="nama" style="white-space:normal">Antrean {{ $gagal->queue }}</div>
        <div class="ket">Gagal {{ $gagal->failed_at }}. Detail teknis hanya di log server.</div>
      </div>
      <span class="badge kuat">Gagal</span>
    </div>
  @empty
  @endforelse
  @forelse($errorAgen as $log)
    <div class="baris">
      <div class="isi">
        <div class="nama" style="white-space:normal">Agen toko · {{ $log->action }}</div>
        <div class="ket">{{ \Illuminate\Support\Str::limit((string) $log->result, 160) }} · {{ $log->created_at?->diffForHumans() }}</div>
      </div>
    </div>
  @empty
  @endforelse
  @if($jurnalGagal->isEmpty() && $antreanGagal['daftar']->isEmpty() && $errorAgen->isEmpty())
    <p class="kosong">Tidak ada error tercatat. Semua berjalan.</p>
  @endif
</section>
@endsection
