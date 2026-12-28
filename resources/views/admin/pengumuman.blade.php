@extends('layouts.admin')
@section('judul', 'Pengumuman')
@section('isi')
<span class="eyebrow">Pengumuman</span>
<h1>Pengumuman platform</h1>
<p class="subjudul">Tampil sebagai banner lembut untuk pembeli, penjual, atau semua. Jadwal mulai dan selesai opsional.</p>

<section class="kartu">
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
      <input type="text" name="sasaran" required list="sasaran-pengumuman" placeholder="semua, pembeli, atau penjual">
      <datalist id="sasaran-pengumuman">
        <option value="semua"></option>
        <option value="pembeli"></option>
        <option value="penjual"></option>
      </datalist>
    </label>
    <label>Mulai tayang, opsional
      <input type="text" name="mulai_pada" placeholder="2026-12-27 19:00">
    </label>
    <label>Selesai tayang, opsional
      <input type="text" name="selesai_pada" placeholder="2026-12-28 19:00">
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
