<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class RakaChatPesan extends Model {
    protected $table = 'raka_chat_pesan';
    protected $guarded = [];
    protected $casts = ['meta' => 'array'];
    public function chat() { return $this->belongsTo(RakaChat::class, 'raka_chat_id'); }
}
