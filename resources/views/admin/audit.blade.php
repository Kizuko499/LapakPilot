@extends('layouts.admin')
@section('judul', 'Audit Log')
@section('isi')
<div class="kepala-atas">
  <div>
    <span class="eyebrow">Keamanan</span>
    <h1>Audit log admin</h1>
    <p class="subjudul">Semua tindakan admin platform, siapa, kapan, dan alasannya. Ekspor CSV ikut tercatat sebagai tindakan.</p>
  </div>
  <a class="tombol primer" href="/admin/audit/ekspor.csv" style="margin-left:auto">Ekspor CSV</a>
</div>
<section class="kartu" id="audit-daftar">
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
          kartu.insertBefore(div,kartu.children[1]||null);
        });
      }).catch(function(){});
  }
  setInterval(cek,10000);
})();
</script>
@endsection
