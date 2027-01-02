@extends('layouts.admin')
@section('judul', 'Audit Log')
@section('isi')
<div class="kepala-atas">
  <div>
    <span class="eyebrow">Keamanan</span>
    <h1>Audit log admin</h1>
    <p class="subjudul">Semua tindakan admin platform, siapa, kapan, dan alasannya. Ekspor CSV mengikuti saringan aktif, maksimal 1.000 baris terbaru. Bila hasil saringan lebih dari itu, persempit tanggal atau kata kunci supaya tidak terpotong. Ekspor ikut tercatat sebagai tindakan.</p>
  </div>
  <a class="tombol primer" href="/admin/audit/ekspor.csv?{{ http_build_query(array_filter($saring ?? [])) }}" style="margin-left:auto">Ekspor CSV</a>
</div>
<form class="cari konsol-isi" method="get" action="/admin/audit" style="margin:12px 0;flex-wrap:wrap">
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
  <label>Dari tanggal<input type="date" name="dari" data-roda-tanggal value="{{ $saring['dari'] ?? '' }}"></label>
  <label>Sampai tanggal<input type="date" name="sampai" data-roda-tanggal value="{{ $saring['sampai'] ?? '' }}"></label>
  <input type="search" name="aksi" value="{{ $saring['aksi'] ?? '' }}" placeholder="Cari tindakan" aria-label="Cari tindakan audit">
  <button type="submit">Saring audit</button>
</form>
<section class="kartu" id="audit-daftar">
  <div class="kepala"><div class="judul"><h2>Tindakan admin tercatat</h2><p class="bantu">Terbaru di atas, baris baru muncul otomatis.</p></div></div>
  <p class="ket" style="font-size:12.5px;color:var(--redup)">{{ ($auditHalaman ?? 1) > 1 ? 'Kamu di halaman ' . $auditHalaman . ', baris baru tidak disisipkan di sini supaya urutan halaman tidak bergeser. Kembali ke halaman pertama untuk real time.' : 'Audit real time aktif di halaman pertama dengan saringan ini, baris baru muncul otomatis tiap 10 detik tanpa muat ulang.' }}</p>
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
    <div id="audit-pagination">{{ $daftar->links() }}</div>
  @endif
