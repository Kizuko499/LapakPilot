<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pengajuan refund atau retur manual, keputusan selalu manusia pemilik toko. */
class PengajuanRefund extends Model
{
    protected $table = 'refund_requests';

    protected $fillable = [
        'order_id', 'store_id', 'user_id', 'jenis', 'alasan', 'bukti_path', 'nominal',
        'status', 'catatan_penjual', 'diputuskan_pada', 'retur_kurir', 'retur_resi',
        'retur_diterima_pada', 'refund_selesai_pada',
        'sengketa_pada', 'catatan_sengketa', 'keputusan_admin', 'diputuskan_admin_pada',
    ];

    protected $casts = [
        'nominal' => 'integer',
        'diputuskan_pada' => 'datetime',
        'retur_diterima_pada' => 'datetime',
        'refund_selesai_pada' => 'datetime',
        'sengketa_pada' => 'datetime',
        'diputuskan_admin_pada' => 'datetime',
    ];

    public const LABEL_STATUS = [
        'diajukan' => 'Menunggu keputusan toko',
        'disetujui' => 'Disetujui toko',
        'ditolak' => 'Ditolak toko',
        'selesai_manual' => 'Dana dikembalikan manual oleh toko',
    ];

    public function labelStatus(): string
    {
        if ($this->status === 'disetujui' && $this->jenis === 'retur' && ! $this->retur_resi) {
            return 'Disetujui, menunggu resi retur dari pembeli';
        }
        if ($this->status === 'disetujui' && $this->jenis === 'retur' && $this->retur_resi && ! $this->retur_diterima_pada) {
            return 'Barang retur dalam perjalanan ke toko';
        }
        if ($this->status === 'disetujui' && $this->jenis === 'retur' && $this->retur_diterima_pada) {
            return 'Barang retur diterima toko, menunggu pengembalian dana manual';
        }
        if ($this->status === 'disetujui') {
            return 'Disetujui, menunggu pengembalian dana manual dari toko';
        }
        return self::LABEL_STATUS[$this->status] ?? $this->status;
    }

    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function store(): BelongsTo { return $this->belongsTo(Store::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
