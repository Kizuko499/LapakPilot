{{-- Kartu satu ulasan di konsol penjual. Butuh $u, $template, $targetJam. --}}
<div class="rounded-2xl border border-slate-200 bg-white p-4">
    <div class="flex flex-wrap items-center gap-2">
        <input type="checkbox" name="ids[]" value="{{ $u->id }}" form="bulk-form" class="h-4 w-4 shrink-0 accent-[#1d4ed8]" aria-label="Centang ulasan {{ $u->buyer_name }} untuk bulk">
        <img src="{{ \App\Support\AvatarPreset::bawaanAnonim($u->buyer_name)['gambar'] }}" alt="Avatar anonim {{ $u->buyer_name }}" class="h-8 w-8 shrink-0 rounded-full object-cover" data-avatar-anonim>
        <span class="text-sm font-semibold text-lp-ink">{{ $u->buyer_name }}</span>
        <span class="text-xs text-slate-400">{{ $u->product?->name }} · {{ $u->created_at->translatedFormat('l, d F Y · H:i') }} WIB</span>
        <span class="tnum ml-auto text-sm text-amber-500">{{ str_repeat('★', $u->rating) }}<span class="text-slate-300">{{ str_repeat('★', 5 - $u->rating) }}</span></span>
    </div>
    <div class="mt-2 flex flex-wrap gap-1.5 text-[11px] font-semibold">
        @if ($u->rating <= 2)
        <span class="rounded-full bg-lp-deep px-2.5 py-1 text-white">Bintang rendah, prioritaskan</span>
        @endif
        @if (! $u->balasan_toko && ! $u->disembunyikan_pada && $u->created_at->addHours($targetJam)->isPast())
        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-slate-600">Lewat target {{ $targetJam }} jam</span>
        @endif
        @if ($u->disembunyikan_pada)
        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-slate-600">Tersembunyi dari pembeli</span>
        @endif
        @if ($u->dilaporkan_pada && ! $u->ditinjau_pada)
        <span class="rounded-full bg-lp-deep px-2.5 py-1 text-white">Dilaporkan, menunggu tinjau</span>
        @endif
        @if ($u->usulan_balasan)
        <span class="rounded-full bg-lp-green/25 px-2.5 py-1 text-lp-positif">Usulan Nara menunggu persetujuan</span>
        @endif
        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-slate-500">Membantu {{ $u->helpfuls_count ?? 0 }}</span>
    </div>
    <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $u->body }}</p>

    @if ($u->fotoUrl())
    <button type="button" class="mt-3 block" data-foto-besar="{{ $u->fotoUrl() }}" data-foto-judul="{{ $u->buyer_name }} · {{ $u->product?->name }} · {{ $u->rating }} bintang">
        <img src="{{ $u->fotoUrl() }}" alt="Foto ulasan dari {{ $u->buyer_name }}" class="h-36 w-36 rounded-2xl border border-slate-200 object-cover" loading="lazy">
        <span class="mt-1 block text-left text-xs font-semibold text-lp-deep">Lihat foto besar</span>
    </button>
    @endif

    @if ($u->order)
    <div class="mt-3 rounded-xl bg-lp-bg px-3.5 py-2.5 text-sm text-slate-600">
        <p class="text-xs font-bold text-lp-deep">Konteks pesanan</p>
        <p class="mt-0.5">Pesanan #{{ $u->order->id }} · {{ $u->order->qty }} item · {{ \App\Support\Uang::penuh($u->order->final_price) }} · status {{ $u->order->status }}</p>
        <div class="mt-2 flex flex-wrap gap-2">
            <a href="/pesanan/{{ $u->order->id }}/detail" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:border-lp-primary hover:text-lp-deep">Buka pesanan</a>
            @if ($u->order->conversation_id)
            <a href="/kotak-masuk/{{ $u->order->conversation_id }}" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:border-lp-primary hover:text-lp-deep">Buka chat pembeli</a>
            <form method="POST" action="/kotak-masuk/{{ $u->order->conversation_id }}/ambil-alih" class="inline">
                @csrf
                <button class="btn-press rounded-xl bg-lp-primary px-3 py-1.5 text-xs font-semibold text-white hover:bg-lp-deep">Ambil alih chat</button>
            </form>
            @endif
        </div>
    </div>
    @endif

    @if ($u->balasan_toko)
    <div class="mt-3 rounded-xl bg-lp-bg px-3.5 py-2.5">
        <p class="text-xs font-bold text-lp-deep">Balasan toko</p>
        <p class="mt-0.5 text-sm text-slate-600">{{ $u->balasan_toko }}</p>
    </div>
    @endif

    @if ($u->usulan_balasan)
    <form method="POST" action="/ulasan/{{ $u->id }}/usulan/setujui" class="mt-3 rounded-xl border border-lp-deep/40 p-3">
        @csrf
        <p class="text-xs font-bold text-lp-deep">Usulan balasan Nara, belum terkirim</p>
        <p class="mt-0.5 text-xs text-slate-500">Edit isinya bila perlu, lalu setujui. Tanpa persetujuanmu usulan ini tidak tampil ke pembeli.</p>
        <textarea name="balasan" rows="3" maxlength="500" class="mt-2 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">{{ $u->usulan_balasan }}</textarea>
        <div class="mt-2 flex flex-wrap gap-2">
            <button class="btn-press rounded-xl bg-lp-primary px-4 py-2 text-sm font-semibold text-white hover:bg-lp-deep">Setujui dan kirim</button>
        </div>
    </form>
    <form method="POST" action="/ulasan/{{ $u->id }}/usulan/tolak" class="mt-2">
        @csrf
        <button class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:border-lp-primary hover:text-lp-deep">Tolak usulan Nara</button>
    </form>
    @endif

    @if ($template->count() > 0)
    <div class="mt-3 flex flex-wrap items-center gap-1.5">
        <span class="text-xs font-semibold text-slate-500">Pakai template:</span>
        @foreach ($template as $tpl)
        <button type="button" data-pakai-template="balasan-{{ $u->id }}" data-isi-template="{{ $tpl->isi }}" class="rounded-full border border-slate-300 px-2.5 py-1 text-xs font-semibold text-slate-600 hover:border-lp-primary hover:text-lp-deep">{{ $tpl->judul }}</button>
        @endforeach
    </div>
    @endif

    <form method="POST" action="/ulasan/{{ $u->id }}/balas" class="mt-2 flex gap-2">
        @csrf
        <input id="balasan-{{ $u->id }}" name="balasan" required maxlength="500" placeholder="{{ $u->balasan_toko ? 'Ubah balasan toko' : 'Tulis balasan toko' }}" class="min-w-0 flex-1 rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
        <button class="btn-press shrink-0 rounded-xl bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white hover:bg-lp-deep">Balas</button>
    </form>

    <div class="mt-3 flex flex-wrap gap-2">
        @if (! $u->usulan_balasan)
        <form method="POST" action="/ulasan/{{ $u->id }}/usulan" class="inline">
            @csrf
            <button class="btn-press rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:border-lp-primary hover:text-lp-deep">Minta usulan Nara</button>
        </form>
        @endif
        @if ($u->disembunyikan_pada)
        <form method="POST" action="/ulasan/{{ $u->id }}/tampil-lagi" class="inline">
            @csrf
            <button class="btn-press rounded-xl bg-lp-primary px-3 py-1.5 text-xs font-semibold text-white hover:bg-lp-deep">Tampilkan lagi</button>
        </form>
        @endif
    </div>

    <details class="mt-3 rounded-xl bg-lp-bg px-3.5 py-2.5">
        <summary class="cursor-pointer text-xs font-bold text-lp-deep">Moderasi internal, laporan, dan jejak</summary>
        <p class="mt-1 text-xs text-slate-500">Sembunyi tidak menghapus data permanen. Alasan internal di sini tidak pernah ditampilkan ke pembeli.</p>
        @if ($u->alasan_sembunyi)
        <p class="mt-1 text-xs text-slate-600">Alasan sembunyi internal: {{ $u->alasan_sembunyi }}</p>
        @endif
        @if ($u->alasan_laporan)
        <p class="mt-1 text-xs text-slate-600">Alasan laporan internal: {{ $u->alasan_laporan }}@if ($u->hasil_tinjau) · hasil tinjau: {{ $u->hasil_tinjau }}@endif</p>
        @endif
        <div class="mt-2 grid gap-2 sm:grid-cols-2">
            @if (! $u->disembunyikan_pada)
            <form method="POST" action="/ulasan/{{ $u->id }}/sembunyi" class="flex gap-2">
                @csrf
                <input name="alasan" required maxlength="200" placeholder="Alasan sembunyi internal" class="min-w-0 flex-1 rounded-xl border border-slate-300 px-3 py-2 text-xs">
                <button class="btn-press shrink-0 rounded-xl bg-lp-deep px-3 py-2 text-xs font-semibold text-white">Sembunyikan</button>
            </form>
            @endif
            <form method="POST" action="/ulasan/{{ $u->id }}/lapor" class="flex gap-2">
                @csrf
                <input name="alasan" required maxlength="200" placeholder="Alasan laporan tidak pantas" class="min-w-0 flex-1 rounded-xl border border-slate-300 px-3 py-2 text-xs">
                <button class="btn-press shrink-0 rounded-xl border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-600 hover:border-lp-primary hover:text-lp-deep">Laporkan</button>
            </form>
        </div>
        @if ($u->dilaporkan_pada && ! $u->ditinjau_pada)
        <form method="POST" action="/ulasan/{{ $u->id }}/tinjau" class="mt-2 flex flex-wrap gap-2">
            @csrf
            <button name="hasil" value="sembunyi" class="btn-press rounded-xl bg-lp-deep px-3 py-2 text-xs font-semibold text-white">Tinjau: sembunyikan</button>
            <button name="hasil" value="tetap" class="btn-press rounded-xl border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-600 hover:border-lp-primary hover:text-lp-deep">Tinjau: tetap tampil</button>
        </form>
        @endif
        @if ($u->audits->count() > 0)
        <ul class="mt-3 space-y-1 text-xs text-slate-500">
            @foreach ($u->audits as $jejak)
            <li>{{ $jejak->created_at->translatedFormat('d M Y H:i') }} · {{ \App\Support\JejakAgen::labelJurnal($jejak->aksi) }}@if ($jejak->catatan) · {{ \App\Support\JejakAgen::redaksi($jejak->catatan) }}@endif @if ($jejak->aktor) · oleh {{ $jejak->aktor }}@endif</li>
            @endforeach
        </ul>
        @endif
    </details>
</div>
