<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
/** Jejak internal tindakan penjual atas ulasan: sembunyi, tampil lagi, lapor, tinjau, balasan. */
class ReviewAudit extends Model {
    protected $fillable = ['review_id', 'store_id', 'aksi', 'catatan', 'aktor'];
    public function review() { return $this->belongsTo(Review::class); }
}
