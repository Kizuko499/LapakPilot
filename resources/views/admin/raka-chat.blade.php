@extends('layouts.admin')
@section('judul', 'Chat Raka')
@section('isi')
<span class="eyebrow">AI admin khusus</span>
<h1>Chat dengan Raka</h1>
<p class="subjudul">Raka hanya meringkas agregat anonim dan mengusulkan tindakan. Eksekusi selalu konfirmasi manusia. Lampiran privat hanya milik akun adminmu, maksimal 5 MB.</p>

@php $rakaMati = $demoBaca || ! ($pengaturanRaka['aktif'] ?? true); @endphp
<div class="raka-shell">
  <aside class="kartu raka-riwayat">
    <div class="kepala">
      <div class="judul"><h2>Riwayat chat</h2><p class="bantu">Hanya chat akun adminmu.</p></div>
    </div>
    <form method="post" action="/admin/ai/chat/baru" id="raka-baru" style="margin-top:14px">
      @csrf
      <button type="submit" class="tombol primer" style="width:100%;justify-content:center" {{ $rakaMati ? 'disabled' : '' }}>Chat baru</button>
    </form>
    @forelse($riwayat as $item)
      <a class="raka-riwayat-item {{ $chat && $chat->id === $item->id ? 'aktif' : '' }}" href="/admin/ai/chat?chat={{ $item->id }}">
        <span>{{ $item->judul }}</span>
        <small>{{ $item->updated_at?->diffForHumans() }}</small>
      </a>
    @empty
      <p class="kosong">Belum ada chat. Mulai chat baru atau kirim pesan pertama.</p>
    @endforelse
    <div class="raka-samping-blok">
      <p class="raka-retensi">Retensi otomatis 30 hari. Chat berisi jawaban dipin dipertahankan.</p>
      @unless($demoBaca)
        <form method="post" action="/admin/ai/chat/hapus-riwayat" id="raka-hapus-riwayat">
          @csrf
          <button type="submit" class="raka-tombol-lembut">Hapus riwayat</button>
        </form>
      @endunless
      <h3>Jawaban dipin</h3>
      @forelse($pesanPin as $pin)
        <a class="raka-pin-item" href="/admin/ai/chat?chat={{ $pin->raka_chat_id }}">{{ \Illuminate\Support\Str::limit($pin->isi, 110) }}</a>
      @empty
        <p class="kosong">Belum ada jawaban dipin. Pin jawaban penting dari tombol Pin.</p>
      @endforelse
      <div class="raka-ekspor">
        <a data-ekspor-raka="pdf" href="/admin/ai/chat/ekspor?format=pdf{{ $chat ? '&chat=' . $chat->id : '' }}">Ekspor PDF</a>
        <a data-ekspor-raka="csv" href="/admin/ai/chat/ekspor?format=csv{{ $chat ? '&chat=' . $chat->id : '' }}">Ekspor CSV</a>
        <a data-ekspor-raka="xlsx" href="/admin/ai/chat/ekspor?format=xlsx{{ $chat ? '&chat=' . $chat->id : '' }}">Ekspor Excel</a>
      </div>
      <p class="raka-retensi">Ekspor transkrip chat aktif tanpa data pribadi, mengikuti chat yang sedang dibuka.</p>
    </div>
  </aside>

  <section class="kartu raka-ruang raka-modern">
    <div class="raka-kepala">
      <span class="raka-avatar-wrap">
        <img src="/images/raka/raka-bundaran.gif" alt="Raka, Penjaga Platform" onerror="this.onerror=null;this.src='/images/raka/raka-bundaran.jpg'">
        <span class="raka-titik-aktif" aria-hidden="true"></span>
      </span>
      <div class="raka-judul">
        <h2>Raka <span class="raka-aktif">{{ $pengaturanRaka['aktif'] ? 'Aktif' : 'Mati' }}</span></h2>
        <p class="raka-konteks">Penjaga Platform · agregat anonim · ringkas dan usul saja</p>
      </div>
      <a class="raka-aksi-kepala" href="/admin/ai">Pengaturan</a>
    </div>

    <div class="raka-chip" aria-label="Pertanyaan cepat Raka">
      <button type="button" data-chip="Ringkasan hari ini" {{ $rakaMati ? 'disabled' : '' }}>Ringkasan hari ini</button>
      <button type="button" data-chip="Briefing pagi" {{ $rakaMati ? 'disabled' : '' }}>Briefing pagi</button>
      <button type="button" data-chip="Sengketa menumpuk" {{ $rakaMati ? 'disabled' : '' }}>Sengketa menumpuk</button>
      <button type="button" data-chip="Toko berisiko" {{ $rakaMati ? 'disabled' : '' }}>Toko berisiko</button>
      <button type="button" data-chip="Tren 7 hari" {{ $rakaMati ? 'disabled' : '' }}>Tren 7 hari</button>
      <button type="button" data-chip="Bandingkan 7 hari ini lawan 7 hari sebelumnya" {{ $rakaMati ? 'disabled' : '' }}>Bandingkan 7 hari</button>
    </div>

    <details class="raka-panel raka-briefing" id="raka-briefing-lipat" {{ (! $chat || $chat->pesan->isEmpty()) ? 'open' : '' }}>
      <summary aria-label="Briefing pagi dan Ambang peringatan, ketuk untuk buka tutup"><span>Briefing pagi dan Ambang peringatan</span><span class="raka-lipat-tanda" aria-hidden="true"></span></summary>
      <p>{{ $briefingRaka['teks'] }}</p>
      @if($peringatanRaka)
        <div class="raka-peringatan" role="status">
          <strong>Peringatan ambang</strong>
          @foreach($peringatanRaka as $peringatan)<span>{{ $peringatan }}</span>@endforeach
          <small>Raka hanya menandai, tidak mengeksekusi.</small>
        </div>
      @endif
      @foreach($briefingRaka['usul'] as $usul)
        <div class="raka-kartu-usul">
          <span>{{ $usul['teks'] }}</span>
          <a href="{{ $usul['url'] }}">{{ $usul['label'] }}</a>
          <small>Eksekusi tetap konfirmasi manusia.</small>
        </div>
      @endforeach
      @unless($demoBaca)
        <form class="raka-ambang" method="post" action="/admin/ai/chat/ambang">
          @csrf
          <label>Ambang sengketa<input type="number" name="ambang_sengketa" min="1" max="10000" value="{{ $ambangRaka['ambang_sengketa'] }}" required></label>
          <label>Ambang moderasi<input type="number" name="ambang_moderasi" min="1" max="10000" value="{{ $ambangRaka['ambang_moderasi'] }}" required></label>
          <label class="raka-cek"><input type="checkbox" name="briefing_aktif" value="1" {{ $ambangRaka['briefing_aktif'] ? 'checked' : '' }}> Briefing pagi otomatis 07.00</label>
          <button type="submit" class="tombol primer">Simpan ambang</button>
        </form>
      @else
        <p class="raka-retensi">Mode demo hanya baca. Ambang sengketa {{ $ambangRaka['ambang_sengketa'] }}, ambang moderasi {{ $ambangRaka['ambang_moderasi'] }}.</p>
      @endunless
    </details>

    <details class="raka-panel raka-rentang konsol-isi">
      <summary>Rentang tanggal</summary>
      <form id="raka-rentang-form" method="post" action="/admin/ai/chat/kirim">
        @csrf
        <input type="hidden" name="pesan" value="Rentang tanggal">
        <input type="hidden" name="chat_id" value="{{ $chat?->id }}">
        <label>Dari tanggal<input type="date" name="tanggal_dari" data-roda-tanggal value="{{ now()->subDays(6)->toDateString() }}" max="{{ now()->toDateString() }}" required></label>
        <label>Sampai tanggal<input type="date" name="tanggal_sampai" data-roda-tanggal value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required></label>
        <button type="submit" class="tombol primer" {{ $rakaMati ? 'disabled' : '' }}>Tanya rentang tanggal</button>
      </form>
      <p class="raka-retensi">Pilih tanggal dengan roda scroll hari, bulan, tahun. Angka agregat server.</p>
    </details>

    <div class="raka-pesan" id="raka-pesan">
      @if(! $chat || $chat->pesan->isEmpty())
        <div style="text-align:center;padding:10px">
          <img class="raka-kosong-img" src="/images/raka/raka-bundaran.jpg" alt="Raka, AI admin LapakPilot" onerror="this.style.display='none'">
          <p class="kosong">Halo, aku Raka. Tanya laporan, sengketa, anomali, atau minta tabel agregat. Aku usul saja, kamu yang memutuskan.</p>
        </div>
      @endif
      @if($chat)
        @foreach($chat->pesan as $pesan)
          <article class="gelembung {{ $pesan->peran === 'admin' ? 'saya' : 'raka' }}" data-isi="{{ $pesan->isi }}">
            @if($pesan->peran !== 'admin')<img class="gelembung-avatar" src="/images/raka/raka-bundaran.jpg" alt="" aria-hidden="true">@endif
            @if($pesan->kutipan)
              <blockquote>{{ $pesan->kutipan }}</blockquote>
            @endif
            <div class="isi-md" data-md>{{ $pesan->isi }}</div>
            @if($pesan->lampiran_nama)
              <a class="lampiran" href="/admin/ai/chat/lampiran/{{ $pesan->id }}">Lampiran: {{ $pesan->lampiran_nama }}</a>
            @endif
            @if(!empty($pesan->meta['peringatan']))
              <div class="raka-peringatan"><strong>Peringatan ambang</strong>
                @foreach($pesan->meta['peringatan'] as $peringatan)<span>{{ $peringatan }}</span>@endforeach
                <small>Raka hanya menandai, tidak mengeksekusi.</small>
              </div>
            @endif
            @foreach(($pesan->meta['usul'] ?? []) as $usul)
              <div class="raka-kartu-usul">
                <span>{{ $usul['teks'] }}</span>
                <a href="{{ $usul['url'] }}">{{ $usul['label'] }}</a>
                <small>Eksekusi tetap konfirmasi manusia.</small>
              </div>
            @endforeach
            <div class="gelembung-aksi">
              <button type="button" data-balas="{{ $pesan->id }}" data-kutipan="{{ \Illuminate\Support\Str::limit($pesan->isi, 120) }}" {{ $rakaMati ? 'disabled' : '' }}>Balas</button>
              @if($pesan->peran === 'raka' && ! $demoBaca)
                <button type="button" data-pin="{{ $pesan->id }}">{{ ($pesan->meta['pin'] ?? false) ? 'Lepas pin' : 'Pin' }}</button>
              @endif
              <button type="button" data-bacakan>Bacakan</button>
              <button type="button" data-ekspor-md>Ekspor Markdown</button>
            </div>
          </article>
        @endforeach
      @endif
    </div>

    <details class="raka-kanvas"><summary>Kanvas agregat, tabel grafik diagram</summary>
      <div class="kepala">
        <div class="judul">
          <h2>Kanvas agregat</h2>
          <p class="bantu">Tabel, grafik, dan diagram dari angka server yang sama.</p>
        </div>
      </div>
      <div class="raka-tabel-wrap">
        <table class="raka-tabel">
          <thead><tr><th>Bagian</th><th>Jumlah</th></tr></thead>
          <tbody>
            <tr><td>Laporan menunggu</td><td>{{ $agregat['disertakan']['laporan'] ? $agregat['laporan']['menunggu'] : 'Mati' }}</td></tr>
            <tr><td>Laporan risiko tinggi</td><td>{{ $agregat['disertakan']['laporan'] ? ($agregat['laporan']['risiko_tinggi'] ?? 0) : 'Mati' }}</td></tr>
            <tr><td>Sengketa terbuka</td><td>{{ $agregat['disertakan']['sengketa'] ? $agregat['sengketa']['terbuka'] : 'Mati' }}</td></tr>
            <tr><td>Sengketa menua 7 hari</td><td>{{ $agregat['disertakan']['sengketa'] ? ($agregat['sengketa']['menua_7_hari'] ?? 0) : 'Mati' }}</td></tr>
            <tr><td>Refund menunggu toko</td><td>{{ $agregat['disertakan']['sengketa'] ? $agregat['sengketa']['refund_menunggu'] : 'Mati' }}</td></tr>
            <tr><td>Sambungan bermasalah</td><td>{{ $agregat['disertakan']['pantau'] ? $agregat['pantau']['sambungan_bermasalah'] : 'Mati' }}</td></tr>
            <tr><td>Antrean gagal</td><td>{{ $agregat['disertakan']['pantau'] ? $agregat['pantau']['antrean_gagal'] : 'Mati' }}</td></tr>
          </tbody>
        </table>
      </div>
      <canvas id="raka-grafik" width="720" height="300" aria-label="Grafik agregat platform"></canvas>
      <div id="raka-diagram"></div>
      <div class="aksi-baris">
        <button type="button" class="tombol" data-unduh-csv>Unduh tabel CSV</button>
        <button type="button" class="tombol" data-unduh-png>Unduh grafik PNG</button>
        <button type="button" class="tombol" data-unduh-svg>Unduh diagram SVG</button>
      </div>
    </details>

    <div id="raka-balas-bar" class="raka-balas-bar" hidden>
      <span id="raka-balas-teks"></span>
      <button type="button" id="raka-balas-batal">Batal balas</button>
    </div>
    <form class="raka-form" id="raka-form" method="post" action="/admin/ai/chat/kirim" enctype="multipart/form-data" data-chat-ai>
      @csrf
      <input type="hidden" name="chat_id" value="{{ $chat?->id }}">
      <input type="hidden" name="balas_id" id="raka-balas-id" value="">
      <label class="raka-lampir" title="{{ $rakaMati ? 'Raka sedang mati, lampiran tidak bisa dikirim' : 'Lampirkan berkas' }}" @if($rakaMati) style="opacity:.45;pointer-events:none" aria-disabled="true" @endif>
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M21 12.5l-8.5 8.5a5.5 5.5 0 0 1-7.8-7.8L13 5a3.7 3.7 0 0 1 5.2 5.2l-8.2 8.2a1.8 1.8 0 0 1-2.6-2.6L15 8.3"/></svg>
        <input type="file" name="lampiran" accept=".txt,.md,.csv,.json,.jpg,.jpeg,.png,.webp,.pdf" hidden {{ $rakaMati ? 'disabled' : '' }}>
      </label>
      <textarea name="pesan" id="raka-input" rows="1" maxlength="4000" required placeholder="{{ $demoBaca ? 'Mode demo hanya baca' : ($pengaturanRaka['aktif'] ? 'Tanya Raka soal laporan, sengketa, anomali...' : 'Raka sedang dimatikan di Pengaturan Raka') }}" {{ ($demoBaca || ! $pengaturanRaka['aktif']) ? 'disabled' : '' }}></textarea>
      <button type="button" class="raka-ikon" id="raka-mic" aria-label="Input suara" {{ $rakaMati ? 'disabled' : '' }}>
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/></svg>
      </button>
      <button type="button" class="raka-ikon" id="raka-stop" aria-label="Berhenti membacakan" hidden>
        <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><rect x="6" y="6" width="12" height="12" rx="2"/></svg>
      </button>
      <button type="submit" class="tombol primer" {{ $rakaMati ? 'disabled' : '' }}>Kirim</button>
    </form>
    <p class="ket" id="raka-lampir-nama" style="font-size:12.5px;color:var(--redup);margin-top:8px"></p>
  </section>
  <aside class="kartu raka-kanan" id="raka-kanan" aria-label="Panel agregat Raka" {{ ($chat && ! $chat->pesan->isEmpty()) ? 'hidden' : '' }}>
    <div class="kepala"><div class="judul">
      <h2>Briefing hari ini</h2>
      <p class="bantu">Agregat anonim sesuai izin tabmu. Sumber mati tampil Mati, bukan nol.</p>
    </div></div>
    <div class="raka-kanan-stat">
      <div><b>{{ $agregat['disertakan']['sengketa'] ? $agregat['sengketa']['terbuka'] : 'Mati' }}</b><span>Sengketa terbuka</span></div>
      <div><b>{{ $agregat['disertakan']['laporan'] ? $agregat['laporan']['menunggu'] : 'Mati' }}</b><span>Moderasi menunggu</span></div>
      <div><b>{{ ($agregat['disertakan']['toko_berisiko'] ?? false) ? ($agregat['laporan']['toko_berisiko'] ?? 0) : 'Mati' }}</b><span>Toko berisiko</span></div>
      <div><b>{{ $agregat['disertakan']['pantau'] ? $agregat['pantau']['sambungan_bermasalah'] : 'Mati' }}</b><span>Sambungan bermasalah</span></div>
    </div>
    @if($peringatanRaka)
      <div class="raka-peringatan" role="status"><strong>Peringatan ambang</strong>
        @foreach($peringatanRaka as $peringatan)<span>{{ $peringatan }}</span>@endforeach
        <small>Raka hanya menandai, tidak mengeksekusi.</small>
      </div>
    @endif
    <div class="raka-kanan-blok">
      <h3>Tren 7 hari</h3>
      <p>Tanya tren, bandingkan periode, atau rentang tanggal dari chip dan panel di chat. Angka selalu agregat server.</p>
      <div class="raka-chip" style="padding:10px 0 0">
        <button type="button" data-chip="Tren 7 hari" {{ $rakaMati ? 'disabled' : '' }}>Tren 7 hari</button>
        <button type="button" data-chip="Bandingkan 7 hari ini lawan 7 hari sebelumnya" {{ $rakaMati ? 'disabled' : '' }}>Bandingkan 7 hari</button>
      </div>
    </div>
    <div class="raka-kanan-blok">
      <h3>Jawaban dipin</h3>
      @forelse($pesanPin->take(4) as $pin)
        <a class="raka-pin-item" href="/admin/ai/chat?chat={{ $pin->raka_chat_id }}">{{ \Illuminate\Support\Str::limit($pin->isi, 110) }}</a>
      @empty
        <p class="kosong">Belum ada jawaban dipin.</p>
      @endforelse
    </div>
    @foreach($briefingRaka['usul'] as $usul)
      <div class="raka-kartu-usul">
        <span>{{ $usul['teks'] }}</span>
        <a href="{{ $usul['url'] }}">{{ $usul['label'] }}</a>
        <small>Eksekusi tetap konfirmasi manusia.</small>
      </div>
    @endforeach
  </aside>

