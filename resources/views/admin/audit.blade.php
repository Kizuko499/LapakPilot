@extends('layouts.admin')
@section('judul', 'Audit Log')
@section('isi')
<div class="kepala-atas">
  <div>
    <span class="eyebrow">Keamanan</span>
    <h1>Audit log admin</h1>
    <p class="subjudul">Semua tindakan admin platform, siapa, kapan, dan alasannya. Ekspor CSV ikut tercatat sebagai tindakan.</p>
  </div>
  <a class="tombol primer" href="/admin/audit/ekspor.csv?dari={{ $saring['dari'] ?? '' }}&sampai={{ $saring['sampai'] ?? '' }}" style="margin-left:auto">Ekspor CSV</a>
</div>
<form class="cari" method="get" action="/admin/audit" style="margin:12px 0;flex-wrap:wrap">
  <label>Admin
    <select name="admin_id" aria-label="Saring admin">
      <option value="">Semua admin</option>
      @foreach($daftarAdmin ?? [] as $adm)
        <option value="{{ $adm->id }}" {{ ($saring['admin_id'] ?? '') == $adm->id ? 'selected' : '' }}>{{ $adm->name }}</option>
      @endforeach
    </select>
  </label>
  <label>Target
    <select name="target" aria-label="Saring jenis target">
      <option value="">Semua target</option>
      @foreach(['produk','toko','pengguna'] as $t)
        <option value="{{ $t }}" {{ ($saring['target'] ?? '') === $t ? 'selected' : '' }}>{{ ucfirst($t) }}</option>
      @endforeach
    </select>
  </label>
  <label>Dari tanggal<input type="date" name="dari" value="{{ $saring['dari'] ?? '' }}"></label>
  <label>Sampai tanggal<input type="date" name="sampai" value="{{ $saring['sampai'] ?? '' }}"></label>
  <input type="search" name="aksi" value="{{ $saring['aksi'] ?? '' }}" placeholder="Cari tindakan" aria-label="Cari tindakan audit">
  <button type="submit">Saring audit</button>
</form>
<section class="kartu" id="audit-daftar">
  <div class="kepala"><div class="judul"><h2>Tindakan admin tercatat</h2><p class="bantu">Terbaru di atas, baris baru muncul otomatis.</p></div></div>
  <p class="ket" style="font-size:12.5px;color:var(--redup)">Audit real time aktif, baris baru muncul otomatis tiap 10 detik tanpa muat ulang.</p>
  @forelse($daftar as $audit)
    <div class="baris">
      <div class="isi">
        <div class="nama" style="white-space:normal">{{ $audit->aksi }}</div>
        <div class="ket">
          {{ $audit->admin?->name ?? 'Sistem' }} · {{ $audit->created_at?->format('d M Y H:i') }} WIB
          @if($audit->alasan)
            <br>Alasan: {{ $audit->alasan }}
          @endif
        </div>
      </div>
      @if($audit->target_jenis)
        <span class="badge">{{ $audit->target_jenis }} #{{ $audit->target_id }}</span>
      @endif
    </div>
  @empty
    <p class="kosong">Belum ada tindakan admin tercatat.</p>
  @endforelse
  @if(method_exists($daftar, 'links'))
    {{ $daftar->links() }}
  @endif
</section>
<script>
(function(){
  var terakhir={{ $daftar->first()?->id ?? 0 }};
  function cek(){
    fetch('/admin/audit/terbaru?sesudah='+terakhir,{headers:{'Accept':'application/json'}})
      .then(function(r){return r.json()}).then(function(d){
        (d.baris||[]).slice().reverse().forEach(function(b){
          terakhir=Math.max(terakhir,b.id);
          var div=document.createElement('div');div.className='baris';
          div.innerHTML='<div class="isi"><div class="nama" style="white-space:normal"></div><div class="ket"></div></div>';
          div.querySelector('.nama').textContent=b.aksi;
          div.querySelector('.ket').textContent=b.admin+' · '+b.waktu+' WIB'+(b.alasan?' · Alasan: '+b.alasan:'');
          var kartu=document.getElementById('audit-daftar');
          var wadah=kartu.querySelector('.isi-bagian')||kartu;
          wadah.insertBefore(div,wadah.children[1]||null);
        });
      }).catch(function(){});
  }
  setInterval(cek,10000);
})();
</script>
@endsection
