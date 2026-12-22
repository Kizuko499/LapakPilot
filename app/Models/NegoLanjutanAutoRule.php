<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class NegoLanjutanAutoRule extends Model {
    protected $table = 'nego_lanjutan_auto_rules';
    protected $fillable = ['store_id', 'name', 'action', 'max_amount', 'min_margin_percent', 'active', 'run_count', 'last_run_at'];
    protected $casts = ['active' => 'boolean', 'last_run_at' => 'datetime'];
    public function store() { return $this->belongsTo(Store::class); }
}
