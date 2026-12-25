<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class NaraLampiran extends Model {
    protected $table = 'nara_lampiran';
    protected $fillable = ['store_id', 'agen_chat_pesan_id', 'nama', 'path', 'mime', 'ukuran', 'kedaluwarsa_at'];
    protected $casts = ['kedaluwarsa_at' => 'datetime'];
    public function kedaluwarsa(): bool { return $this->kedaluwarsa_at && $this->kedaluwarsa_at->isPast(); }
    public function kartu(): array {
        return ['id' => $this->id, 'nama' => $this->nama, 'ukuran' => $this->ukuran,
            'mime' => $this->mime, 'url' => $this->kedaluwarsa() ? null : '/nara/lampiran/' . $this->id . '/unduh',
            'kedaluwarsa' => optional($this->kedaluwarsa_at)->translatedFormat('d M Y')];
    }
}
