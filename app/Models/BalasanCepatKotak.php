<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BalasanCepatKotak extends Model {
    protected $table = 'balasan_cepat_kotak';
    protected $fillable = ['store_id', 'label', 'body', 'use_count', 'active'];
    protected $casts = ['active' => 'boolean', 'use_count' => 'integer'];

    public function store(): BelongsTo { return $this->belongsTo(Store::class); }
}
