<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Approval extends Model {
    protected $fillable = ['store_id','conversation_id','type','proposal','reason','payload','status','decided_by','decided_at',
        'deadline_at','conditions','decision_note','counter_price','edited_payload','reject_reason','outcome','outcome_at',
        'decided_via','reminded_at','reminder_count','escalated_at'];
    protected $casts = ['payload' => 'array', 'edited_payload' => 'array', 'decided_at' => 'datetime',
        'deadline_at' => 'datetime', 'outcome_at' => 'datetime', 'reminded_at' => 'datetime', 'escalated_at' => 'datetime'];
    public function store(): BelongsTo { return $this->belongsTo(Store::class); }
    public function conversation(): BelongsTo { return $this->belongsTo(Conversation::class); }
}
