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
    use SambunganDiscordBot;
    use SambunganTelegramLanjutan;
    public const CHANNEL = ['telegram', 'discord', 'whatsapp', 'email', 'drive'];
    public const JENIS_NOTIFIKASI = ['pesanan' => 'Pesanan baru', 'deal' => 'Deal menunggu persetujuan',
        'nego' => 'Nego lanjutan', 'chat' => 'Pesan Kotak Masuk', 'stok' => 'Stok menipis',
        'rekap' => 'Rekap harian dan mingguan', 'ulasan' => 'Ulasan baru'];
    public const JENIS_EMAIL = self::JENIS_NOTIFIKASI;
    public const CHANNEL_NOTIFIKASI = ['telegram', 'discord', 'whatsapp', 'email'];
    /** Preset SMTP provider umum: pemilik cukup isi email dan password aplikasi sekali. */
    public const PRESET_EMAIL = [
        'gmail' => ['label' => 'Gmail / Google Workspace', 'host' => 'smtp.gmail.com', 'port' => 587, 'encryption' => 'tls'],
        'outlook' => ['label' => 'Outlook / Microsoft 365', 'host' => 'smtp.office365.com', 'port' => 587, 'encryption' => 'tls'],
        'yahoo' => ['label' => 'Yahoo Mail', 'host' => 'smtp.mail.yahoo.com', 'port' => 465, 'encryption' => 'ssl'],
        'zoho' => ['label' => 'Zoho Mail', 'host' => 'smtp.zoho.com', 'port' => 587, 'encryption' => 'tls'],
        'icloud' => ['label' => 'iCloud Mail', 'host' => 'smtp.mail.me.com', 'port' => 587, 'encryption' => 'tls'],
        'custom' => ['label' => 'Provider lain / domain toko', 'host' => null, 'port' => 587, 'encryption' => 'tls'],
    ];
    public const SAKLAR_DRIVE = ['baca_katalog' => 'AI membaca katalog dari folder pilihan',
        'ekspor_rekap' => 'Ekspor rekap ke folder pilihan', 'ekspor_invoice' => 'Ekspor invoice ke folder pilihan'];
    /** Opsi lanjutan per layanan, ditegakkan server pada kiriman otomatis. */
    public const THROTTLE_JEDA_MENIT = [0, 1, 5, 15, 30, 60];
    public const THROTTLE_MAKS_PER_JAM = [0, 5, 10, 20, 30, 60];
    public const JADWAL_JENIS = ['rekap_harian' => 'Rekap harian', 'ringkasan_tugas' => 'Ringkasan tugas dan persetujuan',
        'stok_kritis' => 'Peringatan stok kritis', 'rekap_mingguan' => 'Rekap mingguan'];
    public function jadwal(SambunganToko $s): array {
        $p = $s->pengaturan ?? [];
        $jenis = $p['jadwal_jenis'] ?? 'rekap_harian';
        $jam = $p['jadwal_jam'] ?? '21:00';
        return ['aktif' => (bool) ($p['jadwal_aktif'] ?? false),
            'jenis' => array_key_exists($jenis, self::JADWAL_JENIS) ? $jenis : 'rekap_harian',
            'jam' => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) $jam) ? $jam : '21:00',
            'hari' => min(7, max(1, (int) ($p['jadwal_hari'] ?? 1))),
            'terakhir' => $p['jadwal_terakhir'] ?? null];
    }
    /** Kirim jadwal yang jatuh tempo, sekali per periode, angka server saja. */
    public function jalankanJadwal(?\DateTimeInterface $waktu = null): int {
        $kini = \Illuminate\Support\Carbon::instance($waktu ? \DateTime::createFromInterface($waktu) : now())->timezone('Asia/Jakarta');
        $terkirim = 0;
        $daftar = SambunganToko::with('store')->whereIn('channel', self::CHANNEL_NOTIFIKASI)
            ->where('status', 'terhubung')->where('notifikasi_aktif', true)->get();
        foreach ($daftar as $s) {
            $j = $this->jadwal($s);
            if (! $j['aktif'] || ! $s->saklar('jenis_rekap', true)) continue;
            if ($j['jenis'] === 'rekap_mingguan' && (int) $kini->isoWeekday() !== $j['hari']) continue;
            if ($kini->format('H:i') < $j['jam']) continue;
            $periode = $j['jenis'] . ':' . ($j['jenis'] === 'rekap_mingguan' ? $kini->format('o-\WW') : $kini->toDateString());
            if (($j['terakhir'] ?? null) === $periode) continue;
            if (\App\Support\BatasanNara::penolakan($s->store, 'notifikasi')) continue;
            // Klaim periode atomik sebelum kirim: kunci baris, cek ulang,
            // tandai. Scheduler ganda tidak bisa mengirim dobel. Bila
            // kirim gagal, klaim dilepas supaya periode bisa dicoba lagi.
            $diklaim = \Illuminate\Support\Facades\DB::transaction(function () use ($s, $periode) {
                $segar = SambunganToko::whereKey($s->id)->lockForUpdate()->first();
                if (! $segar) return false;
                $p = $segar->pengaturan ?? [];
                if (($p['jadwal_terakhir'] ?? null) === $periode) return false;
                $p['jadwal_terakhir'] = $periode;
                $segar->update(['pengaturan' => $p]);
                $s->pengaturan = $p;
                return true;
            });
            if (! $diklaim) continue;
            $teks = $this->isiJadwal($s->store, $j['jenis'], $kini);
            $hasil = $this->kirim($s, $teks, null, false, 'rekap');
            if (empty($hasil['ok'])) {
                \Illuminate\Support\Facades\DB::transaction(function () use ($s, $periode) {
                    $segar = SambunganToko::whereKey($s->id)->lockForUpdate()->first();
                    $p = $segar?->pengaturan ?? [];
                    if (($p['jadwal_terakhir'] ?? null) === $periode) {
                        unset($p['jadwal_terakhir']);
                        $segar->update(['pengaturan' => $p]);
                    }
                });
            }
            if (! empty($hasil['ok'])) {
                $terkirim++;
                $this->jurnal($s, 'jadwal_sambungan', 'ok', 'Jadwal ' . self::JADWAL_JENIS[$j['jenis']] . ' terkirim ke ' . ucfirst($s->channel) . '.');
                if ($s->channel === 'telegram' && $this->telegramPengaturan($s)['file_jadwal']
                    && in_array($j['jenis'], ['rekap_harian', 'rekap_mingguan'], true)) {
                    $fileHasil = app(PerintahPemilik::class)->jalankan($s->store, 'rekapfile',
                        $j['jenis'] === 'rekap_mingguan' ? 'minggu' : 'hari');
                    if ($fileHasil['file']) {
                        $file = $this->kirimFilePemilik($s, $fileHasil['file'], true);
                        $this->jurnal($s, 'jadwal_sambungan', $file['ok'] ? 'ok' : 'gagal',
                            $file['ok'] ? 'File CSV jadwal rekap terkirim ke Telegram pemilik.'
                                : 'File CSV jadwal rekap belum terkirim ke Telegram.');
                    }
                }
            }
        }
        return $terkirim;
    }
    private function isiJadwal(Store $store, string $jenis, $kini): string {
        $rp = fn ($n) => 'Rp' . number_format((int) $n, 0, ',', '.');
        if ($jenis === 'stok_kritis') {
            $produk = Product::where('store_id', $store->id)->where('is_active', true)->where('stock', '<=', 3)
                ->orderBy('stock')->limit(10)->get();
            $isi = $produk->isEmpty() ? 'Tidak ada produk aktif dengan stok 3 atau kurang.'
                : $produk->map(fn ($p) => $p->name . ' sisa ' . $p->stock . ' pcs')->implode('; ') . '.';
            return 'Jadwal stok kritis ' . $store->name . '. ' . $isi . ' Kelola di ' . url('/katalog');
        }
        if ($jenis === 'ringkasan_tugas') {
            $persetujuan = Approval::where('store_id', $store->id)->where('status', 'pending')->count();
            $pengingat = \App\Models\Catatan::where('store_id', $store->id)
                ->whereNotNull('pengingat_at')->where('pengingat_at', '<=', $kini->copy()->endOfDay())->count();
            return 'Jadwal tugas ' . $store->name . '. ' . $persetujuan . ' persetujuan menunggu, '
                . $pengingat . ' pengingat catatan jatuh tempo hari ini atau sebelumnya. Buka ' . url('/persetujuan');
        }
        $mulai = $jenis === 'rekap_mingguan' ? $kini->copy()->subDays(6)->startOfDay() : $kini->copy()->startOfDay();
        $pesanan = Order::where('store_id', $store->id)->where('created_at', '>=', $mulai);
        $total = (clone $pesanan)->count();
        $omzet = \App\Support\OmzetSah::totalQuery(clone $pesanan);
        $label = $jenis === 'rekap_mingguan' ? 'Rekap mingguan' : 'Rekap harian';
        return 'Jadwal ' . $label . ' ' . $store->name . '. ' . $total . ' pesanan, omzet sah ' . $rp($omzet)
            . '. Lihat di ' . url('/rekap-optimasi');
    }

    /** Nilai opsi lanjutan ternormalisasi, nilai lama atau rusak jatuh ke aman. */
    public function pengaturanLanjutan(SambunganToko $s): array {
        $p = $s->pengaturan ?? [];
        $jeda = (int) ($p['throttle_jeda_menit'] ?? 0);
        $maks = (int) ($p['throttle_maks_per_jam'] ?? 0);
        return [
            'throttle_jeda_menit' => in_array($jeda, self::THROTTLE_JEDA_MENIT, true) ? $jeda : 0,
            'throttle_maks_per_jam' => in_array($maks, self::THROTTLE_MAKS_PER_JAM, true) ? $maks : 0,
            'jam_tenang_pengecualian' => (bool) ($p['jam_tenang_pengecualian'] ?? false),
        ];
    }

    /** Audit mini per layanan untuk opsi lanjutan, label manusia di tampilan. */
    public function auditTerbaru(Store $store): array {
        $hasil = array_fill_keys(self::CHANNEL, collect());
        JurnalSambungan::where('store_id', $store->id)->whereIn('channel', self::CHANNEL)
            ->latest('id')->take(100)->get()->groupBy('channel')
            ->each(function ($jurnal, $channel) use (&$hasil) { $hasil[$channel] = $jurnal->take(5); });
        return $hasil;
    }

    /**
     * Throttle kiriman otomatis per layanan. Uji manual pemilik tidak
     * ditahan. Dihitung dari jurnal notifikasi berhasil layanan itu
     * sendiri, jadi satu layanan penuh tidak menahan layanan lain.
     */
    public function alasanThrottle(SambunganToko $s): ?string {
        if (! in_array($s->channel, self::CHANNEL_NOTIFIKASI, true)) return null;
        $opsi = $this->pengaturanLanjutan($s);
        if ($opsi['throttle_jeda_menit'] === 0 && $opsi['throttle_maks_per_jam'] === 0) return null;
        $berhasil = JurnalSambungan::where('sambungan_id', $s->id)
            ->where('aksi', 'notifikasi')->where('status', 'ok');
        if ($opsi['throttle_maks_per_jam'] > 0
            && (clone $berhasil)->where('created_at', '>=', now()->subHour())->count() >= $opsi['throttle_maks_per_jam']) {
            return 'Ditahan throttle pemilik, batas ' . $opsi['throttle_maks_per_jam']
                . ' notifikasi per jam untuk ' . ucfirst($s->channel) . ' sudah tercapai.';
        }
        if ($opsi['throttle_jeda_menit'] > 0) {
            $terakhir = (clone $berhasil)->latest('id')->first();
            if ($terakhir && $terakhir->created_at->gt(now()->subMinutes($opsi['throttle_jeda_menit']))) {
                return 'Ditahan throttle pemilik, jeda antar notifikasi ' . ucfirst($s->channel)
                    . ' diatur ' . $opsi['throttle_jeda_menit'] . ' menit.';
            }
        }
        return null;
    }
    public function semua(Store $store) {
        foreach (self::CHANNEL as $channel) {
            SambunganToko::firstOrCreate(['store_id' => $store->id, 'channel' => $channel],
                ['status' => in_array($channel, ['email', 'drive'], true) ? 'persiapan' : 'belum']);
        }
        // Baris lama berstatus demo (fondasi WhatsApp lama) dibaca jujur
        // sebagai belum terhubung sampai kredensial Meta lolos uji akses.
        SambunganToko::where('store_id', $store->id)->where('channel', 'whatsapp')
            ->where('status', 'demo')->update(['status' => 'belum']);
        return SambunganToko::where('store_id', $store->id)->orderByRaw("CASE channel WHEN 'telegram' THEN 1 WHEN 'discord' THEN 2 WHEN 'whatsapp' THEN 3 WHEN 'email' THEN 4 ELSE 5 END")->get()->keyBy('channel');
    }
    public function satu(Store $store, string $channel): SambunganToko {
        abort_unless(in_array($channel, self::CHANNEL, true), 404);
        return $this->semua($store)[$channel];
    }
    /**
     * Kredensial env server hanya milik satu toko: toko yang ditandai
     * penanda server, atau satu satunya toko di server ini. Begitu ada
     * toko kedua tanpa penanda, env tidak berlaku ke siapa pun, jadi
     * token dan verify token env tidak pernah tampil atau bekerja lintas
     * toko. Pemilik yang menekan Putuskan mematikan env untuk tokonya
     * sendiri lewat penanda env_dimatikan, walau env server masih ada.
     */
    public function envUntuk(SambunganToko $s): bool {
        if (($s->pengaturan['env_dimatikan'] ?? false) === true) return false;
        $penanda = config('services.sambungan_env_store_id');
        if ($penanda !== null && $penanda !== '') return (int) $penanda === (int) $s->store_id;
        return Store::count() === 1;
    }
    /** Sambungan WhatsApp pemilik kredensial env, atau null bila env tidak berlaku. */
    public function sambunganEnvWhatsapp(): ?SambunganToko {
        $penanda = config('services.sambungan_env_store_id');
        $query = SambunganToko::with('store')->where('channel', 'whatsapp');
        if ($penanda !== null && $penanda !== '') $query->where('store_id', (int) $penanda);
        elseif (Store::count() !== 1) return null;
        $s = $query->first();
        return $s && $this->envUntuk($s) ? $s : null;
    }
    /**
     * Pesan aman untuk jurnal dan layar pemilik. Exception HTTP bisa
     * membawa URL berisi token bot atau webhook, jadi pola secret selalu
     * disamarkan sebelum pesan disimpan atau ditampilkan.
     */
    public static function pesanAman(?string $pesan): ?string {
        if ($pesan === null) return null;
        $pola = [
            '#(api\.telegram\.org/bot)[^/\s]+#i' => '$1••••',
            '#(discord(?:app)?\.com/api/webhooks/\d+/)[^/\s?]+#i' => '$1••••',
            '/\b(Bearer\s+)[A-Za-z0-9._-]+/i' => '$1••••',
            '/\b(access_token|app_secret|client_secret|webhook_secret|verify_token|bot_token|refresh_token|smtp_password|password|token)(\s*[:=]\s*)[^\s&,;]+/i' => '$1$2••••',
            '/([?&](?:access_token|token|key|secret|password)=)[^&\s]+/i' => '$1••••',
        ];
        foreach ($pola as $cari => $ganti) $pesan = preg_replace($cari, $ganti, $pesan) ?? $pesan;
        return mb_substr($pesan, 0, 500);
    }
    /** Pemilik secara eksplisit menghubungkan lagi: env toko ini boleh berlaku lagi. */
    public function aktifkanEnvLagi(SambunganToko $s): void {
        if (($s->pengaturan['env_dimatikan'] ?? false) !== true) return;
        $pengaturan = $s->pengaturan ?? [];
        unset($pengaturan['env_dimatikan']);
        $s->update(['pengaturan' => $pengaturan]);
    }
    public function buatKode(SambunganToko $s): string {
        $kode = strtoupper(Str::random(4) . '-' . Str::random(4));
        $s->update(['kode_hash' => hash('sha256', $kode), 'kode_kedaluwarsa_at' => now()->addMinutes(10)]);
        $this->jurnal($s, 'kode_dibuat', 'ok', 'Kode sekali pakai dibuat, kedaluwarsa 10 menit.');
        return $kode;
    }
    public function pakaiKode(string $channel, string $kode, string $externalId, ?string $label = null, int|array|null $sambunganId = null): ?SambunganToko {
        $hash = hash('sha256', strtoupper(trim($kode)));
        $s = SambunganToko::where('channel', $channel)->where('kode_hash', $hash)
            ->when($sambunganId !== null, fn ($q) => $q->whereIn('id', (array) $sambunganId))
            ->where('kode_kedaluwarsa_at', '>', now())->first();
        if (! $s) return null;
        // Klaim atomik: dua permintaan bersamaan dengan kode yang sama
        // hanya satu yang menang, kode tidak bisa dipakai dua akun.
        $diklaim = SambunganToko::where('id', $s->id)->where('kode_hash', $hash)
            ->where('kode_kedaluwarsa_at', '>', now())
            ->update(['status' => 'terhubung', 'external_id' => $externalId,
                'external_label' => $label, 'kode_hash' => null,
                'kode_kedaluwarsa_at' => null, 'terhubung_pada' => now(),
                'updated_at' => now()]);
        if (! $diklaim) return null;
        $s->refresh();
        $this->jurnal($s, 'terhubung', 'ok', 'Sambungan terhubung memakai kode sekali pakai.');
        return $s;
    }
    /**
     * Hubungkan Discord langsung dari web. Webhook diuji kirim dulu dan
     * hanya disimpan terenkripsi sesudah Discord menerimanya. URL tidak
     * pernah ditampilkan ulang, panel hanya melihat bentuk tersamar.
     */
    public function hubungkanDiscord(SambunganToko $s, ?string $url): array {
        $url = trim((string) $url);
        if ($url === '') $url = (string) $s->webhookUrl();
        $bersih = $this->urlWebhookDiscordBersih($url);
        if (! $bersih) {
            $pesan = 'URL harus webhook Discord resmi https://discord.com/api/webhooks/ID/TOKEN, tanpa tambahan query.';
            $this->jurnal($s, 'hubungkan_discord', 'gagal', $pesan);
            return ['ok' => false, 'pesan' => $pesan];
        }
        $uji = $this->kirimDiscord($bersih, $s->store,
            'Discord terhubung ke ' . $s->store->name . '. Notifikasi antrean, pesanan, deal, nego, stok, rekap, dan ulasan mengikuti saklar pemilik. Keputusan sensitif tetap manusia di Antrean Persetujuan.',
            'Discord terhubung');
        if (! $uji['ok']) {
            $this->jurnal($s, 'hubungkan_discord', 'gagal', $uji['pesan']);
            return ['ok' => false, 'pesan' => $uji['pesan'] . ' Webhook tidak disimpan.'];
        }
        $pengaturan = $s->pengaturan ?? [];
        unset($pengaturan['env_dimatikan']);
        $pengaturan['discord_webhook_id_akhir'] = substr($uji['webhook_id'] ?? '', -4) ?: null;
        $pengaturan['discord_channel_id_akhir'] = substr($uji['channel_id'] ?? '', -4) ?: null;
        $s->update(['status' => 'terhubung', 'webhook_url_encrypted' => Crypt::encryptString($bersih),
            'external_label' => $s->external_id ? $s->external_label : 'Webhook Discord', 'terhubung_pada' => now(), 'terakhir_uji_pada' => now(),
            'kode_hash' => null, 'kode_kedaluwarsa_at' => null, 'pengaturan' => $pengaturan]);
        $this->jurnal($s, 'hubungkan_discord', 'ok', 'Webhook Discord lolos uji kirim, tersimpan terenkripsi, dan hanya tampil tersamar.');
        return ['ok' => true, 'pesan' => 'Discord terhubung dan pesan uji terkirim ke channel tujuan. Webhook tersimpan terenkripsi dan hanya tampil tersamar.'];
    }

    /** Bentuk sah satu satunya: https host Discord resmi, path webhook id dan token. */
    private function urlWebhookDiscordBersih(string $url): ?string {
        $bagian = parse_url(trim($url));
        if (! is_array($bagian) || ($bagian['scheme'] ?? '') !== 'https'
            || ! in_array(strtolower($bagian['host'] ?? ''), ['discord.com', 'discordapp.com'], true)
            || isset($bagian['user']) || isset($bagian['pass']) || isset($bagian['port'])
            || isset($bagian['query']) || isset($bagian['fragment'])) return null;
        if (! preg_match('#^/api/webhooks/(\d{5,30})/([A-Za-z0-9._-]{10,200})$#', $bagian['path'] ?? '', $m)) return null;
        return 'https://discord.com/api/webhooks/' . $m[1] . '/' . $m[2];
    }

    /**
     * Kirim embed Discord modern minimalist. Mention dimatikan total agar
     * teks pembeli tidak bisa memanggil everyone atau role. wait=true
     * membuat Discord mengembalikan pesan, jadi keberhasilan terverifikasi
     * dan id channel bisa dicatat tersamar tanpa menyimpan token.
     */
    private function kirimDiscord(string $url, Store $store, string $teks, string $judul = 'Notifikasi LapakPilot'): array {
        try {
            $res = Http::timeout(8)->acceptJson()->post($url . '?wait=true', [
                'username' => 'LapakPilot',
                'avatar_url' => url('/icons/icon-192.png'),
                'allowed_mentions' => ['parse' => []],
                'embeds' => [[
                    'title' => mb_substr($judul, 0, 256),
                    'description' => mb_substr($teks, 0, 4000),
                    'color' => 0x1E40AF,
                    'fields' => [['name' => 'Toko', 'value' => mb_substr($store->name, 0, 256), 'inline' => true]],
                    'footer' => ['text' => 'LapakPilot · keputusan sensitif tetap manusia'],
                    'timestamp' => now()->toIso8601String(),
                ]],
            ]);
        } catch (\Throwable) {
            return ['ok' => false, 'pesan' => 'Gagal menghubungi Discord, pesan belum terkirim.'];
        }
        if (! $res->successful()) {
            $pesan = match ($res->status()) {
                401, 403, 404 => 'Discord menolak webhook. Webhook mungkin sudah dihapus atau tokennya salah, buat webhook baru di Pengaturan Channel.',
                429 => 'Discord membatasi kiriman sesaat. Tunggu sebentar lalu coba lagi.',
                default => 'Discord belum menerima pesan (HTTP ' . $res->status() . '). Periksa webhook lalu coba lagi.',
            };
            return ['ok' => false, 'pesan' => $pesan];
        }
        return ['ok' => true, 'pesan' => 'Pesan terkirim ke Discord.',
            'webhook_id' => (string) ($res->json('webhook_id') ?? ''),
            'channel_id' => (string) ($res->json('channel_id') ?? '')];
    }

    public function tokenTelegram(SambunganToko $s): ?string {
        return ($s->kredensialTelegram()['bot_token'] ?? null)
            ?: ($this->envUntuk($s) ? config('services.telegram.bot_token') : null);
    }
    public function secretTelegram(SambunganToko $s): ?string {
        return ($s->kredensialTelegram()['webhook_secret'] ?? null)
            ?: ($this->envUntuk($s) ? config('services.telegram.webhook_secret') : null);
    }
    public function telegramSiap(SambunganToko $s): bool {
        return (bool) ($this->tokenTelegram($s) && $this->secretTelegram($s));
    }
    /** Simpan kredensial bot per toko terenkripsi, uji getMe, lalu pasang webhook otomatis. */
    public function hubungkanTelegram(SambunganToko $s, string $token, ?string $secret = null): array {
        $token = trim($token);
        $secret = trim((string) $secret);
        if ($secret === '') $secret = Str::random(48);
        if (! preg_match('/^[A-Za-z0-9_-]{1,256}$/', $secret)) {
            return ['ok' => false, 'pesan' => 'Webhook secret hanya boleh huruf, angka, garis bawah, dan tanda hubung.'];
        }
        try {
            $me = Http::timeout(10)->get('https://api.telegram.org/bot' . $token . '/getMe');
            if (! $me->successful() || ! $me->json('ok') || ! $me->json('result.username')) {
                $this->jurnal($s, 'hubungkan_telegram', 'gagal', 'Token bot ditolak Telegram, bot belum terhubung.');
                return ['ok' => false, 'pesan' => 'Token bot ditolak Telegram. Periksa token dari BotFather lalu coba lagi.'];
            }
            $bot = $me->json('result');
            $webhookUrl = rtrim((string) config('app.url'), '/') . '/api/webhook/telegram';
            $webhookOk = false; $webhookPesan = 'Webhook belum terpasang.';
            if (str_starts_with($webhookUrl, 'https://')) {
                $hook = Http::timeout(10)->post('https://api.telegram.org/bot' . $token . '/setWebhook', [
                    'url' => $webhookUrl, 'secret_token' => $secret,
                    'allowed_updates' => ['message', 'callback_query'], 'drop_pending_updates' => false,
                ]);
                $webhookOk = $hook->successful() && (bool) $hook->json('ok');
                $webhookPesan = $webhookOk ? 'Webhook terpasang otomatis.' : 'Telegram menolak pemasangan webhook.';
            } else {
                $webhookPesan = 'Webhook otomatis butuh alamat HTTPS publik, alamat lokal belum bisa dipasang.';
            }
            {
                // Daftar command lengkap terdaftar sejak awal, jadi
                // mengetik / di Telegram langsung memunculkan semuanya.
                $this->sinkronkanMenuTelegram($s, $token);
                $s->refresh();
            }
            $pengaturan = $s->pengaturan ?? [];
            unset($pengaturan['env_dimatikan']);
            $pengaturan['telegram_bot_username'] = $bot['username'];
            $pengaturan['telegram_bot_nama'] = $bot['first_name'] ?? $bot['username'];
            $pengaturan['telegram_webhook_terpasang'] = $webhookOk;
            $s->update([
                'status' => $s->external_id ? 'terhubung' : 'menunggu_chat',
                'token_encrypted' => Crypt::encryptString(json_encode(['bot_token' => $token, 'webhook_secret' => $secret])),
                'pengaturan' => $pengaturan,
                'terakhir_uji_pada' => now(),
            ]);
            $this->jurnal($s, 'hubungkan_telegram', $webhookOk ? 'ok' : 'persiapan',
                'Bot @' . $bot['username'] . ' terverifikasi, token dan webhook secret tersimpan terenkripsi. ' . $webhookPesan);
            return ['ok' => $webhookOk, 'pesan' => 'Bot @' . $bot['username'] . ' terverifikasi dan tersimpan terenkripsi. ' . $webhookPesan
                . ($s->external_id ? '' : ' Buat kode lalu kirim /start KODE ke bot untuk menghubungkan chat pemilik.')];
        } catch (\Throwable $e) {
            $this->jurnal($s, 'hubungkan_telegram', 'gagal', 'Gagal menghubungi Telegram, bot belum terhubung.');
            return ['ok' => false, 'pesan' => 'Gagal menghubungi Telegram. Periksa jaringan server lalu coba lagi.'];
        }
    }
    public function ujiBotTelegram(SambunganToko $s): array {
        $token = $this->tokenTelegram($s);
        if (! $token) return ['ok' => false, 'pesan' => 'Bot Telegram belum dihubungkan.'];
        try {
            $me = Http::timeout(10)->get('https://api.telegram.org/bot' . $token . '/getMe');
            if (! $me->successful() || ! $me->json('ok')) throw new \RuntimeException('ditolak');
            $s->update(['terakhir_uji_pada' => now()]);
            $menu = $this->sinkronkanMenuTelegram($s);
            $username = $me->json('result.username');
            $this->jurnal($s, 'uji_bot_telegram', 'ok', 'Bot @' . $username . ' menjawab uji koneksi.');
            return ['ok' => true, 'pesan' => 'Bot @' . $username . ' menjawab. '
                . ($menu['ok'] ? $menu['pesan'] . ' ' : '')
                . ($s->external_id ? 'Chat pemilik sudah terhubung.' : 'Chat pemilik belum terhubung, buat kode lalu kirim /start KODE ke bot.')];
        } catch (\Throwable) {
            $this->jurnal($s, 'uji_bot_telegram', 'gagal', 'Bot Telegram tidak menjawab uji koneksi.');
            return ['ok' => false, 'pesan' => 'Bot Telegram tidak menjawab. Token mungkin sudah dicabut di BotFather.'];
        }
    }
    /** Kredensial Meta per toko; env server hanya untuk toko pemiliknya. */
    public function kredensialWhatsapp(SambunganToko $s): array {
        $k = $s->kredensialTerenkripsi();
        if ($k !== []) return $k;
        if (! $this->envUntuk($s)) return [];
        return array_filter([
            'phone_number_id' => config('services.whatsapp.phone_number_id'),
            'access_token' => config('services.whatsapp.access_token'),
            'app_secret' => config('services.whatsapp.app_secret'),
            'verify_token' => config('services.whatsapp.verify_token'),
        ]);
    }
    public function whatsappSiap(SambunganToko $s): bool {
        $k = $this->kredensialWhatsapp($s);
        return (bool) (($k['phone_number_id'] ?? null) && ($k['access_token'] ?? null)
            && ($k['app_secret'] ?? null) && ($k['verify_token'] ?? null));
    }
    public function webhookWhatsappUrl(): string {
        return rtrim((string) config('app.url'), '/') . '/api/webhook/whatsapp';
    }
    private function graphWhatsapp(): string {
        return 'https://graph.facebook.com/v23.0';
    }
    private function pesanGagalWhatsapp($res): string {
        $kode = $res?->json('error.code');
        if (in_array($kode, [190, 102, 10, 200], true)) {
            return 'Meta menolak access token. Buat token permanen system user dengan izin whatsapp_business_messaging dan whatsapp_business_management, lalu coba lagi.';
        }
        if ($kode === 100) {
            return 'Meta menolak phone number ID. Salin Phone number ID dari WhatsApp, API Setup di Meta, bukan nomor teleponnya.';
        }
        if (in_array($kode, [131047, 131051, 470], true)) {
            return 'Meta menolak pesan bebas di luar jendela 24 jam. Kirim pesan dulu dari nomor pemilik ke nomor bisnis, atau pakai template pesan yang disetujui Meta.';
        }
        return 'Meta menolak permintaan WhatsApp' . ($kode ? ' (kode ' . $kode . ')' : '') . '. Periksa kredensial dan status nomor bisnis di Meta.';
    }
    private function ujiGraphWhatsapp(array $k): array {
        try {
            $res = Http::timeout(12)->withToken($k['access_token'])
                ->get($this->graphWhatsapp() . '/' . rawurlencode($k['phone_number_id']), [
                    'fields' => 'display_phone_number,verified_name,quality_rating',
                ]);
            if (! $res->successful() || ! $res->json('id')) {
                return ['ok' => false, 'pesan' => $this->pesanGagalWhatsapp($res)];
            }
            return ['ok' => true, 'data' => $res->json()];
        } catch (\Throwable) {
            return ['ok' => false, 'pesan' => 'Gagal menghubungi Meta. Periksa jaringan server lalu coba lagi.'];
        }
    }
    /**
     * Hubungkan WhatsApp langsung dari web seperti Telegram. Kredensial
     * hanya disimpan terenkripsi sesudah uji akses Graph API lolos, status
     * belum terhubung sampai webhook terverifikasi Meta dan nomor pemilik
     * memasangkan kode. Access token dan app secret tidak ditampilkan ulang.
     */
    public function hubungkanWhatsapp(SambunganToko $s, array $masukan): array {
        $lama = $s->kredensialTerenkripsi();
        $k = [
            'phone_number_id' => trim((string) ($masukan['phone_number_id'] ?? '')) ?: ($lama['phone_number_id'] ?? ''),
            'access_token' => trim((string) ($masukan['access_token'] ?? '')) ?: ($lama['access_token'] ?? ''),
            'app_secret' => trim((string) ($masukan['app_secret'] ?? '')) ?: ($lama['app_secret'] ?? ''),
            'verify_token' => trim((string) ($masukan['verify_token'] ?? '')) ?: ($lama['verify_token'] ?? ''),
        ];
        if ($k['verify_token'] === '') $k['verify_token'] = Str::random(40);
        if (! preg_match('/^\d{5,30}$/', $k['phone_number_id']) || $k['access_token'] === '' || $k['app_secret'] === '') {
            $pesan = 'Isi phone number ID angka dari Meta, access token, dan app secret. Verify token boleh dikosongkan untuk dibuatkan otomatis.';
            $this->jurnal($s, 'hubungkan_whatsapp', 'gagal', $pesan);
            return ['ok' => false, 'pesan' => $pesan];
        }
        $uji = $this->ujiGraphWhatsapp($k);
        if (! $uji['ok']) {
            $this->jurnal($s, 'hubungkan_whatsapp', 'gagal', $uji['pesan'] . ' Kredensial tidak disimpan.');
            return ['ok' => false, 'pesan' => $uji['pesan'] . ' Kredensial tidak disimpan.'];
        }
        $pengaturan = $s->pengaturan ?? [];
        unset($pengaturan['env_dimatikan']);
        $pengaturan['whatsapp_display_number'] = $uji['data']['display_phone_number'] ?? null;
        $pengaturan['whatsapp_verified_name'] = $uji['data']['verified_name'] ?? null;
        $pengaturan['whatsapp_quality'] = $uji['data']['quality_rating'] ?? null;
        $pengaturan['whatsapp_phone_number_id_akhir'] = substr($k['phone_number_id'], -4);
        $pengaturan['whatsapp_mode'] = 'resmi';
        $webhookSudah = (bool) ($pengaturan['whatsapp_webhook_terverifikasi'] ?? false)
            && ($lama['verify_token'] ?? null) === $k['verify_token'];
        if (! $webhookSudah) $pengaturan['whatsapp_webhook_terverifikasi'] = false;
        $status = $s->external_id ? 'terhubung' : ($webhookSudah ? 'menunggu_chat' : 'menunggu_webhook');
        $s->update(['status' => $status,
            'kredensial_encrypted' => Crypt::encryptString(json_encode($k)),
            'pengaturan' => $pengaturan, 'terakhir_uji_pada' => now()]);
        $nama = $uji['data']['verified_name'] ?? $uji['data']['display_phone_number'] ?? 'nomor bisnis';
        $this->jurnal($s, 'hubungkan_whatsapp', 'ok',
            'Kredensial Meta ' . $nama . ' terverifikasi, tersimpan terenkripsi dan tidak ditampilkan ulang.');
        return ['ok' => true, 'pesan' => 'Kredensial Meta terverifikasi untuk ' . $nama
            . ' dan tersimpan terenkripsi. Pasang Callback URL dan Verify token dari panel WhatsApp di Meta, '
            . 'centang field messages, lalu buat kode dan kirim kode itu dari nomor pemilik ke nomor bisnis.'];
    }
    public function ujiAksesWhatsapp(SambunganToko $s): array {
        if (! $this->whatsappSiap($s)) {
            $pesan = 'WhatsApp belum terhubung. Isi kredensial Meta di panel WhatsApp, belum ada pesan terkirim.';
            $this->jurnal($s, 'uji_akses_whatsapp', 'persiapan', $pesan);
            return ['ok' => false, 'pesan' => $pesan];
        }
        $uji = $this->ujiGraphWhatsapp($this->kredensialWhatsapp($s));
        if (! $uji['ok']) {
            $this->jurnal($s, 'uji_akses_whatsapp', 'gagal', $uji['pesan']);
            return ['ok' => false, 'pesan' => $uji['pesan']];
        }
        $s->update(['terakhir_uji_pada' => now()]);
        $langkah = $s->status === 'menunggu_webhook'
            ? 'Webhook belum terpasang, pasang Callback URL dan Verify token di Meta.'
            : ($s->external_id ? 'Nomor pemilik sudah terhubung.' : 'Buat kode lalu kirim kode itu dari nomor pemilik ke nomor bisnis.');
        $pesan = 'Akses Meta terverifikasi untuk ' . ($uji['data']['display_phone_number'] ?? 'nomor bisnis') . '. ' . $langkah;
        $this->jurnal($s, 'uji_akses_whatsapp', 'ok', $pesan);
        return ['ok' => true, 'pesan' => $pesan];
    }
    public function whatsappMode(SambunganToko $s): string {
        return app(WhatsappTautService::class)->mode($s);
    }
    public function whatsappTautSiap(SambunganToko $s): bool {
        $sesi = app(WhatsappTautService::class)->sesi($s->store);
        return (bool) ($sesi && $sesi->status === 'terhubung' && $sesi->diinginkan);
    }
    /** Kirim teks WhatsApp sesuai mode pemilik: tertaut antre worker, resmi Graph API. */
    public function kirimWhatsapp(SambunganToko $s, string $teks, bool $paksaResmi = false): array {
        if (! $paksaResmi && $this->whatsappMode($s) === 'taut') {
            return app(WhatsappTautService::class)->antre($s, $teks);
        }
        $k = $this->kredensialWhatsapp($s);
        if (! $this->whatsappSiap($s) || ! $s->external_id) {
            return ['ok' => false, 'pesan' => 'WhatsApp belum terhubung, pesan belum terkirim.'];
        }
        try {
            $res = Http::timeout(12)->withToken($k['access_token'])
                ->post($this->graphWhatsapp() . '/' . rawurlencode($k['phone_number_id']) . '/messages', [
                    'messaging_product' => 'whatsapp', 'recipient_type' => 'individual',
                    'to' => preg_replace('/\D+/', '', $s->external_id),
                    'type' => 'text', 'text' => ['body' => mb_substr($teks, 0, 4096)],
                ]);
            if (! $res->successful() || ! $res->json('messages.0.id')) {
                return ['ok' => false, 'pesan' => $this->pesanGagalWhatsapp($res)];
            }
            return ['ok' => true, 'pesan' => 'Pesan terkirim ke WhatsApp.'];
        } catch (\Throwable) {
            return ['ok' => false, 'pesan' => 'Gagal menghubungi Meta, pesan WhatsApp belum terkirim.'];
        }
    }
    /** Cocokkan verify token webhook ke toko pemiliknya, perbandingan konstan. */
    public function sambunganWhatsappDariVerifyToken(string $token): ?SambunganToko {
        if ($token === '') return null;
        foreach (SambunganToko::where('channel', 'whatsapp')->whereNotNull('kredensial_encrypted')->get() as $s) {
            $tersimpan = (string) ($s->kredensialTerenkripsi()['verify_token'] ?? '');
            if ($tersimpan !== '' && hash_equals($tersimpan, $token)) return $s;
        }
        return null;
    }
    public function sambunganWhatsappDariPhoneId(string $phoneNumberId): ?SambunganToko {
        if ($phoneNumberId === '') return null;
        foreach (SambunganToko::where('channel', 'whatsapp')->whereNotNull('kredensial_encrypted')->get() as $s) {
            if ((string) ($s->kredensialTerenkripsi()['phone_number_id'] ?? '') === $phoneNumberId) return $s;
        }
        return null;
    }
    public function tandaiWebhookWhatsapp(SambunganToko $s): void {
        $pengaturan = $s->pengaturan ?? [];
        $pengaturan['whatsapp_webhook_terverifikasi'] = true;
        $s->update(['pengaturan' => $pengaturan,
            'status' => $s->external_id ? 'terhubung' : 'menunggu_chat']);
        $this->jurnal($s, 'webhook_whatsapp', 'ok',
            'Meta memverifikasi webhook WhatsApp. Tinggal memasangkan nomor pemilik dengan kode.');
    }
    public function putuskan(SambunganToko $s): void {
        if ($s->channel === 'telegram' && ($token = $this->tokenTelegram($s))) {
            try { Http::timeout(8)->post('https://api.telegram.org/bot' . $token . '/deleteWebhook'); } catch (\Throwable) {}
            $pengaturan = $s->pengaturan ?? [];
            unset($pengaturan['telegram_bot_username'], $pengaturan['telegram_bot_nama'], $pengaturan['telegram_webhook_terpasang']);
            $s->pengaturan = $pengaturan;
        }
        if ($s->channel === 'email') {
            $pengaturan = $s->pengaturan ?? [];
            unset($pengaturan['email_smtp_meta'], $pengaturan['email_terakhir_gagal']);
            $s->pengaturan = $pengaturan;
        }
        if ($s->channel === 'whatsapp') {
            app(WhatsappTautService::class)->putuskan($s);
            $pengaturan = $s->pengaturan ?? [];
            unset($pengaturan['whatsapp_display_number'], $pengaturan['whatsapp_verified_name'],
                $pengaturan['whatsapp_quality'], $pengaturan['whatsapp_webhook_terverifikasi'],
                $pengaturan['whatsapp_phone_number_id_akhir']);
            $s->pengaturan = $pengaturan;
        }
        if ($s->channel === 'discord') {
            $pengaturan = $s->pengaturan ?? [];
            unset($pengaturan['discord_webhook_id_akhir'], $pengaturan['discord_channel_id_akhir'], $pengaturan['discord_bot_username'], $pengaturan['discord_application_id_akhir'], $pengaturan['discord_command_terdaftar'], $pengaturan['discord_guild_id_akhir']);
            $s->pengaturan = $pengaturan;
        }
        if ($s->channel === 'drive') {
            $token = $s->tokenDrive() ?? [];
            $cabut = $token['refresh_token'] ?? $token['access_token'] ?? null;
            if ($cabut) {
                try { Http::timeout(8)->asForm()->post('https://oauth2.googleapis.com/revoke', ['token' => $cabut]); } catch (\Throwable) {}
            }
            $pengaturan = $s->pengaturan ?? [];
            unset($pengaturan['drive_client_id_akhir'], $pengaturan['drive_folder_link'], $pengaturan['drive_folder_bersama']);
            $s->pengaturan = $pengaturan;
            $s->folder_id = null;
            $s->folder_nama = null;
            $s->lingkup = 'folder';
        }
        // Putuskan harus benar benar memutus toko ini walau kredensial
        // env server masih ada: env dimatikan khusus untuk toko ini
        // sampai pemilik menghubungkan kredensialnya sendiri lagi.
        $pengaturan = $s->pengaturan ?? [];
        $pengaturan['env_dimatikan'] = true;
        $s->pengaturan = $pengaturan;
        $status = $s->channel === 'whatsapp' ? 'belum' : (in_array($s->channel, ['email', 'drive'], true) ? 'persiapan' : 'terputus');
        $s->update(['status' => $status, 'external_id' => null,
            'external_label' => null, 'webhook_url_encrypted' => null, 'token_encrypted' => null,
            'kredensial_encrypted' => null,
            'kode_hash' => null, 'kode_kedaluwarsa_at' => null, 'terhubung_pada' => null, 'pengaturan' => $s->pengaturan,
            'folder_id' => $s->folder_id, 'folder_nama' => $s->folder_nama, 'lingkup' => $s->lingkup]);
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
        if ($s->channel === 'telegram' && ! $s->external_id) return $this->ujiBotTelegram($s);
        if ($s->channel === 'whatsapp' && $this->whatsappMode($s) === 'taut') {
            if (! $this->whatsappTautSiap($s)) {
                $payload = app(WhatsappTautService::class)->payloadPenjual($s->store);
                $pesan = 'WhatsApp perangkat tertaut belum terhubung: ' . $payload['label']
                    . ($payload['worker_online'] ? '. Pindai QR dengan nomor tumbal.' : '. Worker offline, QR dan pesan belum berjalan.');
                $this->jurnal($s, 'uji_kirim', 'persiapan', $pesan);
                return ['ok' => false, 'pesan' => $pesan];
            }
            $hasil = app(WhatsappTautService::class)->antre($s,
                'Uji sambungan LapakPilot untuk ' . $s->store->name . '. Agen tetap di pagar pemilik, keputusan sensitif selalu manusia.');
            $this->jurnal($s, 'uji_kirim', 'ditahan', $hasil['pesan']);
            return $hasil;
        }
        if ($s->channel === 'whatsapp' && $s->status !== 'terhubung') return $this->ujiAksesWhatsapp($s);
        $hasil = $this->kirim($s, 'Uji sambungan LapakPilot untuk ' . $s->store->name . '. Agen tetap di pagar pemilik, keputusan sensitif selalu manusia.', null, true);
        if ($hasil['ok']) $s->update(['terakhir_uji_pada' => now()]);
        return $hasil;
    }
    public function kirim(SambunganToko $s, string $teks, ?Approval $approval = null, bool $uji = false, ?string $jenis = null): array {
        if ($s->channel === 'drive') {
            return $this->ujiDrive($s, $uji);
        }
        if ($s->channel === 'email' && ! $this->emailSiap($s)) {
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
        $mendesak = $approval !== null || in_array($jenis, ['pesanan', 'deal'], true);
        if (! $uji && $this->jamTenang($s)
            && ! ($mendesak && $this->pengaturanLanjutan($s)['jam_tenang_pengecualian'])) {
            $this->jurnal($s, 'notifikasi', 'ditahan', 'Ditahan jam tenang pemilik.');
            return ['ok' => false, 'pesan' => 'Ditahan jam tenang.'];
        }
        if (! $uji && ($alasanThrottle = $this->alasanThrottle($s))) {
            $this->jurnal($s, 'notifikasi', 'ditahan', $alasanThrottle);
            return ['ok' => false, 'pesan' => $alasanThrottle];
        }
        try {
            if ($s->channel === 'email') {
                if (! $s->external_id) throw new \RuntimeException('Alamat email belum terverifikasi');
                $this->kirimEmail($s, $s->external_id, ($uji ? 'Uji email otomatis' : (self::JENIS_NOTIFIKASI[$jenis] ?? 'Notifikasi toko')) . ' · ' . $s->store->name, $teks);
            } elseif ($s->channel === 'whatsapp') {
                $isi = $teks . ($approval ? ($this->whatsappMode($s) === 'taut'
                    ? "\nBalas /setujui {$approval->id} atau /tolak {$approval->id}, atau putuskan di " . url('/persetujuan')
                    : "\nPutuskan di Antrean Persetujuan: " . url('/persetujuan')) : '');
                $hasilWa = $this->kirimWhatsapp($s, $isi);
                if (! $hasilWa['ok']) {
                    if (! empty($hasilWa['antre'])) {
                        $this->jurnal($s, $uji ? 'uji_kirim' : 'notifikasi', 'ditahan', $hasilWa['pesan']);
                        return $hasilWa;
                    }
                    throw new \RuntimeException($hasilWa['pesan']);
                }
            } elseif ($s->channel === 'discord') {
                $isi = $teks . ($approval ? "\nPutuskan dengan tombol di bawah atau di Antrean Persetujuan: " . url('/persetujuan') : '');
                // Persetujuan dan uji bot-only lewat DM privat pemilik.
                // Webhook channel tetap untuk notifikasi biasa yang dipilih pemilik.
                if (($approval || ! $s->webhook_url_encrypted) && $this->discordBotSiap($s)) {
                    $hasilDm = $this->kirimDiscordBotDm($s, $isi, $approval);
                    if (! $hasilDm['ok']) throw new \RuntimeException($hasilDm['pesan']);
                } else {
                    $url = $this->urlWebhookDiscordBersih((string) $s->webhookUrl());
                    if (! $url) throw new \RuntimeException('Discord belum terhubung, hubungkan webhook atau bot di panel Discord.');
                    $hasilDiscord = $this->kirimDiscord($url, $s->store, $isi,
                        $uji ? 'Uji sambungan LapakPilot' : 'Notifikasi LapakPilot');
                    if (! $hasilDiscord['ok']) throw new \RuntimeException($hasilDiscord['pesan']);
                    $pengaturan = $s->pengaturan ?? [];
                    $pengaturan['discord_webhook_id_akhir'] = substr($hasilDiscord['webhook_id'] ?? '', -4)
                        ?: ($pengaturan['discord_webhook_id_akhir'] ?? null);
                    $pengaturan['discord_channel_id_akhir'] = substr($hasilDiscord['channel_id'] ?? '', -4)
                        ?: ($pengaturan['discord_channel_id_akhir'] ?? null);
                    $s->update(['pengaturan' => $pengaturan]);
                }
            } else {
                $token = $this->tokenTelegram($s);
                if (! $token || ! $s->external_id) throw new \RuntimeException('Bot Telegram belum dihubungkan');
                $aturTelegram = $this->telegramPengaturan($s);
                $payload = ['chat_id' => $s->external_id, 'text' => mb_substr($teks, 0, 4096),
                    'link_preview_options' => ['is_disabled' => true]];
                if ($aturTelegram['notifikasi_kaya']) {
                    $payload['text'] = $this->teksTelegramKaya($payload['text']);
                    $payload['parse_mode'] = 'HTML';
                }
                $keyboard = $this->keyboardTelegram($s, $jenis, $approval);
                if ($keyboard) $payload['reply_markup'] = $keyboard;
                $res = Http::timeout(8)->post('https://api.telegram.org/bot' . $token . '/sendMessage', $payload);
                if (! $res->successful() && isset($payload['parse_mode'])) {
                    unset($payload['parse_mode']);
                    $payload['text'] = mb_substr($teks, 0, 4096);
                    $res = Http::timeout(8)->post('https://api.telegram.org/bot' . $token . '/sendMessage', $payload);
                }
                if (! $res->successful()) throw new \RuntimeException('Telegram HTTP ' . $res->status());
            }
        } catch (\Throwable $e) {
            // Pesan exception mentah tidak pernah keluar: URL Telegram
            // dan webhook Discord membawa token di dalamnya.
            $pesanGagal = $s->channel === 'email' ? $this->pesanGagalEmail($e)
                : self::pesanAman($e->getMessage());
            if (! $pesanGagal || str_contains($pesanGagal, '••••')
                || preg_match('#https?://#', $pesanGagal)) {
                $pesanGagal = 'Gagal mengirim ke ' . ucfirst($s->channel)
                    . ', pesan belum terkirim. Periksa sambungan lalu coba lagi.';
            }
            $this->jurnal($s, $uji ? 'uji_kirim' : 'notifikasi', 'gagal', $pesanGagal);
            return ['ok' => false, 'pesan' => $pesanGagal];
        }
        $this->jurnal($s, $uji ? 'uji_kirim' : 'notifikasi', 'ok', 'Pesan terkirim ke ' . ucfirst($s->channel) . '.');
        return ['ok' => true, 'pesan' => ($uji ? 'Pesan uji terkirim ke ' : 'Pesan terkirim ke ') . ucfirst($s->channel) . '.'];
    }

    /**
     * Kabar perubahan status pesanan ke Telegram, Discord, WhatsApp, dan Email sesuai
     * saklar pemilik. Fondasi jujur: kanal yang belum terhubung atau pengirim
     * email yang belum aktif dilaporkan belum terkirim, tidak pernah diklaim
     * terkirim. Saklar mati berarti dilewati tanpa jurnal.
     * @return array<int, array{channel:string, ok:bool, pesan:string}>
     */
    /**
     * Kabar satu jenis peristiwa ke Telegram, Discord, WhatsApp, dan Email
     * sesuai saklar pemilik dan jam tenang. Kanal belum terhubung dilewati
     * diam diam untuk peristiwa otomatis, kecuali pemanggil meminta jurnal
     * jujur. Tidak ada kanal yang diklaim terkirim sebelum provider menerima.
     * @return array<int, array{channel:string, ok:bool, pesan:string}>
     */
    public function notifikasiJenis(Store $store, string $jenis, string $teks,
        ?Approval $approval = null, bool $catatBelumTerhubung = false): array {
        if (! array_key_exists($jenis, self::JENIS_NOTIFIKASI)) return [];
        // Notifikasi otomatis menghormati Batasan Nara pemilik: saklar
        // Notifikasi Nara mati, Nara mati, atau di luar jam aktif berarti
        // kabar ditahan dan dicatat jujur, bukan tetap dikirim.
        if ($penolakan = \App\Support\BatasanNara::penolakan($store, 'notifikasi')) {
            $hasil = [];
            foreach (self::CHANNEL_NOTIFIKASI as $channel) {
                $s = $this->satu($store, $channel);
                if ($s->status !== 'terhubung' || ! $s->notifikasi_aktif
                    || ! $s->saklar('jenis_' . $jenis, true)) continue;
                $this->jurnal($s, 'notifikasi', 'ditahan',
                    'Notifikasi otomatis ditahan Batasan Nara pemilik.');
                $hasil[] = ['channel' => $channel, 'ok' => false,
                    'pesan' => 'Notifikasi otomatis ditahan Batasan Nara pemilik.'];
            }
            return $hasil;
        }
        $hasil = [];
        foreach (self::CHANNEL_NOTIFIKASI as $channel) {
            $s = $this->satu($store, $channel);
            if (! $s->notifikasi_aktif || ! $s->saklar('jenis_' . $jenis, true)) continue;
            if ($channel === 'email' && ! $this->emailSiap($s)) {
                if (! $catatBelumTerhubung) continue;
                $r = $this->kirim($s, $teks, $approval, false, $jenis);
                $hasil[] = ['channel' => $channel, 'ok' => false, 'pesan' => $r['pesan']];
                continue;
            }
            if ($s->status !== 'terhubung') {
                if (! $catatBelumTerhubung) continue;
                $pesan = ucfirst($channel) . ' belum terhubung, kabar belum terkirim ke sana.';
                $this->jurnal($s, 'notifikasi', 'ditahan', $pesan);
                $hasil[] = ['channel' => $channel, 'ok' => false, 'pesan' => $pesan];
                continue;
            }
            $r = $this->kirim($s, $teks, $approval, false, $jenis);
            $hasil[] = ['channel' => $channel, 'ok' => (bool) $r['ok'], 'pesan' => $r['pesan']];
        }
        return $hasil;
    }

    public function notifikasiPesanan(Store $store, Order $order, string $peristiwa): array {
        $teks = 'Pesanan #' . $order->id . ' ' . $store->name . ': ' . $peristiwa
            . '. Pembeli ' . $order->buyer_name . ', ' . ($order->product->name ?? 'Produk')
            . ' x' . $order->qty . ', total Rp' . number_format($order->final_price, 0, ',', '.')
            . '. Kelola di ' . url('/pesanan?detail=' . $order->id);
        return $this->notifikasiJenis($store, 'pesanan', $teks, null, true);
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
     * Layanan yang belum selesai dihubungkan dihitung terpisah,
     * tidak pernah dihitung sebagai terhubung.
     */
    public function kesehatan(Store $store): array {
        $semua = $this->semua($store);
        $terhubung = $semua->where('status', 'terhubung')->count();
        $persiapan = $semua->whereIn('status', ['persiapan', 'menunggu_verifikasi', 'menunggu_oauth', 'menunggu_chat', 'menunggu_webhook', 'menunggu_qr', 'terputus_sementara', 'perlu_qr'])->count();
        $belum = $semua->whereIn('status', ['belum', 'terputus', 'diblokir'])->count();
        $peringatan = [];
        foreach ($semua as $channel => $s) {
            $terakhir = JurnalSambungan::where('store_id', $store->id)->where('channel', $channel)
                ->whereIn('aksi', ['uji_kirim', 'uji_akses', 'notifikasi', 'terhubung', 'oauth', 'verifikasi_email', 'hubungkan_whatsapp', 'uji_akses_whatsapp', 'hubungkan_drive'])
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
    public function emailSiap(SambunganToko $s): bool {
        $k = $s->kredensialEmail();
        if ($this->kredensialEmailLengkap($k)) return true;
        // Pengirim server bersama hanya berlaku untuk toko pemilik env
        // dan berhenti begitu pemilik memutuskan sambungan emailnya.
        return $this->envUntuk($s) && $this->pengirimEmailAktif();
    }
    private function kredensialEmailLengkap(array $k): bool {
        return (bool) (($k['host'] ?? null) && ($k['port'] ?? null) && ($k['username'] ?? null)
            && ($k['password'] ?? null) && ($k['from_address'] ?? null)
            && in_array($k['encryption'] ?? '', ['tls', 'ssl'], true));
    }
    private function hostSmtpAman(string $host): bool {
        $host = strtolower(trim($host));
        if ($host === '' || strlen($host) > 190 || $host === 'localhost' || str_ends_with($host, '.local')
            || str_ends_with($host, '.internal') || str_ends_with($host, '.invalid')) return false;
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return (bool) filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
        }
        if (! preg_match('/^(?=.{1,190}$)([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $host)) return false;
        if (app()->environment('testing')) return true;
        $ips = gethostbynamel($host) ?: [];
        if ($ips === []) foreach ((@dns_get_record($host, DNS_AAAA) ?: []) as $r) if (! empty($r['ipv6'])) $ips[] = $r['ipv6'];
        if ($ips === []) return false;
        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return false;
        }
        return true;
    }
    private function pesanGagalEmail(\Throwable $e): string {
        $m = strtolower($e->getMessage());
        if (str_contains($m, 'auth') || str_contains($m, '535') || str_contains($m, 'credential') || str_contains($m, 'password')) {
            return 'SMTP menolak login. Periksa username dan password aplikasi, lalu coba lagi. Kredensial tidak disimpan.';
        }
        if (str_contains($m, 'certificate') || str_contains($m, 'ssl') || str_contains($m, 'tls') || str_contains($m, 'starttls')) {
            return 'Koneksi aman SMTP gagal. Periksa host, port, dan pilihan TLS atau SSL. Kredensial tidak disimpan.';
        }
        if (str_contains($m, 'from') || str_contains($m, 'sender') || str_contains($m, '553') || str_contains($m, '550')) {
            return 'Provider menolak alamat pengirim. Samakan email pengirim dengan akun SMTP atau alias terverifikasi provider.';
        }
        return 'Email belum terkirim. Periksa host, port, enkripsi, username, dan password aplikasi SMTP lalu coba lagi.';
    }
    private function kirimEmail(SambunganToko $s, string $tujuan, string $subjek, string $isi, ?array $kredensial = null): void {
        $k = $kredensial ?: $s->kredensialEmail();
        $mail = new \App\Mail\NotifikasiSambungan($subjek, $isi,
            $k['from_address'] ?? null, $k['from_name'] ?? null);
        if (! $this->kredensialEmailLengkap($k)) {
            Mail::to($tujuan)->send($mail);
            return;
        }
        // Host dicek ulang setiap kirim, bukan hanya saat menghubungkan:
        // DNS yang berubah ke alamat privat atau internal sesudahnya
        // (rebinding) tidak boleh menerima koneksi dan kredensial SMTP.
        if (! $this->hostSmtpAman((string) $k['host'])
            || ! in_array((int) $k['port'], [465, 587, 2525], true)) {
            throw new \RuntimeException('Host SMTP tidak aman');
        }
        $namaMailer = 'lp_smtp_' . $s->id . '_' . substr(hash('sha256', json_encode([$k['host'], $k['port'], $k['username'], $k['from_address']])), 0, 12);
        config(['mail.mailers.' . $namaMailer => [
            'transport' => 'smtp',
            'scheme' => $k['encryption'] === 'ssl' ? 'smtps' : 'smtp',
            // Mode TLS wajib STARTTLS. Tanpa ini server yang tidak
            // menawarkan STARTTLS menerima login SMTP teks biasa.
            'require_tls' => $k['encryption'] !== 'ssl',
            'host' => $k['host'], 'port' => (int) $k['port'],
            'username' => $k['username'], 'password' => $k['password'],
            'timeout' => 15,
            'local_domain' => parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'lapakpilot.my.id',
        ]]);
        Mail::mailer($namaMailer)->to($tujuan)->send($mail);
    }
    /**
     * Hubungkan email langsung dari web. Bila SMTP diisi, kode verifikasi
     * menjadi uji kirim pertama. Kredensial hanya disimpan terenkripsi
     * sesudah provider menerima email itu, password tidak pernah ditampilkan.
     */
    public function hubungkanEmail(SambunganToko $s, string $email, ?array $smtp = null): array {
        $kode = (string) random_int(100000, 999999);
        $isi = 'Kode verifikasi email LapakPilot untuk ' . $s->store->name . ': ' . $kode
            . '. Berlaku 60 menit, jangan bagikan ke siapa pun.';
        if ($smtp !== null) {
            $lama = $s->kredensialEmail();
            $k = [
                'host' => strtolower(trim((string) ($smtp['host'] ?? ''))),
                'port' => (int) ($smtp['port'] ?? 587),
                'encryption' => strtolower(trim((string) ($smtp['encryption'] ?? 'tls'))),
                'username' => trim((string) ($smtp['username'] ?? '')),
                'password' => (string) ($smtp['password'] ?? ''),
                'from_address' => strtolower(trim((string) ($smtp['from_address'] ?? ''))),
                'from_name' => trim((string) ($smtp['from_name'] ?? '')) ?: $s->store->name,
            ];
            if ($k['password'] === '' && ($lama['password'] ?? null)) $k['password'] = $lama['password'];
            if (! $this->hostSmtpAman($k['host']) || ! in_array($k['port'], [465, 587, 2525], true)
                || ! $this->kredensialEmailLengkap($k)) {
                $pesan = 'Pengaturan SMTP belum aman atau belum lengkap. Pakai host publik provider, port 465, 587, atau 2525, enkripsi TLS atau SSL, username, password aplikasi, dan email pengirim.';
                $this->jurnal($s, 'hubungkan_email', 'gagal', $pesan);
                return ['ok' => false, 'pesan' => $pesan];
            }
            try {
                $this->kirimEmail($s, $email, 'Kode verifikasi email LapakPilot', $isi, $k);
            } catch (\Throwable $e) {
                $pesan = $this->pesanGagalEmail($e);
                $this->jurnal($s, 'hubungkan_email', 'gagal', $pesan);
                return ['ok' => false, 'pesan' => $pesan];
            }
            $pengaturan = $s->pengaturan ?? [];
            unset($pengaturan['env_dimatikan']);
            $pengaturan['email_smtp_meta'] = [
                'host' => $k['host'], 'port' => $k['port'], 'encryption' => $k['encryption'],
                'username' => $k['username'], 'from_address' => $k['from_address'], 'from_name' => $k['from_name'], 'provider' => $smtp['provider'] ?? 'custom',
            ];
            unset($pengaturan['email_terakhir_gagal']);
            $pengaturan['email_verifikasi_gagal'] = 0;
            $s->update(['status' => 'menunggu_verifikasi', 'external_id' => $email, 'external_label' => $email,
                'token_encrypted' => Crypt::encryptString(json_encode($k)), 'pengaturan' => $pengaturan,
                'kode_hash' => hash('sha256', $kode), 'kode_kedaluwarsa_at' => now()->addMinutes(60),
                'terhubung_pada' => null, 'terakhir_uji_pada' => now()]);
            $this->jurnal($s, 'hubungkan_email', 'ok',
                'SMTP menerima uji kirim kode verifikasi. Kredensial tersimpan terenkripsi dan tidak ditampilkan ulang.');
            return ['ok' => true, 'pesan' => 'SMTP berhasil mengirim kode verifikasi ke ' . $email
                . '. Masukkan kode 6 angka itu untuk menyelesaikan sambungan.'];
        }
        $this->aktifkanEnvLagi($s);
        $pengaturan = $s->fresh()->pengaturan ?? [];
        $pengaturan['email_verifikasi_gagal'] = 0;
        $s->update(['status' => 'menunggu_verifikasi', 'external_id' => $email, 'external_label' => $email,
            'pengaturan' => $pengaturan,
            'kode_hash' => hash('sha256', $kode), 'kode_kedaluwarsa_at' => now()->addMinutes(60), 'terhubung_pada' => null]);
        if (! $this->emailSiap($s)) {
            $pesan = 'Alamat tercatat. Isi SMTP provider di panel Email agar kode verifikasi benar-benar terkirim.';
            $this->jurnal($s, 'verifikasi_email', 'persiapan', $pesan);
            return ['ok' => false, 'pesan' => $pesan];
        }
        try {
            $this->kirimEmail($s, $email, 'Kode verifikasi email LapakPilot', $isi);
        } catch (\Throwable $e) {
            $pesan = $this->pesanGagalEmail($e);
            $this->jurnal($s, 'verifikasi_email', 'gagal', $pesan);
            return ['ok' => false, 'pesan' => $pesan];
        }
        $this->jurnal($s, 'verifikasi_email', 'ok', 'Kode verifikasi dikirim ke alamat email toko.');
        return ['ok' => true, 'pesan' => 'Kode verifikasi dikirim ke email toko, berlaku 60 menit.'];
    }
    public function verifikasiEmail(SambunganToko $s, string $kode): array {
        if ($s->status !== 'menunggu_verifikasi' || ! $s->kode_hash || ! $s->kode_kedaluwarsa_at
            || $s->kode_kedaluwarsa_at->isPast() || ! hash_equals($s->kode_hash, hash('sha256', trim($kode)))) {
            // Kode 6 angka dibatasi lima tebakan. Sesudah itu kode
            // dibatalkan dan pemilik meminta kode baru, jadi throttle
            // per IP saja tidak cukup untuk menebak selama 60 menit.
            if ($s->status === 'menunggu_verifikasi' && $s->kode_hash
                && $s->kode_kedaluwarsa_at && ! $s->kode_kedaluwarsa_at->isPast()) {
                $pengaturanGagal = $s->pengaturan ?? [];
                $gagal = (int) ($pengaturanGagal['email_verifikasi_gagal'] ?? 0) + 1;
                $pengaturanGagal['email_verifikasi_gagal'] = $gagal;
                $s->update(['pengaturan' => $pengaturanGagal]
                    + ($gagal >= 5 ? ['kode_hash' => null, 'kode_kedaluwarsa_at' => null] : []));
            }
            $this->jurnal($s, 'verifikasi_email', 'gagal', 'Kode verifikasi salah atau kedaluwarsa.');
            return ['ok' => false, 'pesan' => 'Kode verifikasi salah atau kedaluwarsa.'];
        }
        $pengaturan = $s->pengaturan ?? [];
        unset($pengaturan['email_verifikasi_gagal']);
        foreach (array_keys(self::JENIS_NOTIFIKASI) as $jenis) {
            if (! array_key_exists('jenis_' . $jenis, $pengaturan)) $pengaturan['jenis_' . $jenis] = true;
        }
        $s->update(['status' => 'terhubung', 'kode_hash' => null, 'kode_kedaluwarsa_at' => null,
            'terhubung_pada' => now(), 'notifikasi_aktif' => true, 'pengaturan' => $pengaturan]);
        $this->jurnal($s, 'terhubung', 'ok', 'Email toko terverifikasi. Notifikasi pesanan, deal, nego, stok, rekap, dan ulasan otomatis aktif sesuai saklar pemilik.');
        return ['ok' => true, 'pesan' => 'Email terhubung. Notifikasi pesanan, deal, nego, stok, rekap, dan ulasan sekarang berjalan otomatis sesuai saklar dan jam tenang.'];
    }
    /** Client OAuth Google per toko; env server hanya untuk toko pemiliknya. */
    public function kredensialDrive(SambunganToko $s): array {
        $k = $s->kredensialTerenkripsi();
        if (($k['client_id'] ?? null) && ($k['client_secret'] ?? null)) return $k;
        if (! $this->envUntuk($s)) return [];
        return array_filter([
            'client_id' => config('services.google_drive.client_id'),
            'client_secret' => config('services.google_drive.client_secret'),
        ]);
    }
    public function driveOauthSiap(?SambunganToko $s = null): bool {
        if ($s) {
            $k = $this->kredensialDrive($s);
            return (bool) (($k['client_id'] ?? null) && ($k['client_secret'] ?? null));
        }
        // Tanpa konteks toko, kesiapan env tidak diklaim ke siapa pun.
        return false;
    }
    public function redirectDrive(): string {
        return config('services.google_drive.redirect') ?: url('/sambungan/drive/callback');
    }
    /**
     * Simpan client ID dan secret OAuth Google per toko terenkripsi.
     * Mengganti client membatalkan token OAuth lama karena refresh token
     * terikat client penerbitnya, jadi pemilik menghubungkan Google lagi.
     * Secret tidak pernah ditampilkan ulang.
     */
    public function simpanKredensialDrive(SambunganToko $s, ?string $clientId, ?string $clientSecret): array {
        $lama = $s->kredensialTerenkripsi();
        $clientId = trim((string) $clientId) ?: ($lama['client_id'] ?? '');
        $clientSecret = trim((string) $clientSecret) ?: ($lama['client_secret'] ?? '');
        if (! preg_match('/^[A-Za-z0-9._-]+\.apps\.googleusercontent\.com$/', $clientId) || $clientSecret === '') {
            $pesan = 'Isi client ID OAuth berakhiran .apps.googleusercontent.com dan client secret dari Google Cloud Console.';
            $this->jurnal($s, 'hubungkan_drive', 'gagal', $pesan);
            return ['ok' => false, 'pesan' => $pesan];
        }
        $berubah = ($lama['client_id'] ?? null) !== $clientId || ($lama['client_secret'] ?? null) !== $clientSecret;
        $pengaturan = $s->pengaturan ?? [];
        unset($pengaturan['env_dimatikan']);
        $pengaturan['drive_client_id_akhir'] = substr(strstr($clientId, '.', true) ?: $clientId, -6);
        $data = ['kredensial_encrypted' => Crypt::encryptString(json_encode([
                'client_id' => $clientId, 'client_secret' => $clientSecret])),
            'pengaturan' => $pengaturan];
        if ($berubah && $s->token_encrypted) {
            $data['token_encrypted'] = null;
            $data['external_label'] = null;
            $data['terhubung_pada'] = null;
        }
        if ($s->status !== 'terhubung' || ($berubah && $s->token_encrypted)) {
            $data['status'] = 'menunggu_oauth';
        }
        $s->update($data);
        $this->jurnal($s, 'hubungkan_drive', 'ok',
            'Client OAuth Google tersimpan terenkripsi dan tidak ditampilkan ulang. Tinggal menekan Hubungkan Google.');
        return ['ok' => true, 'pesan' => 'Client OAuth Google tersimpan terenkripsi. '
            . 'Pastikan Authorized redirect URI di Google Cloud persis ' . $this->redirectDrive()
            . ', lalu tekan Hubungkan Google.'];
    }
    public function simpanPilihanDrive(SambunganToko $s, string $lingkup, ?string $folderNama, ?string $folderId): array {
        // OAuth publik hanya memakai drive.file. Akses semua folder butuh
        // drive.readonly yang sensitif dan verifikasi Google, jadi tidak ditawarkan.
        $lingkup = 'folder';
        $s->update(['lingkup' => $lingkup,
            'folder_nama' => $folderNama ?: null,
            'folder_id' => $folderId ?: null]);
        $label = 'berkas yang dibuat atau dibuka LapakPilot' . ($folderNama ? ' di folder ' . $folderNama : '');
        if (! $this->driveOauthSiap($s) && $s->status !== 'terhubung') {
            $s->update(['status' => 'persiapan']);
            $pesan = 'Pilihan akses ' . $label . ' tersimpan. Isi client ID dan secret OAuth Google di panel Google Drive, Drive belum terhubung.';
            $this->jurnal($s, 'pilihan_folder', 'persiapan', $pesan);
            return ['ok' => false, 'pesan' => $pesan];
        }
        $pesan = 'Pilihan akses ' . $label . ' tersimpan.';
        $this->jurnal($s, 'pilihan_folder', 'ok', $pesan);
        return ['ok' => true, 'pesan' => $pesan];
    }
    public function urlOauthDrive(SambunganToko $s, string $state): ?string {
        if (! $this->driveOauthSiap($s)) return null;
        if ($s->lingkup === 'semua') $s->update(['lingkup' => 'folder']);
        $scope = 'https://www.googleapis.com/auth/drive.file';
        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
            'client_id' => $this->kredensialDrive($s)['client_id'],
            'redirect_uri' => $this->redirectDrive(),
            'response_type' => 'code', 'scope' => $scope,
            'access_type' => 'offline', 'prompt' => 'consent', 'state' => $state,
        ]);
    }
    public function selesaikanOauthDrive(SambunganToko $s, string $code): array {
        if (! $this->driveOauthSiap($s)) return ['ok' => false, 'pesan' => 'Isi client ID dan secret OAuth Google di panel Google Drive dulu.'];
        $kredensial = $this->kredensialDrive($s);
        try {
            $res = Http::timeout(10)->asForm()->post('https://oauth2.googleapis.com/token', [
                'client_id' => $kredensial['client_id'],
                'client_secret' => $kredensial['client_secret'],
                'code' => $code, 'grant_type' => 'authorization_code',
                'redirect_uri' => $this->redirectDrive(),
            ]);
            if (! $res->successful() || ! $res->json('access_token')) throw new \RuntimeException('Google HTTP ' . $res->status());
            $token = $res->json();
            $scope = trim((string) ($token['scope'] ?? ''));
            if ($scope !== '' && $scope !== 'https://www.googleapis.com/auth/drive.file') {
                throw new \RuntimeException('Scope OAuth Google bukan drive.file');
            }
            $token['expires_at'] = time() + (int) ($token['expires_in'] ?? 3600);
            $label = 'Akun Google';
            $s->update(['status' => 'terhubung', 'external_label' => $label,
                'token_encrypted' => Crypt::encryptString(json_encode($token)), 'terhubung_pada' => now()]);
            $this->jurnal($s, 'terhubung', 'ok', 'Google Drive terhubung lewat OAuth, token tersimpan terenkripsi dan tidak ditampilkan.');
            return ['ok' => true, 'pesan' => 'Google Drive terhubung.'];
        } catch (\Throwable $e) {
            $this->jurnal($s, 'terhubung', 'gagal', 'OAuth Google Drive gagal, coba hubungkan lagi.');
            return ['ok' => false, 'pesan' => 'OAuth Google Drive gagal, coba hubungkan lagi.'];
        }
    }
    /** Access token Drive yang masih segar; refresh memakai client per toko. */
    public function tokenDriveSegar(SambunganToko $s): ?string {
        $token = $s->tokenDrive() ?? [];
        if (! empty($token['access_token']) && (empty($token['expires_at']) || $token['expires_at'] > time() + 60)) {
            return $token['access_token'];
        }
        $kredensial = $this->kredensialDrive($s);
        if (empty($token['refresh_token']) || empty($kredensial['client_id']) || empty($kredensial['client_secret'])) {
            return $token['access_token'] ?? null;
        }
        try {
            $res = Http::timeout(10)->asForm()->post('https://oauth2.googleapis.com/token', [
                'client_id' => $kredensial['client_id'], 'client_secret' => $kredensial['client_secret'],
                'refresh_token' => $token['refresh_token'], 'grant_type' => 'refresh_token',
            ]);
            if (! $res->successful() || ! $res->json('access_token')) return null;
            $token['access_token'] = $res->json('access_token');
            $token['expires_at'] = time() + (int) ($res->json('expires_in') ?: 3600);
            $s->update(['token_encrypted' => Crypt::encryptString(json_encode($token))]);
            return $token['access_token'];
        } catch (\Throwable) { return null; }
    }
    public function ujiDrive(SambunganToko $s, bool $uji = true): array {
        $aksi = $uji ? 'uji_akses' : 'akses_drive';
        if ($s->status !== 'terhubung' || ! ($s->tokenDrive()['access_token'] ?? null)) {
            $pesan = $this->driveOauthSiap($s)
                ? 'Google Drive belum terhubung, tekan Hubungkan Google dan selesaikan OAuth dulu. Belum ada berkas yang dibaca.'
                : 'Isi client ID dan secret OAuth Google di panel Google Drive dulu. Drive belum terhubung dan belum ada berkas yang dibaca.';
            $this->jurnal($s, $aksi, 'persiapan', $pesan);
            return ['ok' => false, 'demo' => true, 'pesan' => $pesan];
        }
        try {
            $params = ['pageSize' => 1, 'fields' => 'files(id,name)'];
            if ($s->folder_id) $params['q'] = "'" . $s->folder_id . "' in parents and trashed = false";
            $akses = $this->tokenDriveSegar($s);
            if (! $akses) throw new \RuntimeException('Token Drive kedaluwarsa dan refresh gagal');
            $res = Http::timeout(10)->withToken($akses)
                ->get('https://www.googleapis.com/drive/v3/files', $params);
            if (! $res->successful()) throw new \RuntimeException('Drive HTTP ' . $res->status());
            $s->update(['terakhir_uji_pada' => now()]);
            $pesan = 'Akses Drive terverifikasi untuk berkas yang dibuat atau dibuka LapakPilot' . ($s->folder_nama ? ' di folder ' . $s->folder_nama : '') . '.';
            $this->jurnal($s, $aksi, 'ok', $pesan);
            return ['ok' => true, 'pesan' => $pesan];
        } catch (\Throwable $e) {
            $this->jurnal($s, $aksi, 'gagal', 'Akses Drive gagal, hubungkan ulang OAuth.');
            return ['ok' => false, 'pesan' => 'Akses Drive gagal, hubungkan ulang OAuth.'];
        }
    }
    public function teksRingkasan(Store $store): string {
        $pesanan = Order::where('store_id', $store->id)->count();
        $omzet = \App\Support\OmzetSah::totalQuery(Order::where('store_id', $store->id));
        $antrean = Approval::where('store_id', $store->id)->where('status', 'pending')->count();
        return "Ringkasan {$store->name}\nPesanan: {$pesanan}\nOmzet sah (dibayar sampai selesai): Rp" . number_format($omzet, 0, ',', '.') . "\nAntrean persetujuan: {$antrean}";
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
            'aksi' => $aksi, 'status' => $status, 'pesan' => self::pesanAman($pesan), 'context' => $context ?: null]);
    }

    /**
     * Kesiapan integrasi di sisi server untuk UI pemilik.
     * Hanya status dan panduan umum yang dikembalikan. Nama variabel
     * konfigurasi dan nilai secret tidak pernah masuk data tampilan.
     */
    public function kesiapanServer(?Store $store = null): array {
        $cek = function (string $nama, bool $siap, string $catatanSiap, string $catatanBelum, string $panduan) {
            return ['nama' => $nama, 'siap' => $siap,
                'status' => $siap ? 'Siap' : 'Belum terhubung',
                'catatan' => $siap ? $catatanSiap : $catatanBelum,
                'panduan' => $siap ? null : $panduan];
        };
        $semua = $store ? $this->semua($store) : null;
        $telegramSiap = $semua ? $this->telegramSiap($semua['telegram']) : false;
        $whatsapp = $semua['whatsapp'] ?? null;
        $whatsappMode = $whatsapp ? $this->whatsappMode($whatsapp) : 'taut';
        $whatsappTaut = $whatsapp ? app(WhatsappTautService::class)->payloadPenjual($whatsapp->store) : null;
        $whatsappSiap = $whatsapp ? ($whatsappMode === 'taut'
            ? $this->whatsappTautSiap($whatsapp) : $this->whatsappSiap($whatsapp)) : false;
        $whatsappCatatan = $whatsappMode === 'taut'
            ? ($whatsappTaut['status'] === 'terhubung'
                ? 'Perangkat tertaut nomor tumbal terhubung. Jalur tidak resmi, risiko batas atau blokir tetap ada.'
                : 'Perangkat tertaut: ' . $whatsappTaut['label'] . ($whatsappTaut['worker_online'] ? '.' : ', worker offline.'))
            : match ($whatsapp?->status) {
                'terhubung' => 'WhatsApp Business terhubung, notifikasi ke nomor pemilik aktif sesuai saklar.',
                'menunggu_webhook' => 'Kredensial Meta terverifikasi. Pasang Callback URL dan Verify token di Meta.',
                'menunggu_chat' => 'Webhook Meta terpasang. Buat kode lalu kirim dari nomor pemilik ke nomor bisnis.',
                default => 'WhatsApp Business belum aktif, belum ada pesan terkirim.',
            };
        $drive = $semua['drive'] ?? null;
        $driveSiap = $drive ? $this->driveOauthSiap($drive) : $this->driveOauthSiap();
        $driveCatatan = $drive?->status === 'terhubung'
            ? 'Google Drive terhubung dengan scope drive.file. Folder bersama diatur lewat Nara.'
            : ($driveSiap ? 'Client OAuth Google tersimpan. Tekan Hubungkan Google di panel Google Drive.'
                : 'Google Drive belum terhubung dan belum ada berkas dibaca.');
        return [
            'telegram' => $cek('Telegram', $telegramSiap,
                'Bot siap menerima perintah pemilik.',
                'Bot belum aktif, kiriman dari luar ditolak.',
                'Panduan pemilik: tempel token bot dari BotFather di panel Telegram.'),
            'discord' => $cek('Discord', $semua ? ($this->discordBotSiap($semua['discord']) || (bool) $semua['discord']->webhook_url_encrypted) : false,
                $semua && $this->discordBotSiap($semua['discord'])
                    ? 'Bot Discord siap command DM pemilik, webhook channel opsional.'
                    : 'Webhook Discord siap notifikasi channel. Bot API opsional untuk command dan tombol privat.',
                'Discord belum aktif, command dan notifikasi belum terkirim.',
                'Panduan pemilik: tempel webhook channel, atau application ID, public key, dan bot token di panel Discord.'),
            'whatsapp' => $cek('WhatsApp', $whatsappSiap,
                $whatsappCatatan,
                'WhatsApp belum aktif, belum ada pesan terkirim.',
                'Panduan pemilik: pilih Perangkat tertaut nomor tumbal untuk QR, atau Business API resmi lalu isi phone number ID, access token, app secret, dan verify token Meta di panel WhatsApp.'),
            'email' => $cek('Email', $store ? $this->emailSiap($semua['email']) : $this->pengirimEmailAktif(),
                'Pengirim email toko aktif, uji kirim tersedia di panel Email.',
                'Isi SMTP provider langsung di panel Email. Sebelum itu email belum terkirim.',
                'Panduan pemilik: isi SMTP provider langsung di panel Email.'),
            'drive' => $cek('Google Drive', $driveSiap,
                $driveCatatan,
                'Google Drive belum terhubung dan belum ada berkas dibaca.',
                'Panduan pemilik: isi client ID dan secret OAuth Google di panel Google Drive, lalu tekan Hubungkan Google.'),
            'aws' => $cek('Penyimpanan berkas', (bool) (config('filesystems.disks.s3.key')
                && config('filesystems.disks.s3.secret') && config('filesystems.disks.s3.bucket')),
                'Penyimpanan berkas jarak jauh siap.',
                'Berkas tetap di penyimpanan lokal server.',
                'Panduan pemilik: lengkapi pengaturan penyimpanan berkas di dashboard hosting bila ingin memakai penyimpanan jarak jauh.'),
        ];
    }

}
