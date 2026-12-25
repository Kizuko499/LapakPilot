<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class AgenChatPesan extends Model {
    protected $table = 'agen_chat_pesan';
    protected $fillable = ['agen_chat_id','peran','teks','konteks','mesin','agen_berkas_id','catatan_id','meta','balas_id','reaksi'];
    protected $casts = ['meta'=>'array','reaksi'=>'array'];
    public function chat() { return $this->belongsTo(AgenChat::class, 'agen_chat_id'); }
    public function berkas() { return $this->belongsTo(AgenBerkas::class, 'agen_berkas_id'); }
}
