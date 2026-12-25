    <div id="staf" class="mt-5 scroll-mt-24 rounded-2xl border border-slate-200 p-4">
        <h4 class="font-semibold text-slate-900">Staf toko dan izin akses</h4>
        <p class="mt-1 text-sm break-words text-slate-500">Undang staf lewat email dan peran. Staf masuk dengan akunnya sendiri dan hanya melihat menu yang kamu izinkan di toko ini. Pagar, batasan Nara, kredensial sambungan, dan QRIS hanya untuk pemilik atau Admin. Tautan undangan sekali pakai, berlaku 7 hari, dan kamu teruskan sendiri karena email pengirim belum aktif.</p>
        @if (! $stafSiap)
            <p class="mt-3 rounded-xl bg-lp-sky/10 p-3 text-sm break-words text-slate-600">Tabel staf belum termigrasi di server ini. Jalankan migrasi paket ini dulu, halaman lain tetap bisa dipakai.</p>
        @elseif (! $bolehKelolaStaf)
            <p class="mt-3 rounded-xl bg-lp-sky/10 p-3 text-sm break-words text-slate-600">Kamu masuk sebagai staf. Daftar staf hanya dikelola pemilik atau Admin.</p>
        @else
            @if (session('undangan_staf'))
                <div class="mt-3 rounded-xl border border-lp-primary/40 bg-lp-sky/10 p-3">
                    <p class="text-sm font-semibold break-words text-lp-deep">Tautan undangan untuk {{ session('undangan_staf_email') }}. Salin dan teruskan sekarang, tautan ini hanya ditampilkan sekali.</p>
                    <div class="mt-2 flex min-w-0 flex-col gap-2 sm:flex-row">
                        <input id="opt-undangan-staf" type="text" readonly value="{{ session('undangan_staf') }}" class="min-h-11 min-w-0 flex-1 rounded-xl border border-slate-200 bg-white px-3 text-sm" aria-label="Tautan undangan staf">
                        <button type="button" id="opt-salin-undangan" class="{{ $kelasTombol }} shrink-0">Salin tautan</button>
                    </div>
                    <p id="opt-salin-undangan-status" class="mt-1 text-xs text-slate-500" role="status"></p>
                </div>
            @endif
            <form method="POST" action="/optimasi/staf" class="mt-3 grid min-w-0 gap-3 md:grid-cols-[1fr_220px_auto] md:items-end">
                @csrf
                <div class="min-w-0"><label for="opt-staf-email" class="text-sm font-semibold text-slate-800">Email staf</label><input id="opt-staf-email" type="email" name="email" required maxlength="160" placeholder="staf@contoh.id" class="mt-1 min-h-11 w-full min-w-0 rounded-xl border border-slate-200 px-3 text-sm"></div>
                <div class="min-w-0"><label for="opt-staf-peran" class="text-sm font-semibold text-slate-800">Peran</label><select id="opt-staf-peran" name="peran" class="mt-1 min-h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm">@foreach (\App\Models\IzinStafToko::PERAN as $kunci => $label)<option value="{{ $kunci }}" @selected($kunci === 'kasir')>{{ $label }}</option>@endforeach</select></div>
                <button class="{{ $kelasTombol }}">Undang staf</button>
                <fieldset class="min-w-0 md:col-span-3"><legend class="text-sm font-semibold text-slate-800">Izin khusus, kosongkan untuk bawaan peran</legend><div class="mt-2 flex flex-wrap gap-2">@foreach (\App\Models\IzinStafToko::IZIN as $kunci => $label)<label class="opt-chip cursor-pointer"><input type="checkbox" name="izin[]" value="{{ $kunci }}" class="mr-2 h-4 w-4">{{ $label }}</label>@endforeach</div><p class="mt-2 text-xs break-words text-slate-500">Izin Sambungan dan Pengaturan hanya berlaku untuk peran Admin. Peran Lihat saja tidak bisa mengubah data apa pun.</p></fieldset>
            </form>
            @forelse ($stafDaftar as $staf)
                <div class="mt-3 flex min-w-0 flex-wrap items-center gap-2 rounded-xl bg-slate-50 p-3">
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-semibold text-slate-800">{{ $staf->user?->name ? $staf->user->name . ' · ' : '' }}{{ $staf->email }}</span>
                        <span class="block text-xs break-words text-slate-500">{{ $staf->peranLabel() }} · {{ $staf->statusLabel() }}</span>
                        <span class="block text-xs break-words text-slate-500">Izin: {{ implode(', ', array_map(fn ($i) => \App\Models\IzinStafToko::IZIN[$i] ?? $i, $staf->izinEfektif())) }}</span>
                    </span>
                    @if ($staf->aksesHidup())
                        <span class="shrink-0 rounded-full bg-lp-green/25 px-2 py-1 text-xs font-bold text-lp-deep">Aktif</span>
                        <form method="POST" action="/optimasi/staf/{{ $staf->id }}/cabut">@csrf<button class="{{ $kelasTombolLembut }}">Cabut akses</button></form>
                    @else
                        <form method="POST" action="/optimasi/staf/{{ $staf->id }}/kirim-ulang">@csrf<button class="{{ $kelasTombolLembut }}">Kirim ulang undangan</button></form>
                    @endif
                    <form method="POST" action="/optimasi/staf/{{ $staf->id }}/hapus">@csrf<button class="{{ $kelasTombolLembut }}">Hapus</button></form>
                </div>
            @empty
                <p class="mt-3 text-sm text-slate-500">Belum ada staf untuk toko ini. Undang staf pertama lewat formulir di atas.</p>
            @endforelse
            @if ($auditStaf->isNotEmpty())
                <h5 class="mt-5 text-sm font-semibold text-slate-800">Audit staf terakhir</h5>
                @foreach ($auditStaf as $log)
                    <div class="mt-2 rounded-xl bg-slate-50 p-3">
                        <p class="text-sm font-semibold break-words text-slate-800">{{ \App\Support\JejakAgen::label($log) }}</p>
                        <p class="text-xs break-words text-slate-500">{{ \App\Support\JejakAgen::alasan($log) }}@if (\App\Support\JejakAgen::hasil($log) !== '') · {{ \App\Support\JejakAgen::hasil($log) }}@endif · {{ $log->created_at?->translatedFormat('d M Y H.i') }} WIB</p>
                    </div>
                @endforeach
            @endif
        @endif
    </div>
