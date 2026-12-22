@extends('layouts.console')
@section('content')
@php
    $meta = [
        'telegram' => ['Telegram', 'Perintah ringkasan, pesanan, stok, bantuan, dan tombol Setujui atau Tolak antrean oleh pemilik.',
            ['Tekan Buat kode di panel ini, kode berlaku 10 menit dan hanya tampil sekali.',
             'Buka bot Telegram LapakPilot lalu kirim /start diikuti kode itu.',
             'Tekan Uji kirim. Tombol keputusan antrean hanya sah dari chat pemilik yang terhubung.']],
        'discord' => ['Discord', 'Notifikasi antrean dan uji kirim ke channel Discord. Webhook tersimpan terenkripsi, tampil tersamar.',
            ['Di Discord buka Pengaturan Channel, Integrasi, Webhook, lalu buat webhook baru.',
             'Salin URL webhook resmi discord.com dan tempel di panel ini.',
             'Tekan Hubungkan Discord lalu Uji kirim ke channel tujuan.']],
        'whatsapp' => ['WhatsApp', 'Fondasi demo jujur. WhatsApp Business API belum aktif, belum ada pesan terkirim.',
            ['Tekan Buat kode untuk menyiapkan nomor pemilik.',
             'Kode baru bisa dipakai sesudah WhatsApp Business API aktif di server.',
             'Selama fondasi demo, uji kirim hanya dicatat di jurnal dan tidak diklaim terkirim.']],
        'email' => ['Email', 'Notifikasi pesanan, deal, nego, stok, rekap, dan ulasan ke email toko. Isi email ringkasan dan tautan konsol, harga lantai tidak pernah ikut.',
            ['Isi alamat email toko lalu tekan Hubungkan email.',
             'Masukkan kode verifikasi 6 angka yang dikirim ke email itu, berlaku 60 menit.',
             'Atur saklar jenis notifikasi dan jam tenang, lalu tekan Uji kirim.']],
        'drive' => ['Google Drive', 'AI membaca katalog dan mengekspor rekap atau invoice ke folder pilihanmu. Tulis, ubah, dan hapus berkas selalu wajib persetujuanmu dulu.',
            ['Pilih folder tertentu saja, disarankan, atau semua folder Drive.',
             'Tekan Hubungkan Google Drive dan setujui akses di halaman Google.',
             'Atur izin baca katalog dan ekspor, lalu tekan Uji akses. Cabut sambungan menghapus token.']],
    ];
    $kodeFlash = session('kode_sambungan');
    $titikStatus = ['terhubung' => 'lp-titik-hijau', 'persiapan' => 'lp-titik-biru', 'demo' => 'lp-titik-biru',
        'menunggu_verifikasi' => 'lp-titik-biru', 'menunggu_oauth' => 'lp-titik-biru',
        'belum' => 'lp-titik-abu', 'terputus' => 'lp-titik-abu'];
