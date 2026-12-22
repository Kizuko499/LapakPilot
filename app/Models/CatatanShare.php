<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CatatanShare extends Model {
    protected $fillable = ['catatan_id','token_hash','password_hash','expires_at','revoked_at','dibuka'];
    protected $casts = ['expires_at'=>'datetime','revoked_at'=>'datetime'];
    protected $hidden = ['token_hash','password_hash'];
    public function catatan() { return $this->belongsTo(Catatan::class); }
    public function aktif(): bool { return ! $this->revoked_at && (! $this->expires_at || $this->expires_at->isFuture()); }
}
