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
use Illuminate\Support\Str;
class SambunganService {
    public const CHANNEL = ['telegram', 'discord', 'whatsapp'];
    public function semua(Store $store) {
        foreach (self::CHANNEL as $channel) {
            SambunganToko::firstOrCreate(['store_id' => $store->id, 'channel' => $channel],
                ['status' => $channel === 'whatsapp' ? 'demo' : 'belum']);
        }
        return SambunganToko::where('store_id', $store->id)->orderByRaw("CASE channel WHEN 'telegram' THEN 1 WHEN 'discord' THEN 2 ELSE 3 END")->get()->keyBy('channel');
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
        $s->update(['status' => $s->channel === 'whatsapp' ? 'demo' : 'terputus', 'external_id' => null,
            'external_label' => null, 'webhook_url_encrypted' => null, 'kode_hash' => null, 'kode_kedaluwarsa_at' => null]);
        $this->jurnal($s, 'diputuskan', 'ok', 'Sambungan diputuskan pemilik, rahasia webhook dihapus.');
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
            if ($s->channel === 'discord') {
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
        return ['ok' => true, 'pesan' => 'Pesan uji terkirim ke ' . ucfirst($s->channel) . '.'];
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
