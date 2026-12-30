<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class RakaChat extends Model {
    protected $table = 'raka_chat';
    protected $guarded = [];
    protected $casts = ['meta' => 'array'];
    public static function siap(): bool {
        try { return Schema::hasTable('raka_chat'); } catch (\Throwable) { return false; }
    }
    public function pesan() { return $this->hasMany(RakaChatPesan::class, 'raka_chat_id')->orderBy('id'); }
    public function admin() { return $this->belongsTo(User::class, 'admin_id'); }
}
