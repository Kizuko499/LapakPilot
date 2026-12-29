@extends('layouts.admin')
@section('judul', 'Pengumuman')
@section('isi')
<span class="eyebrow">Pengumuman</span>
<h1>Pengumuman platform</h1>
<p class="subjudul">Tampil sebagai banner lembut untuk pembeli, penjual, atau semua. Jadwal mulai dan selesai opsional.</p>

<section class="kartu" data-lipat="tutup">
  <div class="kepala">
    <div class="judul">
      <h2>Buat pengumuman</h2>
      <p class="bantu">Bahasa manusia, singkat, dan jelas siapa sasarannya.</p>
    </div>
  </div>
  <form class="form-aksi" method="post" action="/admin/pengumuman" style="margin-top:16px">
    @csrf
    <label>Judul
      <input type="text" name="judul" required maxlength="140" placeholder="Misalnya Pemeliharaan terjadwal malam ini">
    </label>
    <label>Isi pengumuman
      <input type="text" name="isi" required maxlength="2000" placeholder="Isi singkat yang mudah dipahami">
    </label>
    <label>Sasaran
      <select name="sasaran" required>
        <option value="semua">Semua pengguna</option>
        <option value="pembeli">Pembeli saja</option>
        <option value="penjual">Penjual saja</option>
      </select>
    </label>
    <label>Mulai tayang, opsional
      <input type="datetime-local" name="mulai_pada">
    </label>
    <label>Selesai tayang, opsional
      <input type="datetime-local" name="selesai_pada">
    </label>
    <label class="cek">
      <input type="checkbox" name="konfirmasi" value="1" required>
      <span>Saya yakin menerbitkan pengumuman ini.</span>
    </label>
    <div><button type="submit" class="tombol primer">Terbitkan pengumuman</button></div>
  </form>
</section>

<section class="kartu">
  <div class="kepala">
    <div class="judul">
      <h2>Pengumuman tercatat</h2>
      <p class="bantu">Nonaktifkan kapan saja, tercatat di audit.</p>
    </div>
  </div>
  @forelse($daftar as $pengumuman)
    <article class="laporan">
      <div class="laporan-atas">
        <span class="badge">{{ $pengumuman->sasaranLabel() }}</span>
        @if($pengumuman->aktif)
          <span class="badge hijau">Aktif</span>
        @else
          <span class="badge kuat">Nonaktif</span>
        @endif
        <span class="waktu">{{ $pengumuman->created_at?->diffForHumans() }}</span>
      </div>
      <div class="isi">{{ $pengumuman->judul }}</div>
      <p class="ket">
        {{ $pengumuman->isi }}
        <br>Oleh {{ $pengumuman->pembuat?->name ?? 'Admin' }}
        @if($pengumuman->mulai_pada)
          · mulai {{ $pengumuman->mulai_pada->format('d M Y H:i') }}
        @endif
        @if($pengumuman->selesai_pada)
          · selesai {{ $pengumuman->selesai_pada->format('d M Y H:i') }}
        @endif
      </p>
      <details class="rincian">
        <summary>Detail pengumuman</summary>
        <div class="rincian-isi"><dl class="rincian-grid">
          <div><dt>Sasaran</dt><dd>{{ $pengumuman->sasaranLabel() }}</dd></div>
          <div><dt>Keadaan</dt><dd>{{ $pengumuman->aktif ? 'Aktif' : 'Nonaktif' }}</dd></div>
          <div><dt>Dibuat oleh</dt><dd>{{ $pengumuman->pembuat?->name ?? 'Admin' }}</dd></div>
          <div><dt>Mulai tayang</dt><dd>{{ $pengumuman->mulai_pada?->format('d M Y H:i') ?: 'Langsung' }}</dd></div>
          <div><dt>Selesai tayang</dt><dd>{{ $pengumuman->selesai_pada?->format('d M Y H:i') ?: 'Tanpa batas' }}</dd></div>
        </dl></div>
      </details>
      @include('admin._form-aksi', [
        'label' => $pengumuman->aktif ? 'Nonaktifkan pengumuman' : 'Aktifkan pengumuman',
        'url' => '/admin/pengumuman/' . $pengumuman->id . '/saklar',
        'bahaya' => $pengumuman->aktif,
      ])
    </article>
  @empty
    <p class="kosong">Belum ada pengumuman.</p>
  @endforelse
  @if(method_exists($daftar, 'links'))
    {{ $daftar->links() }}
  @endif
</section>
@endsection
