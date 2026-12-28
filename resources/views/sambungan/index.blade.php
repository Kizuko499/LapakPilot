@extends('layouts.console')
@section('content')
@php
    $meta = [
        'telegram' => ['Telegram', 'Ketik / di Telegram, daftar command lengkap langsung muncul. Menu tombol inline, jadwal rekap, notifikasi kaya, file CSV, chat Nara, dan tombol persetujuan aman oleh pemilik.',
            ['Buat bot lewat @BotFather di Telegram, lalu salin token botnya.',
             'Tempel token bot di panel ini. Webhook secret boleh dikosongkan, server membuatkan otomatis. Token tersimpan terenkripsi dan tidak ditampilkan ulang.',
             'Tekan Hubungkan Telegram. Bot diuji dan webhook dipasang otomatis.',
             'Tekan Buat kode, lalu kirim /start KODE ke bot untuk menghubungkan chat pemilik. Kode berlaku 10 menit dan hanya tampil sekali.']],
        'discord' => ['Discord', 'Webhook untuk notifikasi channel. Bot API untuk slash command DM pemilik, chat Nara, tombol persetujuan privat, dan file rekap aman.',
            ['Webhook opsional: di Discord klik kanan channel tujuan, Edit Channel, Integrasi, Webhook, buat webhook, salin URL resmi, tempel di form webhook panel ini.',
             'Bot command: buka discord.com/developers/applications, buat aplikasi, salin Application ID dan Public Key dari General Information.',
             'Buka Bot, buat bot, salin bot token. Tempel Application ID, Public Key, dan bot token langsung di form bot panel ini. Jangan kirim token lewat chat.',
             'Guild ID server opsional, isi bila ingin slash command langsung tersedia. Command tetap hanya sah lewat DM bot oleh pemilik terhubung.',
             'Tekan Hubungkan bot Discord. Token diuji dan slash command didaftarkan otomatis, kredensial hanya disimpan terenkripsi sesudah Discord menerima.',
             'Di Developer Portal, General Information, isi Interactions Endpoint URL persis dari panel ini lalu simpan. Discord akan menguji tanda tangan endpoint.',
             'Undang bot ke servermu bila perlu dari OAuth2 URL Generator scope bot dan applications.commands. Tekan Buat kode di panel ini, lalu kirim /hubung KODE lewat DM bot.',
             'Putuskan menghapus webhook dan bot token tersimpan dari LapakPilot. Untuk cabut penuh, hapus webhook dan reset bot token di Discord.']],
        'whatsapp' => ['WhatsApp', 'Dua pilihan: perangkat tertaut nomor tumbal dengan QR, atau Business API resmi Meta. Keduanya command AI Nara dan notifikasi sesuai saklar pemilik.',
            ['Pilih Perangkat tertaut nomor tumbal untuk QR seperti WhatsApp Web. Jalur ini tidak resmi, nomor bisa dibatasi atau diblokir, jadi jangan pakai nomor utama.',
             'Pilih Business API resmi untuk jalur aman Meta. Di developers.facebook.com buat aplikasi tipe Business, tambahkan produk WhatsApp, lalu daftarkan nomor bisnis toko.',
             'Di WhatsApp, API Setup salin Phone number ID. Buat access token permanen lewat system user dengan izin whatsapp_business_messaging dan whatsapp_business_management.',
             'Di Pengaturan aplikasi, Dasar salin App secret. Verify token boleh kamu tentukan sendiri atau dikosongkan untuk dibuatkan otomatis.',
             'Tempel semuanya di panel ini lalu tekan Hubungkan WhatsApp. Kredensial diuji ke Meta dan hanya disimpan terenkripsi sesudah lolos. Access token dan app secret tidak ditampilkan ulang.',
             'Di Meta buka WhatsApp, Configuration, Webhook. Isi Callback URL dan Verify token persis dari panel ini, verifikasi, lalu centang field messages.',
             'Tekan Buat kode, lalu kirim kode itu dari nomor pemilik ke nomor bisnis. Sesudah itu status Terhubung dan Uji kirim mengirim pesan sungguhan.',
             'Pesan bebas Meta hanya sah dalam jendela 24 jam sesudah nomor pemilik terakhir mengirim pesan. Di luar itu Meta menolak dan jurnal mencatatnya jujur.']],
        'email' => ['Email otomatis', 'Setup sekali, sesudah terhubung notifikasi pesanan, deal, nego, stok, rekap, dan ulasan terkirim otomatis sesuai saklar dan jam tenang. Harga lantai tidak pernah ikut.',
            ['Pilih provider email, buat password aplikasi di provider itu. Jangan pakai password utama akun.',
             'Isi email pengirim dan password aplikasi langsung di panel ini. Host, port, enkripsi, dan username provider umum terisi otomatis. Alamat tujuan boleh dikosongkan bila sama dengan pengirim.',
             'Tekan Aktifkan email otomatis dan kirim kode. Kode verifikasi adalah uji kirim pertama, kredensial hanya disimpan terenkripsi sesudah provider menerimanya dan tidak ditampilkan ulang.',
             'Masukkan kode 6 angka dari email. Saklar pesanan deal nego stok rekap ulasan langsung aktif, ubah hanya bila perlu, lalu tekan Uji kirim.',
             'SPF: tambahkan record TXT domain dari provider, contoh v=spf1 include:_spf.provider.id ~all. Ganti provider.id dengan nilai resmi provider.',
             'DKIM: aktifkan di provider, lalu salin CNAME atau TXT selector yang diberikan provider ke DNS domain pengirim.',
             'DMARC: tambahkan TXT _dmarc berisi v=DMARC1; p=none; rua=mailto:email@toko.id, pantau laporan, lalu naikkan ke quarantine atau reject.']],
        'drive' => ['Google Drive', 'LapakPilot hanya mengakses berkas yang dibuat atau dibuka lewat LapakPilot dengan scope drive.file. Tulis, ubah, dan hapus berkas selalu wajib persetujuanmu dulu.',
            ['Di console.cloud.google.com buat atau pilih proyek LapakPilot, buka APIs and Services, Library, aktifkan Google Drive API.',
             'Di Google Auth Platform atau OAuth consent screen pilih External. Isi nama aplikasi LapakPilot, email dukungan, homepage https://lapakpilot.my.id, privacy policy dan terms of service dari panel ini, authorized domain lapakpilot.my.id.',
             'Di Data Access tambahkan hanya scope https://www.googleapis.com/auth/drive.file. Jangan tambahkan drive.readonly atau drive karena butuh verifikasi Google.',
             'Di Audience tekan Publish app sampai status In production. Sesudah itu pengguna tidak perlu ditambah manual sebagai test user. Bila masih Testing, tambahkan email Google pemilik sebagai test user.',
             'Buat kredensial OAuth client ID tipe Web application. Authorized redirect URI harus persis sama dengan callback di panel ini, tanpa garis miring tambahan.',
             'Tempel client ID dan client secret di panel ini lalu tekan Simpan kredensial Google. Tersimpan terenkripsi dan tidak ditampilkan ulang. Jangan kirim secret lewat chat.',
             'Tekan Hubungkan Google dan setujui akses di halaman Google. Sesudah kembali, tekan Uji akses.',
             'Tempel link folder bersama ke Nara untuk mengatur foldernya. Cabut token mencabut token Google, menghapus kredensial client, token, dan folder tersimpan.']],
    ];
    $kodeFlash = session('kode_sambungan');
    $titikStatus = ['terhubung' => 'lp-titik-hijau', 'persiapan' => 'lp-titik-biru', 'demo' => 'lp-titik-biru',
        'menunggu_verifikasi' => 'lp-titik-biru', 'menunggu_oauth' => 'lp-titik-biru', 'menunggu_chat' => 'lp-titik-biru',
        'menunggu_webhook' => 'lp-titik-biru', 'menunggu_qr' => 'lp-titik-biru', 'terputus_sementara' => 'lp-titik-biru', 'perlu_qr' => 'lp-titik-biru', 'diblokir' => 'lp-titik-abu',
        'belum' => 'lp-titik-abu', 'terputus' => 'lp-titik-abu'];
    $labelAksiJurnal = [
        'kode_dibuat' => 'Kode dibuat', 'terhubung' => 'Terhubung', 'diputuskan' => 'Diputuskan',
        'uji_kirim' => 'Uji kirim', 'uji_akses' => 'Uji akses', 'akses_drive' => 'Akses Drive',
        'notifikasi' => 'Notifikasi', 'pengaturan' => 'Pengaturan',
        'verifikasi_email' => 'Verifikasi email', 'hubungkan_email' => 'Hubungkan email SMTP', 'pilihan_folder' => 'Pilihan folder',
        'oauth' => 'Hubungkan Google', 'keputusan_telegram' => 'Keputusan Telegram',
        'perintah_telegram' => 'Perintah Telegram', 'hubungkan_telegram' => 'Hubungkan bot Telegram', 'uji_bot_telegram' => 'Uji bot Telegram', 'nara_drive' => 'Aktivitas Drive lewat Nara',
        'hubungkan_whatsapp' => 'Hubungkan WhatsApp', 'uji_akses_whatsapp' => 'Uji akses WhatsApp', 'whatsapp_taut_mulai' => 'Mulai perangkat tertaut', 'whatsapp_taut_terhubung' => 'Perangkat tertaut terhubung', 'whatsapp_taut_putus' => 'Putuskan perangkat tertaut', 'whatsapp_taut_kode' => 'Kode nomor pribadi', 'whatsapp_taut_pemilik' => 'Nomor pribadi terpasang', 'whatsapp_taut_diblokir' => 'Nomor tumbal diblokir', 'perintah_whatsapp_taut' => 'Perintah WhatsApp tertaut', 'keputusan_whatsapp_taut' => 'Keputusan WhatsApp tertaut',
        'webhook_whatsapp' => 'Webhook WhatsApp', 'perintah_whatsapp' => 'Perintah WhatsApp',
        'hubungkan_drive' => 'Kredensial Google Drive', 'hubungkan_discord' => 'Hubungkan Discord', 'hubungkan_discord_bot' => 'Hubungkan bot Discord', 'perintah_discord' => 'Perintah Discord', 'keputusan_discord' => 'Keputusan Discord',
    ];
    $labelStatusJurnal = ['ok' => 'Berhasil', 'gagal' => 'Gagal', 'persiapan' => 'Persiapan',
        'demo' => 'Demo', 'ditahan' => 'Ditahan', 'ditolak' => 'Ditolak'];
