<?php
namespace App\Services\Sambungan;
use App\Models\Approval;
use App\Models\JurnalSambungan;
use App\Models\Order;
use App\Models\Product;
use App\Models\SambunganToko;
use App\Models\Store;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
class SambunganService {
    public const CHANNEL = ['telegram', 'discord', 'whatsapp', 'email', 'drive'];
    public const JENIS_NOTIFIKASI = ['pesanan' => 'Pesanan baru', 'deal' => 'Deal menunggu persetujuan',
        'nego' => 'Nego lanjutan', 'stok' => 'Stok menipis', 'rekap' => 'Rekap harian dan mingguan', 'ulasan' => 'Ulasan baru'];
    public const JENIS_EMAIL = self::JENIS_NOTIFIKASI;
    public const CHANNEL_NOTIFIKASI = ['telegram', 'discord', 'whatsapp', 'email'];
    public const SAKLAR_DRIVE = ['baca_katalog' => 'AI membaca katalog dari folder pilihan',
        'ekspor_rekap' => 'Ekspor rekap ke folder pilihan', 'ekspor_invoice' => 'Ekspor invoice ke folder pilihan'];
    public function semua(Store $store) {
        foreach (self::CHANNEL as $channel) {
            SambunganToko::firstOrCreate(['store_id' => $store->id, 'channel' => $channel],
                ['status' => $channel === 'whatsapp' ? 'demo' : (in_array($channel, ['email', 'drive'], true) ? 'persiapan' : 'belum')]);
        }
        return SambunganToko::where('store_id', $store->id)->orderByRaw("CASE channel WHEN 'telegram' THEN 1 WHEN 'discord' THEN 2 WHEN 'whatsapp' THEN 3 WHEN 'email' THEN 4 ELSE 5 END")->get()->keyBy('channel');
    }
    public function satu(Store $store, string $channel): SambunganToko {
        abort_unless(in_array($channel, self::CHANNEL, true), 404);
        return $this->semua($store)[$channel];
    }
    public function buatKode(SambunganToko $s): string {
        $kode = strtoupper(Str::random(4) . '-' . Str::random(4));
        $s->update(['kode_hash' => hash('sha256', $kode), 'kode_kedaluwarsa_at' => now()->addMinutes(10)]);
        $this->jurnal($s, 'kode_dibuat', 'ok', 'Kode sekali pakai dibuat, kedaluwarsa 10 menit.');
        return $kode;
    }
    public function pakaiKode(string $channel, string $kode, string $externalId, ?string $label = null): ?SambunganToko {
        $hash = hash('sha256', strtoupper(trim($kode)));
        $s = SambunganToko::where('channel', $channel)->where('kode_hash', $hash)
            ->where('kode_kedaluwarsa_at', '>', now())->first();
        if (! $s) return null;
        $s->update(['status' => $channel === 'whatsapp' ? 'demo' : 'terhubung', 'external_id' => $externalId,
            'external_label' => $label, 'kode_hash' => null, 'kode_kedaluwarsa_at' => null, 'terhubung_pada' => now()]);
        $this->jurnal($s, 'terhubung', 'ok', $channel === 'whatsapp'
            ? 'Nomor tercatat untuk fondasi demo. WhatsApp Business API belum aktif, belum ada pesan terkirim.'
            : 'Sambungan terhubung memakai kode sekali pakai.');
        return $s;
    }
    public function hubungkanDiscord(SambunganToko $s, string $url): bool {
        $host = parse_url($url, PHP_URL_HOST);
        $path = parse_url($url, PHP_URL_PATH) ?: '';
        if (! in_array($host, ['discord.com', 'discordapp.com'], true) || ! str_starts_with($path, '/api/webhooks/')) return false;
        $s->update(['status' => 'terhubung', 'webhook_url_encrypted' => Crypt::encryptString($url),
            'external_label' => 'Webhook Discord', 'terhubung_pada' => now(), 'kode_hash' => null, 'kode_kedaluwarsa_at' => null]);
        $this->jurnal($s, 'terhubung', 'ok', 'Webhook Discord tersimpan terenkripsi dan hanya tampil tersamar.');
        return true;
    }
    public function putuskan(SambunganToko $s): void {
        $status = $s->channel === 'whatsapp' ? 'demo' : (in_array($s->channel, ['email', 'drive'], true) ? 'persiapan' : 'terputus');
        $s->update(['status' => $status, 'external_id' => null,
            'external_label' => null, 'webhook_url_encrypted' => null, 'token_encrypted' => null,
            'kode_hash' => null, 'kode_kedaluwarsa_at' => null, 'terhubung_pada' => null]);
        $this->jurnal($s, 'diputuskan', 'ok', 'Sambungan diputuskan pemilik, webhook dan token akses dihapus.');
    }
    public function jamTenang(SambunganToko $s, ?\DateTimeInterface $waktu = null): bool {
        if (! $s->jam_tenang_mulai || ! $s->jam_tenang_selesai) return false;
        $jam = ($waktu ? \Illuminate\Support\Carbon::instance(\DateTime::createFromInterface($waktu)) : now('Asia/Jakarta'))->setTimezone('Asia/Jakarta')->format('H:i');
        $mulai = substr($s->jam_tenang_mulai, 0, 5); $selesai = substr($s->jam_tenang_selesai, 0, 5);
        if ($mulai === $selesai) return false;
        return $mulai < $selesai ? ($jam >= $mulai && $jam < $selesai) : ($jam >= $mulai || $jam < $selesai);
    }
    public function uji(SambunganToko $s): array {
        $hasil = $this->kirim($s, 'Uji sambungan LapakPilot untuk ' . $s->store->name . '. Agen tetap di pagar pemilik, keputusan sensitif selalu manusia.', null, true);
        if ($hasil['ok']) $s->update(['terakhir_uji_pada' => now()]);
        return $hasil;
    }
    public function kirim(SambunganToko $s, string $teks, ?Approval $approval = null, bool $uji = false): array {
        if ($s->channel === 'whatsapp') {
            $pesan = 'Demo jujur: WhatsApp Business API belum aktif, pesan belum terkirim ke WhatsApp.';
            $this->jurnal($s, $uji ? 'uji_kirim' : 'notifikasi', 'demo', $pesan);
            return ['ok' => false, 'demo' => true, 'pesan' => $pesan];
        }
        if ($s->channel === 'drive') {
            return $this->ujiDrive($s, $uji);
        }
        if ($s->channel === 'email' && ! $this->pengirimEmailAktif()) {
            $pesan = 'Fondasi persiapan: pengirim email belum aktif di server, email belum terkirim.';
            $this->jurnal($s, $uji ? 'uji_kirim' : 'notifikasi', 'persiapan', $pesan);
            return ['ok' => false, 'demo' => true, 'pesan' => $pesan];
        }
        if ($s->status !== 'terhubung') {
            $pesan = 'Sambungan belum terhubung.';
            $this->jurnal($s, $uji ? 'uji_kirim' : 'notifikasi', 'gagal', $pesan);
            return ['ok' => false, 'pesan' => $pesan];
        }
        if (! $uji && ! $s->notifikasi_aktif) {
            $this->jurnal($s, 'notifikasi', 'ditahan', 'Notifikasi dimatikan pemilik.');
            return ['ok' => false, 'pesan' => 'Notifikasi dimatikan.'];
        }
        if (! $uji && $this->jamTenang($s)) {
            $this->jurnal($s, 'notifikasi', 'ditahan', 'Ditahan jam tenang pemilik.');
            return ['ok' => false, 'pesan' => 'Ditahan jam tenang.'];
        }
        try {
            if ($s->channel === 'email') {
                if (! $s->external_id) throw new \RuntimeException('Alamat email belum terverifikasi');
                Mail::to($s->external_id)->send(new \App\Mail\NotifikasiSambungan('LapakPilot ' . $s->store->name, $teks));
            } elseif ($s->channel === 'discord') {
                $url = $s->webhookUrl();
                if (! $url) throw new \RuntimeException('Webhook kosong');
                $isi = $teks . ($approval ? "\nPutuskan di Antrean Persetujuan: " . url('/persetujuan') : '');
                $res = Http::timeout(8)->post($url, ['content' => $isi, 'username' => 'LapakPilot']);
                if (! $res->successful()) throw new \RuntimeException('Discord HTTP ' . $res->status());
            } else {
                $token = config('services.telegram.bot_token');
                if (! $token || ! $s->external_id) throw new \RuntimeException('Token bot Telegram belum diatur di env server');
                $payload = ['chat_id' => $s->external_id, 'text' => $teks];
                if ($approval) $payload['reply_markup'] = ['inline_keyboard' => [[
                    ['text' => 'Setujui', 'callback_data' => 'setuju:' . $approval->id],
                    ['text' => 'Tolak', 'callback_data' => 'tolak:' . $approval->id],
                ]]];
                $res = Http::timeout(8)->post('https://api.telegram.org/bot' . $token . '/sendMessage', $payload);
                if (! $res->successful()) throw new \RuntimeException('Telegram HTTP ' . $res->status());
            }
        } catch (\Throwable $e) {
            $this->jurnal($s, $uji ? 'uji_kirim' : 'notifikasi', 'gagal', $e->getMessage());
            return ['ok' => false, 'pesan' => $e->getMessage()];
        }
        $this->jurnal($s, $uji ? 'uji_kirim' : 'notifikasi', 'ok', 'Pesan terkirim ke ' . ucfirst($s->channel) . '.');
        return ['ok' => true, 'pesan' => ($uji ? 'Pesan uji terkirim ke ' : 'Pesan terkirim ke ') . ucfirst($s->channel) . '.'];
    }

