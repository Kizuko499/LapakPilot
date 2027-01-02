<article class="laporan">
  <div class="laporan-atas">
    <span class="badge kuat">{{ $laporan->jenisLabel() }}</span>
    <span class="badge">{{ $laporan->statusLabel() }}</span>
    @php $skorKartu = $laporan->skorRisiko(); @endphp
    <span class="badge {{ $skorKartu >= 70 ? 'kuat' : '' }}">{{ $skorKartu >= 70 ? 'Risiko tinggi' : ($skorKartu >= 45 ? 'Risiko sedang' : 'Risiko rendah') }} {{ $skorKartu }}</span>
    <span class="badge {{ $laporan->lewatSla() ? 'kuat' : '' }}">SLA {{ $laporan->slaJam() }} jam{{ $laporan->lewatSla() ? ', lewat SLA' : '' }}</span>
    <span class="badge">{{ $laporan->petugas ? 'Petugas ' . $laporan->petugas->name : 'Belum ditugaskan' }}</span>
    <span class="waktu">{{ $laporan->created_at?->diffForHumans() }}</span>
  </div>
  <div class="isi">{{ $laporan->namaTarget() }}</div>
  @foreach($laporan->sinyalSpam() as $sinyal)
    <p class="ket"><span class="badge kuat">Spam / duplikat</span> {{ $sinyal }}</p>
  @endforeach
  <p class="ket">
    Alasan: {{ $laporan->alasan }}
    @if($laporan->keterangan)
      <br>{{ $laporan->keterangan }}
    @endif
    <br>Pelapor: {{ $laporan->pelapor?->name ?? 'Akun sudah tidak ada' }}
    @if($laporan->hasil)
      <br>Hasil tinjau: {{ $laporan->hasil }}
      @if($laporan->peninjau)
        oleh {{ $laporan->peninjau->name }}
      @endif
    @endif
  </p>
  @if($laporan->status === 'menunggu')
    <form method="post" action="/admin/moderasi/{{ $laporan->id }}/tugaskan" style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px">
      @csrf
      <select name="ditugaskan_ke" style="flex:1;min-width:180px;font:inherit;font-size:13px;color:var(--ink);background:var(--kartu);border:1px solid var(--garis);border-radius:12px;padding:9px 12px">
        <option value="">Belum ditugaskan</option>
        @foreach($daftarPetugas ?? \App\Models\User::where('role', 'admin_platform')->orderBy('name')->get(['id', 'name']) as $petugas)
          <option value="{{ $petugas->id }}" {{ $laporan->ditugaskan_ke === $petugas->id ? 'selected' : '' }}>{{ $petugas->name }}</option>
        @endforeach
      </select>
      <button type="submit" class="tombol">Tugaskan kasus</button>
    </form>
    @if($laporan->jenis === 'produk')
      @include('admin._form-aksi', ['label' => 'Sembunyikan produk', 'url' => '/admin/produk/' . $laporan->target_id . '/sembunyikan'])
    @endif
    @if($laporan->jenis === 'toko')
      @include('admin._form-aksi', ['label' => 'Bekukan toko', 'url' => '/admin/toko/' . $laporan->target_id . '/bekukan'])
    @endif
    @if($laporan->jenis === 'pengguna')
      @include('admin._form-aksi', ['label' => 'Batasi akun', 'url' => '/admin/pengguna/' . $laporan->target_id . '/batasi'])
    @endif
    @include('admin._form-aksi', ['label' => 'Selesaikan tanpa tindakan', 'url' => '/admin/laporan/' . $laporan->id . '/selesaikan', 'bahaya' => false])
    @include('admin._form-aksi', ['label' => 'Abaikan laporan', 'url' => '/admin/laporan/' . $laporan->id . '/abaikan', 'bahaya' => false])
  @endif
</article>
