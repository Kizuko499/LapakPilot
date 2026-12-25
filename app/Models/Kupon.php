<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Kupon extends Model {
    protected $fillable = ['store_id','kode','jenis','persen','nominal','maks_potongan','aktif','status','mulai_pada','berlaku_sampai','min_belanja','maks_belanja','min_qty','product_id','kategori','target','kuota_total','kuota_per_pembeli','terpakai_count','beli_qty','gratis_qty','paket_qty','paket_harga','sumber','catatan_pagar','statistik_mulai_at'];
    protected $casts = ['aktif'=>'boolean','min_belanja'=>'integer','maks_belanja'=>'integer','nominal'=>'integer','maks_potongan'=>'integer','paket_harga'=>'integer','mulai_pada'=>'datetime','berlaku_sampai'=>'datetime','statistik_mulai_at'=>'datetime'];
    public function store() { return $this->belongsTo(Store::class); }
    public function product() { return $this->belongsTo(Product::class); }
    public function events() { return $this->hasMany(KuponEvent::class); }
    public function kedaluwarsa(): bool { return $this->berlaku_sampai !== null && $this->berlaku_sampai->isPast(); }
    public function belumMulai(): bool { return $this->mulai_pada !== null && $this->mulai_pada->isFuture(); }
    public function kuotaHabis(): bool { return $this->kuota_total !== null && $this->terpakai_count >= $this->kuota_total; }
    public function statusLabel(): string {
        if (($this->status ?? 'aktif') === 'draft') return 'Draft';
        if (! $this->aktif || ($this->status ?? 'aktif') === 'nonaktif') return 'Mati';
        if ($this->kedaluwarsa()) return 'Kedaluwarsa';
        if ($this->kuotaHabis()) return 'Kuota habis';
        if ($this->belumMulai()) return 'Terjadwal';
        return 'Aktif';
    }
    public function berlaku(): bool {
        return $this->aktif && in_array($this->status ?? 'aktif', ['aktif','terjadwal'], true)
            && ! $this->kedaluwarsa() && ! $this->belumMulai() && ! $this->kuotaHabis();
    }
    public function scopeBerlaku($q) {
        return $q->where('aktif', true)->whereIn('status', ['aktif','terjadwal'])
            ->where(fn ($x) => $x->whereNull('mulai_pada')->orWhere('mulai_pada', '<=', now()))
            ->where(fn ($x) => $x->whereNull('berlaku_sampai')->orWhere('berlaku_sampai', '>', now()))
            ->where(fn ($x) => $x->whereNull('kuota_total')->orWhereColumn('terpakai_count', '<', 'kuota_total'));
    }
    public function jenisLabel(): string {
        return match ($this->jenis ?? 'persen') {
            'nominal' => 'Potongan Rp' . number_format((int) $this->nominal, 0, ',', '.'),
            'gratis_ongkir' => $this->nominal > 0 ? 'Potongan ongkir s.d. Rp' . number_format((int) $this->nominal, 0, ',', '.') : 'Gratis ongkir',
            'bogo' => 'Beli ' . max(1, (int) $this->beli_qty) . ' gratis ' . max(1, (int) $this->gratis_qty),
            'paket' => 'Paket ' . max(2, (int) $this->paket_qty) . ' item Rp' . number_format((int) $this->paket_harga, 0, ',', '.'),
            default => 'Diskon ' . (int) $this->persen . ' persen',
        };
    }
    public function targetLabel(): string {
        return match ($this->target ?? 'semua') {
            'baru' => 'khusus pembeli baru di toko ini',
            'pernah_beli' => 'khusus yang pernah beli di toko ini',
            'langganan' => 'khusus pelanggan setia (min. 2 pesanan selesai)',
            'pengikut' => 'khusus pengikut toko ini',
            default => 'untuk semua pembeli',
        };
    }
    public function syaratTeks(): string {
        $bagian = [];
        if ($this->product_id && $this->product) $bagian[] = 'khusus ' . $this->product->name;
        if ($this->kategori) $bagian[] = 'kategori ' . $this->kategori;
        if ($this->min_belanja > 0) $bagian[] = 'min. belanja Rp' . number_format($this->min_belanja, 0, ',', '.') . ' di toko ini';
        if ($this->maks_belanja) $bagian[] = 'maks. belanja Rp' . number_format($this->maks_belanja, 0, ',', '.');
        if (($this->min_qty ?? 0) > 0) $bagian[] = 'min. ' . $this->min_qty . ' item';
        if (($this->target ?? 'semua') !== 'semua') $bagian[] = $this->targetLabel();
        if ($this->maks_potongan) $bagian[] = 'potongan maks. Rp' . number_format($this->maks_potongan, 0, ',', '.');
        if ($this->kuota_total !== null) $bagian[] = 'kuota ' . max(0, $this->kuota_total - $this->terpakai_count) . ' lagi';
        if ($this->mulai_pada && $this->belumMulai()) $bagian[] = 'mulai ' . $this->mulai_pada->translatedFormat('d M Y H.i') . ' WIB';
        if ($this->berlaku_sampai) $bagian[] = 'berlaku s.d. ' . $this->berlaku_sampai->translatedFormat('d M Y H.i') . ' WIB';
        return $bagian ? implode(' · ', $bagian) : 'tanpa min. belanja';
    }
}