    /**
     * Kabar perubahan status pesanan ke Telegram, Discord, dan Email sesuai
     * saklar pemilik. Fondasi jujur: kanal yang belum terhubung atau pengirim
     * email yang belum aktif dilaporkan belum terkirim, tidak pernah diklaim
     * terkirim. Saklar mati berarti dilewati tanpa jurnal.
     * @return array<int, array{channel:string, ok:bool, pesan:string}>
     */
    public function notifikasiPesanan(Store $store, Order $order, string $peristiwa): array {
        $teks = 'Pesanan #' . $order->id . ' ' . $store->name . ': ' . $peristiwa
            . '. Pembeli ' . $order->buyer_name . ', ' . ($order->product->name ?? 'Produk')
            . ' x' . $order->qty . ', total Rp' . number_format($order->final_price, 0, ',', '.')
            . '. Kelola di ' . url('/pesanan?detail=' . $order->id);
        $hasil = [];
        foreach (['telegram', 'discord', 'email'] as $channel) {
            $s = $this->satu($store, $channel);
            if (! $s->notifikasi_aktif || ! $s->saklar('jenis_pesanan', true)) continue;
            if ($channel === 'email' && ! $this->pengirimEmailAktif()) {
                // kirim() mencatat jurnal fondasi persiapan dan menolak klaim terkirim.
                $r = $this->kirim($s, $teks);
                $hasil[] = ['channel' => $channel, 'ok' => false, 'pesan' => $r['pesan']];
                continue;
            }
            if ($s->status !== 'terhubung') {
                $pesan = ucfirst($channel) . ' belum terhubung, kabar pesanan belum terkirim ke sana.';
                $this->jurnal($s, 'notifikasi', 'ditahan', $pesan, ['order_id' => $order->id]);
                $hasil[] = ['channel' => $channel, 'ok' => false, 'pesan' => $pesan];
                continue;
            }
            $r = $this->kirim($s, $teks);
            $hasil[] = ['channel' => $channel, 'ok' => (bool) $r['ok'], 'pesan' => $r['pesan']];
        }
        return $hasil;
    }

