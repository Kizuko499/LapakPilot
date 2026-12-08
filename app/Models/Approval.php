<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Approval extends Model {
    protected $fillable = ['store_id','conversation_id','type','proposal','reason','payload','status','decided_by','decided_at'];
    protected $casts = ['payload' => 'array', 'decided_at' => 'datetime'];
    public function store(): BelongsTo { return $this->belongsTo(Store::class); }
    public function conversation(): BelongsTo { return $this->belongsTo(Conversation::class); }
}
