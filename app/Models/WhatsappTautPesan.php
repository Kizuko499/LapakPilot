<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class WhatsappTautPesan extends Model {
    protected $table = 'whatsapp_taut_pesan';
    protected $fillable = [
        'sesi_id', 'arah', 'kunci', 'tujuan_encrypted', 'teks_encrypted',
        'berkas_nama', 'berkas_mime', 'berkas_isi_encrypted', 'status',
        'percobaan', 'terakhir_error', 'dikirim_pada',
    ];
    protected $hidden = ['tujuan_encrypted', 'teks_encrypted', 'berkas_isi_encrypted'];
    protected $casts = ['percobaan' => 'integer', 'dikirim_pada' => 'datetime'];

    public function sesi() { return $this->belongsTo(WhatsappTautSesi::class, 'sesi_id'); }

    public function tujuan(): ?string { return $this->buka($this->tujuan_encrypted); }
    public function teks(): ?string { return $this->buka($this->teks_encrypted); }
    public function berkasBase64(): ?string { return $this->buka($this->berkas_isi_encrypted); }

    private function buka(?string $nilai): ?string {
        if (! $nilai) return null;
        try { return Crypt::decryptString($nilai); } catch (\Throwable) { return null; }
    }
}
