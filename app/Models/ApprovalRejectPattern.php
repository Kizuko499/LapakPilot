<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class ApprovalRejectPattern extends Model {
    protected $fillable = ['store_id','label','template','use_count','active'];
    protected $casts = ['active' => 'boolean'];
    public function store(): BelongsTo { return $this->belongsTo(Store::class); }
}
