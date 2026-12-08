<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class DailyRecap extends Model {
    protected $fillable = ['store_id','date','revenue','orders_count','avg_response_seconds','agent_handled_percent','escalations_count','suggestion'];
    protected $casts = ['date' => 'date'];
    public function store(): BelongsTo { return $this->belongsTo(Store::class); }
}
