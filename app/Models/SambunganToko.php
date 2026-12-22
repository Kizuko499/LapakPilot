<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
class SambunganToko extends Model {
    protected $table = 'sambungan_toko';
    protected $fillable = ['store_id','channel','status','external_id','external_label','webhook_url_encrypted','notifikasi_aktif','jam_tenang_mulai','jam_tenang_selesai','kode_hash','kode_kedaluwarsa_at','terhubung_pada','terakhir_uji_pada','pengaturan','token_encrypted','lingkup','folder_id','folder_nama'];
    protected $hidden = ['webhook_url_encrypted','kode_hash','token_encrypted'];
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
        if ($this->channel === 'discord') return $this->webhookTersamar();
        if ($this->channel === 'drive') {
            return $this->token_encrypted ? 'Token OAuth •••••••• tersimpan terenkripsi' : null;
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
    public function saklar(string $kunci, bool $bawaan = true): bool {
        $nilai = ($this->pengaturan ?? [])[$kunci] ?? null;
        return $nilai === null ? $bawaan : (bool) $nilai;
    }
    public function labelStatus(): string {
        return ['belum' => 'Belum terhubung', 'terhubung' => 'Terhubung', 'terputus' => 'Terputus', 'demo' => 'Demo, API belum aktif', 'persiapan' => 'Fondasi persiapan', 'menunggu_verifikasi' => 'Menunggu verifikasi', 'menunggu_oauth' => 'Menunggu OAuth'][$this->status] ?? $this->status;
    }
}
