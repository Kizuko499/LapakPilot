<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebPushLangganan extends Model
{
    protected $table = 'web_push_langganan';

    protected $fillable = [
        'user_id', 'endpoint_hash', 'endpoint', 'p256dh', 'auth', 'peran',
        'perangkat', 'gagal_beruntun', 'terakhir_berhasil_pada', 'terakhir_gagal_pada',
    ];

    protected $casts = [
        'gagal_beruntun' => 'integer',
        'terakhir_berhasil_pada' => 'datetime',
        'terakhir_gagal_pada' => 'datetime',
    ];

    // Endpoint dan kunci langganan tidak pernah ikut serialisasi keluar.
    protected $hidden = ['endpoint', 'endpoint_hash', 'p256dh', 'auth'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