</div>

<style>
.raka-shell{display:grid;grid-template-columns:260px minmax(0,1fr);gap:20px;align-items:start}
.raka-shell .kartu{margin-top:20px}
.raka-riwayat-item{display:block;padding:12px 14px;border:1px solid var(--garis);border-radius:14px;margin-top:10px;background:var(--isian)}
.raka-riwayat-item.aktif{border-color:var(--biru);background:var(--langit-lembut)}
.raka-riwayat-item span{display:block;font-size:13.5px;font-weight:750;line-height:1.45;word-break:break-word}
.raka-riwayat-item small{font-size:12px;color:var(--redup)}
.raka-kepala{display:flex;align-items:center;gap:14px}
.raka-kepala img{width:58px;height:58px;border-radius:999px;object-fit:cover;background:#bae6fd}
.raka-chip{display:flex;gap:8px;overflow-x:auto;padding:16px 2px 4px;scrollbar-width:none}
.raka-chip button{flex:none;font:inherit;font-size:12.5px;font-weight:800;padding:8px 14px;border-radius:999px;border:1px solid var(--garis);background:var(--isian);color:var(--teks);cursor:pointer}
.raka-pesan{display:grid;gap:14px;margin-top:16px;max-height:640px;overflow-y:auto;padding-right:4px}
.gelembung{max-width:86%;padding:15px 17px;border-radius:20px;border:1px solid var(--garis);background:var(--isian);font-size:14px;line-height:1.7;color:var(--teks)}
.gelembung.saya{justify-self:end;background:var(--biru);border-color:var(--biru);color:#fff;border-bottom-right-radius:6px}
.gelembung.raka{justify-self:start;border-bottom-left-radius:6px}
.gelembung blockquote{border-left:3px solid var(--langit);padding:6px 10px;margin-bottom:9px;font-size:12.5px;opacity:.85;background:rgba(125,211,252,.14);border-radius:8px}
.gelembung .isi-md{white-space:pre-wrap;word-break:break-word}
.gelembung .isi-md table{border-collapse:collapse;margin:10px 0;font-size:13px}
.gelembung .isi-md th,.gelembung .isi-md td{border:1px solid var(--garis);padding:6px 10px;text-align:left}
.gelembung .lampiran{display:inline-block;margin-top:10px;font-size:12.5px;font-weight:800;color:var(--biru)}
.gelembung.saya .lampiran{color:#fff;text-decoration:underline}
.gelembung-aksi{display:flex;gap:12px;flex-wrap:wrap;margin-top:11px}
.gelembung-aksi button{border:0;background:none;font:inherit;font-size:12px;font-weight:800;color:inherit;opacity:.8;cursor:pointer;padding:0}
.raka-kanvas{margin-top:22px;border-top:1px solid var(--garis);padding-top:20px}
.raka-tabel-wrap{overflow-x:auto;margin-top:14px}
.raka-tabel{width:100%;border-collapse:collapse;font-size:13.5px}
.raka-tabel th,.raka-tabel td{border-bottom:1px solid var(--garis);padding:9px 10px;text-align:left}
#raka-grafik{width:100%;height:auto;margin-top:16px;background:var(--isian);border:1px solid var(--garis);border-radius:16px}
#raka-diagram{margin-top:16px;overflow-x:auto;max-width:100%}#raka-diagram svg{max-width:100%;height:auto}
.raka-balas-bar{display:flex;gap:12px;align-items:center;margin-top:16px;padding:11px 14px;border-radius:14px;background:var(--langit-lembut);font-size:13px;color:var(--teks)}
.raka-balas-bar button{margin-left:auto;border:0;background:none;font:inherit;font-weight:800;color:var(--biru);cursor:pointer}
.raka-form{display:flex;gap:10px;align-items:flex-end;margin-top:16px}
.raka-form textarea{flex:1;min-width:0;font:inherit;font-size:14px;color:var(--ink);background:var(--isian);border:1px solid var(--garis);border-radius:16px;padding:12px 14px;outline:none;resize:vertical}
.raka-lampir,.raka-ikon{display:grid;place-items:center;width:46px;height:46px;flex:none;border-radius:14px;border:1px solid var(--garis);background:var(--kartu);color:var(--teks);cursor:pointer}
@media (max-width:860px){
  .raka-shell{grid-template-columns:minmax(0,1fr)}
  .gelembung{max-width:94%}
  .raka-form{flex-wrap:wrap}
  .raka-form textarea{flex-basis:calc(100% - 56px)}
}

/* UI Raka seperti Nara, dibedakan untuk admin: header navy Penjaga Platform. */
.raka-ruang{padding:0;overflow:hidden}
.raka-kepala{background:linear-gradient(135deg,#172554,#1e40af 70%,#1d4ed8);color:#fff;padding:16px 20px;gap:12px}
.raka-avatar-wrap{position:relative;flex:none}
.raka-kepala img{width:52px;height:52px;border:2px solid rgba(125,211,252,.7)}
.raka-titik-aktif{position:absolute;right:1px;bottom:1px;width:13px;height:13px;border-radius:999px;background:#4ade80;border:2px solid #172554}
.raka-judul{flex:1;min-width:0}
.raka-judul h2{font-size:18px;color:#fff;display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.raka-aktif{font-size:11px;font-weight:800;background:rgba(74,222,128,.2);color:#bbf7d0;border:1px solid rgba(74,222,128,.45);padding:2px 9px;border-radius:999px}
.raka-konteks{font-size:12.5px;color:#bfdbfe;margin-top:3px;line-height:1.45}
.raka-aksi-kepala{flex:none;font-size:12.5px;font-weight:800;color:#fff;background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.35);padding:8px 14px;border-radius:999px}
.raka-chip{padding:14px 20px 2px}
.raka-chip button:hover{border-color:var(--langit);background:var(--langit-lembut)}
.raka-pesan{padding:4px 20px 8px}
.gelembung{position:relative}
.gelembung.raka{padding-left:58px;min-height:52px}
.gelembung-avatar{position:absolute;left:12px;top:12px;width:34px;height:34px;border-radius:999px;object-fit:cover;background:#bae6fd}
.raka-kanvas{margin:10px 20px 0;border:1px solid var(--garis);border-radius:16px;padding:0 16px 16px;background:var(--isian)}
.raka-kanvas>summary{cursor:pointer;list-style:none;font-size:13.5px;font-weight:800;color:var(--biru-tua);padding:14px 0 4px}
body.gelap .raka-kanvas>summary{color:var(--langit)}
.raka-balas-bar{margin:12px 20px 0}
.raka-form{position:sticky;bottom:0;background:var(--kartu);padding:14px 20px 18px;margin-top:10px;border-top:1px solid var(--garis);z-index:5}
.raka-form textarea{border-radius:999px;padding:13px 18px;resize:none;max-height:120px}
.raka-form textarea:focus{border-color:var(--langit);box-shadow:0 0 0 3px rgba(125,211,252,.35)}
.raka-lampir,.raka-ikon{border-radius:999px}
#raka-lampir-nama{padding:0 20px 12px}
@media (max-width:860px){
  .raka-riwayat{order:2}
  .raka-ruang{order:1}
  .raka-shell{display:flex;flex-direction:column;align-items:stretch}.raka-ruang,.raka-riwayat{min-width:0;width:100%}
  .raka-kepala{padding:14px 16px}
  .raka-chip,.raka-pesan{padding-left:14px;padding-right:14px}
  .raka-kanvas{margin-left:14px;margin-right:14px}
  .raka-form{padding:12px 14px 14px}
  .gelembung.raka{padding-left:52px}
}
@media (prefers-reduced-motion:reduce){.raka-chip{scroll-behavior:auto}}
.raka-balas-bar[hidden],.raka-ikon[hidden]{display:none!important}

/* Modern minimalist khusus chat Raka admin, desktop dan HP. */
.raka-shell{grid-template-columns:280px minmax(0,1fr);gap:18px}
.raka-shell .kartu{border-radius:24px;box-shadow:0 12px 34px rgba(30,64,175,.07)}
.raka-riwayat{position:sticky;top:20px;padding:20px}
.raka-ruang{border:1px solid var(--garis);background:var(--kartu)}
.raka-kepala{background:linear-gradient(135deg,#172554,#1e40af 72%,#1d4ed8);padding:18px 22px}
.raka-kepala img{width:50px;height:50px}
.raka-chip{gap:8px;padding:16px 22px 4px}
.raka-chip button{min-height:40px;padding:9px 15px;background:var(--kartu);box-shadow:0 4px 14px rgba(30,64,175,.05)}
.raka-chip button:disabled,.raka-form button:disabled{opacity:.55;cursor:not-allowed}
.raka-panel{margin:14px 22px 0;border:1px solid var(--garis);border-radius:18px;background:linear-gradient(180deg,var(--isian),var(--kartu));padding:0 16px 16px;min-width:0}
.raka-panel>summary{cursor:pointer;list-style:none;font-size:13.5px;font-weight:850;color:var(--biru-tua);padding:15px 0 6px;display:flex;align-items:center;gap:10px}
.raka-panel>summary::-webkit-details-marker{display:none}
.raka-lipat-tanda{margin-left:auto;flex:none;width:9px;height:9px;border-right:2px solid currentColor;border-bottom:2px solid currentColor;transform:rotate(45deg);transition:transform .2s ease}
.raka-panel[open]>summary .raka-lipat-tanda{transform:rotate(225deg)}
@media(prefers-reduced-motion:reduce){.raka-lipat-tanda{transition:none}}
body.gelap .raka-panel>summary{color:var(--langit)}
.raka-panel>p{font-size:13.5px;line-height:1.65;color:var(--teks);overflow-wrap:anywhere}
.raka-peringatan{display:grid;gap:3px;margin-top:12px;padding:12px 14px;border:1px solid rgba(125,211,252,.75);border-radius:14px;background:var(--langit-lembut);font-size:13px;line-height:1.55;color:var(--teks);overflow-wrap:anywhere}
.raka-peringatan small{color:var(--redup)}
.raka-kartu-usul{display:grid;grid-template-columns:minmax(0,1fr);gap:10px;margin-top:10px;padding:14px 16px;border:1px solid var(--garis);border-radius:16px;background:var(--kartu);font-size:13.5px;line-height:1.65;overflow-wrap:anywhere}
.raka-kartu-usul a{justify-self:start;font-weight:850;color:var(--biru);background:var(--isian);border:1px solid var(--garis);border-radius:999px;padding:9px 16px;white-space:nowrap;min-height:40px;display:inline-flex;align-items:center}
body.gelap .raka-kartu-usul a{color:var(--langit)}
.raka-kartu-usul small{color:var(--redup)}
.raka-ambang{display:grid;grid-template-columns:1fr 1fr auto;gap:12px;align-items:end;margin-top:14px}
.raka-ambang label,.raka-rentang label{display:grid;gap:7px;font-size:12.5px;font-weight:800;color:var(--teks)}
.raka-ambang input[type=number]{width:100%;min-height:44px;border:1px solid var(--garis);border-radius:12px;background:var(--kartu);color:var(--ink);font:inherit;padding:10px 12px}
.raka-cek{display:flex!important;grid-column:1/3;align-items:center;gap:8px!important}
.raka-rentang form{display:grid;grid-template-columns:1fr 1fr auto;gap:12px;align-items:end;margin-top:8px}
.raka-rentang input[type=date]{width:100%;min-height:44px;border:1px solid var(--garis);border-radius:12px;background:var(--kartu);color:var(--ink);font:inherit;padding:10px 12px}
.raka-samping-blok{border-top:1px solid var(--garis);margin-top:18px;padding-top:16px;display:grid;gap:10px}
.raka-samping-blok h3{font-size:13.5px;color:var(--ink)}
.raka-retensi{font-size:12px;line-height:1.55;color:var(--redup)}
.raka-tombol-lembut{width:100%;min-height:42px;border:1px solid var(--garis);border-radius:999px;background:var(--isian);color:var(--biru-tua);font:inherit;font-size:12.5px;font-weight:850;cursor:pointer}
body.gelap .raka-tombol-lembut{color:var(--langit)}
.raka-pin-item{display:block;padding:13px 15px;width:100%;box-sizing:border-box;border:1px solid var(--garis);border-radius:12px;background:var(--isian);font-size:12.5px;line-height:1.5;color:var(--teks);overflow-wrap:anywhere}
.raka-ekspor{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.raka-ekspor a{text-align:center;padding:10px 8px;border-radius:999px;background:#1d4ed8;color:#fff;font-size:12.5px;font-weight:850}
.raka-pesan{max-height:min(640px,calc(100vh - 360px));min-height:300px;padding:8px 22px 12px}
.gelembung{border-radius:18px;box-shadow:0 6px 18px rgba(30,64,175,.05);overflow-wrap:anywhere;min-width:0}
.gelembung.saya{background:linear-gradient(135deg,#1e40af,#1d4ed8)}
.gelembung .isi-md{overflow-x:auto}
.raka-kanvas{margin-left:22px;margin-right:22px;border-radius:18px}
.raka-form{padding:14px 22px 18px;background:color-mix(in srgb,var(--kartu) 92%,transparent);backdrop-filter:blur(10px)}
.raka-form textarea{min-height:48px;background:var(--isian)}
/* Roda tanggal yang sama dengan konsol penjual, disesuaikan tema admin. */
.lp-tanggal-bungkus{display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin-top:4px}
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
@media(max-width:860px){
  .raka-riwayat{position:static}
  .raka-panel{margin-left:14px;margin-right:14px}
  .raka-chip,.raka-pesan{padding-left:14px;padding-right:14px}
  .raka-pesan{max-height:62vh;min-height:260px}
  .raka-ambang,.raka-rentang form{grid-template-columns:1fr}
  .raka-cek{grid-column:auto}
  .raka-kartu-usul{grid-template-columns:minmax(0,1fr)}
  .raka-kartu-usul a{grid-row:auto;grid-column:1;justify-self:start}
  .raka-kanvas{margin-left:14px;margin-right:14px}
  .raka-form{padding-left:14px;padding-right:14px}
}
@media(prefers-reduced-motion:reduce){.raka-chip{scroll-behavior:auto}}

/* Panel agregat kanan desktop dan composer rapi. */
.raka-kanan{padding:20px;min-width:0}.raka-kanan[hidden]{display:none!important}
.raka-kanan-stat{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:14px}
.raka-kanan-stat div{border:1px solid var(--garis);border-radius:14px;background:var(--isian);padding:13px}
.raka-kanan-stat b{display:block;font-family:Sora,sans-serif;font-size:22px;color:var(--ink)}
.raka-kanan-stat span{font-size:11.5px;font-weight:750;color:var(--redup);line-height:1.4}
.raka-kanan-blok{border-top:1px solid var(--garis);margin-top:16px;padding-top:14px;display:grid;gap:9px}
.raka-kanan-blok h3{font-size:13.5px;color:var(--ink)}
.raka-kanan-blok p{font-size:12.5px;line-height:1.6;color:var(--redup)}
@media(min-width:1500px){
  .raka-shell{grid-template-columns:260px minmax(0,1fr) 340px}
  .raka-kanan{position:sticky;top:20px}
}
@media(min-width:861px) and (max-width:1499px){
  .raka-kanan{grid-column:1/-1}
  .raka-kanan-stat{grid-template-columns:repeat(4,1fr)}
}
.raka-form{align-items:center;gap:10px}
.raka-form textarea{min-height:48px;height:48px;padding:13px 18px;line-height:1.45;overflow-y:auto}
.raka-lampir,.raka-ikon{width:48px;height:48px;flex:none}
.raka-form button[type=submit]{flex:none;min-height:48px;min-width:118px;justify-content:center;white-space:nowrap}
@media(max-width:860px){
  .raka-kanan{order:3;width:100%}
  .raka-form{flex-wrap:nowrap}
  .raka-form textarea{flex:1 1 auto;min-width:0}
  .raka-form button[type=submit]{min-width:86px;padding-left:14px;padding-right:14px}
}

@media(max-width:860px){
  .raka-kepala{flex-wrap:wrap;align-items:center}
  .raka-judul{flex:1 1 170px;min-width:0}
  .raka-aksi-kepala{order:3;margin-left:auto}
  .raka-konteks{overflow-wrap:anywhere}
}

.raka-pill-mikir{display:inline-flex;align-items:center;gap:10px;width:fit-content;max-width:100%;box-sizing:border-box;padding:7px 16px 7px 8px;border-radius:999px;color:#e0f2fe;background:linear-gradient(110deg,#172554 30%,#1e40af 55%,#172554 80%);background-size:220% 100%;animation:raka-pill-shimmer 2.2s linear infinite;box-shadow:0 8px 22px rgb(23 37 84/.3);border:1px solid rgb(125 211 252/.45);overflow:visible}
.raka-pill-mikir img{width:32px;height:32px;border-radius:999px;object-fit:cover;border:1px solid rgb(125 211 252/.7);flex:none}
.raka-pill-mikir .teks{font-weight:800;font-size:.88rem;white-space:nowrap;background:linear-gradient(100deg,#e0f2fe 35%,#7dd3fc 50%,#e0f2fe 65%);background-size:220% 100%;-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;color:transparent;animation:raka-pill-shimmer 1.8s linear infinite}
.raka-pill-mikir .matrik{display:grid;grid-template-columns:repeat(3,5px);gap:3px;flex:none}
.raka-pill-mikir .matrik span{width:5px;height:5px;border-radius:999px;background:#7dd3fc;opacity:.25;animation:raka-pill-titik 1.15s ease-in-out infinite;animation-delay:var(--d,0ms)}
@keyframes raka-pill-shimmer{from{background-position:120% 0}to{background-position:-120% 0}}
@keyframes raka-pill-titik{0%,100%{opacity:.22;transform:scale(.75)}45%{opacity:1;transform:scale(1.25);background:#e0f2fe}}
.raka-panel-status{overflow:visible;line-height:1.5}
@media(prefers-reduced-motion:reduce){.raka-pill-mikir,.raka-pill-mikir .teks,.raka-pill-mikir .matrik span{animation:none}.raka-pill-mikir .teks{-webkit-text-fill-color:#e0f2fe;color:#e0f2fe;background:none}}
</style>
<script>
(function(){
  var data=[
    ['Laporan menunggu',{{ $agregat['disertakan']['laporan'] ? $agregat['laporan']['menunggu'] : 'null' }}],
    ['Risiko tinggi',{{ $agregat['disertakan']['laporan'] ? ($agregat['laporan']['risiko_tinggi'] ?? 0) : 'null' }}],
    ['Sengketa terbuka',{{ $agregat['disertakan']['sengketa'] ? $agregat['sengketa']['terbuka'] : 'null' }}],
    ['Sengketa menua',{{ $agregat['disertakan']['sengketa'] ? ($agregat['sengketa']['menua_7_hari'] ?? 0) : 'null' }}],
    ['Refund menunggu',{{ $agregat['disertakan']['sengketa'] ? $agregat['sengketa']['refund_menunggu'] : 'null' }}],
    ['Sambungan bermasalah',{{ $agregat['disertakan']['pantau'] ? $agregat['pantau']['sambungan_bermasalah'] : 'null' }}],
    ['Antrean gagal',{{ $agregat['disertakan']['pantau'] ? $agregat['pantau']['antrean_gagal'] : 'null' }}]
  ];
  function esc(s){return s.replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})}
  function renderMdEl(el){
    var baris=el.textContent.split('\n'),html='',tabel=[];
    function tutupTabel(){
      if(!tabel.length)return;
      html+='<table>'+tabel.map(function(r,i){
        var sel=r.split('|').map(function(x){return x.trim()}).filter(Boolean);
        if(sel.every(function(x){return /^-+$/.test(x)}))return '';
        var tag=i===0?'th':'td';
        return '<tr>'+sel.map(function(x){return '<'+tag+'>'+esc(x)+'</'+tag+'>'}).join('')+'</tr>';
      }).join('')+'</table>';tabel=[];
    }
    baris.forEach(function(b){
      if(/^\s*\|.*\|\s*$/.test(b)){tabel.push(b);return}
      tutupTabel();
      var t=esc(b).replace(/\*\*([^*]+)\*\*/g,'<strong>$1</strong>').replace(/^- /,'• ');
      html+=t+'\n';
    });
    tutupTabel();el.innerHTML=html;
  }
  document.querySelectorAll('[data-md]').forEach(renderMdEl);
  var input=document.getElementById('raka-input');
  var bisaKirimRaka={{ $rakaMati ? 'false' : 'true' }};
  function perbaruiTautanEkspor(chatId){
    document.querySelectorAll('[data-ekspor-raka]').forEach(function(a){
      a.href='/admin/ai/chat/ekspor?format='+a.getAttribute('data-ekspor-raka')+(chatId?'&chat='+chatId:'');
    });
    var rentang=document.getElementById('raka-rentang-form');
    if(rentang){var hidden=rentang.querySelector('input[name=chat_id]');if(hidden)hidden.value=chatId||'';}
  }
  document.querySelectorAll('[data-chip]').forEach(function(b){
    b.addEventListener('click',function(){if(!bisaKirimRaka||b.disabled)return;input.value=b.dataset.chip;kirimRaka();});
  });
  var balasId=document.getElementById('raka-balas-id'),balasBar=document.getElementById('raka-balas-bar'),balasTeks=document.getElementById('raka-balas-teks');
  document.addEventListener('click',function(e){
    var b=e.target.closest('[data-balas]'); if(!b)return;
    balasId.value=b.dataset.balas;balasTeks.textContent='Membalas: '+b.dataset.kutipan;balasBar.hidden=false;input.focus();
  });
  document.getElementById('raka-balas-batal').addEventListener('click',function(){balasId.value='';balasBar.hidden=true});
  var berkas=document.querySelector('input[name=lampiran]');
  berkas.addEventListener('change',function(){
    document.getElementById('raka-lampir-nama').textContent=berkas.files[0]?('Lampiran: '+berkas.files[0].name):'';
  });
  var stop=document.getElementById('raka-stop');
  function berhenti(){if(window.speechSynthesis)speechSynthesis.cancel();stop.hidden=true}
  stop.addEventListener('click',berhenti);
  document.addEventListener('click',function(e){
    var b=e.target.closest('[data-bacakan]'); if(!b)return;
    (function(){
      if(!window.speechSynthesis)return;
      berhenti();
      var teks=b.closest('.gelembung').dataset.isi.replace(/[*#|]/g,' ');
      var u=new SpeechSynthesisUtterance(teks);u.lang='id-ID';
      var suara=speechSynthesis.getVoices().find(function(v){return v.lang&&v.lang.indexOf('id')===0});
      if(suara)u.voice=suara;
      u.onend=function(){stop.hidden=true};stop.hidden=false;speechSynthesis.speak(u);
    })();
  });
  function unduh(nama,isi,jenis){
    var a=document.createElement('a');
    a.href=URL.createObjectURL(new Blob([isi],{type:jenis}));a.download=nama;a.click();
    setTimeout(function(){URL.revokeObjectURL(a.href)},2000);
  }
  document.addEventListener('click',function(e){
    var b=e.target.closest('[data-ekspor-md]'); if(!b)return;
    unduh('jawaban-raka.md',b.closest('.gelembung').dataset.isi,'text/markdown');
  });
  var kanvas=document.getElementById('raka-grafik'),ctx=kanvas.getContext('2d');
  var maks=Math.max(1,Math.max.apply(null,data.map(function(d){return d[1]===null?0:d[1]})));
  ctx.fillStyle=getComputedStyle(document.body).getPropertyValue('--isian')||'#f2f8fd';ctx.fillRect(0,0,720,300);
  data.forEach(function(d,i){
    var x=28+i*98,h=d[1]===null?4:Math.max(4,(d[1]/maks)*190);
    ctx.fillStyle=i%2?'#7dd3fc':'#1d4ed8';
    ctx.beginPath();ctx.roundRect(x,240-h,58,h,8);ctx.fill();
    ctx.fillStyle='#33445e';ctx.font='bold 15px sans-serif';ctx.textAlign='center';
    ctx.fillText(d[1]===null?'Mati':String(d[1]),x+29,228-h);
    ctx.font='11px sans-serif';
    d[0].split(' ').forEach(function(kata,j){ctx.fillText(kata,x+29,260+j*14)});
  });
  var svg='<svg xmlns="http://www.w3.org/2000/svg" width="720" height="220" viewBox="0 0 720 220">'
    +'<rect width="720" height="220" rx="18" fill="#e3f2fd"/>'
    +'<circle cx="110" cy="110" r="52" fill="#1d4ed8"/><text x="110" y="116" text-anchor="middle" fill="#fff" font-family="sans-serif" font-weight="bold">Raka</text>'
    +data.slice(0,4).map(function(d,i){
      var y=38+i*48;
      return '<line x1="162" y1="110" x2="300" y2="'+y+'" stroke="#7dd3fc" stroke-width="3"/>'
        +'<rect x="300" y="'+(y-18)+'" width="360" height="36" rx="12" fill="#ffffff"/>'
        +'<text x="318" y="'+(y+5)+'" font-family="sans-serif" font-size="14" fill="#172554">'+esc(d[0])+': '+(d[1]===null?'Mati':d[1])+'</text>';
    }).join('')+'</svg>';
  document.getElementById('raka-diagram').innerHTML=svg;
  document.querySelector('[data-unduh-csv]').addEventListener('click',function(){
    unduh('agregat-raka.csv','\ufeffBagian;Jumlah\r\n'+data.map(function(d){var l=String(d[0]).replace(/^[\t\r ]*([=+\-@])/,"'$1");return '"'+l.replace(/"/g,'""')+'";'+String(d[1]).replace('.',',')}).join('\r\n')+'\r\n','text/csv;charset=utf-8');
  });
  document.querySelector('[data-unduh-png]').addEventListener('click',function(){
    var a=document.createElement('a');a.href=kanvas.toDataURL('image/png');a.download='grafik-raka.png';a.click();
  });
  document.querySelector('[data-unduh-svg]').addEventListener('click',function(){unduh('diagram-raka.svg',svg,'image/svg+xml')});
  var mic=document.getElementById('raka-mic');
  mic.addEventListener('click',function(){
    if(!bisaKirimRaka||mic.disabled)return;
    var SR=window.SpeechRecognition||window.webkitSpeechRecognition;
    if(!SR){input.placeholder='Browser ini belum mendukung input suara, ketik saja ya.';return}
    var r=new SR();r.lang='id-ID';r.interimResults=false;
    r.onresult=function(e){input.value=(input.value+' '+e.results[0][0].transcript).trim()};
    r.start();
  });

  // Chat Raka tanpa reload: bubble langsung, indikator berpikir, jawaban
  // mengalir kata demi kata, riwayat dan chat baru AJAX, pagar server tetap.
  var formRaka=document.getElementById('raka-form');
  var wadahPesan=document.getElementById('raka-pesan');
  var mengirimRaka=false;
  function bubbleRaka(m,mengalir){
    var kosong=wadahPesan.querySelector(':scope > div[style]');
    if(kosong)kosong.remove();
    var el=document.createElement('article');
    el.className='gelembung '+(m.peran==='admin'?'saya':'raka');
    el.dataset.isi=m.isi||''; if(m.peran!=='admin'){var av=document.createElement('img');av.className='gelembung-avatar';av.src='/images/raka/raka-bundaran.jpg';av.alt='';el.appendChild(av);}
    if(m.kutipan){var q=document.createElement('blockquote');q.textContent=m.kutipan;el.appendChild(q);}
    var isi=document.createElement('div');isi.className='isi-md';el.appendChild(isi);
    if(m.lampiran_nama&&m.id){var a=document.createElement('a');a.className='lampiran';a.href='/admin/ai/chat/lampiran/'+m.id;a.textContent='Lampiran: '+m.lampiran_nama;el.appendChild(a);}
    (m.peringatan||[]).forEach(function(teks){
      var w=document.createElement('div');w.className='raka-peringatan';
      w.innerHTML='<strong>Peringatan ambang</strong><span></span><small>Raka hanya menandai, tidak mengeksekusi.</small>';
      w.querySelector('span').textContent=teks;el.appendChild(w);
    });
    (m.usul||[]).forEach(function(u){
      var kartu=document.createElement('div');kartu.className='raka-kartu-usul';
      var span=document.createElement('span');span.textContent=u.teks||'';
      var a=document.createElement('a');a.href=u.url||'#';a.textContent=u.label||'Lihat tab terkait';
      var small=document.createElement('small');small.textContent='Eksekusi tetap konfirmasi manusia.';
      kartu.append(span,a,small);el.appendChild(kartu);
    });
    var aksi=document.createElement('div');aksi.className='gelembung-aksi';
    aksi.innerHTML='<button type="button" data-balas="'+(m.id||'')+'" data-kutipan="'+esc(String(m.isi||'').slice(0,120))+'">Balas</button>'
      +(m.peran==='raka'&&m.id&&!{{ $demoBaca ? 'true' : 'false' }}?'<button type="button" data-pin="'+m.id+'">'+(m.pin?'Lepas pin':'Pin')+'</button>':'')
      +'<button type="button" data-bacakan>Bacakan</button><button type="button" data-ekspor-md>Ekspor Markdown</button>';
    el.appendChild(aksi);wadahPesan.appendChild(el);
    var teks=String(m.isi||'');
    if(mengalir&&teks&&!window.matchMedia('(prefers-reduced-motion: reduce)').matches){
      var kata=teks.split(/(\s+)/),i=0,langkah=Math.max(2,Math.ceil(kata.length/45));
      var timer=setInterval(function(){
        i=Math.min(kata.length,i+langkah);
        isi.textContent=kata.slice(0,i).join('');renderMdEl(isi);
        wadahPesan.scrollTop=wadahPesan.scrollHeight;
        if(i>=kata.length)clearInterval(timer);
      },24);
    }else{isi.textContent=teks;renderMdEl(isi);}
    wadahPesan.scrollTop=wadahPesan.scrollHeight;
    return el;
  }
  function segarkanRiwayat(chatId,judul){
    var aside=document.querySelector('.raka-riwayat');
    aside.querySelectorAll('.raka-riwayat-item').forEach(function(x){x.classList.remove('aktif')});
    var ada=aside.querySelector('a[href="/admin/ai/chat?chat='+chatId+'"]');
    if(ada){ada.classList.add('aktif');if(judul)ada.querySelector('span').textContent=judul;return;}
    var kosong=aside.querySelector('.kosong');if(kosong)kosong.remove();
    var a=document.createElement('a');a.className='raka-riwayat-item aktif';a.href='/admin/ai/chat?chat='+chatId;
    a.innerHTML='<span>'+esc(judul||'Chat baru')+'</span><small>baru saja</small>';
    var formBaru=document.getElementById('raka-baru');formBaru.after(a);
  }
  function kirimRaka(tambahan){
    if(mengirimRaka||!bisaKirimRaka)return;
    var lipatBriefing=document.getElementById('raka-briefing-lipat');if(lipatBriefing)lipatBriefing.open=false;var kananKirim=document.getElementById('raka-kanan');if(kananKirim)kananKirim.hidden=true;
    var teks=input.value.trim();if(!teks)return;
    mengirimRaka=true;
    var tombol=formRaka.querySelector('button[type=submit]');tombol.disabled=true;tombol.textContent='Raka mikir...';
    bubbleRaka({peran:'admin',isi:teks,kutipan:balasBar.hidden?null:balasTeks.textContent.replace(/^Membalas: /,'')});
    var berpikir=document.createElement('article');berpikir.className='gelembung raka raka-mikir-bubble';berpikir.setAttribute('role','status');berpikir.setAttribute('aria-label','Raka sedang berpikir');
    berpikir.innerHTML='<span class="raka-pill-mikir" role="status" aria-label="Raka sedang berpikir"><img src="/images/raka/raka-bundaran.gif" alt="" onerror="this.onerror=null;this.src=\'/images/raka/raka-bundaran.jpg\'"><span class="teks">Raka sedang mikir</span><span class="matrik" aria-hidden="true">'+Array.from({length:9},function(_,i){return '<span style="--d:'+(i*90)+'ms"></span>'}).join('')+'</span></span>';
    wadahPesan.appendChild(berpikir);wadahPesan.scrollTop=wadahPesan.scrollHeight;
    var data=new FormData(formRaka); if(tambahan){Object.keys(tambahan).forEach(function(k){data.set(k,tambahan[k])});}
    input.value='';
    fetch(formRaka.action,{method:'POST',body:data,credentials:'same-origin',cache:'no-store',
      headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}})
    .then(function(r){if(!r.ok)throw new Error('HTTP '+r.status);return r.json();})
    .then(function(h){
      berpikir.remove();
      // Samakan bubble optimistis dengan id server untuk balas/lampiran.
      var terakhir=wadahPesan.querySelector('.gelembung.saya:last-of-type');
      if(terakhir&&h.pesan_admin){var b=terakhir.querySelector('[data-balas]');if(b)b.dataset.balas=h.pesan_admin.id;}
      bubbleRaka(h.pesan_raka,true);
      formRaka.querySelector('input[name=chat_id]').value=h.chat_id;
      history.replaceState(null,'','/admin/ai/chat?chat='+h.chat_id);
      segarkanRiwayat(h.chat_id,h.judul);perbaruiTautanEkspor(h.chat_id);
      input.value='';berkas.value='';document.getElementById('raka-lampir-nama').textContent='';
      balasId.value='';balasBar.hidden=true;
    }).catch(function(){
      berpikir.remove(); input.value=teks;
      bubbleRaka({peran:'raka',isi:'Maaf, pesan gagal terkirim. Periksa koneksi, draftmu tetap di kotak chat.'});
    }).finally(function(){mengirimRaka=false;tombol.disabled=!bisaKirimRaka;tombol.textContent='Kirim';if(bisaKirimRaka)input.focus({preventScroll:true});});
  }
  formRaka.addEventListener('submit',function(e){e.preventDefault();kirimRaka();});
  input.addEventListener('keydown',function(e){
    if(e.key==='Enter'&&!e.shiftKey){e.preventDefault();kirimRaka();}
  });
  document.getElementById('raka-baru').addEventListener('submit',function(e){
    e.preventDefault();if(mengirimRaka)return;
    fetch(this.action,{method:'POST',body:new FormData(this),credentials:'same-origin',
      headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}})
    .then(function(r){return r.json();}).then(function(h){
      wadahPesan.innerHTML='';var lipatBaru=document.getElementById('raka-briefing-lipat');if(lipatBaru)lipatBaru.open=true;var kananBaru=document.getElementById('raka-kanan');if(kananBaru)kananBaru.hidden=false;formRaka.querySelector('input[name=chat_id]').value=h.chat_id;
      history.replaceState(null,'','/admin/ai/chat?chat='+h.chat_id);
      segarkanRiwayat(h.chat_id,h.judul);perbaruiTautanEkspor(h.chat_id);if(bisaKirimRaka)input.focus();
    }).catch(function(){});
  });
  document.querySelector('.raka-riwayat').addEventListener('click',function(e){
    var a=e.target.closest('.raka-riwayat-item');if(!a||mengirimRaka)return;
    e.preventDefault();
    fetch(a.href,{credentials:'same-origin',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}})
    .then(function(r){return r.json();}).then(function(h){
      wadahPesan.innerHTML='';
      var lipatBuka=document.getElementById('raka-briefing-lipat');if(lipatBuka)lipatBuka.open=!(h.pesan&&h.pesan.length);var kananBuka=document.getElementById('raka-kanan');if(kananBuka)kananBuka.hidden=!!(h.pesan&&h.pesan.length);
      (h.pesan||[]).forEach(function(m){bubbleRaka(m,false);});
      formRaka.querySelector('input[name=chat_id]').value=h.chat_id||'';
      history.replaceState(null,'',a.href);segarkanRiwayat(h.chat_id,h.judul);perbaruiTautanEkspor(h.chat_id);
    }).catch(function(){location.href=a.href;});
  });

  var rentangForm=document.getElementById('raka-rentang-form');
  if(rentangForm)rentangForm.addEventListener('submit',function(e){
    e.preventDefault();
    var dari=rentangForm.querySelector('[name=tanggal_dari]').value;
    var sampai=rentangForm.querySelector('[name=tanggal_sampai]').value;
    if(!bisaKirimRaka){alert('Raka sedang dimatikan di Pengaturan Raka.');return;}
    if(!dari||!sampai||sampai<dari){alert('Rentang tanggal belum benar. Tanggal sampai tidak boleh sebelum tanggal dari.');return;}
    input.value='Rentang tanggal';
    kirimRaka({tanggal_dari:dari,tanggal_sampai:sampai});
  });
  document.addEventListener('click',function(e){
    var b=e.target.closest('[data-pin]');if(!b)return;
    var token=document.querySelector('meta[name=csrf-token]').content;
    b.disabled=true;
    fetch('/admin/ai/chat/pin/'+b.dataset.pin,{method:'POST',credentials:'same-origin',
      headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':token}})
    .then(function(r){if(!r.ok)throw new Error('HTTP '+r.status);return r.json();})
    .then(function(h){b.textContent=h.pin?'Lepas pin':'Pin';})
    .catch(function(){alert('Pin gagal diubah. Coba lagi.');})
    .finally(function(){b.disabled=false;});
  });
  var hapusForm=document.getElementById('raka-hapus-riwayat');
  if(hapusForm)hapusForm.addEventListener('submit',function(e){
    if(!confirm('Hapus semua riwayat chat Raka akunmu? Lampiran ikut terhapus. Chat berisi jawaban dipin dipertahankan.')){e.preventDefault();return;}
    e.preventDefault();
    fetch(hapusForm.action,{method:'POST',body:new FormData(hapusForm),credentials:'same-origin',
      headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}})
    .then(function(r){if(!r.ok)throw new Error('HTTP '+r.status);return r.json().catch(function(){return{}});})
    .then(function(h){
      if(h.tersisa_pin)alert(h.terhapus+' chat terhapus. '+h.tersisa_pin+' chat berisi jawaban dipin dipertahankan dan tidak dibuka otomatis.');
      location.href='/admin/ai/chat?chat=kosong';
    })
    .catch(function(){alert('Riwayat gagal dihapus. Coba lagi.');});
  });

  wadahPesan.scrollTop=wadahPesan.scrollHeight;
})();
</script>
@include('partials.poles-animasi')
@endsection
