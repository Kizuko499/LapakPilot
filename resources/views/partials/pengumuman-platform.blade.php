{{-- Banner pengumuman admin platform, lembut dan bisa ditutup per pengumuman. --}}
@foreach(\App\Models\PengumumanPlatform::tayang($sasaran ?? 'semua') as $pengumuman)
  <div data-pengumuman="{{ $pengumuman->id }}" style="margin:14px auto 0;max-width:1180px;padding:0 20px">
    <div style="display:flex;gap:12px;align-items:flex-start;background:#e3f2fd;border:1px solid #bae6fd;border-radius:18px;padding:14px 18px;color:#172554">
      <div style="flex:1;min-width:0">
        <div style="font-weight:800;font-size:14px">{{ $pengumuman->judul }}</div>
        <div style="font-size:13px;line-height:1.6;color:#33445e;margin-top:2px">{{ $pengumuman->isi }}</div>
      </div>
      <button type="button" data-tutup-pengumuman="{{ $pengumuman->id }}" aria-label="Tutup pengumuman"
        style="flex:none;border:0;background:rgba(29,78,216,.1);color:#1e40af;width:32px;height:32px;border-radius:10px;cursor:pointer;font-weight:800">×</button>
    </div>
  </div>
@endforeach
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
