<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class PerubahanKontak extends Model {
    protected $table = 'perubahan_kontak';
    protected $guarded = [];
    protected $casts = ['kedaluwarsa_at' => 'datetime', 'disetujui_at' => 'datetime'];
    public function user() { return $this->belongsTo(User::class); }
    public function masihBerlaku(): bool {
        return ! $this->disetujui_at && $this->kedaluwarsa_at->isFuture();
    }
    public function labelJenis(): string {
        return match ($this->jenis) {
            'email' => 'Ganti email',
            'nomor' => 'Ganti nomor WhatsApp',
            default => 'Verifikasi email',
        };
    }
}
