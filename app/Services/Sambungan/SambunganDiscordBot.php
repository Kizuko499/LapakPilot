<?php
namespace App\Services\Sambungan;

use App\Models\Approval;
use App\Models\SambunganToko;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * Discord Bot API di samping webhook channel.
 *
 * Webhook hanya bisa mengirim ke channel dan tidak bisa menerima command.
 * Bot API dipakai untuk slash command DM pemilik, tombol persetujuan
 * privat, notifikasi DM, dan file rekap. Token bot, application ID, dan
 * public key disimpan terenkripsi per toko dan tidak ditampilkan ulang.
 */
trait SambunganDiscordBot {
    public function kredensialDiscordBot(SambunganToko $s): array {
        if ($s->channel !== 'discord') return [];
        $k = $s->kredensialTerenkripsi();
        return (($k['jenis'] ?? null) === 'discord_bot') ? $k : [];
    }

    public function discordBotSiap(SambunganToko $s): bool {
        $k = $this->kredensialDiscordBot($s);
        return (bool) (($k['application_id'] ?? null) && ($k['public_key'] ?? null)
            && ($k['bot_token'] ?? null));
    }

    public function tautanUndangDiscord(SambunganToko $s): ?string {
        $appId = (string) ($this->kredensialDiscordBot($s)['application_id'] ?? '');
        if (! preg_match('/^\d{5,30}$/', $appId)) return null;
        return 'https://discord.com/oauth2/authorize?client_id=' . $appId
            . '&scope=bot%20applications.commands&permissions=0';
    }

    public function endpointDiscord(): string {
        return rtrim((string) config('app.url'), '/') . '/api/webhook/discord';
    }

    /** Slash tampil saat ketik / di guild dan DM bot, data hanya DM pemilik. */
    public function definisiCommandDiscord(): array {
        $periode = [
            'name' => 'periode', 'description' => 'hari, minggu, atau bulan',
            'type' => 3, 'required' => false,
            'choices' => [
                ['name' => 'Hari ini', 'value' => 'hari'],
                ['name' => '7 hari', 'value' => 'minggu'],
                ['name' => '30 hari', 'value' => 'bulan'],
            ],
        ];
        $opsi = [
            'hubung' => [['name' => 'kode', 'description' => 'kode sekali pakai dari LapakPilot',
                'type' => 3, 'required' => true]],
            'pesanan' => [['name' => 'id', 'description' => 'ID pesanan, kosongkan untuk terbaru',
                'type' => 4, 'required' => false]],
            'stok' => [['name' => 'nama', 'description' => 'nama produk, kosongkan untuk stok menipis',
                'type' => 3, 'required' => false]],
            'produk' => [['name' => 'nama', 'description' => 'nama produk yang dicari',
                'type' => 3, 'required' => false]],
            'rekap' => [$periode],
            'rekapfile' => [$periode],
            'omzet' => [$periode],
            'file' => [['name' => 'jenis', 'description' => 'rekap, stok, atau pesanan',
                'type' => 3, 'required' => false, 'choices' => [
                    ['name' => 'Rekap minggu', 'value' => 'rekap minggu'],
                    ['name' => 'Stok katalog', 'value' => 'stok'],
                    ['name' => 'Pesanan terbaru', 'value' => 'pesanan'],
                ]]],
            'setujui' => [['name' => 'id', 'description' => 'ID antrean persetujuan',
                'type' => 4, 'required' => false]],
            'tolak' => [['name' => 'id', 'description' => 'ID antrean persetujuan',
                'type' => 4, 'required' => false]],
            'nara' => [['name' => 'pertanyaan', 'description' => 'pertanyaan untuk Nara',
                'type' => 3, 'required' => true]],
        ];
        $deskripsi = ['hubung' => 'Hubungkan akun Discord pemilik']
            + collect(PerintahPemilik::DAFTAR)
                ->map(fn ($ket) => mb_strtoupper(mb_substr($ket, 0, 1)) . mb_substr($ket, 1))->all();
        return collect($deskripsi)->map(fn ($ket, $nama) => [
            'name' => $nama,
            'description' => mb_substr($ket, 0, 100),
            'type' => 1,
            // 0 guild agar daftar muncul saat ketik /, 1 DM bot untuk data.
            // Handler menolak guild secara ephemeral, guild hanya notifikasi.
            'contexts' => [0, 1],
            'integration_types' => [0],
            'options' => $opsi[$nama] ?? [],
        ])->values()->all();
    }