@endphp
@include('partials.nara-pintu', ['perintah' => 'Status sambungan Drive Telegram WhatsApp email', 'teks' => 'Hubungkan layanan sekali di sini. Sesudah itu status, perintah Drive, Telegram, WhatsApp, dan email lewat chat Nara.'])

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
    <div class="mt-3 rounded-2xl border border-slate-100 bg-lp-bg p-4" aria-label="Kesiapan integrasi server">
        <p class="text-sm font-bold text-lp-deep">Kesiapan integrasi server</p>
        <ul class="mt-2 grid gap-2 text-sm sm:grid-cols-2">
            @foreach ($kesiapan as $item)
                <li class="rounded-xl bg-white px-3 py-2">
                    <span class="font-bold text-lp-deep">{{ $item['nama'] }}</span> <span aria-hidden="true" class="text-slate-400">·</span>
                    <span class="font-semibold {{ $item['siap'] ? 'text-emerald-600' : 'text-lp-deep' }}">{{ $item['status'] }}</span>
                    <span class="block text-xs leading-relaxed text-slate-500">{{ $item['catatan'] }}@if ($item['panduan']) {{ $item['panduan'] }}@endif</span>
                </li>
            @endforeach
        </ul>
    </div>
    <p class="mt-2 text-xs leading-relaxed text-slate-500">Status jujur: layanan yang kredensialnya belum lolos uji, webhook atau OAuth-nya belum selesai, dan Email yang SMTP-nya belum terverifikasi tidak dihitung terhubung dan tidak diklaim sudah mengirim atau membaca apa pun.</p>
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
            <p class="mt-1 text-xs text-slate-500">Kode hanya tampil sekali ini. Telegram kirim /start KODE ke bot. Discord kirim /hubung KODE lewat DM bot. WhatsApp Business kirim kode dari nomor pemilik ke nomor bisnis. WhatsApp tertaut kirim /hubung KODE dari nomor pribadi ke nomor tumbal.</p>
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
                <p class="font-display font-bold text-lp-deep">{{ $judul === 'Telegram' ? 'Telegram Bot' : ($judul === 'Discord' ? 'Discord Webhook dan Bot' : ($judul === 'Email' ? 'Email Otomatis' : $judul)) }}</p>
                <p class="mt-1 text-sm leading-relaxed text-slate-500">{{ $keterangan }}</p>
            </div>
            <span class="lp-sambungan-lencana shrink-0"><span class="lp-titik {{ $titikStatus[$s->status] ?? 'lp-titik-abu' }}"></span>{{ $s->labelStatus() }}</span>
            <button type="button" class="lp-sambungan-tutup" data-sambungan-tutup="{{ $channel }}" aria-label="Tutup panel {{ $judul }}"><svg class="lp-ikon-x" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
        </div>
        <details class="lp-sambungan-panduan mt-4" data-accordion>
            <summary>Panduan hubungkan {{ $judul }} <span class="lp-chevron" aria-hidden="true">@include('partials.ikon-dropdown', ['nama' => 'bawah', 'kelas' => 'ikon-chevron-panduan'])</span></summary>
            <ol>
                @foreach ($panduan as $langkah)
                    <li>{{ $langkah }}</li>
                @endforeach
            </ol>
        </details>
        <dl class="mt-4 space-y-2 text-sm">
            @if ($channel === 'telegram')
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Bot Telegram</dt><dd class="font-semibold">{{ ($s->pengaturan['telegram_bot_username'] ?? null) ? '@' . $s->pengaturan['telegram_bot_username'] : ($telegramSiap ? 'Siap' : 'Belum terhubung') }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Token bot</dt><dd class="font-semibold">{{ $s->tokenTersamar() ?: 'Belum tersimpan' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Webhook</dt><dd class="font-semibold">{{ ($s->pengaturan['telegram_webhook_terpasang'] ?? false) ? 'Terpasang otomatis' : 'Belum terpasang' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Chat pemilik</dt><dd class="tnum font-semibold">{{ $s->identitasTersamar() ?: 'Belum terhubung' }}</dd></div>
                <form method="POST" action="/sambungan/telegram" class="space-y-2 rounded-2xl border border-slate-100 bg-lp-bg p-3">
                    @csrf
                    <label class="block text-xs font-bold text-slate-500">Token bot dari BotFather
                        <input type="password" name="bot_token" required minlength="20" maxlength="200" placeholder="Tempel token bot di sini" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm" autocomplete="off" autocapitalize="none" spellcheck="false">
                    </label>
                    <label class="block text-xs font-bold text-slate-500">Webhook secret, boleh kosong
                        <input type="password" name="webhook_secret" minlength="16" maxlength="256" placeholder="Kosongkan untuk dibuatkan otomatis" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm" autocomplete="off" autocapitalize="none" spellcheck="false">
                    </label>
                    <p class="text-xs leading-relaxed text-slate-500">Token dan secret tersimpan terenkripsi di server dan tidak ditampilkan ulang. Bot diuji, webhook dipasang otomatis, lalu buat kode untuk menghubungkan chat pemilik.</p>
                    <button class="btn-press w-full rounded-full bg-lp-primary px-4 py-2.5 text-sm font-bold text-white hover:bg-lp-deep">{{ $telegramSiap ? 'Hubungkan ulang Telegram' : 'Hubungkan Telegram' }}</button>
                </form>
                @php $telegramAtur = app(\App\Services\Sambungan\SambunganService::class)->telegramPengaturan($s); @endphp
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Menu command /</dt><dd class="font-semibold">{{ $telegramAtur['menu_jumlah'] ? $telegramAtur['menu_jumlah'] . ' command terdaftar' : 'Belum disinkronkan' }}</dd></div>
                <p class="rounded-xl bg-lp-bg p-3 text-xs leading-relaxed text-slate-500">Ketik <strong>/</strong> di chat bot, daftar lengkap langsung muncul: /start /menu /bantuan /status /ringkasan /pesanan /stok /produk /terlaris /nego /persetujuan /kupon /ulasan /rekap /rekapfile /file /omzet /chat /sambungan /jadwal /setujui /tolak /nara /ping, semua deskripsi Bahasa Indonesia. /menu membuka tombol inline. Chat bebas dijawab Nara baca dan usul saja. Tombol antrean hanya sah dari chat pemilik terhubung.</p>
                <form method="POST" action="/sambungan/telegram/menu">@csrf<button class="btn-press w-full rounded-full border border-lp-primary px-3 py-2.5 text-sm font-bold text-lp-deep hover:bg-lp-sky/15">Sinkronkan daftar command Telegram</button></form>
            @elseif ($channel === 'discord')
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Webhook</dt><dd class="tnum truncate font-mono text-xs font-semibold">{{ $s->tokenTersamar() ?: 'Belum tersimpan' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Channel tujuan</dt><dd class="tnum font-semibold">{{ ($s->pengaturan['discord_channel_id_akhir'] ?? null) ? '••••' . $s->pengaturan['discord_channel_id_akhir'] : 'Belum terverifikasi' }}</dd></div>
                @if ($s->status !== 'terhubung')
                    <p class="rounded-xl bg-lp-sky/15 p-3 text-xs leading-relaxed text-lp-deep">Setup langsung di sini seperti Telegram. Tempel webhook channel tujuan, pesan uji menjadi verifikasi pertama. Sebelum Discord menerimanya, status belum terhubung dan webhook tidak disimpan.</p>
                @endif
                <form method="POST" action="/sambungan/discord" class="space-y-3 rounded-2xl border border-slate-100 bg-lp-bg p-3">
                    @csrf
                    <label class="block text-xs font-bold text-slate-500">URL webhook Discord
                        <input type="password" name="webhook_url" {{ $s->webhook_url_encrypted ? '' : 'required' }} maxlength="500" placeholder="{{ $s->webhook_url_encrypted ? 'Kosongkan untuk menguji webhook tersimpan' : 'https://discord.com/api/webhooks/...' }}" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm" autocomplete="off" autocapitalize="none" spellcheck="false">
                    </label>
                    <p class="text-xs leading-relaxed text-slate-500">Webhook tersimpan terenkripsi di server dan tidak ditampilkan ulang, hanya bentuk tersamar. Jangan kirim URL webhook lewat chat. Mention everyone dan role dimatikan pada semua kiriman LapakPilot.</p>
                    <button class="btn-press w-full rounded-full bg-lp-primary px-4 py-2.5 text-sm font-bold text-white hover:bg-lp-deep">{{ $s->status === 'terhubung' ? 'Hubungkan ulang dan kirim uji' : 'Hubungkan Discord dan kirim uji' }}</button>
                </form>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Bot command</dt><dd class="font-semibold">{{ $discordBotSiap ? (($s->pengaturan['discord_bot_username'] ?? null) ? '@' . $s->pengaturan['discord_bot_username'] : 'Siap') : 'Belum terhubung' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Akun pemilik</dt><dd class="tnum font-semibold">{{ $s->external_id ? $s->identitasTersamar() : 'Belum terhubung' }}</dd></div>
                <div class="rounded-2xl border border-slate-100 bg-lp-bg p-3">
                    <p class="text-xs font-bold text-slate-500">Interactions Endpoint URL</p>
                    <p class="mt-1 break-all font-mono text-xs font-semibold text-lp-deep">{{ $discordEndpoint }}</p>
                    <p class="mt-1 text-xs leading-relaxed text-slate-500">Salin persis ke Discord Developer Portal, General Information. Endpoint menolak tanda tangan palsu. Server hanya notifikasi, command data hanya DM pemilik.</p>
                </div>
                <form method="POST" action="/sambungan/discord/bot" class="space-y-3 rounded-2xl border border-slate-100 bg-lp-bg p-3">
                    @csrf
                    <label class="block text-xs font-bold text-slate-500">Application ID Discord
                        <input type="text" name="application_id" {{ $discordBotSiap ? '' : 'required' }} inputmode="numeric" maxlength="30" placeholder="{{ $discordBotSiap ? 'Kosongkan untuk memakai tersimpan' : 'Application ID dari Developer Portal' }}" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm" autocomplete="off" spellcheck="false">
                    </label>
                    <label class="block text-xs font-bold text-slate-500">Public key Discord
                        <input type="password" name="public_key" {{ $discordBotSiap ? '' : 'required' }} maxlength="64" placeholder="{{ $discordBotSiap ? 'Kosongkan untuk memakai tersimpan' : '64 karakter heksadesimal' }}" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm" autocomplete="off" spellcheck="false">
                    </label>
                    <label class="block text-xs font-bold text-slate-500">Bot token Discord
                        <input type="password" name="bot_token" {{ $discordBotSiap ? '' : 'required' }} maxlength="500" placeholder="{{ $discordBotSiap ? 'Kosongkan untuk memakai tersimpan' : 'Tempel bot token di sini' }}" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm" autocomplete="off" spellcheck="false">
                    </label>
                    <label class="block text-xs font-bold text-slate-500">Guild ID server, opsional
                        <input type="text" name="guild_id" inputmode="numeric" maxlength="30" placeholder="Kosongkan untuk command global" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm" autocomplete="off" spellcheck="false">
                    </label>
                    <p class="text-xs leading-relaxed text-slate-500">Bot token dan public key tersimpan terenkripsi, tidak ditampilkan ulang. Slash command lengkap didaftarkan otomatis global dan guild bila Guild ID diisi. Ketik / di server atau DM bot, daftar langsung muncul: hubung, menu, bantuan, status, ringkasan, pesanan, stok, produk, terlaris, nego, persetujuan, kupon, ulasan, rekap, rekapfile, file, omzet, chat, sambungan, jadwal, setujui, tolak, nara, ping. Di server jawabannya hanya pengingat ephemeral, data toko hanya DM pemilik terhubung. Bot wajib masuk server dengan scope bot dan applications.commands.</p>
                    <button class="btn-press w-full rounded-full bg-lp-primary px-4 py-2.5 text-sm font-bold text-white hover:bg-lp-deep">{{ $discordBotSiap ? 'Hubungkan ulang bot Discord' : 'Hubungkan bot Discord' }}</button>
                </form>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Slash command /</dt><dd class="font-semibold">{{ ($s->pengaturan['discord_command_jumlah'] ?? null) ? $s->pengaturan['discord_command_jumlah'] . ' command terdaftar' : 'Belum disinkronkan' }}</dd></div>
                @if ($discordUndang ?? null)<a href="{{ $discordUndang }}" target="_blank" rel="noopener" class="btn-press block w-full rounded-full border border-slate-300 px-3 py-2.5 text-center text-sm font-bold text-slate-700 hover:bg-slate-50">Undang bot ke server Discord</a>@endif
                <form method="POST" action="/sambungan/discord/menu">@csrf<button class="btn-press w-full rounded-full border border-lp-primary px-3 py-2.5 text-sm font-bold text-lp-deep hover:bg-lp-sky/15">Sinkronkan daftar slash command Discord</button></form>
            @elseif ($channel === 'email')
                @php $metaSmtp = $s->pengaturan['email_smtp_meta'] ?? []; @endphp
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Pengirim SMTP</dt><dd class="font-semibold">{{ $emailSiap ? 'Aktif' : 'Belum terhubung' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Host SMTP</dt><dd class="truncate font-semibold">{{ $metaSmtp['host'] ?? 'Belum tersimpan' }}{{ isset($metaSmtp['port']) ? ' · ' . $metaSmtp['port'] . ' · ' . strtoupper($metaSmtp['encryption'] ?? '') : '' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Email pengirim</dt><dd class="truncate font-semibold">{{ $metaSmtp['from_address'] ?? 'Belum tersimpan' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Password SMTP</dt><dd class="font-semibold">{{ $s->tokenTersamar() ?: 'Belum tersimpan' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Alamat tujuan</dt><dd class="truncate font-semibold">{{ $s->external_label ?: 'Belum tercatat' }}</dd></div>
                @if (! $emailSiap)
                    <p class="rounded-xl bg-lp-sky/15 p-3 text-xs leading-relaxed text-lp-deep">Setup sekali di sini. Pilih provider, isi email dan password aplikasi, host port enkripsi username terisi otomatis. Sesudah kode terverifikasi, notifikasi berjalan otomatis. Sebelum berhasil, email belum terkirim dan tidak diklaim terhubung.</p>
                @endif
                <form method="POST" action="/sambungan/email" class="space-y-3 rounded-2xl border border-slate-100 bg-lp-bg p-3">
                    @csrf
                    @php $providerEmail = old('email_provider', $metaSmtp['provider'] ?? 'gmail'); @endphp
                    <label class="block text-xs font-bold text-slate-500">Provider email
                        <select name="email_provider" data-email-provider class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm">
                            @foreach (\App\Services\Sambungan\SambunganService::PRESET_EMAIL as $kunciProvider => $presetProvider)
                                <option value="{{ $kunciProvider }}" @selected($providerEmail === $kunciProvider)>{{ $presetProvider['label'] }}{{ $presetProvider['host'] ? ' · otomatis' : '' }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block text-xs font-bold text-slate-500">Email tujuan notifikasi <span class="font-normal">(kosongkan bila sama dengan pengirim)</span>
                        <input type="email" name="email" value="{{ old('email', $s->external_label) }}" placeholder="Otomatis sama dengan email pengirim" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm" autocomplete="email">
                    </label>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="block text-xs font-bold text-slate-500">Email pengirim
                            <input type="email" name="from_address" required value="{{ old('from_address', $metaSmtp['from_address'] ?? '') }}" placeholder="notifikasi@toko.id" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm" autocomplete="off">
                        </label>
                        <label class="block text-xs font-bold text-slate-500">Nama pengirim
                            <input type="text" name="from_name" value="{{ old('from_name', $metaSmtp['from_name'] ?? $toko->name) }}" maxlength="100" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm" autocomplete="off">
                        </label>
                        <label data-email-manual class="block text-xs font-bold text-slate-500">Host SMTP
                            <input type="text" name="smtp_host" value="{{ old('smtp_host', $metaSmtp['host'] ?? '') }}" placeholder="smtp.gmail.com" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm" autocomplete="off" autocapitalize="none" spellcheck="false">
                        </label>
                        <div data-email-manual class="grid grid-cols-2 gap-2">
                            <label class="block text-xs font-bold text-slate-500">Port
                                <select name="smtp_port" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm">
                                    @foreach ([587, 465, 2525] as $portSmtp)
                                        <option value="{{ $portSmtp }}" @selected((int) old('smtp_port', $metaSmtp['port'] ?? 587) === $portSmtp)>{{ $portSmtp }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="block text-xs font-bold text-slate-500">Enkripsi
                                <select name="smtp_encryption" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm">
                                    <option value="tls" @selected(old('smtp_encryption', $metaSmtp['encryption'] ?? 'tls') === 'tls')>TLS</option>
                                    <option value="ssl" @selected(old('smtp_encryption', $metaSmtp['encryption'] ?? 'tls') === 'ssl')>SSL</option>
                                </select>
                            </label>
                        </div>
                        <label data-email-manual class="block text-xs font-bold text-slate-500">Username SMTP <span class="font-normal">(kosongkan bila sama dengan pengirim)</span>
                            <input type="text" name="smtp_username" value="{{ old('smtp_username', $metaSmtp['username'] ?? '') }}" placeholder="Biasanya email pengirim" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm" autocomplete="off" autocapitalize="none" spellcheck="false">
                        </label>
                        <label class="block text-xs font-bold text-slate-500">Password aplikasi SMTP
                            <input type="password" name="smtp_password" {{ $s->token_encrypted ? '' : 'required' }} maxlength="500" placeholder="{{ $s->token_encrypted ? 'Kosongkan untuk memakai yang tersimpan' : 'Tempel password aplikasi di sini' }}" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm" autocomplete="off" autocapitalize="none" spellcheck="false">
                        </label>
                    </div>
                    <p class="text-xs leading-relaxed text-slate-500">Password aplikasi hanya diisi sekali di web ini, bukan lewat chat dan bukan password utama. Tersimpan terenkripsi, tidak ditampilkan ulang, dan hanya disimpan sesudah uji kirim kode diterima provider. Provider umum tidak perlu isi host, port, enkripsi, atau username.</p>
                    <details class="rounded-xl bg-white p-3 text-xs leading-relaxed text-slate-500">
                        <summary class="cursor-pointer font-bold text-lp-deep">SPF, DKIM, dan DMARC domain pengirim</summary>
                        <p class="mt-2">SPF mencegah pemalsuan pengirim, DKIM memberi tanda tangan kriptografis, DMARC memberi aturan bila SPF atau DKIM gagal. Nilai persis SPF dan DKIM harus disalin dari provider, jangan menebak selector.</p>
                        <p class="mt-2 font-mono">SPF TXT: v=spf1 include:_spf.provider.id ~all</p>
                        <p class="font-mono">DMARC TXT _dmarc: v=DMARC1; p=none; rua=mailto:email@toko.id</p>
                        <p class="mt-2">Mulai DMARC p=none untuk memantau laporan, lalu naikkan ke quarantine atau reject sesudah SPF dan DKIM selaras dengan domain email pengirim.</p>
                    </details>
                    <button class="btn-press w-full rounded-full bg-lp-primary px-4 py-2.5 text-sm font-bold text-white hover:bg-lp-deep">{{ $s->status === 'terhubung' ? 'Perbarui email otomatis dan kirim kode' : 'Aktifkan email otomatis dan kirim kode' }}</button>
                </form>
                @if ($s->status === 'menunggu_verifikasi')
                    <form method="POST" action="/sambungan/email/verifikasi" class="space-y-2">
                        @csrf
                        <input type="text" name="kode" required inputmode="numeric" placeholder="Kode verifikasi 6 angka dari email" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm" autocomplete="one-time-code">
                        <button class="btn-press w-full rounded-full border border-lp-primary px-4 py-2.5 text-sm font-bold text-lp-deep hover:bg-lp-sky/15">Verifikasi email</button>
                    </form>
                @endif
            @elseif ($channel === 'drive')
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Status Google</dt><dd class="font-semibold">{{ $s->status === 'terhubung' ? 'Terhubung' : ($driveSiap ? 'Client tersimpan, belum OAuth' : 'Belum terhubung') }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Client ID</dt><dd class="tnum truncate font-mono text-xs font-semibold">{{ ($s->pengaturan['drive_client_id_akhir'] ?? null) ? '••••' . $s->pengaturan['drive_client_id_akhir'] . '.apps.googleusercontent.com' : ($driveSiap ? 'Tersimpan di server' : 'Belum tersimpan') }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Client secret</dt><dd class="font-semibold">{{ $s->kredensial_encrypted ? '•••••••• tersimpan terenkripsi' : 'Belum tersimpan' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Folder bersama Nara</dt><dd class="truncate font-semibold">{{ $s->folder_nama ?: ($s->folder_id ? 'Tersimpan lewat Nara' : 'Belum disimpan') }}</dd></div>
                <div class="rounded-2xl border border-slate-100 bg-lp-bg p-3">
                    <p class="text-xs font-bold text-slate-500">Authorized redirect URI untuk Google Cloud</p>
                    <div class="mt-1 flex items-center gap-2">
                        <code id="drive-redirect-uri" class="min-w-0 flex-1 truncate rounded-lg bg-white px-2 py-1.5 font-mono text-xs text-lp-deep">{{ $driveRedirect }}</code>
                        <button type="button" data-salin-target="drive-redirect-uri" class="btn-press shrink-0 rounded-full border border-lp-primary px-3 py-1.5 text-xs font-bold text-lp-deep hover:bg-lp-sky/15">Salin</button>
                    </div>
                    <p class="mt-2 text-xs leading-relaxed text-slate-500">Buat OAuth client tipe Web application di Google Cloud, aktifkan Google Drive API, consent External In production, scope hanya drive.file.</p>
                    <p class="mt-3 text-xs font-bold text-slate-500">Privacy policy untuk OAuth consent screen</p>
                    <div class="mt-1 flex items-center gap-2">
                        <code id="drive-privacy-url" class="min-w-0 flex-1 truncate rounded-lg bg-white px-2 py-1.5 font-mono text-xs text-lp-deep">{{ $drivePrivacy }}</code>
                        <button type="button" data-salin-target="drive-privacy-url" class="btn-press shrink-0 rounded-full border border-lp-primary px-3 py-1.5 text-xs font-bold text-lp-deep hover:bg-lp-sky/15">Salin</button>
                        <a href="{{ $drivePrivacy }}" target="_blank" rel="noopener" class="btn-press shrink-0 rounded-full border border-slate-300 px-3 py-1.5 text-xs font-bold text-slate-600 hover:bg-slate-50">Buka</a>
                    </div>
                    <p class="mt-3 text-xs font-bold text-slate-500">Terms of service untuk OAuth consent screen</p>
                    <div class="mt-1 flex items-center gap-2">
                        <code id="drive-terms-url" class="min-w-0 flex-1 truncate rounded-lg bg-white px-2 py-1.5 font-mono text-xs text-lp-deep">{{ $driveTerms }}</code>
                        <button type="button" data-salin-target="drive-terms-url" class="btn-press shrink-0 rounded-full border border-lp-primary px-3 py-1.5 text-xs font-bold text-lp-deep hover:bg-lp-sky/15">Salin</button>
                        <a href="{{ $driveTerms }}" target="_blank" rel="noopener" class="btn-press shrink-0 rounded-full border border-slate-300 px-3 py-1.5 text-xs font-bold text-slate-600 hover:bg-slate-50">Buka</a>
                    </div>
                </div>
                <form method="POST" action="/sambungan/drive/kredensial" class="space-y-3 rounded-2xl border border-slate-100 bg-lp-bg p-3">
                    @csrf
                    <label class="block text-xs font-bold text-slate-500">Client ID OAuth Google
                        <input type="text" name="client_id" {{ $s->kredensial_encrypted ? '' : 'required' }} maxlength="255" placeholder="{{ $s->kredensial_encrypted ? 'Kosongkan untuk memakai yang tersimpan' : '123456789-abc.apps.googleusercontent.com' }}" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm" autocomplete="off" autocapitalize="none" spellcheck="false">
                    </label>
                    <label class="block text-xs font-bold text-slate-500">Client secret OAuth Google
                        <input type="password" name="client_secret" {{ $s->kredensial_encrypted ? '' : 'required' }} maxlength="500" placeholder="{{ $s->kredensial_encrypted ? 'Kosongkan untuk memakai yang tersimpan' : 'Tempel client secret di sini' }}" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm" autocomplete="off" autocapitalize="none" spellcheck="false">
                    </label>
                    <p class="text-xs leading-relaxed text-slate-500">Tersimpan terenkripsi di server dan tidak ditampilkan ulang. Mengganti client membatalkan token OAuth lama, jadi hubungkan Google lagi sesudahnya.</p>
                    <button class="btn-press w-full rounded-full border border-lp-primary px-4 py-2.5 text-sm font-bold text-lp-deep hover:bg-lp-sky/15">{{ $s->kredensial_encrypted ? 'Perbarui kredensial Google' : 'Simpan kredensial Google' }}</button>
                </form>
                <p class="rounded-xl bg-lp-sky/15 p-3 text-xs leading-relaxed text-lp-deep">Hubungkan Google sekali di sini. Sesudah itu tempel link folder bersama ke Nara, lalu daftar, cari, baca, unduh, upload lampiran, buat dokumen spreadsheet presentasi teks, ubah nama, pindah, dan hapus semua lewat chat Nara. Upload, timpa, ubah, pindah, dan hapus wajib tombol persetujuan.</p>
                <p class="rounded-xl bg-lp-bg p-3 text-xs leading-relaxed text-slate-500">Peringatan: link siapa pun bisa edit berisiko, pemegang link dapat mengubah atau menghapus isi folder. Scope hanya drive.file non sensitif, jadi file lama orang lain yang belum dibuka lewat LapakPilot tidak otomatis terlihat. Akses semua folder tidak ditawarkan karena butuh verifikasi Google.</p>
                @if ($driveSiap || $s->status === 'terhubung')
                    <a href="/sambungan/drive/oauth" data-no-loading class="btn-press block w-full rounded-full bg-lp-primary px-4 py-2.5 text-center text-sm font-bold text-white hover:bg-lp-deep">{{ $s->status === 'terhubung' ? 'Hubungkan ulang Google' : 'Hubungkan Google' }}</a>
                @else
                    <button type="button" disabled aria-disabled="true" class="block w-full cursor-not-allowed rounded-full bg-slate-200 px-4 py-2.5 text-center text-sm font-bold text-slate-500">Hubungkan Google</button>
                    <p class="rounded-xl bg-lp-sky/15 p-3 text-xs leading-relaxed text-lp-deep">Belum bisa dihubungkan. Isi client ID dan secret di atas dulu. Sebelum OAuth selesai, Drive belum terhubung dan belum ada berkas yang dibaca.</p>
                @endif
            @else
                <div class="lp-wa-opsi" role="group" aria-label="Pilih cara menghubungkan WhatsApp">
                    <form method="POST" action="/sambungan/whatsapp/mode" data-wa-mode-form="taut">
                        @csrf
                        <input type="hidden" name="mode" value="taut">
                        <button type="submit" class="lp-wa-opsi-kartu {{ $whatsappMode === 'taut' ? 'aktif' : '' }}" data-wa-mode="taut" aria-pressed="{{ $whatsappMode === 'taut' ? 'true' : 'false' }}">
                            <span class="lp-wa-opsi-judul">Perangkat tertaut nomor tumbal</span>
                            <span class="lp-wa-opsi-ket">Pindai QR seperti WhatsApp Web. Cepat, tetapi tidak resmi dan nomor bisa diblokir.</span>
                            <span class="lp-wa-opsi-status" data-wa-taut-label>{{ $whatsappTaut['label'] }}</span>
                        </button>
                    </form>
                    <form method="POST" action="/sambungan/whatsapp/mode" data-wa-mode-form="resmi">
                        @csrf
                        <input type="hidden" name="mode" value="resmi">
                        <button type="submit" class="lp-wa-opsi-kartu {{ $whatsappMode === 'resmi' ? 'aktif' : '' }}" data-wa-mode="resmi" aria-pressed="{{ $whatsappMode === 'resmi' ? 'true' : 'false' }}">
                            <span class="lp-wa-opsi-judul">Business API resmi</span>
                            <span class="lp-wa-opsi-ket">Jalur aman Meta untuk nomor bisnis. Perlu aplikasi Meta, token, dan webhook.</span>
                            <span class="lp-wa-opsi-status">{{ $s->status === 'terhubung' && $whatsappMode === 'resmi' ? 'Terhubung' : ($whatsappSiap ? 'Kredensial terverifikasi' : 'Belum terhubung') }}</span>
                        </button>
                    </form>
                </div>
                <div data-wa-opsi-panel="taut" @if ($whatsappMode !== 'taut') hidden @endif>
                    <div class="lp-wa-peringatan" role="alert">
                        <p class="font-bold">Peringatan jalur tidak resmi</p>
                        <p>Perangkat tertaut memakai klien tidak resmi. WhatsApp bisa membatasi atau memblokir nomor tumbal, sesi bisa putus, dan QR bisa perlu dipindai lagi. Jangan memakai nomor utama, nomor toko penting, atau nomor yang tidak siap hilang. Business API resmi adalah jalur aman.</p>
                    </div>
                    <div class="mt-3 grid gap-2 text-sm">
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Worker</dt><dd class="font-semibold" data-wa-worker>{{ $whatsappTaut['worker_online'] ? 'Online' : 'Offline' }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Sesi tertaut</dt><dd class="font-semibold" data-wa-taut-status>{{ $whatsappTaut['label'] }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Nomor tumbal</dt><dd class="tnum font-semibold" data-wa-nomor-tumbal>{{ $whatsappTaut['nomor_tumbal'] ?: 'Belum dipindai' }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Nomor pribadi pemilik</dt><dd class="tnum font-semibold" data-wa-nomor-pemilik>{{ $whatsappTaut['nomor_pemilik'] ?: 'Belum dipasangkan' }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Antrean pesan</dt><dd class="tnum font-semibold" data-wa-antre>{{ $whatsappTaut['antre'] }}</dd></div>
                    </div>
                    <p class="mt-2 text-xs leading-relaxed text-slate-500" data-wa-error>{{ $whatsappTaut['error'] ?: ($whatsappTaut['worker_online'] ? 'Worker online. QR hanya tampil untuk pemilik toko yang login dan kedaluwarsa cepat.' : 'Worker offline. QR belum bisa dibuat dan pesan belum terkirim sampai worker WhatsApp berjalan di server.') }}</p>
                    <div class="lp-wa-qr mt-3" data-wa-qr-wrap>
                        @if ($whatsappTaut['qr'])
                            <img src="{{ $whatsappTaut['qr'] }}" alt="QR pairing WhatsApp perangkat tertaut" width="260" height="260" data-wa-qr>
                        @else
                            <img alt="QR pairing WhatsApp perangkat tertaut" width="260" height="260" data-wa-qr hidden>
                            <p data-wa-qr-kosong>QR belum tersedia. Setujui peringatan lalu tekan Buat QR.</p>
                        @endif
                    </div>
                    <ol class="mt-3 list-decimal space-y-1 pl-5 text-xs leading-relaxed text-slate-500">
                        <li>Siapkan HP atau WhatsApp nomor tumbal yang siap diblokir.</li>
                        <li>Buka WhatsApp nomor tumbal, menu Perangkat tertaut, lalu Tautkan perangkat.</li>
                        <li>Pindai QR di panel ini. Jangan kirim QR, nomor, atau kode pairing lewat chat.</li>
                        <li>Sesudah terhubung, buat kode nomor pribadi dan kirim /hubung KODE dari nomor pribadi ke nomor tumbal.</li>
                    </ol>
                    <form method="POST" action="/sambungan/whatsapp/taut/mulai" class="mt-3 space-y-3 rounded-2xl border border-slate-100 bg-lp-bg p-3">
                        @csrf
                        <label class="flex items-start gap-3 text-sm font-medium">
                            <input type="checkbox" name="paham_risiko" value="1" required class="mt-1 h-5 w-5 shrink-0 rounded">
                            <span>Saya paham ini tidak resmi, memakai nomor tumbal, dan nomor bisa dibatasi atau diblokir WhatsApp.</span>
                        </label>
                        <button class="btn-press w-full rounded-full bg-lp-primary px-4 py-2.5 text-sm font-bold text-white hover:bg-lp-deep">{{ $whatsappTaut['status'] === 'terhubung' ? 'Perangkat sudah terhubung' : 'Buat QR perangkat tertaut' }}</button>
                    </form>
                    <div class="mt-3 grid grid-cols-2 gap-2">
                        <form method="POST" action="/sambungan/whatsapp/taut/kode">
                            @csrf
                            <button class="btn-press w-full rounded-full border border-lp-primary px-3 py-2.5 text-sm font-bold text-lp-deep hover:bg-lp-sky/15" data-wa-kode-tombol @disabled($whatsappTaut['status'] !== 'terhubung')>Kode nomor pribadi</button>
                        </form>
                        <form method="POST" action="/sambungan/whatsapp/taut/putuskan" onsubmit="return confirm('Putuskan perangkat tertaut? Sesi terenkripsi, QR, nomor pemilik, dan antrean dihapus dari LapakPilot.')">
                            @csrf
                            <button class="btn-press w-full rounded-full border border-slate-300 px-3 py-2.5 text-sm font-bold text-slate-600 hover:bg-slate-50">Putuskan tertaut</button>
                        </form>
                    </div>
                    <p class="mt-3 rounded-xl bg-lp-bg p-3 text-xs leading-relaxed text-slate-500">Command dari chat sendiri nomor tumbal atau nomor pribadi terpasang: /bantuan /status /ringkasan /pesanan /stok /produk /terlaris /nego /persetujuan /kupon /ulasan /rekap /rekapfile /omzet /chat /sambungan /nara pertanyaan. Chat bebas dijawab Nara. Keputusan antrean memakai /setujui ID atau /tolak ID. Grup, broadcast, channel, dan pengirim asing ditolak. Harga lantai dan modal tidak pernah ditampilkan.</p>
                </div>
                <div data-wa-opsi-panel="resmi" @if ($whatsappMode !== 'resmi') hidden @endif>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Business API</dt><dd class="font-semibold">{{ $s->status === 'terhubung' ? 'Terhubung' : ($whatsappSiap ? 'Kredensial terverifikasi' : 'Belum terhubung') }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Nomor bisnis</dt><dd class="tnum truncate font-semibold">{{ ($s->pengaturan['whatsapp_display_number'] ?? null) ?: 'Belum terverifikasi' }}{{ ($s->pengaturan['whatsapp_verified_name'] ?? null) ? ' · ' . $s->pengaturan['whatsapp_verified_name'] : '' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Phone number ID</dt><dd class="tnum font-semibold">{{ ($s->pengaturan['whatsapp_phone_number_id_akhir'] ?? null) ? '••••' . $s->pengaturan['whatsapp_phone_number_id_akhir'] : 'Belum tersimpan' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Access token dan app secret</dt><dd class="font-semibold">{{ $s->tokenTersamar() ?: 'Belum tersimpan' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Webhook Meta</dt><dd class="font-semibold">{{ ($s->pengaturan['whatsapp_webhook_terverifikasi'] ?? false) ? 'Terverifikasi' : 'Belum terpasang' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Nomor pemilik</dt><dd class="tnum font-semibold">{{ $s->identitasTersamar() ?: 'Belum terhubung' }}</dd></div>
                <form method="POST" action="/sambungan/whatsapp" class="space-y-3 rounded-2xl border border-slate-100 bg-lp-bg p-3">
                    @csrf
                    <label class="block text-xs font-bold text-slate-500">Phone number ID dari Meta
                        <input type="text" name="phone_number_id" {{ $s->kredensial_encrypted ? '' : 'required' }} inputmode="numeric" maxlength="30" placeholder="{{ $s->kredensial_encrypted ? 'Kosongkan untuk memakai yang tersimpan' : 'Contoh 123456789012345' }}" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm" autocomplete="off" autocapitalize="none" spellcheck="false">
                    </label>
                    <label class="block text-xs font-bold text-slate-500">Access token permanen Meta
                        <input type="password" name="access_token" {{ $s->kredensial_encrypted ? '' : 'required' }} maxlength="1000" placeholder="{{ $s->kredensial_encrypted ? 'Kosongkan untuk memakai yang tersimpan' : 'Tempel access token system user di sini' }}" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm" autocomplete="off" autocapitalize="none" spellcheck="false">
                    </label>
                    <label class="block text-xs font-bold text-slate-500">App secret Meta
                        <input type="password" name="app_secret" {{ $s->kredensial_encrypted ? '' : 'required' }} maxlength="500" placeholder="{{ $s->kredensial_encrypted ? 'Kosongkan untuk memakai yang tersimpan' : 'Tempel app secret di sini' }}" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm" autocomplete="off" autocapitalize="none" spellcheck="false">
                    </label>
                    <label class="block text-xs font-bold text-slate-500">Verify token webhook, boleh kosong
                        <input type="text" name="verify_token" minlength="8" maxlength="200" placeholder="{{ $s->kredensial_encrypted ? 'Kosongkan untuk memakai yang tersimpan' : 'Kosongkan untuk dibuatkan otomatis' }}" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm" autocomplete="off" autocapitalize="none" spellcheck="false">
                    </label>
                    <p class="text-xs leading-relaxed text-slate-500">Kredensial diuji ke Meta dan hanya disimpan terenkripsi sesudah lolos. Access token dan app secret tidak ditampilkan ulang. Status belum terhubung sampai webhook terverifikasi dan nomor pemilik memasangkan kode.</p>
                    <button class="btn-press w-full rounded-full bg-lp-primary px-4 py-2.5 text-sm font-bold text-white hover:bg-lp-deep">{{ $whatsappSiap ? 'Hubungkan ulang WhatsApp' : 'Hubungkan WhatsApp' }}</button>
                </form>
                <div class="rounded-2xl border border-slate-100 bg-lp-bg p-3">
                    <p class="text-xs font-bold text-slate-500">Pasang di Meta, WhatsApp, Configuration, Webhook</p>
                    <p class="mt-2 text-xs font-bold text-slate-500">Callback URL</p>
                    <div class="mt-1 flex items-center gap-2">
                        <code id="whatsapp-webhook-url" class="min-w-0 flex-1 truncate rounded-lg bg-white px-2 py-1.5 font-mono text-xs text-lp-deep">{{ $whatsappWebhookUrl }}</code>
                        <button type="button" data-salin-target="whatsapp-webhook-url" class="btn-press shrink-0 rounded-full border border-lp-primary px-3 py-1.5 text-xs font-bold text-lp-deep hover:bg-lp-sky/15">Salin</button>
                    </div>
                    <p class="mt-2 text-xs font-bold text-slate-500">Verify token</p>
                    <div class="mt-1 flex items-center gap-2">
                        <code id="whatsapp-verify-token" class="min-w-0 flex-1 truncate rounded-lg bg-white px-2 py-1.5 font-mono text-xs text-lp-deep">{{ $whatsappVerifyToken ?: 'Muncul sesudah kredensial lolos uji' }}</code>
                        @if ($whatsappVerifyToken)
                            <button type="button" data-salin-target="whatsapp-verify-token" class="btn-press shrink-0 rounded-full border border-lp-primary px-3 py-1.5 text-xs font-bold text-lp-deep hover:bg-lp-sky/15">Salin</button>
                        @endif
                    </div>
                    <p class="mt-2 text-xs leading-relaxed text-slate-500">Sesudah verifikasi di Meta berhasil, centang field messages. Lalu tekan Buat kode dan kirim kode itu dari nomor pemilik ke nomor bisnis.</p>
                </div>
                <p class="rounded-xl bg-lp-bg p-3 text-xs leading-relaxed text-slate-500">Command lengkap dan chat Nara hanya sah dari nomor pemilik terhubung: /bantuan /status /ringkasan /pesanan /stok /produk /terlaris /nego /persetujuan /kupon /ulasan /rekap /rekapfile /omzet /chat /sambungan /nara pertanyaan, serta /setujui ID dan /tolak ID. Pesan bebas Meta hanya dalam jendela 24 jam, di luar itu Meta menolak dan jurnal mencatatnya.</p>
                </div>
            @endif
            @if ($s->terakhir_uji_pada)
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Uji terakhir</dt><dd class="tnum font-semibold">{{ $s->terakhir_uji_pada->translatedFormat('d M H:i') }}</dd></div>
            @endif
        </dl>
        @php $opsiLanjutan = app(\App\Services\Sambungan\SambunganService::class)->pengaturanLanjutan($s); $jadwalSambungan = app(\App\Services\Sambungan\SambunganService::class)->jadwal($s); @endphp
        <details class="lp-sambungan-lanjutan mt-4" data-lanjutan="{{ $channel }}">
            <summary>
                <span class="min-w-0">
                    <span class="block text-sm font-bold text-lp-deep">Opsi lanjutan {{ $judul }}</span>
                    <span class="mt-0.5 block text-xs font-medium leading-relaxed text-slate-500">{{ $channel === 'drive' ? 'Izin AI, jam tenang, uji akses, cabut token, dan audit layanan.' : 'Notifikasi, jam tenang, throttle, uji, putuskan, dan audit layanan.' }}</span>
                </span>
                <span class="lp-lanjutan-chevron" aria-hidden="true">@include('partials.ikon-dropdown', ['nama' => 'bawah', 'kelas' => 'ikon-chevron-lanjutan'])</span>
            </summary>
            <div class="lp-lanjutan-isi">
        <form method="POST" action="/sambungan/{{ $channel }}/pengaturan" class="space-y-3">
            @csrf
            @if ($channel !== 'drive')
            <label class="flex items-center justify-between gap-3 text-sm font-medium">
                Notifikasi aktif
                <input type="checkbox" name="notifikasi_aktif" value="1" @checked($s->notifikasi_aktif) class="h-5 w-5 rounded">
            </label>
            @endif
            @if (in_array($channel, \App\Services\Sambungan\SambunganService::CHANNEL_NOTIFIKASI, true))
                <div class="space-y-2">
                    <p class="text-xs font-bold text-slate-500">Jenis notifikasi {{ $judul }}</p>
                    @foreach (\App\Services\Sambungan\SambunganService::JENIS_NOTIFIKASI as $jenis => $labelJenis)
                        <label class="flex items-center justify-between gap-3 text-sm font-medium">{{ $labelJenis }}
                            <input type="checkbox" name="jenis[{{ $jenis }}]" value="1" @checked($s->saklar('jenis_' . $jenis)) class="h-5 w-5 rounded">
                        </label>
                    @endforeach
                    @if ($channel === 'whatsapp' && $s->status !== 'terhubung')
                        <p class="text-xs leading-relaxed text-slate-500">Saklar tersimpan. Mode tertaut mengirim lewat antrean worker sesudah QR terhubung. Mode resmi mengirim sesudah kredensial Meta, webhook, dan nomor pemilik terhubung.</p>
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
            @if ($channel !== 'drive')
                <label class="flex items-center justify-between gap-3 text-sm font-medium">
                    <span>Pesanan dan deal tetap masuk saat jam tenang
                        <span class="block text-xs font-normal leading-relaxed text-slate-500">Pengecualian hanya dua jenis mendesak itu, jenis lain tetap ditahan.</span>
                    </span>
                    <input type="checkbox" name="jam_tenang_pengecualian" value="1" @checked($opsiLanjutan['jam_tenang_pengecualian']) class="h-5 w-5 shrink-0 rounded">
                </label>
                <div class="grid grid-cols-2 gap-2">
                    <label class="text-xs font-medium text-slate-500">Throttle jeda antar notifikasi
                        <select name="throttle_jeda_menit" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                            @foreach (\App\Services\Sambungan\SambunganService::THROTTLE_JEDA_MENIT as $jeda)
                                <option value="{{ $jeda }}" @selected($opsiLanjutan['throttle_jeda_menit'] === $jeda)>{{ $jeda === 0 ? 'Tanpa jeda' : $jeda . ' menit' }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="text-xs font-medium text-slate-500">Throttle maks per jam
                        <select name="throttle_maks_per_jam" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                            @foreach (\App\Services\Sambungan\SambunganService::THROTTLE_MAKS_PER_JAM as $maks)
                                <option value="{{ $maks }}" @selected($opsiLanjutan['throttle_maks_per_jam'] === $maks)>{{ $maks === 0 ? 'Tanpa batas' : $maks . ' per jam' }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                <div class="rounded-2xl bg-lp-bg p-3 space-y-3">
                    <label class="flex items-center justify-between gap-3 text-sm font-bold text-lp-deep">Jadwal otomatis {{ $judul }}
                        <input type="checkbox" name="jadwal_aktif" value="1" @checked($jadwalSambungan['aktif']) class="h-5 w-5 shrink-0 rounded">
                    </label>
                    <p class="text-xs leading-relaxed text-slate-500">Nara mengirim ringkasan dari angka server ke {{ $judul }} pada jam pilihanmu. Jam tenang, throttle, saklar Rekap, dan Batasan Nara tetap berlaku.</p>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="text-xs font-medium text-slate-500">Isi jadwal
                            <select name="jadwal_jenis" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                                @foreach (\App\Services\Sambungan\SambunganService::JADWAL_JENIS as $nilaiJadwal => $labelJadwal)
                                    <option value="{{ $nilaiJadwal }}" @selected($jadwalSambungan['jenis'] === $nilaiJadwal)>{{ $labelJadwal }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="text-xs font-medium text-slate-500">Jam kirim WIB
                            <input type="time" name="jadwal_jam" value="{{ $jadwalSambungan['jam'] }}" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                        </label>
                    </div>
                    <label class="block text-xs font-medium text-slate-500">Hari untuk rekap mingguan
                        <select name="jadwal_hari" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                            @foreach ([1=>'Senin',2=>'Selasa',3=>'Rabu',4=>'Kamis',5=>'Jumat',6=>'Sabtu',7=>'Minggu'] as $nilaiHari => $labelHari)
                                <option value="{{ $nilaiHari }}" @selected($jadwalSambungan['hari'] === $nilaiHari)>{{ $labelHari }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                @if ($channel === 'telegram')
                    @php $telegramAturLanjutan = app(\App\Services\Sambungan\SambunganService::class)->telegramPengaturan($s); @endphp
                    <div class="rounded-2xl bg-lp-bg p-3 space-y-3">
                        <p class="text-sm font-bold text-lp-deep">Fitur lanjutan Telegram</p>
                        <label class="flex items-center justify-between gap-3 text-sm font-medium"><span>Menu tombol inline<span class="block text-xs font-normal leading-relaxed text-slate-500">Tombol Status, Pesanan, Stok, Persetujuan, Rekap, File, dan Jadwal di chat bot.</span></span><input type="checkbox" name="telegram_menu_inline" value="1" @checked($telegramAturLanjutan['menu_inline']) class="h-5 w-5 shrink-0 rounded"></label>
                        <label class="flex items-center justify-between gap-3 text-sm font-medium"><span>Notifikasi kaya<span class="block text-xs font-normal leading-relaxed text-slate-500">Judul tebal, tombol buka halaman terkait, tanpa pratinjau tautan.</span></span><input type="checkbox" name="telegram_notifikasi_kaya" value="1" @checked($telegramAturLanjutan['notifikasi_kaya']) class="h-5 w-5 shrink-0 rounded"></label>
                        <label class="flex items-center justify-between gap-3 text-sm font-medium"><span>Tombol persetujuan aman<span class="block text-xs font-normal leading-relaxed text-slate-500">Detail antrean dulu, lalu Setujui atau Tolak hanya dari chat pemilik terhubung.</span></span><input type="checkbox" name="telegram_tombol_persetujuan" value="1" @checked($telegramAturLanjutan['tombol_persetujuan']) class="h-5 w-5 shrink-0 rounded"></label>
                        <label class="flex items-center justify-between gap-3 text-sm font-medium"><span>File CSV ikut jadwal rekap<span class="block text-xs font-normal leading-relaxed text-slate-500">Jadwal rekap harian dan mingguan mengirim CSV aman sesudah ringkasannya.</span></span><input type="checkbox" name="telegram_file_jadwal" value="1" @checked($telegramAturLanjutan['file_jadwal']) class="h-5 w-5 shrink-0 rounded"></label>
                        <p class="text-xs leading-relaxed text-slate-500">Daftar command saat mengetik / didaftarkan otomatis saat bot dihubungkan, diuji, chat pemilik terhubung, atau tombol Sinkronkan ditekan.</p>
                    </div>
                @endif
                <p class="text-xs leading-relaxed text-slate-500">Throttle ditegakkan server untuk notifikasi otomatis {{ $judul }} saja. Uji manualmu tidak ditahan throttle dan jam tenang.</p>
            @else
                <p class="text-xs leading-relaxed text-slate-500">Uji akses Drive dibatasi server agar tidak spam ke Google. Tulis, ubah, dan hapus berkas tetap wajib persetujuanmu.</p>
            @endif
            <button class="btn-press w-full rounded-full border border-lp-primary px-4 py-2 text-sm font-bold text-lp-deep hover:bg-lp-sky/15">Simpan opsi lanjutan</button>
        </form>
        <div class="mt-3 grid grid-cols-2 gap-2">
            @if (in_array($channel, ['telegram', 'discord'], true) || ($channel === 'whatsapp' && $whatsappMode === 'resmi'))
                <form method="POST" action="/sambungan/{{ $channel }}/kode">@csrf<button class="btn-press w-full rounded-full bg-lp-primary px-3 py-2.5 text-sm font-bold text-white hover:bg-lp-deep">Buat kode</button></form>
            @endif
            <form method="POST" action="/sambungan/{{ $channel }}/uji">@csrf<button class="btn-press w-full rounded-full border border-lp-primary px-3 py-2.5 text-sm font-bold text-lp-deep hover:bg-lp-sky/15">{{ $channel === 'drive' ? 'Uji akses' : ($channel === 'telegram' && ! $s->external_id ? 'Uji bot' : ($channel === 'whatsapp' && $whatsappMode === 'resmi' && $s->status !== 'terhubung' ? 'Uji akses' : 'Uji kirim')) }}</button></form>
            <form method="POST" action="/sambungan/{{ $channel }}/putuskan" onsubmit="return confirm('Putuskan sambungan {{ $judul }}? Token dan webhook tersimpan ikut dihapus.')">@csrf<button class="btn-press w-full rounded-full border border-slate-300 px-3 py-2.5 text-sm font-bold text-slate-600 hover:bg-slate-50">{{ $channel === 'drive' ? 'Cabut token' : 'Putuskan' }}</button></form>
        </div>
        <div class="lp-lanjutan-audit">
            <p class="text-xs font-bold text-slate-500">Audit {{ $judul }} terakhir</p>
            @forelse (($auditLayanan[$channel] ?? collect()) as $audit)
                <div class="lp-lanjutan-audit-baris">
                    <span class="min-w-0">
                        <span class="block text-sm font-bold text-lp-deep">{{ \App\Support\JejakAgen::labelJurnal($audit->aksi) }}</span>
                        @if ($audit->pesan)<span class="mt-0.5 block text-xs leading-relaxed text-slate-500">{{ \App\Support\JejakAgen::redaksi($audit->pesan) }}</span>@endif
                    </span>
                    <span class="shrink-0 text-right">
                        <span class="lp-sambungan-status-jurnal lp-jurnal-{{ $audit->status }}">{{ $labelStatusJurnal[$audit->status] ?? 'Tercatat' }}</span>
                        <time class="tnum mt-1 block text-xs text-slate-400" datetime="{{ $audit->created_at->toIso8601String() }}">{{ $audit->created_at->translatedFormat('d M H:i') }}</time>
                    </span>
                </div>
            @empty
                <p class="mt-2 text-xs leading-relaxed text-slate-500">Belum ada aktivitas {{ $judul }} yang tercatat.</p>
            @endforelse
        </div>
            </div>
        </details>
    </section>
@endforeach
</div>

@include('partials.panel-push')

<div class="rise lp-jurnal-sambungan mt-4 rounded-2xl bg-white p-5 shadow-sm sm:p-6">
    <div class="lp-jurnal-kepala">
        <div class="min-w-0">
            <p class="font-display font-bold text-lp-deep">Jurnal Sambungan</p>
            <p class="lp-jurnal-subjudul">Aktivitas terakhir layanan toko, dari yang paling baru.</p>
        </div>
        <form method="GET" action="/sambungan" class="lp-jurnal-filter">
            <label class="sr-only" for="saring-channel">Saring layanan</label>
            <select id="saring-channel" name="jurnal_channel" class="lp-jurnal-select">
                <option value="">Semua layanan</option>
                @foreach ($meta as $channel => [$judul, $keterangan, $panduan])
                    <option value="{{ $channel }}" @selected($saringChannel === $channel)>{{ $judul }}</option>
                @endforeach
            </select>
            <label class="sr-only" for="saring-status">Saring status jurnal</label>
            <select id="saring-status" name="jurnal_status" class="lp-jurnal-select">
                <option value="">Semua status</option>
                @foreach (['ok' => 'Berhasil', 'gagal' => 'Gagal', 'persiapan' => 'Fondasi persiapan', 'demo' => 'Demo', 'ditahan' => 'Ditahan'] as $nilai => $labelStatus)
                    <option value="{{ $nilai }}" @selected($saringStatus === $nilai)>{{ $labelStatus }}</option>
                @endforeach
            </select>
            <button class="btn-press lp-jurnal-tombol">Saring jurnal</button>
            @if ($saringChannel || $saringStatus)
                <a href="/sambungan" class="lp-jurnal-reset">Reset saringan</a>
            @endif
        </form>
    </div>
    <div class="lp-jurnal-daftar">
        @forelse ($jurnal as $j)
            <article class="lp-jurnal-kartu">
                <div class="lp-jurnal-meta">
                    <span class="lp-jurnal-layanan">{{ $meta[$j->channel][0] ?? (['antrean' => 'Antrean Persetujuan', 'nego-lanjutan' => 'Nego Lanjutan'][$j->channel] ?? 'Layanan toko') }}</span>
                    <span class="lp-sambungan-status-jurnal lp-jurnal-{{ $j->status }}">{{ $labelStatusJurnal[$j->status] ?? 'Tercatat' }}</span>
                    <time class="tnum lp-jurnal-waktu" datetime="{{ $j->created_at->toIso8601String() }}">{{ $j->created_at->translatedFormat('d M Y') }} · {{ $j->created_at->format('H:i') }}</time>
                </div>
                <p class="lp-jurnal-aksi">{{ \App\Support\JejakAgen::labelJurnal($j->aksi) }}</p>
                @if ($j->pesan)
                    <p class="lp-jurnal-pesan">{{ \App\Support\JejakAgen::redaksi($j->pesan) }}</p>
                @endif
            </article>
        @empty
            <p class="lp-jurnal-kosong">{{ ($saringChannel || $saringStatus) ? 'Tidak ada jurnal yang cocok dengan saringan ini.' : 'Belum ada aktivitas sambungan.' }}</p>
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
    var providerEmail = document.querySelector('[data-email-provider]');
    function aturProviderEmail() {
        var manual = !providerEmail || providerEmail.value === 'custom';
        document.querySelectorAll('[data-email-manual]').forEach(function (el) { el.hidden = !manual; });
    }
    if (providerEmail) { providerEmail.addEventListener('change', aturProviderEmail); aturProviderEmail(); }
    document.querySelectorAll('[data-salin-target]').forEach(function (b) {
        b.addEventListener('click', function () {
            var el = document.getElementById(b.getAttribute('data-salin-target'));
            if (!el) return;
            var teks = el.textContent.trim();
            function selesai() { b.textContent = 'Tersalin'; setTimeout(function () { b.textContent = 'Salin'; }, 1600); }
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(teks).then(selesai).catch(function () {});
            } else {
                var ta = document.createElement('textarea');
                ta.value = teks; document.body.appendChild(ta); ta.select();
                try { document.execCommand('copy'); selesai(); } catch (e) {}
                document.body.removeChild(ta);
            }
        });
    });
    var waModeAktif = @json($whatsappMode);
    function aturWaMode(mode, animasi) {
        waModeAktif = mode;
        document.querySelectorAll('[data-wa-mode]').forEach(function (b) {
            var aktif = b.getAttribute('data-wa-mode') === mode;
            b.classList.toggle('aktif', aktif);
            b.setAttribute('aria-pressed', aktif ? 'true' : 'false');
        });
        document.querySelectorAll('[data-wa-opsi-panel]').forEach(function (panelOpsi) {
            var tampil = panelOpsi.getAttribute('data-wa-opsi-panel') === mode;
            if (tampil) {
                panelOpsi.hidden = false;
                if (animasi) {
                    panelOpsi.classList.remove('lp-wa-opsi-masuk');
                    void panelOpsi.offsetWidth;
                    panelOpsi.classList.add('lp-wa-opsi-masuk');
                }
            } else if (animasi && !panelOpsi.hidden) {
                panelOpsi.classList.add('lp-wa-opsi-keluar');
                setTimeout(function () {
                    panelOpsi.hidden = true;
                    panelOpsi.classList.remove('lp-wa-opsi-keluar');
                }, 150);
            } else {
                panelOpsi.hidden = true;
            }
        });
    }
    document.querySelectorAll('[data-wa-mode-form]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            var mode = form.getAttribute('data-wa-mode-form');
            aturWaMode(mode, true);
            fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            }).catch(function () { form.submit(); });
        });
    });
    function teksWa(selector, nilai) {
        var el = document.querySelector(selector);
        if (el) el.textContent = nilai;
    }
    function segarkanWaTaut() {
        var panelWa = panel('whatsapp');
        if (!panelWa || panelWa.hidden || waModeAktif !== 'taut') return;
        fetch('/sambungan/whatsapp/taut/status', {
            headers: { 'Accept': 'application/json' }, credentials: 'same-origin', cache: 'no-store'
        }).then(function (r) { return r.ok ? r.json() : null; }).then(function (data) {
            if (!data || !data.taut) return;
            var t = data.taut;
            teksWa('[data-wa-taut-label]', t.label);
            teksWa('[data-wa-taut-status]', t.label);
            teksWa('[data-wa-worker]', t.worker_online ? 'Online' : 'Offline');
            teksWa('[data-wa-nomor-tumbal]', t.nomor_tumbal || 'Belum dipindai');
            teksWa('[data-wa-nomor-pemilik]', t.nomor_pemilik || 'Belum dipasangkan');
            teksWa('[data-wa-antre]', String(t.antre || 0));
            teksWa('[data-wa-error]', t.error || (!t.worker_online && t.worker_diagnosis && t.worker_diagnosis.pesan ? t.worker_diagnosis.pesan : (t.worker_online
                ? 'Worker online. QR hanya tampil untuk pemilik toko yang login dan kedaluwarsa cepat.'
                : 'Worker offline. QR belum bisa dibuat dan pesan belum terkirim sampai worker WhatsApp berjalan di server.')));
            var qr = document.querySelector('[data-wa-qr]');
            var kosong = document.querySelector('[data-wa-qr-kosong]');
            if (qr && t.qr) {
                if (qr.getAttribute('src') !== t.qr) qr.setAttribute('src', t.qr);
                qr.hidden = false;
                if (kosong) kosong.hidden = true;
            } else if (qr) {
                qr.hidden = true;
                qr.removeAttribute('src');
                if (kosong) {
                    kosong.hidden = false;
                    kosong.textContent = t.status === 'terhubung'
                        ? 'Perangkat tertaut sudah terhubung. QR tidak ditampilkan lagi.'
                        : 'QR belum tersedia. Setujui peringatan lalu tekan Buat QR.';
                }
            }
            var kode = document.querySelector('[data-wa-kode-tombol]');
            if (kode) kode.disabled = t.status !== 'terhubung';
        }).catch(function () {});
    }
    setInterval(segarkanWaTaut, 3000);
    tombol.forEach(function (b) {
        b.addEventListener('click', function () {
            var channel = b.getAttribute('data-sambungan-tombol');
            atur(channel, b.getAttribute('aria-expanded') !== 'true', true);
            simpan();
            if (channel === 'whatsapp') setTimeout(segarkanWaTaut, 320);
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
    var lanjutan = Array.prototype.slice.call(document.querySelectorAll('[data-lanjutan]'));
    var kunciLanjutan = 'lp-sambungan-lanjutan-terbuka';
    var lanjutanAwal = [];
    try { lanjutanAwal = JSON.parse(localStorage.getItem(kunciLanjutan) || '[]'); } catch (e) {}
    if (!Array.isArray(lanjutanAwal)) lanjutanAwal = [];
    lanjutan.forEach(function (el) {
        if (lanjutanAwal.indexOf(el.getAttribute('data-lanjutan')) !== -1) el.open = true;
        el.addEventListener('toggle', function () {
            var terbukaLanjutan = lanjutan.filter(function (item) { return item.open; })
                .map(function (item) { return item.getAttribute('data-lanjutan'); });
            try { localStorage.setItem(kunciLanjutan, JSON.stringify(terbukaLanjutan)); } catch (e) {}
        });
    });
})();
</script>
@endsection
