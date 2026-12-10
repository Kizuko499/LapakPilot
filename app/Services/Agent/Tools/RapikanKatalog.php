<?php
namespace App\Services\Agent\Tools;

use App\Models\AgentLog;
use App\Models\Approval;
use App\Models\Product;
use App\Models\Store;

/**
 * Tool rapikan_katalog (gagasan TokoAgent).
 * Menyusun deskripsi produk terstruktur dari fakta katalog (nama, harga,
 * stok, status nego, deskripsi lama) supaya mudah dibaca pembeli dan agen
 * belanja AI. Hasilnya usul persetujuan: katalog live tidak ditimpa
 * sebelum pemilik membandingkan sebelum dan sesudahnya.
 */
class RapikanKatalog
{
    public function susun(Product $p): string
    {
        $rp = 'Rp' . number_format($p->price, 0, ',', '.');
        $garis = [];
        $garis[] = $p->name . ' — ' . $rp . '.';
        if ($p->description) {
            $garis[] = trim($p->description);
        }
        $garis[] = 'Stok tersedia ' . $p->stock . ' pcs di ' . $p->store->name . ' ' . $p->store->city . '.';
        $garis[] = $p->negotiable
            ? 'Harga bisa dinegosiasikan lewat Chat Agen di etalase ini.'
            : 'Harga pas, tidak dapat ditawar.';
        $garis[] = 'Pengiriman: ongkir flat Rp' . number_format($p->store->shipping_local_fee, 0, ',', '.') . ' (' . $p->store->city . ') dan Rp' . number_format($p->store->shipping_outside_fee, 0, ',', '.') . ' (luar kota), COD tersedia.';
        $garis[] = 'Tanya jawab: stok dan harga selalu dijawab agen dari data katalog ini.';
        return implode("\n", $garis);
    }

    /** @return array{created:bool, approval:?Approval, after:string} */
    public function usul(Store $store, Product $p): array
    {
        $after = $this->susun($p);
        $duplikat = Approval::where('type', 'catalog')->where('status', 'pending')
            ->where('payload->product_id', $p->id)->exists();
        if ($duplikat || trim((string) $p->description) === trim($after)) {
            return ['created' => false, 'approval' => null, 'after' => $after];
        }
        $approval = Approval::create([
            'store_id' => $store->id, 'conversation_id' => null, 'type' => 'catalog',
            'proposal' => 'Rapikan deskripsi ' . $p->name . ' menjadi format terstruktur.',
            'reason' => 'Deskripsi terstruktur (harga, stok, ongkir, COD, status nego) lebih mudah ditemukan dan dikutip agen belanja AI maupun dibaca pembeli. Bandingkan dulu sebelum menyetujui.',
            'payload' => ['product_id' => $p->id, 'before' => (string) $p->description, 'after' => $after],
        ]);
        AgentLog::create([
            'store_id' => $store->id, 'action' => 'tool:rapikan_katalog',
            'context' => json_encode(['product_id' => $p->id]),
            'reason' => 'Usul deskripsi terstruktur untuk ' . $p->name . ' dari fakta katalog.',
            'result' => 'menunggu persetujuan pemilik',
        ]);
        return ['created' => true, 'approval' => $approval, 'after' => $after];
    }
}
