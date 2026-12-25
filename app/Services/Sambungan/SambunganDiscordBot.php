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

    public function endpointDiscord(): string {
        return rtrim((string) config('app.url'), '/') . '/api/webhook/discord';
    }

    /** Definisi slash command DM saja, konteks 1 adalah Bot DM. */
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
            'nara' => [['name' => 'pertanyaan', 'description' => 'pertanyaan untuk Nara',
                'type' => 3, 'required' => true]],
        ];
        $deskripsi = PerintahPemilik::DAFTAR + ['hubung' => 'hubungkan akun Discord pemilik'];
        return collect($deskripsi)->map(fn ($ket, $nama) => [
            'name' => $nama,
            'description' => mb_substr($ket, 0, 100),
            'type' => 1,
            'contexts' => [1],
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
            $urlCommand = 'https://discord.com/api/v10/applications/' . $appId
                . ($guildId !== '' ? '/guilds/' . $guildId : '') . '/commands';
            $daftar = Http::timeout(15)->acceptJson()
                ->withHeaders(['Authorization' => 'Bot ' . $token])
                ->put($urlCommand, $this->definisiCommandDiscord());
            if (! $daftar->successful()) {
                $pesan = 'Discord menolak pendaftaran slash command (HTTP ' . $daftar->status()
                    . '). Periksa application ID, guild ID, dan izin bot.';
                $this->jurnal($s, 'hubungkan_discord_bot', 'gagal', $pesan);
                return ['ok' => false, 'pesan' => $pesan];
            }
            $pengaturan = $s->pengaturan ?? [];
            unset($pengaturan['env_dimatikan']);
            $pengaturan['discord_bot_username'] = (string) ($me->json('username') ?? 'bot');
            $pengaturan['discord_application_id_akhir'] = substr($appId, -4);
            $pengaturan['discord_command_terdaftar'] = true;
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

    public function sambunganDiscordDariApplication(string $applicationId): ?SambunganToko {
        if (! preg_match('/^\d{5,30}$/', $applicationId)) return null;
        foreach (SambunganToko::with('store')->where('channel', 'discord')->get() as $s) {
            if (hash_equals((string) ($this->kredensialDiscordBot($s)['application_id'] ?? ''), $applicationId)) {
                return $s;
            }
        }
        return null;
    }

    /** Verifikasi Ed25519 Discord, fail closed bila sodium atau kunci tidak sah. */
    public function tandaTanganDiscordSah(SambunganToko $s, string $tanda, string $waktu, string $isiMentah): bool {
        $publicKey = (string) ($this->kredensialDiscordBot($s)['public_key'] ?? '');
        if (! function_exists('sodium_crypto_sign_verify_detached')
            || ! preg_match('/^[a-f0-9]{128}$/i', $tanda)
            || ! preg_match('/^[a-f0-9]{64}$/i', $publicKey)
            || $waktu === '' || $isiMentah === '') return false;
        try {
            return sodium_crypto_sign_verify_detached(
                hex2bin($tanda), $waktu . $isiMentah, hex2bin($publicKey));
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