@endphp
<div class="rise rounded-2xl bg-white p-5 shadow-sm sm:p-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="font-display text-lg font-bold text-lp-deep">Pusat Sambungan</p>
            <p class="mt-1 max-w-2xl text-sm leading-relaxed text-slate-500">Klik ikon layanan untuk membuka panelnya. Beberapa panel bisa dibuka bersamaan untuk {{ $toko->name }}. Notifikasi menghormati saklar dan jam tenang. Refund, komplain, harga di bawah batas, dan pesanan besar tetap keputusan manusia.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" id="sambungan-buka-semua" class="btn-press rounded-full border border-lp-primary px-4 py-2 text-sm font-bold text-lp-deep hover:bg-lp-sky/15">Buka semua</button>
            <button type="button" id="sambungan-tutup-semua" class="btn-press rounded-full border border-slate-300 px-4 py-2 text-sm font-bold text-slate-600 hover:bg-slate-50">Tutup semua</button>
            <form method="POST" action="/sambungan/uji-semua">
                @csrf
                <button class="btn-press rounded-full bg-lp-primary px-4 py-2 text-sm font-bold text-white hover:bg-lp-deep">Uji semua</button>
            </form>
        </div>
    </div>
    <div class="lp-sambungan-sehat mt-4" aria-label="Ringkasan kesehatan sambungan">
        <div><dt>Terhubung</dt><dd class="tnum">{{ $kesehatan['terhubung'] }} dari {{ $kesehatan['total'] }}</dd></div>
        <div><dt>Fondasi persiapan</dt><dd class="tnum">{{ $kesehatan['persiapan'] }} layanan</dd></div>
        <div><dt>Belum terhubung</dt><dd class="tnum">{{ $kesehatan['belum'] }} layanan</dd></div>
        <div><dt>Gagal terakhir</dt><dd class="tnum">{{ $kesehatan['gagal'] }} layanan</dd></div>
        <div><dt>Notifikasi aktif</dt><dd class="tnum">{{ $kesehatan['notifikasi_aktif'] }} dari {{ $kesehatan['total'] }}</dd></div>
        <div><dt>Uji berhasil terakhir</dt><dd class="tnum">{{ $kesehatan['uji_terakhir'] ? \Illuminate\Support\Carbon::parse($kesehatan['uji_terakhir'])->translatedFormat('d M H:i') : 'Belum pernah' }}</dd></div>
    </div>
    <p class="mt-2 text-xs leading-relaxed text-slate-500">Fondasi jujur: WhatsApp, Email, dan Google Drive yang belum aktif di server tidak dihitung terhubung dan tidak diklaim sudah mengirim atau membaca apa pun.</p>
    @if ($kesehatan['peringatan'])
        <div class="mt-3 space-y-2">
            @foreach ($kesehatan['peringatan'] as $peringatan)
                <div class="flex flex-wrap items-center gap-3 rounded-2xl border border-lp-deep/40 bg-lp-sky/10 px-4 py-3 text-sm">
                    <span class="font-bold text-lp-deep">Peringatan {{ $meta[$peringatan['channel']][0] }} gagal</span>
                    <span class="min-w-0 flex-1 text-slate-600">{{ $peringatan['pesan'] }}</span>
                    <span class="tnum text-xs text-slate-400">{{ $peringatan['pada']->translatedFormat('d M H:i') }}</span>
                    <form method="POST" action="/sambungan/{{ $peringatan['channel'] }}/uji">
                        @csrf
                        <button class="btn-press rounded-full bg-lp-primary px-3 py-1.5 text-xs font-bold text-white hover:bg-lp-deep">Coba lagi</button>
                    </form>
                </div>
            @endforeach
        </div>
    @endif
    @if ($kodeFlash)
        <div class="mt-4 rounded-2xl border border-lp-sky bg-lp-sky/15 p-4">
            <p class="text-sm font-semibold text-lp-deep">Kode {{ $meta[$kodeFlash['channel']][0] }} sekali pakai, berlaku 10 menit</p>
            <p class="tnum mt-1 font-mono text-2xl font-bold tracking-widest text-lp-deep">{{ $kodeFlash['kode'] }}</p>
            <p class="mt-1 text-xs text-slate-500">Kode hanya tampil sekali ini. Telegram kirim /start KODE ke bot. WhatsApp kirim kode ke nomor bisnis saat API aktif.</p>
        </div>
    @endif
    <form method="POST" action="/sambungan/jam-tenang-bersama" class="mt-4 flex flex-wrap items-end gap-3 border-t border-slate-100 pt-4">
        @csrf
        <div>
            <p class="text-sm font-bold text-lp-deep">Jam tenang bersama</p>
            <p class="text-xs text-slate-500">Satu jadwal untuk semua layanan. Kosongkan keduanya untuk mematikan.</p>
        </div>
        <label class="text-xs font-medium text-slate-500">Mulai
            <input type="time" name="jam_tenang_mulai" class="mt-1 block rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </label>
        <label class="text-xs font-medium text-slate-500">Selesai
            <input type="time" name="jam_tenang_selesai" class="mt-1 block rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </label>
        <button class="btn-press rounded-full border border-lp-primary px-4 py-2 text-sm font-bold text-lp-deep hover:bg-lp-sky/15">Terapkan ke semua</button>
    </form>
