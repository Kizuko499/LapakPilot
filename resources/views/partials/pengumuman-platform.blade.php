{{-- Banner pengumuman admin platform: lembut, bisa ditutup, media ringan responsif. --}}
@foreach(\App\Models\PengumumanPlatform::tayang($sasaran ?? 'semua') as $pengumuman)
  @php $pengumuman->catatDibaca(auth()->id()); $warna = $pengumuman->warna(); @endphp
  <div data-pengumuman="{{ $pengumuman->id }}" style="margin:14px auto 0;max-width:1180px;padding:0 20px">
    <div style="display:flex;gap:14px;align-items:flex-start;background:{{ $warna['latar'] }};border:1px solid {{ $warna['garis'] }};border-radius:18px;padding:14px 18px;color:{{ $warna['teks'] }}">
      @if($pengumuman->media_path && $pengumuman->media_jenis === 'video')
        <video src="{{ $pengumuman->mediaUrl() }}" controls muted playsinline preload="metadata"
          style="width:min(260px,42vw);aspect-ratio:16/9;object-fit:cover;border-radius:14px;flex:none;background:#172554"></video>
      @elseif($pengumuman->media_path)
        <img src="{{ $pengumuman->mediaUrl() }}?w=480"
          srcset="{{ $pengumuman->mediaUrl() }}?w=480 480w, {{ $pengumuman->mediaUrl() }}?w=800 800w, {{ $pengumuman->mediaUrl() }} 1200w"
          sizes="(max-width:640px) 42vw, 260px" width="260" height="146" loading="lazy" decoding="async"
          alt="" class="{{ $pengumuman->media_jenis === 'gif' ? 'pengumuman-gif' : '' }}"
          style="width:min(260px,42vw);aspect-ratio:16/9;object-fit:cover;border-radius:14px;flex:none">
      @endif
      <div style="flex:1;min-width:0">
        <div style="font-size:11px;font-weight:850;letter-spacing:.1em;text-transform:uppercase;color:{{ $warna['aksen'] }}">{{ $pengumuman->jenisLabel() }}</div>
        <div style="font-weight:800;font-size:14px;margin-top:2px">{{ $pengumuman->judul }}</div>
        <div style="font-size:13px;line-height:1.6;color:#33445e;margin-top:2px">{{ $pengumuman->isi }}</div>
        @if($pengumuman->tautan)
          <a href="{{ $pengumuman->tautan }}" style="display:inline-flex;margin-top:9px;background:{{ $warna['aksen'] }};color:#fff;font-size:12.5px;font-weight:800;padding:8px 15px;border-radius:999px;text-decoration:none">{{ $pengumuman->label_tombol ?: 'Lihat selengkapnya' }}</a>
        @endif
      </div>
      <button type="button" data-tutup-pengumuman="{{ $pengumuman->id }}" aria-label="Tutup pengumuman"
        style="flex:none;border:0;background:rgba(29,78,216,.1);color:#1e40af;width:32px;height:32px;border-radius:10px;cursor:pointer;font-weight:800">×</button>
    </div>
  </div>
@endforeach
<style>@media (prefers-reduced-motion:reduce){.pengumuman-gif{display:none}}</style>
<script>
(function(){
  try{
    var ditutup=JSON.parse(localStorage.getItem('lp-pengumuman-ditutup')||'[]');
    document.querySelectorAll('[data-pengumuman]').forEach(function(el){
      if(ditutup.indexOf(el.getAttribute('data-pengumuman'))>-1)el.remove();
    });
    document.querySelectorAll('[data-tutup-pengumuman]').forEach(function(tombol){
      tombol.addEventListener('click',function(){
        var id=tombol.getAttribute('data-tutup-pengumuman');
        ditutup.push(id);
        localStorage.setItem('lp-pengumuman-ditutup',JSON.stringify(ditutup.slice(-30)));
        var kotak=document.querySelector('[data-pengumuman="'+id+'"]');
        if(kotak)kotak.remove();
      });
    });
  }catch(e){}
})();
</script>
