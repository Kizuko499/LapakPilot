<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu baris linimasa pengiriman yang diisi manual oleh penjual, bukan API kurir. */
class PeristiwaPengiriman extends Model
{
    protected $table = 'shipment_events';

    protected $fillable = ['order_id', 'store_id', 'created_by', 'judul', 'keterangan'];

    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function store(): BelongsTo { return $this->belongsTo(Store::class); }
}