    /**
     * Uji token ke Discord, daftarkan slash command, lalu simpan
     * terenkripsi. Guild ID opsional membuat command langsung tersedia di
     * server itu, tetapi command tetap hanya sah lewat DM pemilik.
     */
    public function hubungkanDiscordBot(SambunganToko $s, array $data): array {
        $lama = $this->kredensialDiscordBot($s);
        $appId = trim((string) ($data['application_id'] ?? '')) ?: (string) ($lama['application_id'] ?? '');
        $publicKey = strtolower(trim((string) ($data['public_key'] ?? '')))
            ?: (string) ($lama['public_key'] ?? '');
        $token = trim((string) ($data['bot_token'] ?? '')) ?: (string) ($lama['bot_token'] ?? '');
        $guildId = trim((string) ($data['guild_id'] ?? '')) ?: (string) ($lama['guild_id'] ?? '');
        if (! preg_match('/^\d{5,30}$/', $appId)
            || ! preg_match('/^[a-f0-9]{64}$/', $publicKey)
            || strlen($token) < 20
            || ($guildId !== '' && ! preg_match('/^\d{5,30}$/', $guildId))) {
            $pesan = 'Application ID, public key, bot token, atau guild ID Discord belum sah.';
            $this->jurnal($s, 'hubungkan_discord_bot', 'gagal', $pesan);
            return ['ok' => false, 'pesan' => $pesan];
        }
        try {
            $me = Http::timeout(10)->acceptJson()
                ->withHeaders(['Authorization' => 'Bot ' . $token])
                ->get('https://discord.com/api/v10/users/@me');
            if (! $me->successful() || ! $me->json('id')) {
                $pesan = 'Bot token ditolak Discord, bot belum terhubung dan kredensial tidak disimpan.';
                $this->jurnal($s, 'hubungkan_discord_bot', 'gagal', $pesan);
                return ['ok' => false, 'pesan' => $pesan];
            }
            $daftar = $this->daftarkanCommandDiscord($appId, $token, $guildId);
            if (! $daftar['ok']) {
                $this->jurnal($s, 'hubungkan_discord_bot', 'gagal', $daftar['pesan']);
                return $daftar;
            }
            $pengaturan = $s->pengaturan ?? [];
            unset($pengaturan['env_dimatikan']);
            $pengaturan['discord_bot_username'] = (string) ($me->json('username') ?? 'bot');
            $pengaturan['discord_application_id_akhir'] = substr($appId, -4);
            $pengaturan['discord_command_terdaftar'] = true;
            $pengaturan['discord_command_jumlah'] = count($this->definisiCommandDiscord());
            $pengaturan['discord_guild_id_akhir'] = $guildId !== '' ? substr($guildId, -4) : null;
            $status = ($s->external_id || $s->webhook_url_encrypted) ? 'terhubung' : 'menunggu_chat';
            $s->update([
                'status' => $status,
                'kredensial_encrypted' => Crypt::encryptString(json_encode([
                    'jenis' => 'discord_bot', 'application_id' => $appId,
                    'public_key' => $publicKey, 'bot_token' => $token,
                    'guild_id' => $guildId !== '' ? $guildId : null,
                ])),
                'pengaturan' => $pengaturan,
                'terakhir_uji_pada' => now(),
            ]);
            $this->jurnal($s, 'hubungkan_discord_bot', 'ok',
                'Bot Discord terverifikasi, slash command DM terdaftar, kredensial tersimpan terenkripsi.');
            return ['ok' => true, 'pesan' => 'Bot Discord terverifikasi dan slash command terdaftar. '
                . 'Pasang Interactions Endpoint URL dari panel ini di Discord Developer Portal, '
                . 'lalu buat kode dan kirim /hubung KODE lewat DM bot.'];
        } catch (\Throwable) {
            $pesan = 'Gagal menghubungi Discord, bot belum terhubung dan kredensial baru tidak disimpan.';
            $this->jurnal($s, 'hubungkan_discord_bot', 'gagal', $pesan);
            return ['ok' => false, 'pesan' => $pesan];
        }
    }