</div>

<div class="lp-sambungan-ikon mt-4" role="group" aria-label="Pilih layanan sambungan">
    @foreach ($meta as $channel => [$judul, $keterangan, $panduan])
        @php $s = $sambungan[$channel]; @endphp
        <button type="button" class="lp-sambungan-tombol" data-sambungan-tombol="{{ $channel }}" aria-expanded="false" aria-controls="panel-sambungan-{{ $channel }}">
            @include('sambungan._logo', ['channel' => $channel, 'ukuran' => 46])
            <span class="lp-sambungan-nama">{{ $judul }}</span>
            <span class="lp-sambungan-lencana"><span class="lp-titik {{ $titikStatus[$s->status] ?? 'lp-titik-abu' }}"></span>{{ $s->labelStatus() }}</span>
        </button>
    @endforeach
</div>
<p id="sambungan-petunjuk" class="mt-3 text-center text-sm text-slate-500">Klik ikon di atas untuk membuka panel layanan. Panel lain tetap bisa dibuka bersamaan.</p>

<div class="lp-sambungan-masonry mt-4" data-accordion-grup>
@foreach ($meta as $channel => [$judul, $keterangan, $panduan])
    @php $s = $sambungan[$channel]; @endphp
    <section id="panel-sambungan-{{ $channel }}" class="lp-sambungan-panel rounded-2xl bg-white p-5 shadow-sm" data-sambungan="{{ $channel }}" hidden>
        <div class="flex items-start gap-3">
            @include('sambungan._logo', ['channel' => $channel, 'ukuran' => 40])
            <div class="min-w-0 flex-1">
                <p class="font-display font-bold text-lp-deep">{{ $judul === 'Telegram' ? 'Telegram Bot' : ($judul === 'Discord' ? 'Discord Webhook' : ($judul === 'Email' ? 'Email Otomatis' : $judul)) }}</p>
                <p class="mt-1 text-sm leading-relaxed text-slate-500">{{ $keterangan }}</p>
            </div>
            <span class="lp-sambungan-lencana shrink-0"><span class="lp-titik {{ $titikStatus[$s->status] ?? 'lp-titik-abu' }}"></span>{{ $s->labelStatus() }}</span>
            <button type="button" class="lp-sambungan-tutup" data-sambungan-tutup="{{ $channel }}" aria-label="Tutup panel {{ $judul }}">×</button>
        </div>
        <details class="lp-sambungan-panduan mt-4" data-accordion>
            <summary>Panduan hubungkan {{ $judul }} <span class="lp-chevron" aria-hidden="true">⌄</span></summary>
            <ol>
                @foreach ($panduan as $langkah)
                    <li>{{ $langkah }}</li>
                @endforeach
            </ol>
        </details>
        <dl class="mt-4 space-y-2 text-sm">
            @if ($channel === 'telegram')
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Token bot env</dt><dd class="font-semibold">{{ $telegramSiap ? 'Siap di server' : 'Belum diatur' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Chat pemilik</dt><dd class="tnum font-semibold">{{ $s->identitasTersamar() ?: 'Belum terhubung' }}</dd></div>
                <p class="rounded-xl bg-lp-bg p-3 text-xs leading-relaxed text-slate-500">Webhook siap di /api/webhook/telegram. Perintah /ringkasan /pesanan /stok /bantuan. Tombol antrean hanya sah dari chat pemilik terhubung.</p>
            @elseif ($channel === 'discord')
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Webhook tersamar</dt><dd class="tnum truncate font-mono text-xs font-semibold">{{ $s->tokenTersamar() ?: 'Belum tersimpan' }}</dd></div>
                <form method="POST" action="/sambungan/discord" class="space-y-2">
                    @csrf
                    <input type="url" name="webhook_url" required placeholder="https://discord.com/api/webhooks/..." class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm" autocomplete="off">
                    <button class="btn-press w-full rounded-full bg-lp-primary px-4 py-2.5 text-sm font-bold text-white hover:bg-lp-deep">Hubungkan Discord</button>
                </form>
            @elseif ($channel === 'email')
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Pengirim email server</dt><dd class="font-semibold">{{ $emailSiap ? 'Aktif' : 'Belum aktif, fondasi persiapan' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Alamat toko</dt><dd class="truncate font-semibold">{{ $s->external_label ?: 'Belum tercatat' }}</dd></div>
                @if (! $emailSiap)
                    <p class="rounded-xl bg-lp-sky/15 p-3 text-xs leading-relaxed text-lp-deep">Fondasi persiapan: alamat dan saklar bisa diatur sekarang, tetapi kode verifikasi dan email otomatis belum terkirim sebelum pengirim email server aktif.</p>
                @endif
                <form method="POST" action="/sambungan/email" class="space-y-2">
                    @csrf
                    <input type="email" name="email" required value="{{ $s->external_label }}" placeholder="email@toko.id" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm" autocomplete="email">
                    <button class="btn-press w-full rounded-full bg-lp-primary px-4 py-2.5 text-sm font-bold text-white hover:bg-lp-deep">{{ $s->status === 'terhubung' ? 'Ganti email, verifikasi ulang' : 'Hubungkan email' }}</button>
                </form>
                @if ($s->status === 'menunggu_verifikasi')
                    <form method="POST" action="/sambungan/email/verifikasi" class="space-y-2">
                        @csrf
                        <input type="text" name="kode" required inputmode="numeric" placeholder="Kode verifikasi 6 angka dari email" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm" autocomplete="one-time-code">
                        <button class="btn-press w-full rounded-full border border-lp-primary px-4 py-2.5 text-sm font-bold text-lp-deep hover:bg-lp-sky/15">Verifikasi email</button>
                    </form>
                @endif
            @elseif ($channel === 'drive')
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Kredensial OAuth env</dt><dd class="font-semibold">{{ $driveSiap ? 'Siap di server' : 'Belum diatur, fondasi persiapan' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Akun Google</dt><dd class="truncate font-semibold">{{ $s->external_label ?: 'Belum terhubung' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Token tersamar</dt><dd class="truncate font-mono text-xs font-semibold">{{ $s->tokenTersamar() ?: 'Belum ada token' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Akses folder</dt><dd class="font-semibold">{{ $s->lingkup === 'semua' ? 'Semua folder' : ($s->folder_nama ? 'Folder ' . $s->folder_nama : 'Folder tertentu, belum dipilih') }}</dd></div>
                @if (! $driveSiap)
                    <p class="rounded-xl bg-lp-sky/15 p-3 text-xs leading-relaxed text-lp-deep">Fondasi persiapan: pilihan folder dan saklar tersimpan sekarang. Drive baru benar benar terhubung sesudah kredensial OAuth Google diatur di env server dan kamu menyetujui akses di Google. Token tidak pernah ditampilkan.</p>
                @endif
                <form method="POST" action="/sambungan/drive/pilihan" class="space-y-2">
                    @csrf
                    <p class="text-xs font-bold text-slate-500">Izin folder Drive</p>
                    <label class="flex items-center gap-2 text-sm font-medium"><input type="radio" name="lingkup" value="folder" @checked($s->lingkup !== 'semua') class="h-4 w-4"> Folder tertentu saja, disarankan</label>
                    <input type="text" name="folder_nama" value="{{ $s->folder_nama }}" placeholder="Nama folder pilihan, misalnya LapakPilot Toko" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                    <input type="text" name="folder_id" value="{{ $s->folder_id }}" placeholder="ID folder Drive, opsional" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm" autocomplete="off">
                    <label class="flex items-center gap-2 text-sm font-medium"><input type="radio" name="lingkup" value="semua" @checked($s->lingkup === 'semua') class="h-4 w-4"> Semua folder Drive, akses baca lebih luas</label>
                    <button class="btn-press w-full rounded-full border border-lp-primary px-4 py-2.5 text-sm font-bold text-lp-deep hover:bg-lp-sky/15">Simpan pilihan folder</button>
                </form>
                <a href="/sambungan/drive/oauth" class="btn-press block w-full rounded-full bg-lp-primary px-4 py-2.5 text-center text-sm font-bold text-white hover:bg-lp-deep">Hubungkan Google Drive</a>
            @else
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Business API</dt><dd class="font-semibold">{{ $whatsappSiap ? 'Kredensial env terdeteksi' : 'Belum aktif' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Nomor tercatat</dt><dd class="tnum font-semibold">{{ $s->identitasTersamar() ?: 'Belum ada' }}</dd></div>
                <p class="rounded-xl bg-lp-sky/15 p-3 text-xs leading-relaxed text-lp-deep">Demo jujur: uji kirim dicatat di jurnal, tidak diklaim terkirim ke WhatsApp.</p>
            @endif
            @if ($s->terakhir_uji_pada)
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Uji terakhir</dt><dd class="tnum font-semibold">{{ $s->terakhir_uji_pada->translatedFormat('d M H:i') }}</dd></div>
            @endif
        </dl>
        <form method="POST" action="/sambungan/{{ $channel }}/pengaturan" class="mt-4 space-y-3 border-t border-slate-100 pt-4">
            @csrf
            <label class="flex items-center justify-between gap-3 text-sm font-medium">
                Notifikasi aktif
                <input type="checkbox" name="notifikasi_aktif" value="1" @checked($s->notifikasi_aktif) class="h-5 w-5 rounded">
            </label>
            @if (in_array($channel, \App\Services\Sambungan\SambunganService::CHANNEL_NOTIFIKASI, true))
                <div class="space-y-2">
                    <p class="text-xs font-bold text-slate-500">Jenis notifikasi {{ $judul }}</p>
                    @foreach (\App\Services\Sambungan\SambunganService::JENIS_NOTIFIKASI as $jenis => $labelJenis)
                        <label class="flex items-center justify-between gap-3 text-sm font-medium">{{ $labelJenis }}
                            <input type="checkbox" name="jenis[{{ $jenis }}]" value="1" @checked($s->saklar('jenis_' . $jenis)) class="h-5 w-5 rounded">
                        </label>
                    @endforeach
                    @if ($channel === 'whatsapp')
                        <p class="text-xs leading-relaxed text-slate-500">Saklar tersimpan untuk fondasi demo. Belum ada pesan WhatsApp terkirim sebelum Business API aktif.</p>
                    @endif
                </div>
            @endif
            @if ($channel === 'drive')
                <div class="space-y-2">
                    <p class="text-xs font-bold text-slate-500">Izin AI di Drive</p>
                    @foreach (\App\Services\Sambungan\SambunganService::SAKLAR_DRIVE as $saklar => $labelSaklar)
                        <label class="flex items-center justify-between gap-3 text-sm font-medium">{{ $labelSaklar }}
                            <input type="checkbox" name="saklar[{{ $saklar }}]" value="1" @checked($s->saklar($saklar)) class="h-5 w-5 rounded">
                        </label>
                    @endforeach
                    <p class="rounded-xl bg-lp-bg p-3 text-xs leading-relaxed text-slate-500">Tulis, ubah, dan hapus berkas selalu wajib persetujuanmu dulu, tidak bisa dimatikan. Cabut sambungan menghapus token akses.</p>
                </div>
            @endif
            <div class="grid grid-cols-2 gap-2">
                <label class="text-xs font-medium text-slate-500">Jam tenang mulai
                    <input type="time" name="jam_tenang_mulai" value="{{ $s->jam_tenang_mulai ? substr($s->jam_tenang_mulai, 0, 5) : '' }}" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </label>
                <label class="text-xs font-medium text-slate-500">Jam tenang selesai
                    <input type="time" name="jam_tenang_selesai" value="{{ $s->jam_tenang_selesai ? substr($s->jam_tenang_selesai, 0, 5) : '' }}" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </label>
            </div>
            <button class="btn-press w-full rounded-full border border-lp-primary px-4 py-2 text-sm font-bold text-lp-deep hover:bg-lp-sky/15">Simpan pengaturan</button>
        </form>
        <div class="mt-3 grid grid-cols-2 gap-2">
            @if (in_array($channel, ['telegram', 'whatsapp'], true))
                <form method="POST" action="/sambungan/{{ $channel }}/kode">@csrf<button class="btn-press w-full rounded-full bg-lp-primary px-3 py-2.5 text-sm font-bold text-white hover:bg-lp-deep">Buat kode</button></form>
            @endif
            <form method="POST" action="/sambungan/{{ $channel }}/uji">@csrf<button class="btn-press w-full rounded-full border border-lp-primary px-3 py-2.5 text-sm font-bold text-lp-deep hover:bg-lp-sky/15">{{ $channel === 'drive' ? 'Uji akses' : 'Uji kirim' }}</button></form>
            <form method="POST" action="/sambungan/{{ $channel }}/putuskan" onsubmit="return confirm('Putuskan sambungan {{ $judul }}? Token dan webhook tersimpan ikut dihapus.')">@csrf<button class="btn-press w-full rounded-full border border-slate-300 px-3 py-2.5 text-sm font-bold text-slate-600 hover:bg-slate-50">{{ in_array($channel, ['drive', 'discord'], true) ? 'Cabut token' : 'Putuskan' }}</button></form>
        </div>
    </section>
@endforeach
</div>

<div class="rise mt-4 rounded-2xl bg-white p-5 shadow-sm sm:p-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="font-display font-bold text-lp-deep">Jurnal Sambungan</p>
        <form method="GET" action="/sambungan" class="flex flex-wrap items-center gap-2">
            <label class="sr-only" for="saring-channel">Saring layanan</label>
            <select id="saring-channel" name="jurnal_channel" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua layanan</option>
                @foreach ($meta as $channel => [$judul, $keterangan, $panduan])
                    <option value="{{ $channel }}" @selected($saringChannel === $channel)>{{ $judul }}</option>
                @endforeach
            </select>
            <label class="sr-only" for="saring-status">Saring status jurnal</label>
            <select id="saring-status" name="jurnal_status" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua status</option>
                @foreach (['ok' => 'Berhasil', 'gagal' => 'Gagal', 'persiapan' => 'Fondasi persiapan', 'demo' => 'Demo', 'ditahan' => 'Ditahan'] as $nilai => $labelStatus)
                    <option value="{{ $nilai }}" @selected($saringStatus === $nilai)>{{ $labelStatus }}</option>
                @endforeach
            </select>
            <button class="btn-press rounded-full border border-lp-primary px-4 py-2 text-sm font-bold text-lp-deep hover:bg-lp-sky/15">Saring jurnal</button>
            @if ($saringChannel || $saringStatus)
                <a href="/sambungan" class="text-sm font-bold text-lp-deep hover:underline">Reset saringan</a>
            @endif
        </form>
    </div>
    <div class="mt-3 divide-y divide-slate-100">
        @forelse ($jurnal as $j)
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 py-3 text-sm">
                <span class="rounded-full bg-lp-sky/20 px-2.5 py-0.5 text-xs font-bold text-lp-deep">{{ $meta[$j->channel][0] ?? ucfirst($j->channel) }}</span>
                <span class="lp-sambungan-status-jurnal lp-jurnal-{{ $j->status }}">{{ ['ok' => 'Berhasil', 'gagal' => 'Gagal', 'persiapan' => 'Persiapan', 'demo' => 'Demo', 'ditahan' => 'Ditahan'][$j->status] ?? $j->status }}</span>
                <span class="font-semibold">{{ $j->aksi }}</span>
                <span class="min-w-0 flex-1 text-slate-500">{{ $j->pesan }}</span>
                <span class="tnum ml-auto text-xs text-slate-400">{{ $j->created_at->translatedFormat('d M H:i:s') }}</span>
            </div>
        @empty
            <p class="py-3 text-sm text-slate-500">{{ ($saringChannel || $saringStatus) ? 'Tidak ada jurnal yang cocok dengan saringan ini.' : 'Belum ada aktivitas sambungan.' }}</p>
        @endforelse
    </div>
</div>
<script>
(function () {
    var tombol = Array.prototype.slice.call(document.querySelectorAll('[data-sambungan-tombol]'));
    var petunjuk = document.getElementById('sambungan-petunjuk');
    var kunci = 'lp-sambungan-terbuka';
    function panel(channel) { return document.getElementById('panel-sambungan-' + channel); }
    function terbuka() {
        return tombol.filter(function (b) { return b.getAttribute('aria-expanded') === 'true'; })
            .map(function (b) { return b.getAttribute('data-sambungan-tombol'); });
    }
    function simpan() {
        try { localStorage.setItem(kunci, JSON.stringify(terbuka())); } catch (e) {}
        if (petunjuk) petunjuk.hidden = terbuka().length > 0;
    }
    function atur(channel, buka, animasi) {
        var p = panel(channel);
        var b = document.querySelector('[data-sambungan-tombol="' + channel + '"]');
        if (!p || !b) return;
        b.setAttribute('aria-expanded', buka ? 'true' : 'false');
        b.classList.toggle('aktif', buka);
        if (buka) {
            p.hidden = false;
            p.classList.remove('lp-panel-keluar');
            if (animasi) { p.classList.remove('lp-panel-masuk'); void p.offsetWidth; p.classList.add('lp-panel-masuk'); }
        } else if (animasi && !p.hidden) {
            p.classList.add('lp-panel-keluar');
            setTimeout(function () { p.hidden = true; p.classList.remove('lp-panel-keluar'); }, 170);
        } else {
            p.hidden = true;
        }
    }
    tombol.forEach(function (b) {
        b.addEventListener('click', function () {
            var channel = b.getAttribute('data-sambungan-tombol');
            atur(channel, b.getAttribute('aria-expanded') !== 'true', true);
            simpan();
        });
    });
    document.querySelectorAll('[data-sambungan-tutup]').forEach(function (b) {
        b.addEventListener('click', function () {
            atur(b.getAttribute('data-sambungan-tutup'), false, true);
            simpan();
        });
    });
    var bukaSemua = document.getElementById('sambungan-buka-semua');
    var tutupSemua = document.getElementById('sambungan-tutup-semua');
    if (bukaSemua) bukaSemua.addEventListener('click', function () {
        tombol.forEach(function (b, i) {
            setTimeout(function () { atur(b.getAttribute('data-sambungan-tombol'), true, true); simpan(); }, i * 70);
        });
    });
    if (tutupSemua) tutupSemua.addEventListener('click', function () {
        tombol.forEach(function (b) { atur(b.getAttribute('data-sambungan-tombol'), false, true); });
        simpan();
    });
    var awal = null;
    try { awal = JSON.parse(localStorage.getItem(kunci) || 'null'); } catch (e) {}
    if (!Array.isArray(awal)) awal = ['telegram'];
    @if ($kodeFlash)
        if (awal.indexOf(@json($kodeFlash['channel'])) === -1) awal.push(@json($kodeFlash['channel']));
    @endif
    awal.forEach(function (channel) { atur(channel, true, false); });
    simpan();
})();
</script>
@endsection
