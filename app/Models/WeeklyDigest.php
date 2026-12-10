<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WeeklyDigest extends Model
{
    protected $fillable = [
        'store_id', 'week_start', 'orders_count', 'revenue', 'agent_orders',
        'escalations', 'pending_approvals', 'top_product', 'summary',
    ];

    protected $casts = ['week_start' => 'date'];

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