    /** Global untuk DM, guild opsional agar / langsung muncul di server. */
    public function daftarkanCommandDiscord(string $appId, string $token, string $guildId = ''): array {
        $definisi = $this->definisiCommandDiscord();
        $global = Http::timeout(15)->acceptJson()
            ->withHeaders(['Authorization' => 'Bot ' . $token])
            ->put('https://discord.com/api/v10/applications/' . $appId . '/commands', $definisi);
        if (! $global->successful()) {
            return ['ok' => false, 'pesan' => 'Discord menolak pendaftaran slash command global (HTTP '
                . $global->status() . '). Periksa application ID dan izin bot.'];
        }
        if ($guildId !== '') {
            $guild = collect($definisi)->map(fn ($c) => collect($c)
                ->except(['contexts', 'integration_types'])->all())->all();
            $res = Http::timeout(15)->acceptJson()
                ->withHeaders(['Authorization' => 'Bot ' . $token])
                ->put('https://discord.com/api/v10/applications/' . $appId
                    . '/guilds/' . $guildId . '/commands', $guild);
            if (! $res->successful()) {
                return ['ok' => false, 'pesan' => 'Slash global terdaftar, tetapi Discord menolak command guild (HTTP '
                    . $res->status() . '). Periksa guild ID dan pastikan bot sudah masuk server dengan scope applications.commands.'];
            }
        }
        return ['ok' => true, 'pesan' => count($definisi) . ' slash command Discord terdaftar.'];
    }

    /** Sinkron ulang tanpa isi token lagi, memakai kredensial tersimpan. */
    public function sinkronCommandDiscord(SambunganToko $s): array {
        $k = $this->kredensialDiscordBot($s);
        if (! $this->discordBotSiap($s)) {
            return ['ok' => false, 'pesan' => 'Bot Discord belum terhubung. Isi application ID, public key, dan bot token di panel Discord dulu.'];
        }
        try {
            $hasil = $this->daftarkanCommandDiscord((string) $k['application_id'],
                (string) $k['bot_token'], (string) ($k['guild_id'] ?? ''));
            if ($hasil['ok']) {
                $pengaturan = $s->pengaturan ?? [];
                $pengaturan['discord_command_terdaftar'] = true;
                $pengaturan['discord_command_jumlah'] = count($this->definisiCommandDiscord());
                $s->update(['pengaturan' => $pengaturan, 'terakhir_uji_pada' => now()]);
                $hasil['pesan'] .= ' Ketik / di DM bot atau server, daftar lengkap langsung muncul. Data toko hanya dijawab lewat DM pemilik.';
            }
            $this->jurnal($s, 'sinkron_command_discord', $hasil['ok'] ? 'ok' : 'gagal', $hasil['pesan']);
            return $hasil;
        } catch (\Throwable) {
            $pesan = 'Gagal menghubungi Discord, daftar slash command belum disinkronkan.';
            $this->jurnal($s, 'sinkron_command_discord', 'gagal', $pesan);
            return ['ok' => false, 'pesan' => $pesan];
        }
    }

    public function sambunganDiscordDariApplication(string $applicationId): ?SambunganToko {
        if (! preg_match('/^\d{5,30}$/', $applicationId)) return null;
        foreach (SambunganToko::with('store')->where('channel', 'discord')->get() as $s) {
            if (hash_equals((string) ($this->kredensialDiscordBot($s)['application_id'] ?? ''), $applicationId)) {
                return $s;
            }
        }
        return null;
    }

