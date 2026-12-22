<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class ApprovalAutoRule extends Model {
    protected $fillable = ['store_id','name','type','action','max_amount','min_margin_percent','active','run_count','last_run_at'];
    protected $casts = ['active' => 'boolean', 'last_run_at' => 'datetime'];
    public function store(): BelongsTo { return $this->belongsTo(Store::class); }
}
