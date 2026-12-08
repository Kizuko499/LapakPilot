<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class AgentLog extends Model {
    protected $fillable = ['store_id','conversation_id','action','context','reason','result'];
    public function store(): BelongsTo { return $this->belongsTo(Store::class); }
    public function conversation(): BelongsTo { return $this->belongsTo(Conversation::class); }
}
