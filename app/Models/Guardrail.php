<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Guardrail extends Model {
    protected $fillable = ['store_id','max_discount_percent','auto_order_limit','allow_orders','allow_restock_proposals','allow_refund_approval','deal_approval','reply_approval','platform_fee_percent','min_margin_percent','kupon_otomatis','kupon_otomatis_maks_persen','kupon_otomatis_min_belanja','kupon_otomatis_kuota','kupon_otomatis_hari','kupon_otomatis_pemicu','approval_reminder_hours','approval_escalation_hours','approval_reminders_active','nego_maks_ronde','nego_batas_keputusan_jam','nego_berlaku_jam','nego_reminder_hours','nego_escalation_hours','nego_reminders_active','approval_modes','approval_limits','nara_limits'];
    protected $casts = ['allow_orders' => 'boolean', 'allow_restock_proposals' => 'boolean', 'allow_refund_approval' => 'boolean', 'deal_approval' => 'boolean', 'reply_approval' => 'boolean', 'kupon_otomatis' => 'boolean', 'approval_reminders_active' => 'boolean', 'nego_reminders_active' => 'boolean', 'kupon_otomatis_pemicu' => 'array', 'approval_modes' => 'array', 'approval_limits' => 'array', 'nara_limits' => 'array'];
    public function store(): BelongsTo { return $this->belongsTo(Store::class); }
}
