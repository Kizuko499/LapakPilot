<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Guardrail extends Model {
    protected $fillable = ['store_id','max_discount_percent','auto_order_limit','allow_orders','allow_restock_proposals','allow_refund_approval','deal_approval','reply_approval','platform_fee_percent','min_margin_percent','kupon_otomatis','kupon_otomatis_maks_persen','kupon_otomatis_min_belanja','kupon_otomatis_kuota','kupon_otomatis_hari'];
    protected $casts = ['allow_orders' => 'boolean', 'allow_restock_proposals' => 'boolean', 'allow_refund_approval' => 'boolean', 'deal_approval' => 'boolean', 'reply_approval' => 'boolean', 'kupon_otomatis' => 'boolean'];
    public function store(): BelongsTo { return $this->belongsTo(Store::class); }
}
