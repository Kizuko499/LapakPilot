@extends('layouts.admin')
@section('judul', 'Sengketa Refund')
@section('isi')
<span class="eyebrow">Sengketa refund</span>
<h1>Sengketa refund dan retur</h1>
<p class="subjudul">Keputusan sengketa oleh admin manusia. Nominal tetap dari server dan dana tetap dikembalikan manual oleh toko, admin tidak memegang uang pembeli.</p>
<section class="statistik" style="grid-template-columns:repeat(3,1fr)">
  <div class="stat"><div class="angka">{{ $menua['lebih_3_hari'] }}</div><div class="label">Sengketa lebih dari 3 hari</div></div>
  <div class="stat"><div class="angka">{{ $menua['lebih_7_hari'] }}</div><div class="label">Sengketa lebih dari 7 hari</div></div>
  <div class="stat"><div class="angka">{{ $menua['tertua_hari'] }} hari</div><div class="label">Sengketa terbuka tertua</div></div>
</section>
<div class="saring">
  <a href="/admin/sengketa?saring=sengketa" class="{{ $saring === 'sengketa' ? 'aktif' : '' }}">Sengketa terbuka</a>
  <a href="/admin/sengketa?saring=menunggu" class="{{ $saring === 'menunggu' ? 'aktif' : '' }}">Menunggu toko</a>
  <a href="/admin/sengketa?saring=semua" class="{{ $saring === 'semua' ? 'aktif' : '' }}">Semua refund</a>
</div>
<section class="kartu">
  @forelse($daftar as $refund)
    <article class="laporan">
      <div class="laporan-atas">
        <span class="badge kuat">{{ ucfirst($refund->jenis) }}</span>
        <span class="badge">{{ $refund->labelStatus() }}</span>
        @if($refund->sengketa_pada && ! $refund->diputuskan_admin_pada)
          <span class="badge">Sengketa terbuka</span>
          @if($refund->sengketa_pada->lt(now()->subDays(7)))
            <span class="badge kuat">Menua {{ (int) $refund->sengketa_pada->diffInDays(now()) }} hari, prioritas</span>
          @elseif($refund->sengketa_pada->lt(now()->subDays(3)))
            <span class="badge kuat">Menua {{ (int) $refund->sengketa_pada->diffInDays(now()) }} hari</span>
          @endif
        @endif
        <span class="waktu">{{ $refund->created_at?->diffForHumans() }}</span>
      </div>
      <div class="isi">Pesanan #{{ $refund->order_id }} · Rp{{ number_format($refund->nominal, 0, ',', '.') }}</div>
      <p class="ket">
        Pembeli {{ $refund->user?->name }} · Toko {{ $refund->store?->name }}
        <br>Alasan pembeli: {{ $refund->alasan }}
        @if($refund->catatan_penjual)
          <br>Catatan toko: {{ $refund->catatan_penjual }}
        @endif
        @if($refund->catatan_sengketa)
          <br>Catatan sengketa: {{ $refund->catatan_sengketa }}
        @endif
        @if($refund->keputusan_admin)
          <br>Keputusan admin: {{ $refund->keputusan_admin }}
        @endif
      </p>
      <details class="rincian">
        <summary>Detail sengketa</summary>
        <div class="rincian-isi"><dl class="rincian-grid">
          <div><dt>Pesanan</dt><dd>#{{ $refund->order_id }}{{ $refund->order?->status ? ' · ' . $refund->order->status : '' }}</dd></div>
          <div><dt>Nominal server</dt><dd>Rp{{ number_format($refund->nominal, 0, ',', '.') }}</dd></div>
          <div><dt>Jenis</dt><dd>{{ ucfirst($refund->jenis) }}</dd></div>
          <div><dt>Status</dt><dd>{{ $refund->labelStatus() }}</dd></div>
          <div><dt>Diajukan</dt><dd>{{ $refund->created_at?->format('d M Y H:i') }}</dd></div>
          <div><dt>Ditandai sengketa</dt><dd>{{ $refund->sengketa_pada?->format('d M Y H:i') ?: 'Belum' }}</dd></div>
          <div><dt>Diputuskan admin</dt><dd>{{ $refund->diputuskan_admin_pada?->format('d M Y H:i') ?: 'Belum' }}</dd></div>
          <div><dt>Keputusan toko</dt><dd>{{ $refund->diputuskan_pada?->format('d M Y H:i') ?: 'Belum diputuskan toko' }}{{ $refund->catatan_penjual ? ' · ' . $refund->catatan_penjual : '' }}</dd></div>
          <div><dt>Retur</dt><dd>{{ $refund->retur_kurir ? $refund->retur_kurir . ' ' . $refund->retur_resi : 'Belum ada resi retur' }}{{ $refund->retur_diterima_pada ? ' · diterima toko ' . $refund->retur_diterima_pada->format('d M Y H:i') : '' }}</dd></div>
          <div><dt>Pengembalian dana</dt><dd>{{ $refund->status === 'selesai_manual' ? 'Sudah dikembalikan manual oleh toko' . ($refund->refund_selesai_pada ? ' ' . $refund->refund_selesai_pada->format('d M Y H:i') : '') : 'Belum dieksekusi. Persetujuan bukan bukti dana sudah kembali.' }}</dd></div>
          <div><dt>Bukti pembeli</dt><dd>@if($refund->bukti_path)<a href="/admin/sengketa/{{ $refund->id }}/bukti" target="_blank" rel="noopener">Lihat bukti unggahan pembeli</a>@else Tidak ada bukti unggahan @endif</dd></div>
        </dl></div>
      </details>
      @if($refund->status !== 'selesai_manual' && ! $refund->diputuskan_admin_pada)
        @if(! $refund->sengketa_pada)
          @include('admin._form-aksi', ['label' => 'Tandai sengketa', 'url' => '/admin/sengketa/' . $refund->id . '/tandai', 'bahaya' => false])
        @endif
        <details class="aksi-detail">
          <summary>Putuskan memihak pembeli</summary>
          <form class="form-aksi" method="post" action="/admin/sengketa/{{ $refund->id }}/putuskan">
            @csrf
            <input type="hidden" name="keputusan" value="pembeli">
            <label>Alasan keputusan, tercatat di audit
              <input type="text" name="alasan" required minlength="5" maxlength="300">
            </label>
            <label class="cek">
              <input type="checkbox" name="konfirmasi" value="1" required>
              <span>Saya sudah meninjau bukti dan yakin memihak pembeli. Toko wajib mengembalikan dana manual.</span>
            </label>
            <div><button type="submit" class="tombol primer">Putuskan memihak pembeli</button></div>
          </form>
        </details>
        <details class="aksi-detail">
          <summary>Putuskan memihak toko</summary>
          <form class="form-aksi" method="post" action="/admin/sengketa/{{ $refund->id }}/putuskan">
            @csrf
            <input type="hidden" name="keputusan" value="toko">
            <label>Alasan keputusan, tercatat di audit
              <input type="text" name="alasan" required minlength="5" maxlength="300">
            </label>
            <label class="cek">
              <input type="checkbox" name="konfirmasi" value="1" required>
              <span>Saya sudah meninjau bukti dan yakin memihak toko. Pengajuan refund ditolak.</span>
            </label>
            <div><button type="submit" class="tombol bahaya">Putuskan memihak toko</button></div>
          </form>
        </details>
      @endif
    </article>
  @empty
    <p class="kosong">Tidak ada refund pada saringan ini.</p>
  @endforelse
  @if(method_exists($daftar, 'links'))
    {{ $daftar->links() }}
  @endif
</section>
@endsection
