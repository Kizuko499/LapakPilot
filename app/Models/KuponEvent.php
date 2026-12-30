<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class KuponEvent extends Model {
    protected $fillable = ['kupon_id','user_id','order_id','jenis_event','potongan','omzet'];
    public function kupon() { return $this->belongsTo(Kupon::class); }
    public static function catat(Kupon $kupon, string $jenis, ?int $userId = null, int $potongan = 0, int $omzet = 0, ?int $orderId = null): void {
        try {
            static::create(['kupon_id' => $kupon->id, 'user_id' => $userId, 'order_id' => $orderId,
                'jenis_event' => $jenis, 'potongan' => max(0, $potongan), 'omzet' => max(0, $omzet)]);
        } catch (\Throwable $e) {
            // Event pakai dan batal adalah catatan kuota, kegagalannya
            // harus menggagalkan transaksi agar kuota tidak bocor.
            if (in_array($jenis, ['pakai', 'batal'], true)) throw $e;
        }
    }
}
