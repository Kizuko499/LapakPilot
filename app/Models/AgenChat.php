<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class AgenChat extends Model {
    protected $table = 'agen_chats';
    protected $fillable = ['store_id','user_id','judul','konteks','catatan_id','pin','arsip'];
    protected $casts = ['pin'=>'boolean','arsip'=>'boolean'];
    public function pesan() { return $this->hasMany(AgenChatPesan::class)->orderBy('id'); }
    public function store() { return $this->belongsTo(Store::class); }
}
