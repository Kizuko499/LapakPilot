{{-- Tombol lapor ke admin platform, hanya pembeli yang sudah masuk. --}}
@auth
  @if(! auth()->user()->akunPenjual() && ! auth()->user()->adminPlatform())
    <details style="margin-top:14px">
      <summary style="cursor:pointer;font-size:13px;font-weight:800;color:#1d4ed8;list-style:none">
        Laporkan {{ $jenis === 'produk' ? 'produk' : 'toko' }} ini ke admin
      </summary>
      <form method="post" action="/toko/laporan-moderasi"
        class="bg-sky-50" style="margin-top:12px;display:grid;gap:10px;border:1px solid #dcebf7;border-radius:16px;padding:16px;max-width:520px">
        @csrf
        <input type="hidden" name="jenis" value="{{ $jenis }}">
        <input type="hidden" name="target_id" value="{{ $targetId }}">
        <label style="font-size:12.5px;font-weight:800;color:#52627a;display:grid;gap:7px">
          Alasan laporan
          <input type="text" name="alasan" required minlength="5" maxlength="120"
            placeholder="Misalnya foto tidak sesuai barang asli"
            class="bg-white text-lp-ink" style="font:inherit;font-size:14px;border:1px solid #dcebf7;border-radius:12px;padding:11px 14px;outline:none">
        </label>
        <label style="font-size:12.5px;font-weight:800;color:#52627a;display:grid;gap:7px">
          Keterangan tambahan, opsional
          <input type="text" name="keterangan" maxlength="1000"
            class="bg-white text-lp-ink" style="font:inherit;font-size:14px;border:1px solid #dcebf7;border-radius:12px;padding:11px 14px;outline:none">
        </label>
        <div>
          <button type="submit"
            style="font:inherit;font-size:13px;font-weight:800;color:#fff;background:#1e40af;border:0;border-radius:999px;padding:10px 18px;cursor:pointer">
            Kirim laporan
          </button>
        </div>
      </form>
    </details>
  @endif
@endauth