    /** Ringkasan jujur hasil notifikasi untuk pesan kilat penjual. */
    public static function ringkasanNotifikasi(array $hasil): ?string {
        if ($hasil === []) return null;
        $terkirim = collect($hasil)->where('ok', true)->pluck('channel')
            ->map(fn ($c) => ucfirst($c))->implode(', ');
        $belum = collect($hasil)->where('ok', false)->pluck('pesan')->implode(' ');
        $bagian = [];
        if ($terkirim !== '') $bagian[] = 'Kabar terkirim ke ' . $terkirim . '.';
        if ($belum !== '') $bagian[] = $belum;
        return implode(' ', $bagian);
    }


    /**
     * Ringkasan kesehatan jujur dari status server dan jurnal terakhir.
     * Layanan fondasi (WhatsApp, Email, Drive belum aktif) dihitung terpisah,
     * tidak pernah dihitung sebagai terhubung.
     */
    public function kesehatan(Store $store): array {
        $semua = $this->semua($store);
        $terhubung = $semua->where('status', 'terhubung')->count();
        $persiapan = $semua->whereIn('status', ['persiapan', 'demo', 'menunggu_verifikasi', 'menunggu_oauth'])->count();
        $belum = $semua->whereIn('status', ['belum', 'terputus'])->count();
        $peringatan = [];
        foreach ($semua as $channel => $s) {
            $terakhir = JurnalSambungan::where('store_id', $store->id)->where('channel', $channel)
                ->whereIn('aksi', ['uji_kirim', 'uji_akses', 'notifikasi', 'terhubung', 'oauth', 'verifikasi_email'])
                ->latest('id')->first();
            if ($terakhir && $terakhir->status === 'gagal') {
                $peringatan[] = ['channel' => $channel, 'pesan' => $terakhir->pesan ?: 'Percobaan terakhir gagal.',
                    'pada' => $terakhir->created_at];
            }
        }
        $ujiTerakhir = $semua->pluck('terakhir_uji_pada')->filter()->max();
        return ['total' => $semua->count(), 'terhubung' => $terhubung, 'persiapan' => $persiapan,
            'belum' => $belum, 'gagal' => count($peringatan), 'peringatan' => $peringatan,
            'uji_terakhir' => $ujiTerakhir,
            'notifikasi_aktif' => $semua->where('notifikasi_aktif', true)->count()];
    }