</section>
<script>
(function(){
  var halaman={{ (int) ($auditHalaman ?? 1) }};
  if(halaman>1)return;
  var terakhir={{ (int) ($auditTerakhirId ?? 0) }};
  var saring=@json(array_filter($saring ?? []));
  function cek(){
    var params=new URLSearchParams(saring);
    params.set('sesudah',terakhir);
    params.set('page',halaman);
    fetch('/admin/audit/terbaru?'+params.toString(),{headers:{'Accept':'application/json'}})
      .then(function(r){return r.json()}).then(function(d){
        (d.baris||[]).slice().reverse().forEach(function(b){
          terakhir=Math.max(terakhir,b.id);
          var div=document.createElement('div');div.className='baris';
          div.innerHTML='<div class="isi"><div class="nama" style="white-space:normal"></div><div class="ket"></div></div>';
          div.querySelector('.nama').textContent=b.aksi;
          var en=document.documentElement.lang==='en';
          div.querySelector('.ket').textContent=b.admin+' · '+b.waktu+' WIB'+(b.alasan?' · '+(en?'Reason: ':'Alasan: ')+b.alasan:'');
          if(b.target_jenis){var badge=document.createElement('span');badge.className='badge';badge.textContent=b.target_jenis+' #'+b.target_id;div.appendChild(badge);}
          var kartu=document.getElementById('audit-daftar');
          var wadah=kartu.querySelector('.isi-bagian')||kartu;
          var barisPertama=wadah.querySelector('.baris');
          if(barisPertama)wadah.insertBefore(div,barisPertama);else wadah.appendChild(div);
          var kosong=wadah.querySelector('.kosong');if(kosong)kosong.remove();
          // Halaman tetap 30 baris, yang tergeser ke halaman berikut dibuang dari tampilan.
          var semua=wadah.querySelectorAll('.baris');
          for(var i=30;i<semua.length;i++)semua[i].remove();
          var pag=document.getElementById('audit-pagination');
          if(pag){var teks=pag.textContent;var m=teks.match(/(\d+)\s*(?:to|sampai|until)\s*(\d+)\s*(?:of|dari)\s*(\d+)/i);
            if(m){var total=+m[3]+1;
              pag.querySelectorAll('*').forEach(function(el){if(el.children.length===0&&el.textContent.indexOf(m[0])!==-1){el.textContent=el.textContent.replace(m[0],en?('Showing '+m[1]+' to '+m[2]+' of '+total):('Menampilkan '+m[1]+' sampai '+m[2]+' dari '+total));}});}}
        });
      }).catch(function(){});
  }
  setInterval(cek,10000);
})();
</script>
<style>.lp-tanggal-bungkus{display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin-top:4px}
.lp-tanggal-pill{display:inline-flex;min-height:44px;align-items:center;gap:6px;border:1px solid #bfdbfe;border-radius:999px;background:linear-gradient(180deg,#fff,#eef6ff);color:#172554;padding:8px 11px;font:inherit;font-size:13px;font-weight:700;cursor:pointer;max-width:100%}
.lp-tanggal-pill .lp-tanggal-status{border-radius:999px;background:#1d4ed8;color:#fff;font-size:10.5px;font-weight:800;padding:2px 8px;white-space:nowrap}
.lp-tanggal-pill .lp-tanggal-nilai{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.lp-tanggal-fallback-tombol{border:0;background:transparent;color:#1d4ed8;font:inherit;font-size:12px;font-weight:700;text-decoration:underline;cursor:pointer;padding:8px 2px;min-height:44px}
.lp-tanggal-asli{width:100%}
body.gelap .lp-tanggal-pill{background:linear-gradient(180deg,#16233c,#101c31);border-color:#2a4a7f;color:#e9effa}
body.gelap .lp-tanggal-fallback-tombol{color:#7dd3fc}
.lp-roda-latar{position:fixed;inset:0;z-index:120;background:rgb(15 23 42/.48);display:flex;align-items:flex-end;justify-content:center}
.lp-roda-kotak{width:min(100%,460px);max-height:92vh;overflow:auto;border-radius:24px 24px 0 0;background:#fff;color:#172554;padding:18px 18px calc(18px + env(safe-area-inset-bottom));box-shadow:0 -18px 50px rgb(23 37 84/.28)}
@media(min-width:640px){.lp-roda-latar{align-items:center;padding:20px}.lp-roda-kotak{border-radius:24px}}
body.gelap .lp-roda-kotak{background:#101c31;color:#e9effa}
.lp-roda-judul{font-weight:800;font-size:16px}.lp-roda-sub{font-size:12.5px;color:#64748b;margin-top:2px}
body.gelap .lp-roda-sub{color:#8fa3c4}
.lp-roda-kolom{display:grid;grid-template-columns:1fr 1.35fr 1fr;gap:8px;margin-top:14px;position:relative}
.lp-roda-kolom::before{content:"";position:absolute;left:0;right:0;top:109px;height:44px;border-radius:14px;background:rgb(125 211 252/.22);border:1px solid rgb(29 78 216/.35);pointer-events:none;z-index:1}
.lp-roda-label{font-size:11px;font-weight:800;letter-spacing:.04em;text-transform:uppercase;color:#64748b;text-align:center;margin-bottom:4px}
.lp-roda{height:220px;overflow-y:auto;scroll-snap-type:y mandatory;scrollbar-width:none;-webkit-overflow-scrolling:touch;overscroll-behavior:contain;padding:88px 0;mask-image:linear-gradient(180deg,transparent,#000 26%,#000 74%,transparent);-webkit-mask-image:linear-gradient(180deg,transparent,#000 26%,#000 74%,transparent);position:relative;z-index:2}
.lp-roda::-webkit-scrollbar{display:none}
.lp-roda:focus-visible{outline:2px solid #38bdf8;outline-offset:2px;border-radius:14px}
.lp-roda-item{height:44px;display:flex;align-items:center;justify-content:center;scroll-snap-align:center;font-size:16px;font-weight:600;color:#94a3b8;cursor:pointer;border-radius:12px;user-select:none}
.lp-roda-item.pilih{color:#172554;font-weight:800;font-size:17px}
body.gelap .lp-roda-item{color:#64748b}body.gelap .lp-roda-item.pilih{color:#fff}
.lp-roda-waktu{display:flex;align-items:center;gap:10px;margin-top:12px;font-size:13px;font-weight:600}
.lp-roda-aksi{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:16px}
.lp-roda-aksi button{min-height:50px;border-radius:14px;font:inherit;font-weight:800;cursor:pointer}
.lp-roda-simpan{background:#1d4ed8;color:#fff;border:0}.lp-roda-batal{background:transparent;border:1px solid #cbd5e1;color:inherit}
.lp-roda-hapus{grid-column:1/-1;background:transparent;border:0;color:#1d4ed8;text-decoration:underline;min-height:44px!important}
</style>
@include('partials.poles-animasi')
@endsection
