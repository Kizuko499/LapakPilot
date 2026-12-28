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
