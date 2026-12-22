<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class AgenBerkas extends Model {
    protected $table = 'agen_berkas';
    protected $fillable = ['store_id', 'user_id', 'judul', 'nama', 'format', 'path',
        'ukuran', 'sumber', 'token_hash', 'expires_at'];
    protected $casts = ['expires_at' => 'datetime', 'ukuran' => 'integer'];

    public function store() { return $this->belongsTo(Store::class); }
    public function kedaluwarsa(): bool { return $this->expires_at->isPast(); }
    public function ukuranLabel(): string {
        if ($this->ukuran < 1024) return $this->ukuran . ' B';
        if ($this->ukuran < 1024 * 1024) return number_format($this->ukuran / 1024, 1, ',', '.') . ' KB';
        return number_format($this->ukuran / 1048576, 1, ',', '.') . ' MB';
    }
}
