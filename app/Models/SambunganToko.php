<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
class SambunganToko extends Model {
    protected $table = 'sambungan_toko';
    protected $fillable = ['store_id','channel','status','external_id','external_label','webhook_url_encrypted','notifikasi_aktif','jam_tenang_mulai','jam_tenang_selesai','kode_hash','kode_kedaluwarsa_at','terhubung_pada','terakhir_uji_pada','pengaturan','token_encrypted','kredensial_encrypted','lingkup','folder_id','folder_nama'];
    protected $hidden = ['webhook_url_encrypted','kode_hash','token_encrypted','kredensial_encrypted'];
    protected $casts = ['notifikasi_aktif' => 'boolean', 'kode_kedaluwarsa_at' => 'datetime', 'terhubung_pada' => 'datetime', 'terakhir_uji_pada' => 'datetime', 'pengaturan' => 'array'];
    public function store() { return $this->belongsTo(Store::class); }
    public function jurnal() { return $this->hasMany(JurnalSambungan::class, 'sambungan_id'); }
    public function webhookUrl(): ?string {
        if (! $this->webhook_url_encrypted) return null;
        try { return Crypt::decryptString($this->webhook_url_encrypted); } catch (\Throwable) { return null; }
    }
    public function webhookTersamar(): ?string {
        $url = $this->webhookUrl();
        if (! $url) return null;
        $host = parse_url($url, PHP_URL_HOST) ?: 'discord.com';
        return 'https://' . $host . '/api/webhooks/••••' . substr($url, -4);
    }
    public function tokenDrive(): ?array {
        if (! $this->token_encrypted) return null;
        try { $data = json_decode(Crypt::decryptString($this->token_encrypted), true); return is_array($data) ? $data : null; }
        catch (\Throwable) { return null; }
    }
    /** Token hanya tampil tersamar, nilai asli tidak pernah keluar ke tampilan. */
    public function tokenTersamar(): ?string {
        if ($this->channel === 'discord') {
            $bagian = [];
            if ($this->webhook_url_encrypted) $bagian[] = $this->webhookTersamar();
            if ($this->kredensial_encrypted) $bagian[] = 'Bot token •••••••• tersimpan terenkripsi';
            return $bagian ? implode(' · ', $bagian) : null;
        }
        if ($this->channel === 'drive') {
            return $this->token_encrypted ? 'Token OAuth •••••••• tersimpan terenkripsi' : null;
        }
        if ($this->channel === 'telegram') {
            return $this->token_encrypted ? 'Token bot •••••••• tersimpan terenkripsi' : null;
        }
        if ($this->channel === 'email') {
            return $this->token_encrypted ? 'Password SMTP •••••••• tersimpan terenkripsi' : null;
        }
        if ($this->channel === 'whatsapp') {
            return $this->kredensial_encrypted ? 'Access token dan app secret •••••••• tersimpan terenkripsi' : 'Sesi perangkat tertaut tersimpan terenkripsi bila sudah dipindai';
        }
        return null;
    }
    /** Identitas eksternal tersamar untuk chat dan nomor, email toko tampil utuh untuk pemilik. */
    public function identitasTersamar(): ?string {
        $id = $this->external_label ?: $this->external_id;
        if (! $id) return null;
        if ($this->channel === 'email' || $this->channel === 'drive') return $id;
        $bersih = preg_replace('/\D+/', '', (string) $id);
        if (strlen($bersih) >= 6) return '••••' . substr($bersih, -4);
        return $id;
    }
    public function kredensialTelegram(): array {
        if ($this->channel !== 'telegram' || ! $this->token_encrypted) return [];
        try { $data = json_decode(Crypt::decryptString($this->token_encrypted), true); return is_array($data) ? $data : []; }
        catch (\Throwable) { return []; }
    }
    public function kredensialEmail(): array {
        if ($this->channel !== 'email' || ! $this->token_encrypted) return [];
        try { $data = json_decode(Crypt::decryptString($this->token_encrypted), true); return is_array($data) ? $data : []; }
        catch (\Throwable) { return []; }
    }
    /** Kredensial integrasi per toko, hanya dibuka di server, tidak pernah ke tampilan. */
    public function kredensialTerenkripsi(): array {
        if (! $this->kredensial_encrypted) return [];
        try { $data = json_decode(Crypt::decryptString($this->kredensial_encrypted), true); return is_array($data) ? $data : []; }
        catch (\Throwable) { return []; }
    }
    public function saklar(string $kunci, bool $bawaan = true): bool {
        $nilai = ($this->pengaturan ?? [])[$kunci] ?? null;
        return $nilai === null ? $bawaan : (bool) $nilai;
    }
    public function labelStatus(): string {
        if ($this->status === 'menunggu_chat') {
            return match ($this->channel) { 'telegram' => 'Bot siap, chat belum terhubung', 'discord' => 'Bot siap, akun pemilik belum terhubung', default => 'Webhook terpasang, nomor pemilik belum terhubung' };
        }
        return ['belum' => 'Belum terhubung', 'terhubung' => 'Terhubung', 'terputus' => 'Terputus', 'demo' => 'Belum terhubung', 'persiapan' => 'Fondasi persiapan', 'menunggu_verifikasi' => 'Menunggu verifikasi', 'menunggu_oauth' => 'Menunggu OAuth', 'menunggu_webhook' => 'Kredensial terverifikasi, webhook belum terpasang', 'menunggu_qr' => 'Menunggu QR perangkat tertaut', 'terputus_sementara' => 'WhatsApp terputus sementara', 'perlu_qr' => 'Perlu pindai QR lagi', 'diblokir' => 'Nomor tumbal dibatasi atau diblokir'][$this->status] ?? $this->status;
    }
}
