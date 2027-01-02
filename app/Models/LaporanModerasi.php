<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class LaporanModerasi extends Model {
    protected $table = 'laporan_moderasi';
    protected $guarded = [];
    protected $casts = ['ditinjau_pada' => 'datetime'];
    // Cache per instance dan preset hasil query batch dari controller,
    // supaya kartu laporan tidak mengulang query yang sama (N+1).
    public ?string $namaTargetSiap = null;
    public ?array $sinyalSpamSiap = null;
    private ?int $skorRisikoCache = null;

    public static function siap(): bool {
        try { return Schema::hasTable('laporan_moderasi'); } catch (\Throwable) { return false; }
    }
    public function pelapor() { return $this->belongsTo(User::class, 'pelapor_id'); }
    public function petugas() { return $this->belongsTo(User::class, 'ditugaskan_ke'); }
    /** SLA jam menurut skor risiko. */
    public function slaJam(): int { $skor = $this->skorRisiko(); return $skor >= 70 ? 4 : ($skor >= 45 ? 24 : 72); }
    public function lewatSla(): bool {
        return $this->status === 'menunggu' && $this->created_at
            && $this->created_at->copy()->addHours($this->slaJam())->isPast();
    }
    public function peninjau() { return $this->belongsTo(User::class, 'ditinjau_oleh'); }

    /** Nama target untuk tampilan admin, tanpa membuka data sensitif. */
    public function namaTarget(): string {
        if ($this->namaTargetSiap !== null) return $this->namaTargetSiap;
        return $this->namaTargetSiap = match ($this->jenis) {
            'produk' => Product::whereKey($this->target_id)->value('name') ?: 'Produk sudah tidak ada',
            'toko' => Store::whereKey($this->target_id)->value('name') ?: 'Toko sudah tidak ada',
            'pengguna' => User::whereKey($this->target_id)->value('name') ?: 'Pengguna sudah tidak ada',
            default => ucfirst((string) $this->jenis),
        };
    }
    public function jenisLabel(): string {
        return ['produk' => 'Produk', 'toko' => 'Toko', 'pengguna' => 'Pengguna'][$this->jenis] ?? ucfirst((string) $this->jenis);
    }
    /** Skor risiko 0 sampai 100 dari aturan server, bukan tebakan model. */
    public function skorRisiko(): int {
        // Skor dari query SQL (urut prioritas) dipakai apa adanya.
        if (isset($this->attributes['skor_risiko_sql'])) {
            return $this->skorRisikoCache = max(0, min(100, (int) $this->attributes['skor_risiko_sql']));
        }
        if ($this->skorRisikoCache !== null) return $this->skorRisikoCache;
        $skor = ['pengguna' => 25, 'toko' => 20, 'produk' => 15][$this->jenis] ?? 10;
        $targetSama = static::where('jenis', $this->jenis)->where('target_id', $this->target_id)
            ->where('status', 'menunggu')->count();
        $skor += min(35, max(0, $targetSama - 1) * 12);
        $umurHari = $this->created_at ? $this->created_at->diffInDays(now()) : 0;
        $skor += min(20, (int) $umurHari * 4);
        $alasan = mb_strtolower((string) $this->alasan . ' ' . (string) $this->keterangan);
        foreach (['penipuan', 'tipu', 'palsu', 'ilegal', 'berbahaya', 'ancaman', 'anak'] as $kata) {
            if (str_contains($alasan, $kata)) { $skor += 15; break; }
        }
        if (PengaturanPlatform::kataTerlarangDi($alasan . ' ' . $this->namaTarget())) $skor += 10;
        return $this->skorRisikoCache = min(100, $skor);
    }
    public function labelRisiko(): string {
        $skor = $this->skorRisiko();
        return $skor >= 70 ? 'Risiko tinggi' : ($skor >= 45 ? 'Risiko sedang' : 'Risiko rendah');
    }
    /** Sinyal spam atau duplikat dari aturan server. */
    public function sinyalSpam(): array {
        if ($this->sinyalSpamSiap !== null) return $this->sinyalSpamSiap;
        $sinyal = [];
        if ($this->pelapor_id) {
            $dariPelapor = static::where('pelapor_id', $this->pelapor_id)
                ->where('created_at', '>=', now()->subDay())->count();
            if ($dariPelapor >= 5) $sinyal[] = 'Pelapor mengirim ' . $dariPelapor . ' laporan dalam 24 jam';
        }
        $teksSama = static::where('id', '!=', $this->id)->where('alasan', $this->alasan)
            ->where('keterangan', $this->keterangan)->where('status', 'menunggu')->count();
        if ($teksSama >= 2) $sinyal[] = 'Teks laporan sama dengan ' . $teksSama . ' laporan menunggu lain';
        $targetSama = static::where('jenis', $this->jenis)->where('target_id', $this->target_id)
            ->where('status', 'menunggu')->count();
        if ($targetSama >= 3) $sinyal[] = 'Target dilaporkan ' . $targetSama . ' kali dan masih menunggu';
        $terlarang = PengaturanPlatform::kataTerlarangDi((string) $this->alasan . ' ' . (string) $this->keterangan . ' ' . $this->namaTarget());
        if ($terlarang) $sinyal[] = 'Mengandung kata terlarang: ' . implode(', ', $terlarang);
        return $this->sinyalSpamSiap = $sinyal;
    }
    public function statusLabel(): string {
        return ['menunggu' => 'Menunggu tinjauan', 'selesai' => 'Selesai ditinjau', 'diabaikan' => 'Diabaikan'][$this->status] ?? (string) $this->status;
    }
}