    /** Verifikasi Ed25519 Discord, fail closed bila kunci tidak sah. */
    public function tandaTanganDiscordSah(SambunganToko $s, string $tanda, string $waktu, string $isiMentah): bool {
        $publicKey = (string) ($this->kredensialDiscordBot($s)['public_key'] ?? '');
        // Timestamp wajib segar: tanda tangan sah yang tertangkap tidak
        // boleh diputar ulang selamanya untuk command atau tombol lama.
        if (! preg_match('/^[a-f0-9]{128}$/i', $tanda)
            || ! preg_match('/^[a-f0-9]{64}$/i', $publicKey)
            || ! ctype_digit($waktu) || abs(time() - (int) $waktu) > 300
            || $isiMentah === '') return false;
        try {
            if (function_exists('sodium_crypto_sign_verify_detached')) {
                return sodium_crypto_sign_verify_detached(
                    hex2bin($tanda), $waktu . $isiMentah, hex2bin($publicKey));
            }
            // Cadangan OpenSSL untuk server tanpa ekstensi sodium:
            // SPKI Ed25519 adalah awalan DER tetap plus kunci publik mentah.
            $der = hex2bin('302a300506032b6570032100') . hex2bin($publicKey);
            $pem = "-----BEGIN PUBLIC KEY-----\n"
                . chunk_split(base64_encode($der), 64, "\n")
                . "-----END PUBLIC KEY-----\n";
            return openssl_verify($waktu . $isiMentah, hex2bin($tanda), $pem, 0) === 1;
        } catch (\Throwable) {
            return false;
        }
    }

    private function headerDiscordBot(SambunganToko $s): ?array {
        $token = (string) ($this->kredensialDiscordBot($s)['bot_token'] ?? '');
        return $token !== '' ? ['Authorization' => 'Bot ' . $token] : null;
    }

    /** Kirim DM privat ke pemilik terhubung, tombol persetujuan bila ada. */
    public function kirimDiscordBotDm(SambunganToko $s, string $teks,
        ?Approval $approval = null, ?array $file = null): array {
        $header = $this->headerDiscordBot($s);
        if (! $header || ! $s->external_id) {
            return ['ok' => false, 'pesan' => 'Bot Discord atau akun pemilik belum terhubung.'];
        }
        try {
            $dm = Http::timeout(10)->acceptJson()->withHeaders($header)
                ->post('https://discord.com/api/v10/users/@me/channels',
                    ['recipient_id' => (string) $s->external_id]);
            $channelId = (string) ($dm->json('id') ?? '');
            if (! $dm->successful() || $channelId === '') {
                return ['ok' => false, 'pesan' => 'Discord belum membuka DM pemilik.'];
            }
            $payload = [
                'content' => mb_substr($teks, 0, 1900),
                'allowed_mentions' => ['parse' => []],
            ];
            if ($approval) {
                $payload['components'] = [[
                    'type' => 1,
                    'components' => [
                        ['type' => 2, 'style' => 3, 'label' => 'Setujui',
                            'custom_id' => 'setuju:' . $approval->id],
                        ['type' => 2, 'style' => 4, 'label' => 'Tolak',
                            'custom_id' => 'tolak:' . $approval->id],
                    ],
                ]];
            }
            $url = 'https://discord.com/api/v10/channels/' . $channelId . '/messages';
            if ($file) {
                $res = Http::timeout(20)->withHeaders($header)
                    ->attach('files[0]', $file['isi'], $file['nama'], ['Content-Type' => $file['mime']])
                    ->post($url, ['payload_json' => json_encode($payload)]);
            } else {
                $res = Http::timeout(10)->acceptJson()->withHeaders($header)->post($url, $payload);
            }
            return $res->successful()
                ? ['ok' => true, 'pesan' => 'Pesan terkirim ke DM Discord pemilik.']
                : ['ok' => false, 'pesan' => 'Discord menolak DM pemilik (HTTP ' . $res->status() . ').'];
        } catch (\Throwable) {
            return ['ok' => false, 'pesan' => 'Gagal menghubungi Discord, DM belum terkirim.'];
        }
    }