    /** Uji semua layanan satu per satu, hasil jujur per layanan. */
    public function ujiSemua(Store $store): array {
        $hasil = [];
        foreach ($this->semua($store) as $channel => $s) {
            $r = $this->uji($s);
            $hasil[] = ['channel' => $channel, 'ok' => (bool) $r['ok'], 'pesan' => $r['pesan']];
        }
        return $hasil;
    }

    public static function ringkasanUjiSemua(array $hasil): string {
        $nama = ['telegram' => 'Telegram', 'discord' => 'Discord', 'whatsapp' => 'WhatsApp',
            'email' => 'Email', 'drive' => 'Google Drive'];
        $bagian = [];
        foreach ($hasil as $h) {
            $bagian[] = ($nama[$h['channel']] ?? ucfirst($h['channel'])) . ': '
                . ($h['ok'] ? 'berhasil' : 'belum berhasil') . ' (' . rtrim($h['pesan'], '.') . ')';
        }
        return 'Uji semua selesai. ' . implode('. ', $bagian) . '.';
    }

    /** Jam tenang bersama diterapkan ke semua layanan sekaligus. */
    public function jamTenangBersama(Store $store, ?string $mulai, ?string $selesai): void {
        foreach ($this->semua($store) as $s) {
            $s->update(['jam_tenang_mulai' => $mulai, 'jam_tenang_selesai' => $selesai]);
            $this->jurnal($s, 'pengaturan', 'ok', $mulai && $selesai
                ? "Jam tenang bersama {$mulai} sampai {$selesai} diterapkan pemilik."
                : 'Jam tenang bersama dimatikan pemilik.');
        }
    }

