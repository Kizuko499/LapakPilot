<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class WhatsappTautSesi extends Model {
    protected $table = 'whatsapp_taut_sesi';
    protected $fillable = [
        'store_id', 'status', 'diinginkan', 'auth_state_encrypted', 'auth_version',
        'pairing_version', 'qr_encrypted', 'qr_kedaluwarsa_at', 'jid_tumbal_encrypted',
        'jid_pemilik_encrypted', 'nomor_tumbal_tersamar', 'nomor_pemilik_tersamar',
        'kode_pemilik_hash', 'kode_kedaluwarsa_at', 'worker_terakhir_pada',
        'terhubung_pada', 'terakhir_error',
    ];
    protected $hidden = [
        'auth_state_encrypted', 'qr_encrypted', 'jid_tumbal_encrypted',
        'jid_pemilik_encrypted', 'kode_pemilik_hash',
    ];
    protected $casts = [
        'diinginkan' => 'boolean',
        'auth_version' => 'integer',
        'pairing_version' => 'integer',
        'qr_kedaluwarsa_at' => 'datetime',
        'kode_kedaluwarsa_at' => 'datetime',
        'worker_terakhir_pada' => 'datetime',
        'terhubung_pada' => 'datetime',
    ];

    public function store() { return $this->belongsTo(Store::class); }
    public function pesan() { return $this->hasMany(WhatsappTautPesan::class, 'sesi_id'); }

    public function workerOnline(): bool {
        return $this->worker_terakhir_pada !== null
            && $this->worker_terakhir_pada->greaterThan(now()->subSeconds(35));
    }

    public function jidTumbal(): ?string { return $this->buka($this->jid_tumbal_encrypted); }
    public function jidPemilik(): ?string { return $this->buka($this->jid_pemilik_encrypted); }
    public function qr(): ?string {
        if (! $this->qr_kedaluwarsa_at || $this->qr_kedaluwarsa_at->isPast()) return null;
        return $this->buka($this->qr_encrypted);
    }
    public function authState(): ?string { return $this->buka($this->auth_state_encrypted); }

    private function buka(?string $nilai): ?string {
        if (! $nilai) return null;
        try { return Crypt::decryptString($nilai); } catch (\Throwable) { return null; }
    }

    public function labelStatus(): string {
        return [
            'belum' => 'Belum terhubung',
            'menunggu_worker' => 'Menunggu worker',
            'menunggu_qr' => 'Menunggu QR',
            'menunggu_pasangan' => 'QR siap dipindai',
            'terhubung' => 'Terhubung',
            'terputus_sementara' => 'Terputus sementara',
            'perlu_qr' => 'Perlu pindai QR lagi',
            'diblokir' => 'Nomor dibatasi atau diblokir',
            'putus' => 'Diputuskan',
        ][$this->status] ?? $this->status;
    }
}