    /** File command pemilik ke Telegram atau Discord, tanpa URL publik. */
    public function kirimFilePemilik(SambunganToko $s, array $file, bool $paksaResmi = false): array {
        try {
            if ($s->channel === 'telegram') {
                $token = $this->tokenTelegram($s);
                if (! $token || ! $s->external_id) {
                    return ['ok' => false, 'pesan' => 'Bot Telegram belum terhubung.'];
                }
                $res = Http::timeout(20)
                    ->attach('document', $file['isi'], $file['nama'], ['Content-Type' => $file['mime']])
                    ->post('https://api.telegram.org/bot' . $token . '/sendDocument', [
                        'chat_id' => $s->external_id,
                        'caption' => mb_substr($file['caption'], 0, 1000),
                    ]);
                return $res->successful()
                    ? ['ok' => true, 'pesan' => 'File rekap terkirim ke Telegram pemilik.']
                    : ['ok' => false, 'pesan' => 'Telegram menolak file rekap.'];
            }
            if ($s->channel === 'whatsapp') {
                if (! $paksaResmi && $this->whatsappMode($s) === 'taut') {
                    return app(WhatsappTautService::class)->antre($s, $file['caption'], $file);
                }
                $k = $this->kredensialWhatsapp($s);
                if (! $this->whatsappSiap($s) || ! $s->external_id) {
                    return ['ok' => false, 'pesan' => 'WhatsApp Business belum terhubung.'];
                }
                $unggah = Http::timeout(20)->withToken($k['access_token'])
                    ->attach('file', $file['isi'], $file['nama'], ['Content-Type' => $file['mime']])
                    ->post('https://graph.facebook.com/v23.0/' . rawurlencode($k['phone_number_id']) . '/media', [
                        'messaging_product' => 'whatsapp', 'type' => $file['mime'],
                    ]);
                $mediaId = $unggah->json('id');
                if (! $unggah->successful() || ! $mediaId) {
                    return ['ok' => false, 'pesan' => 'Meta menolak unggahan file rekap WhatsApp.'];
                }
                $res = Http::timeout(20)->withToken($k['access_token'])
                    ->post('https://graph.facebook.com/v23.0/' . rawurlencode($k['phone_number_id']) . '/messages', [
                        'messaging_product' => 'whatsapp', 'recipient_type' => 'individual',
                        'to' => preg_replace('/\D+/', '', $s->external_id), 'type' => 'document',
                        'document' => ['id' => $mediaId, 'filename' => $file['nama'],
                            'caption' => mb_substr($file['caption'], 0, 1000)],
                    ]);
                return $res->successful() && $res->json('messages.0.id')
                    ? ['ok' => true, 'pesan' => 'File rekap terkirim ke WhatsApp pemilik.']
                    : ['ok' => false, 'pesan' => 'Meta menolak file rekap WhatsApp.'];
            }
            if ($s->channel === 'discord') {
                if ($this->discordBotSiap($s) && $s->external_id) {
                    return $this->kirimDiscordBotDm($s, $file['caption'], null, $file);
                }
                $url = $this->urlWebhookDiscordBersih((string) $s->webhookUrl());
                if (! $url) return ['ok' => false, 'pesan' => 'Discord belum terhubung.'];
                $res = Http::timeout(20)
                    ->attach('files[0]', $file['isi'], $file['nama'], ['Content-Type' => $file['mime']])
                    ->post($url . '?wait=true', ['payload_json' => json_encode([
                        'username' => 'LapakPilot',
                        'content' => mb_substr($file['caption'], 0, 1900),
                        'allowed_mentions' => ['parse' => []],
                    ])]);
                return $res->successful()
                    ? ['ok' => true, 'pesan' => 'File rekap terkirim ke Discord.']
                    : ['ok' => false, 'pesan' => 'Discord menolak file rekap.'];
            }
        } catch (\Throwable) {
            return ['ok' => false, 'pesan' => 'Gagal mengirim file rekap.'];
        }
        return ['ok' => false, 'pesan' => 'Kanal ini tidak mendukung file command.'];
    }
}