    public function pengirimEmailAktif(): bool {
        $mailer = (string) config('mail.default', 'log');
        if (in_array($mailer, ['', 'log', 'array'], true)) return false;
        if ($mailer === 'smtp') {
            return (bool) (config('mail.mailers.smtp.host') && config('mail.mailers.smtp.username') && config('mail.mailers.smtp.password'));
        }
        return true;
    }
    public function hubungkanEmail(SambunganToko $s, string $email): array {
        $kode = (string) random_int(100000, 999999);
        $s->update(['status' => 'menunggu_verifikasi', 'external_id' => $email, 'external_label' => $email,
            'kode_hash' => hash('sha256', $kode), 'kode_kedaluwarsa_at' => now()->addMinutes(60), 'terhubung_pada' => null]);
        if (! $this->pengirimEmailAktif()) {
            $pesan = 'Alamat tercatat, status fondasi persiapan. Pengirim email belum aktif, kode verifikasi belum terkirim.';
            $this->jurnal($s, 'verifikasi_email', 'persiapan', $pesan);
            return ['ok' => false, 'pesan' => $pesan];
        }
        try {
            Mail::to($email)->send(new \App\Mail\NotifikasiSambungan('Kode verifikasi email LapakPilot',
                'Kode verifikasi email LapakPilot untuk ' . $s->store->name . ': ' . $kode . '. Berlaku 60 menit, jangan bagikan ke siapa pun.'));
        } catch (\Throwable $e) {
            $this->jurnal($s, 'verifikasi_email', 'gagal', 'Kode verifikasi gagal dikirim: ' . $e->getMessage());
            return ['ok' => false, 'pesan' => 'Kode verifikasi gagal dikirim, periksa pengirim email server.'];
        }
        $this->jurnal($s, 'verifikasi_email', 'ok', 'Kode verifikasi dikirim ke alamat email toko.');
        return ['ok' => true, 'pesan' => 'Kode verifikasi dikirim ke email toko, berlaku 60 menit.'];
    }
    public function verifikasiEmail(SambunganToko $s, string $kode): array {
        if ($s->status !== 'menunggu_verifikasi' || ! $s->kode_hash || ! $s->kode_kedaluwarsa_at
            || $s->kode_kedaluwarsa_at->isPast() || ! hash_equals($s->kode_hash, hash('sha256', trim($kode)))) {
            $this->jurnal($s, 'verifikasi_email', 'gagal', 'Kode verifikasi salah atau kedaluwarsa.');
            return ['ok' => false, 'pesan' => 'Kode verifikasi salah atau kedaluwarsa.'];
        }
        $s->update(['status' => 'terhubung', 'kode_hash' => null, 'kode_kedaluwarsa_at' => null, 'terhubung_pada' => now()]);
        $this->jurnal($s, 'terhubung', 'ok', 'Email toko terverifikasi dan terhubung.');
        return ['ok' => true, 'pesan' => 'Email toko terverifikasi dan terhubung.'];
    }
    public function driveOauthSiap(): bool {
        return (bool) (config('services.google_drive.client_id') && config('services.google_drive.client_secret'));
    }
    public function simpanPilihanDrive(SambunganToko $s, string $lingkup, ?string $folderNama, ?string $folderId): array {
        $s->update(['lingkup' => $lingkup,
            'folder_nama' => $lingkup === 'folder' ? ($folderNama ?: null) : null,
            'folder_id' => $lingkup === 'folder' ? ($folderId ?: null) : null]);
        $label = $lingkup === 'semua' ? 'semua folder Drive' : 'folder tertentu' . ($folderNama ? ' (' . $folderNama . ')' : '');
        if (! $this->driveOauthSiap() && $s->status !== 'terhubung') {
            $s->update(['status' => 'persiapan']);
            $pesan = 'Pilihan akses ' . $label . ' tersimpan. Fondasi persiapan: kredensial OAuth Google belum diatur di env server, Drive belum terhubung.';
            $this->jurnal($s, 'pilihan_folder', 'persiapan', $pesan);
            return ['ok' => false, 'pesan' => $pesan];
        }
        $pesan = 'Pilihan akses ' . $label . ' tersimpan.';
        $this->jurnal($s, 'pilihan_folder', 'ok', $pesan);
        return ['ok' => true, 'pesan' => $pesan];
    }
    public function urlOauthDrive(SambunganToko $s, string $state): ?string {
        if (! $this->driveOauthSiap()) return null;
        $scope = ($s->lingkup === 'semua')
            ? 'https://www.googleapis.com/auth/drive.readonly https://www.googleapis.com/auth/drive.file'
            : 'https://www.googleapis.com/auth/drive.file';
        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
            'client_id' => config('services.google_drive.client_id'),
            'redirect_uri' => config('services.google_drive.redirect') ?: url('/sambungan/drive/callback'),
            'response_type' => 'code', 'scope' => $scope . ' email',
            'access_type' => 'offline', 'prompt' => 'consent', 'state' => $state,
        ]);
    }
    public function selesaikanOauthDrive(SambunganToko $s, string $code): array {
        if (! $this->driveOauthSiap()) return ['ok' => false, 'pesan' => 'Kredensial OAuth Google belum diatur di env server.'];
        try {
            $res = Http::timeout(10)->asForm()->post('https://oauth2.googleapis.com/token', [
                'client_id' => config('services.google_drive.client_id'),
                'client_secret' => config('services.google_drive.client_secret'),
                'code' => $code, 'grant_type' => 'authorization_code',
                'redirect_uri' => config('services.google_drive.redirect') ?: url('/sambungan/drive/callback'),
            ]);
            if (! $res->successful() || ! $res->json('access_token')) throw new \RuntimeException('Google HTTP ' . $res->status());
            $token = $res->json();
            $label = 'Akun Google';
            try {
                $info = Http::timeout(8)->withToken($token['access_token'])->get('https://openidconnect.googleapis.com/v1/userinfo');
                if ($info->successful() && $info->json('email')) $label = $info->json('email');
            } catch (\Throwable) {}
            $s->update(['status' => 'terhubung', 'external_label' => $label,
                'token_encrypted' => Crypt::encryptString(json_encode($token)), 'terhubung_pada' => now()]);
            $this->jurnal($s, 'terhubung', 'ok', 'Google Drive terhubung lewat OAuth, token tersimpan terenkripsi dan tidak ditampilkan.');
            return ['ok' => true, 'pesan' => 'Google Drive terhubung.'];
        } catch (\Throwable $e) {
            $this->jurnal($s, 'terhubung', 'gagal', 'OAuth Google Drive gagal: ' . $e->getMessage());
            return ['ok' => false, 'pesan' => 'OAuth Google Drive gagal, coba hubungkan lagi.'];
        }
    }
    public function ujiDrive(SambunganToko $s, bool $uji = true): array {
        $aksi = $uji ? 'uji_akses' : 'akses_drive';
        if ($s->status !== 'terhubung' || ! ($s->tokenDrive()['access_token'] ?? null)) {
            $pesan = $this->driveOauthSiap()
                ? 'Google Drive belum terhubung, selesaikan OAuth dulu. Belum ada berkas yang dibaca.'
                : 'Fondasi persiapan: kredensial OAuth Google belum diatur di env server, Drive belum terhubung dan belum ada berkas yang dibaca.';
            $this->jurnal($s, $aksi, 'persiapan', $pesan);
            return ['ok' => false, 'demo' => true, 'pesan' => $pesan];
        }
        try {
            $params = ['pageSize' => 1, 'fields' => 'files(id,name)'];
            if ($s->lingkup === 'folder' && $s->folder_id) $params['q'] = "'" . $s->folder_id . "' in parents and trashed = false";
            $res = Http::timeout(10)->withToken($s->tokenDrive()['access_token'])
                ->get('https://www.googleapis.com/drive/v3/files', $params);
            if (! $res->successful()) throw new \RuntimeException('Drive HTTP ' . $res->status());
            $s->update(['terakhir_uji_pada' => now()]);
            $pesan = 'Akses Drive terverifikasi untuk ' . ($s->lingkup === 'semua' ? 'semua folder' : 'folder pilihan' . ($s->folder_nama ? ' ' . $s->folder_nama : '')) . '.';
            $this->jurnal($s, $aksi, 'ok', $pesan);
            return ['ok' => true, 'pesan' => $pesan];
        } catch (\Throwable $e) {
            $this->jurnal($s, $aksi, 'gagal', 'Akses Drive gagal: ' . $e->getMessage());
            return ['ok' => false, 'pesan' => 'Akses Drive gagal, hubungkan ulang OAuth.'];
        }
    }
    public function teksRingkasan(Store $store): string {
        $pesanan = Order::where('store_id', $store->id)->count();
        $omzet = (int) Order::where('store_id', $store->id)->sum('final_price');
        $antrean = Approval::where('store_id', $store->id)->where('status', 'pending')->count();
        return "Ringkasan {$store->name}\nPesanan: {$pesanan}\nOmzet tercatat: Rp" . number_format($omzet, 0, ',', '.') . "\nAntrean persetujuan: {$antrean}";
    }
    public function teksPesanan(Store $store): string {
        $orders = Order::with('product')->where('store_id', $store->id)->latest()->take(5)->get();
        if ($orders->isEmpty()) return 'Belum ada pesanan.';
        return "Pesanan terbaru {$store->name}\n" . $orders->map(fn ($o) => '#' . $o->id . ' ' . ($o->product->name ?? 'Produk') . ' · ' . $o->status . ' · Rp' . number_format($o->final_price, 0, ',', '.'))->implode("\n");
    }
    public function teksStok(Store $store): string {
        $produk = Product::where('store_id', $store->id)->where('is_active', true)->where('stock', '<=', 3)->orderBy('stock')->take(10)->get();
        if ($produk->isEmpty()) return 'Stok aman, tidak ada produk kritis.';
        return "Stok menipis {$store->name}\n" . $produk->map(fn ($p) => $p->name . ': sisa ' . $p->stock)->implode("\n");
    }
    public function jurnal(SambunganToko $s, string $aksi, string $status, ?string $pesan = null, array $context = []): void {
        JurnalSambungan::create(['store_id' => $s->store_id, 'sambungan_id' => $s->id, 'channel' => $s->channel,
            'aksi' => $aksi, 'status' => $status, 'pesan' => $pesan, 'context' => $context ?: null]);
    }
}
