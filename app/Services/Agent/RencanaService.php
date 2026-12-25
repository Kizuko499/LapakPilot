<?php
namespace App\Services\Agent;
use App\Models\AgentLog;
use App\Models\Product;
use App\Models\Store;
use App\Services\Agent\Tools\UsulPesananUlang;
/**
 * Mode Rencana: perintah tingkat tinggi dari pemilik dipecah menjadi
 * sub-tugas yang tampil, lalu dijalankan satu per satu lewat jalur yang aman.
 * Setiap langkah tercatat di jurnal Nara.
 */
class RencanaService {
    public function __construct(private UsulPesananUlang $usul = new UsulPesananUlang()) {}
    /** @return array<int, array{judul:string,status:string,detail:string}> */
    public function jalankan(Store $store, string $perintah): array {
        $langkah = [];
        $t = strtolower($perintah);
        $produk = $this->cariProduk($store, $t);
        if ((str_contains($t, 'naikkan') || str_contains($t, 'naikan') || str_contains($t, 'turunkan')) && str_contains($t, 'harga')) {
            $langkah[] = $produk
                ? $this->ubahHarga($store, $produk, $t, str_contains($t, 'naikkan') || str_contains($t, 'naikan'))
                : $this->gagal('Ubah harga', 'Nama produknya tidak ketemu di katalog. Sebutkan nama produk yang persis ya.');
        }
        if (str_contains($t, 'stok') || str_contains($t, 'pesan ulang') || str_contains($t, 'restock')) {
            $langkah[] = $this->cekStok($store);
        }
        if (str_contains($t, 'promo') || str_contains($t, 'bundel') || str_contains($t, 'bundle')) {
            $langkah[] = $this->susunPromo($store);
        }
        if (str_contains($t, 'margin') || str_contains($t, 'audit')) {
            $langkah[] = $this->auditMargin($store);
        }
        if ($langkah === []) {
            $langkah[] = ['judul' => 'Memahami perintah', 'status' => 'info',
                'detail' => 'Perintah ini belum punya pola yang aman untuk dijalankan. Contoh yang didukung: "Naikkan harga Sepatu Court Putih 5000", "Turunkan harga Sepatu Basic Urban 10%", "Cek stok kritis", "Buatkan promo bundel".'];
        }
        foreach ($langkah as $l) {
            AgentLog::create(['store_id' => $store->id, 'action' => 'rencana:langkah',
                'context' => json_encode(['perintah' => $perintah, 'langkah' => $l['judul']]),
                'reason' => 'Perintah Nara dari pemilik: ' . $perintah, 'result' => $l['judul'] . ' (' . $l['status'] . '): ' . $l['detail']]);
        }
        return $langkah;
    }
    private function cariProduk(Store $store, string $t): ?Product {
        // Skor dari jumlah panjang kata nama yang muncul di perintah; nama lengkap
        // yang disebut langsung menang. Kata generik ("sepatu") tidak boleh
        // mengalahkan kata pembeda antarproduk.
        $terbaik = null;
        $skorTerbaik = 0;
        foreach ($store->products()->where('is_active', true)->get() as $p) {
            if (str_contains($t, strtolower($p->name))) return $p;
            $skor = 0;
            foreach (preg_split('/\s+/', strtolower($p->name)) as $kata) {
                if (strlen($kata) >= 3 && str_contains($t, $kata)) $skor += strlen($kata);
            }
            if ($skor > $skorTerbaik) { $skorTerbaik = $skor; $terbaik = $p; }
        }
        return $terbaik;
    }
    private function ubahHarga(Store $store, Product $p, string $t, bool $naik): array {
        $lama = $p->price;
        if (preg_match('/(\d{1,3})\s*%/', $t, $m)) {
            $persen = (int) $m[1];
            if ($persen < 1 || $persen > 90) return $this->gagal('Ubah harga ' . $p->name, 'Persen perubahan harus 1 sampai 90 persen.');
            $baru = (int) round($lama * ($naik ? (100 + $persen) : (100 - $persen)) / 100, -3);
            $ket = $persen . '%';
        } elseif (preg_match('/(?:sebesar|rp)\s*([\d.]{4,})/', $t, $m) || preg_match('/\s([\d.]{4,})\s*$/', trim($t), $m)) {
            $nominal = (int) str_replace('.', '', $m[1]);
            $baru = $naik ? $lama + $nominal : $lama - $nominal;
            $ket = 'Rp' . number_format($nominal, 0, ',', '.');
        } else {
            return $this->gagal('Ubah harga ' . $p->name, 'Nominal perubahannya tidak terbaca. Tulis misalnya 5000 atau 10%.');
        }
        if ($baru < 1000) return $this->gagal('Ubah harga ' . $p->name, 'Harga baru terlalu kecil, tidak dijalankan.');
        if ($p->floor_price && $baru < $p->floor_price) {
            return $this->gagal('Ubah harga ' . $p->name, 'Harga baru di bawah pagar harga lantai pemilik. Turunkan pagarnya sendiri di Pengaturan Nara dulu bila memang disengaja, Nara tidak mengubah lantai diam diam.');
        }
        $catatan = '';
        $p->update(['price' => $baru]);
        return ['judul' => 'Ubah harga ' . $p->name, 'status' => 'selesai',
            'detail' => 'Harga ' . ($naik ? 'naik' : 'turun') . ' ' . $ket . ': Rp' . number_format($lama, 0, ',', '.') . ' menjadi Rp' . number_format($baru, 0, ',', '.') . '.' . $catatan];
    }
    private function cekStok(Store $store): array {
        $dibuat = $this->usul->sapuStokKritis($store);
        $kritis = $store->products()->where('is_active', true)->where('stock', '<=', 3)->pluck('name')->implode(', ');
        return ['judul' => 'Cek stok kritis dan usul pesan ulang', 'status' => 'selesai',
            'detail' => $kritis === '' ? 'Tidak ada produk stok kritis.' :
                'Stok kritis: ' . $kritis . '. ' . (count($dibuat) > 0 ? count($dibuat) . ' usul pesan ulang baru dibuat dan menunggu persetujuanmu.' : 'Usul pesan ulangnya sudah ada di Antrean Persetujuan.')];
    }
    private function susunPromo(Store $store): array {
        $p = $store->products()->where('is_active', true)->orderByDesc('stock')->first();
        if (!$p) return $this->gagal('Susun promo', 'Katalog kosong.');
        $pasangan = $store->products()->where('is_active', true)->where('id', '!=', $p->id)->orderByDesc('sold_count')->first();
        return ['judul' => 'Susun promo bundel', 'status' => 'selesai',
            'detail' => 'Usul bundel: ' . $p->name . ' (stok terbanyak, ' . $p->stock . ' pcs) dipasangkan dengan ' . ($pasangan?->name ?? '-') .
                ' (paling laris). Teks promo siap pakai: "Paket hemat ' . $p->name . ' + ' . ($pasangan?->name ?? '-') . ', stok terbatas." Terapkan harganya lewat halaman Katalog bila setuju.'];
    }
    private function auditMargin(Store $store): array {
        $hasil = (new \App\Services\Agent\Tools\AuditMargin())->audit($store);
        $tertag = collect($hasil)->where('flagged', true);
        if ($tertag->isEmpty()) {
            return ['judul' => 'Audit margin', 'status' => 'ok', 'detail' => 'Semua produk marginnya aman di atas ambang sesudah biaya platform.'];
        }
        $nama = $tertag->map(fn ($h) => $h['product']->name . ' (' . number_format($h['margin'], 1, ',', '.') . '%)')->implode(', ');
        return ['judul' => 'Audit margin', 'status' => 'ok',
            'detail' => $tertag->count() . ' produk di bawah ambang: ' . $nama . '. Usul harga barunya menunggu keputusanmu di Antrean Persetujuan.'];
    }
    private function gagal(string $judul, string $detail): array {
        return ['judul' => $judul, 'status' => 'gagal', 'detail' => $detail];
    }
}
