{{-- Banner pengumuman ringkas: satu tampil, bisa ditutup, berikutnya muncul sesudah ditutup. --}}
@php $daftarPengumuman = \App\Models\PengumumanPlatform::tayang($sasaran ?? 'semua'); @endphp
@if($daftarPengumuman->isNotEmpty())
<div class="lp-pengumuman-wadah" data-pengumuman-wadah>
@foreach($daftarPengumuman as $pengumuman)
  @php if ($loop->first) $pengumuman->catatDibaca(auth()->id()); $warna = $pengumuman->warna(); @endphp
  <div class="lp-pengumuman-item" data-pengumuman="{{ $pengumuman->id }}" hidden>
    <div class="lp-pengumuman-kartu" style="background:{{ $warna['latar'] }};border-color:{{ $warna['garis'] }};color:{{ $warna['teks'] }}">
      @if($pengumuman->media_path && $pengumuman->media_jenis === 'video')
        <video src="{{ $pengumuman->mediaUrl() }}" controls muted playsinline preload="metadata" class="lp-pengumuman-media"></video>
      @elseif($pengumuman->media_path)
        <img src="{{ $pengumuman->mediaUrl() }}?w=480"
          srcset="{{ $pengumuman->mediaUrl() }}?w=480 480w, {{ $pengumuman->mediaUrl() }}?w=800 800w, {{ $pengumuman->mediaUrl() }} 1200w"
          sizes="72px" width="72" height="54" loading="lazy" decoding="async"
          alt="" class="lp-pengumuman-media {{ $pengumuman->media_jenis === 'gif' ? 'pengumuman-gif' : '' }}">
      @endif
      <div class="lp-pengumuman-teks">
        <div class="lp-pengumuman-judul"><span style="color:{{ $warna['aksen'] }}">{{ $pengumuman->jenisLabel() }}</span> {{ $pengumuman->judul }}</div>
        <div class="lp-pengumuman-isi">{{ $pengumuman->isi }}</div>
        @if($pengumuman->tautan)
          <a href="{{ $pengumuman->tautan }}" class="lp-pengumuman-tautan" style="color:{{ $warna['aksen'] }}">{{ $pengumuman->label_tombol ?: 'Lihat selengkapnya' }}</a>
        @endif
      </div>
      <button type="button" data-tutup-pengumuman="{{ $pengumuman->id }}" aria-label="Tutup pengumuman" class="lp-pengumuman-tutup">×</button>
    </div>
  </div>
@endforeach
</div>
<style>
.lp-pengumuman-wadah{margin:0 auto 10px;max-width:1180px}
.lp-pengumuman-item[hidden]{display:none!important}
.lp-pengumuman-kartu{display:flex;gap:10px;align-items:center;border:1px solid;border-radius:14px;padding:9px 10px 9px 12px}
.lp-pengumuman-media{width:72px;height:54px;object-fit:cover;border-radius:10px;flex:none;background:#172554}
.lp-pengumuman-teks{flex:1;min-width:0}
.lp-pengumuman-judul{font-weight:800;font-size:13px;line-height:1.35;overflow-wrap:anywhere}
.lp-pengumuman-judul span{font-size:10px;font-weight:850;letter-spacing:.08em;text-transform:uppercase;margin-right:4px}
.lp-pengumuman-isi{font-size:12.5px;line-height:1.45;color:#33445e;margin-top:1px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.lp-pengumuman-tautan{display:inline-block;margin-top:3px;font-size:12px;font-weight:800;text-decoration:none}
.lp-pengumuman-tutup{flex:none;border:0;background:rgba(29,78,216,.1);color:#1e40af;width:32px;height:32px;border-radius:10px;cursor:pointer;font-weight:800}
@media (max-width:640px){.lp-pengumuman-media{display:none}.lp-pengumuman-kartu{padding:8px 8px 8px 11px}}
@media (prefers-reduced-motion:reduce){.pengumuman-gif{display:none}}
</style>
<script>
(function(){
  var wadah=document.currentScript.previousElementSibling;
  while(wadah&&!wadah.hasAttribute('data-pengumuman-wadah'))wadah=wadah.previousElementSibling;
  if(!wadah)return;
  var item=Array.prototype.slice.call(wadah.querySelectorAll('[data-pengumuman]'));
  var ditutup=[];
  try{ditutup=JSON.parse(localStorage.getItem('lp-pengumuman-ditutup')||'[]');}catch(e){}
  function tampilkan(){
    var ada=false;
    item.forEach(function(el){
      var tampil=!ada&&ditutup.indexOf(el.getAttribute('data-pengumuman'))<0;
      el.hidden=!tampil;
      if(tampil)ada=true;
    });
    wadah.hidden=!ada;
  }
  item.forEach(function(el){
    var tombol=el.querySelector('[data-tutup-pengumuman]');
    if(!tombol)return;
    tombol.addEventListener('click',function(){
      var id=tombol.getAttribute('data-tutup-pengumuman');
      if(ditutup.indexOf(id)<0)ditutup.push(id);
      try{localStorage.setItem('lp-pengumuman-ditutup',JSON.stringify(ditutup.slice(-30)));}catch(e){}
      tampilkan();
    });
  });
  tampilkan();
})();
</script>
@endif
