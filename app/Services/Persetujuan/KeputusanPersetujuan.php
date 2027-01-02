<?php
namespace App\Services\Persetujuan;

use App\Models\AgentLog;
use App\Models\Approval;
use App\Models\Message;
use App\Models\Product;
use App\Services\Agent\Tools\BuatPesanan;
use App\Support\AntreanPersetujuan;
use Illuminate\Support\Facades\DB;

/**
 * Eksekusi keputusan Antrean Persetujuan untuk jalur manual, bulk, dan
 * aturan otomatis. Klaim atomik memastikan klik ganda atau dua jalur
 * bersamaan hanya satu yang menjalankan aksi. Payload selalu di-scope
 * ke toko approval. Catatan internal tidak pernah dikirim ke pembeli.
 */
class KeputusanPersetujuan {
    public function __construct(private BuatPesanan $buatPesanan) {}

    /**
     * Setujui, boleh dengan edit, syarat, counter, dan catatan internal.
     * $opsi: edit_harga, edit_qty, edit_body, edit_deskripsi, syarat,
     * counter_harga, catatan, via, diputuskan_oleh.
     * @return array{ok:bool,pesan:string}
     */
    public function setujui(Approval $approval, array $opsi = []): array {
        $via = $opsi['via'] ?? 'manual';
        if (in_array($via, ['otomatis','nara'], true) && empty($opsi['delegasi_terverifikasi']) && AntreanPersetujuan::sensitif($approval)) {
            return ['ok' => false, 'pesan' => 'Jenis sensitif wajib keputusan manusia.'];
        }
        // Pertahanan berlapis: aktor bukan pemilik tidak menetapkan harga
        // di bawah lantai efektif, lewat counter, edit, atau harga payload.
        if (($opsi['aktor_pemilik'] ?? true) === false && AntreanPersetujuan::jenisHarga($approval->type)) {
            $produkLantai = AntreanPersetujuan::produk($approval);
            $hargaBerlaku = AntreanPersetujuan::hargaBerlaku($approval, $opsi);
            if ($produkLantai && $hargaBerlaku > 0
                && $hargaBerlaku < AntreanPersetujuan::lantaiEfektif($produkLantai, $approval->store)) {
                return ['ok' => false, 'pesan' => 'Harga itu di bawah lantai efektif toko. Staf tidak bisa menyetujui atau counter di bawah lantai, minta pemilik yang memutuskan.'];
            }
        }
        if (! $this->klaim($approval, 'approved', $opsi)) {
            return ['ok' => false, 'pesan' => 'Sudah diputuskan sebelumnya, tidak dieksekusi lagi.'];
        }
        $approval->refresh();
        $payload = $approval->payload ?? [];
        $syarat = trim((string) ($opsi['syarat'] ?? ''));
        $counter = (int) ($opsi['counter_harga'] ?? 0);
        $conv = $approval->conversation;

        // Counter: setuju bersyarat dengan harga tawaran balik. Tidak ada
        // pesanan dibuat, pembeli menerima tawaran baru dari pemilik.
        if ($counter > 0 && $conv && in_array($approval->type, ['below_floor', 'over_limit', 'deal_approval'], true)) {
            if ($approval->type === 'deal_approval') {
                $this->transisiOrder($approval, $payload['order_id'] ?? null, 'waiting_approval', 'cancelled', true);
            }
            $produk = AntreanPersetujuan::produk($approval);
            $pesan = 'Toko memberi tawaran spesial Rp' . number_format($counter, 0, ',', '.')
                . ($produk ? ' untuk ' . $produk->name : '') . ', Kak.'
                . ($syarat !== '' ? ' Syaratnya: ' . $syarat : '')
                . ' Kalau setuju, balas deal ya.';
            $this->pesanAgen($conv, $pesan, $approval, 'counter toko terkirim', ['decision' => 'counter', 'agent_price' => $counter, 'product_id' => $produk?->id]);
            return $this->selesai($approval, 'Counter Rp' . number_format($counter, 0, ',', '.') . ' terkirim ke pembeli, menunggu jawaban.');
        }

        if ($approval->type === 'restock') {
            $qty = max(1, (int) ($opsi['edit_qty'] ?? $payload['order_qty'] ?? $payload['suggested_qty'] ?? 0));
            $produk = AntreanPersetujuan::produk($approval);
            $supplier = ! empty($payload['supplier_id'])
                ? \App\Models\Supplier::where('store_id', $approval->store_id)->find($payload['supplier_id']) : null;
            $po = null;
            if ($supplier && $produk) {
                $unit = (int) ($payload['unit_price'] ?? 0);
                $po = \App\Models\PurchaseOrder::create([
                    'store_id' => $approval->store_id, 'supplier_id' => $supplier->id,
                    'product_id' => $produk->id, 'qty' => $qty,
                    'unit_price' => $unit, 'total' => $unit * $qty, 'status' => 'dibuat',
                ]);
            }
            $this->log($approval, 'approval:disetujui', 'Usul pesanan ulang disetujui ' . ($approval->decided_by ?? 'Pemilik') . '.', $approval->proposal);
            return $this->selesai($approval, $po
                ? 'Purchase Order #' . $po->id . ' dibuat senilai Rp' . number_format($po->total, 0, ',', '.') . ' untuk ' . $qty . ' pcs.'
                : 'Usul pesanan ulang disetujui dan tercatat sebanyak ' . $qty . ' pcs.');
        }
        if ($approval->type === 'margin') {
            $produk = AntreanPersetujuan::produk($approval);
            $hargaBaru = (int) ($opsi['edit_harga'] ?? $payload['new_price'] ?? 0);
            if ($produk && $hargaBaru > 0) {
                $produk->update(['price' => $hargaBaru]);
                $this->log($approval, 'approval:disetujui', 'Usul audit margin disetujui ' . ($approval->decided_by ?? 'Pemilik') . '.',
                    'Harga ' . $produk->name . ' menjadi Rp' . number_format($hargaBaru, 0, ',', '.'));
                return $this->selesai($approval, 'Harga ' . $produk->name . ' diperbarui ke Rp' . number_format($hargaBaru, 0, ',', '.') . '.');
            }
            return $this->selesai($approval, 'Disetujui, tetapi produk payload tidak ditemukan di toko ini.');
        }
        if ($approval->type === 'catalog') {
            $produk = AntreanPersetujuan::produk($approval);
            $deskripsi = trim((string) ($opsi['edit_deskripsi'] ?? $payload['after'] ?? ''));
            if ($produk && $deskripsi !== '') {
                $produk->update(['description' => $deskripsi]);
                $this->log($approval, 'approval:disetujui', 'Deskripsi terstruktur disetujui ' . ($approval->decided_by ?? 'Pemilik') . '.', 'Deskripsi ' . $produk->name . ' diperbarui.');
                return $this->selesai($approval, 'Deskripsi ' . $produk->name . ' diperbarui di etalase.');
            }
            return $this->selesai($approval, 'Disetujui, tetapi produk payload tidak ditemukan di toko ini.');
        }
        if ($approval->type === 'agent_reply' && $conv) {
            $order = $this->transisiOrder($approval, $payload['order_id'] ?? null, 'waiting_approval', 'created');
            $meta = is_array($payload['meta'] ?? null) ? $payload['meta'] : [];
            $body = trim((string) ($opsi['edit_body'] ?? $payload['body'] ?? ''));
            if ($syarat !== '') $body .= "\n" . $syarat;
            Message::create(['conversation_id' => $conv->id, 'sender' => 'agent', 'body' => $body,
                'meta' => array_merge($meta, ['dari_persetujuan' => $approval->id])]);
            AgentLog::create(['store_id' => $conv->store_id, 'conversation_id' => $conv->id,
                'action' => 'approval:approved', 'context' => json_encode(['approval_id' => $approval->id, 'type' => 'agent_reply', 'order_id' => $order?->id]),
                'reason' => 'Draf balasan Nara disetujui ' . ($approval->decided_by ?? 'Pemilik') . '.', 'result' => 'balasan Nara terkirim ke pembeli']);
            if (! in_array($conv->status, ['human', 'owner'], true)) $conv->update(['status' => 'agent']);
            return $this->selesai($approval, 'Balasan Nara terkirim ke pembeli' . ($order ? ', pesanan #' . $order->id . ' dilepas.' : '.'));
        }
        if ($conv) {
            $produk = AntreanPersetujuan::produk($approval);
            $tambahanSyarat = $syarat !== '' ? ' Syaratnya: ' . $syarat : '';
            if ($approval->type === 'below_floor' && $produk) {
                $harga = (int) ($opsi['edit_harga'] ?? $payload['floor_price'] ?? 0);
                if ($harga <= 0) {
                    return $this->selesai($approval, 'Harga tidak valid (harus di atas Rp0), pesanan tidak dibuat.');
                }
                $qty = max(1, (int) ($opsi['edit_qty'] ?? $payload['qty'] ?? 1));
                $hasil = $this->buatPesanan->buatDisetujui($approval->store, $conv, $produk, $qty, $harga, 'human');
                $pesan = $hasil['ok']
                    ? 'Kabar baik, Kak. Toko menyetujui harga spesial Rp' . number_format($harga, 0, ',', '.') . ' untuk ' . $produk->name . '. Pesanan #' . $hasil['order']->id . ' sudah saya buat ya.' . $tambahanSyarat
                    : 'Kabar baik, Kak. Toko menyetujui harganya, tetapi stoknya baru saja habis. Mohon maaf ya.';
                $this->pesanAgen($conv, $pesan, $approval, 'disetujui, pesanan dibuat lewat tool buat_pesanan');
                return $this->selesai($approval, $hasil['ok'] ? 'Pesanan #' . $hasil['order']->id . ' dibuat senilai Rp' . number_format($hasil['total'], 0, ',', '.') . '.' : 'Disetujui tetapi stok habis, pesanan tidak dibuat.');
            }
            if ($approval->type === 'over_limit' && $produk) {
                $harga = (int) ($opsi['edit_harga'] ?? $payload['price'] ?? 0);
                $qty = max(1, (int) ($opsi['edit_qty'] ?? $payload['qty'] ?? 1));
                $hasil = $this->buatPesanan->buatDisetujui($approval->store, $conv, $produk, $qty, $harga, 'human');
                $pesan = $hasil['ok']
                    ? 'Toko sudah menyetujui, Kak. Pesanan #' . $hasil['order']->id . ' untuk ' . $produk->name . ' sudah saya buat sekarang.' . $tambahanSyarat
                    : 'Toko sudah menyetujui, Kak, tetapi stoknya baru saja habis. Mohon maaf ya.';
                $this->pesanAgen($conv, $pesan, $approval, 'disetujui, pesanan dibuat lewat tool buat_pesanan');
                return $this->selesai($approval, $hasil['ok'] ? 'Pesanan #' . $hasil['order']->id . ' dibuat senilai Rp' . number_format($hasil['total'], 0, ',', '.') . '.' : 'Disetujui tetapi stok habis, pesanan tidak dibuat.');
            }
            if ($approval->type === 'deal_approval') {
                $order = $this->transisiOrder($approval, $payload['order_id'] ?? null, 'waiting_approval', 'created');
                $this->pesanAgen($conv, 'Kabar baik, Kak. Toko menyetujui deal kita, pesanan #' . ($order->id ?? '-') . ' lanjut. Tekan bar Beli Sekarang di bawah untuk checkout sebelum harga dealnya kedaluwarsa 24 jam dari deal dibuat.' . $tambahanSyarat, $approval, 'deal disetujui toko, pesanan lanjut');
                return $this->selesai($approval, 'Deal disetujui, pesanan #' . ($order->id ?? '-') . ' lanjut ke checkout.');
            }
            if ($approval->type === 'refund') {
                // Buat catatan pengajuan resmi berstatus disetujui dari
                // pesanan terbayar terbaru pembeli ini di toko dan produk
                // yang sama, supaya pengembalian manual punya antrean
                // tindak lanjut dan bisa diaudit. Dana belum bergerak.
                $pengajuan = null;
                $pesanan = \App\Models\Order::where('store_id', $approval->store_id)
                    ->when($conv->user_id, fn ($q) => $q->where('user_id', $conv->user_id))
                    ->when($conv->product_id, fn ($q) => $q->where('product_id', $conv->product_id))
                    ->whereIn('status', ['paid', 'packed', 'shipped', 'done'])
                    ->latest('id')->first();
                if ($pesanan && \App\Support\PembayaranQris::bolehRefund($pesanan)
                    && ! \App\Models\PengajuanRefund::where('order_id', $pesanan->id)
                        ->whereIn('status', ['diajukan', 'disetujui'])->exists()) {
                    $nominal = \App\Support\PembayaranQris::sisaRefund($pesanan);
                    if ($nominal > 0) {
                        $pengajuan = \App\Models\PengajuanRefund::create([
                            'order_id' => $pesanan->id, 'store_id' => $approval->store_id,
                            'user_id' => $conv->user_id, 'jenis' => 'refund',
                            'alasan' => 'Disetujui ' . ($approval->decided_by ?? 'Pemilik') . ' dari antrean persetujuan chat.',
                            'nominal' => $nominal, 'status' => 'disetujui',
                            'diputuskan_pada' => now(),
                        ]);
                    }
                }
                $this->pesanAgen($conv, 'Toko sudah menyetujui pengembalian dana untuk pesananmu, Kak. Pengembaliannya diproses manual oleh toko, kamu dikabari lagi sesudah dana benar benar terkirim. Mohon maaf atas ketidaknyamanannya.' . $tambahanSyarat, $approval, 'refund disetujui toko, menunggu pengembalian manual');
                return $this->selesai($approval, $pengajuan
                    ? 'Refund disetujui dan tercatat sebagai pengajuan #' . $pengajuan->id . ' menunggu pengembalian manual toko.'
                    : 'Refund disetujui toko, pembeli dikabari menunggu pengembalian manual. Pesanan terbayar yang cocok tidak ditemukan, jadi belum ada catatan pengajuan.');
            }
            if ($approval->type === 'complaint') {
                $this->pesanAgen($conv, 'Toko sudah membaca komplainmu dan menyetujui penanganan barang pengganti, Kak. Toko akan mengabari jadwal kirimnya, belum terkirim sekarang. Mohon maaf atas ketidaknyamanannya.' . $tambahanSyarat, $approval, 'komplain disetujui toko, pengganti menunggu jadwal kirim');
                return $this->selesai($approval, 'Komplain disetujui, barang pengganti menunggu jadwal kirim toko.');
            }
            $this->pesanAgen($conv, 'Usulan kamu sudah disetujui toko, Kak. Saya lanjutkan prosesnya ya.' . $tambahanSyarat, $approval, 'disetujui toko');
            $conv->update(['status' => 'agent']);
            return $this->selesai($approval, 'Disetujui, agen melanjutkan chat.');
        }
        return $this->selesai($approval, 'Disetujui dan tercatat.');
    }

    /** Tolak dengan alasan cepat atau pola. Alasan dikirim sopan ke pembeli. */
    public function tolak(Approval $approval, array $opsi = []): array {
        if (! $this->klaim($approval, 'rejected', $opsi)) {
            return ['ok' => false, 'pesan' => 'Sudah diputuskan sebelumnya, tidak dieksekusi lagi.'];
        }
        $approval->refresh();
        $payload = $approval->payload ?? [];
        $alasan = trim((string) ($opsi['alasan'] ?? ''));
        $conv = $approval->conversation;
        if ($conv) {
            if ($approval->type === 'deal_approval') {
                $this->transisiOrder($approval, $payload['order_id'] ?? null, 'waiting_approval', 'cancelled', true);
            }
            if ($approval->type === 'agent_reply') {
                $order = $this->transisiOrder($approval, $payload['order_id'] ?? null, 'waiting_approval', 'cancelled', true);
                Message::create(['conversation_id' => $conv->id, 'sender' => 'system',
                    'body' => 'Maaf Kak, toko belum menyetujui balasan Nara untuk pesan terakhir, jadi balasan itu tidak dikirim. Kakak bisa mengirim pesan lagi atau menunggu pemilik membalas langsung.',
                    'meta' => ['jenis' => 'balasan_agen_ditolak', 'approval_id' => $approval->id]]);
                AgentLog::create(['store_id' => $conv->store_id, 'conversation_id' => $conv->id,
                    'action' => 'approval:rejected', 'context' => json_encode(['approval_id' => $approval->id, 'type' => 'agent_reply', 'order_id' => $order?->id]),
                    'reason' => 'Draf balasan Nara ditolak ' . ($approval->decided_by ?? 'Pemilik') . '.', 'result' => 'draf tidak terkirim']);
                if (! in_array($conv->status, ['human', 'owner'], true)) $conv->update(['status' => 'agent']);
                return $this->selesai($approval, 'Draf balasan Nara ditolak dan tidak dikirim.');
            }
            $pesan = $approval->type === 'deal_approval'
                ? 'Maaf Kak, toko belum bisa menyetujui deal ini, jadi pesanannya dibatalkan dan stoknya dikembalikan. Kalau mau, kita bisa nego lagi dari awal.'
                : ($approval->type === 'below_floor'
                ? 'Maaf Kak, toko belum bisa menyetujui harga itu. Penawaran terbaik dari saya tetap Rp' . number_format((int) ($payload['last_agent_price'] ?? 0), 0, ',', '.') . ' ya.'
                : ($approval->type === 'refund'
                    ? 'Maaf Kak, toko belum bisa menyetujui pengembalian dana untuk pesanan ini.'
                    : 'Maaf Kak, toko belum bisa menyetujui usulan itu untuk saat ini.'));
            if ($alasan !== '') $pesan .= ' ' . $alasan;
            $this->pesanAgen($conv, $pesan, $approval, 'ditolak toko, agen menahan harga terakhir');
            $conv->update(['status' => 'agent']);
            return $this->selesai($approval, 'Ditolak' . ($alasan !== '' ? ' dengan alasan: ' . $alasan : '') . ' Pembeli sudah dikabari.');
        }
        $this->log($approval, 'approval:ditolak', 'Usul ditolak ' . ($approval->decided_by ?? 'Pemilik') . '.', $alasan !== '' ? $alasan : $approval->proposal);
        return $this->selesai($approval, 'Ditolak dan tercatat' . ($alasan !== '' ? ' dengan alasan: ' . $alasan : '.'));
    }

    /** Klaim atomik, hanya satu keputusan yang menang. */
    private function klaim(Approval $approval, string $status, array $opsi): bool {
        return DB::transaction(function () use ($approval, $status, $opsi) {
            $locked = Approval::whereKey($approval->id)->lockForUpdate()->first();
            if (! $locked || $locked->status !== 'pending') return false;
            $edit = array_filter([
                'edit_harga' => $opsi['edit_harga'] ?? null, 'edit_qty' => $opsi['edit_qty'] ?? null,
                'edit_body' => $opsi['edit_body'] ?? null, 'edit_deskripsi' => $opsi['edit_deskripsi'] ?? null,
            ], fn ($v) => $v !== null && $v !== '');
            $locked->update([
                'status' => $status,
                'decided_by' => $opsi['diputuskan_oleh'] ?? 'Pemilik',
                'decided_at' => now(),
                'decided_via' => $opsi['via'] ?? 'manual',
                'conditions' => trim((string) ($opsi['syarat'] ?? '')) ?: null,
                'decision_note' => trim((string) ($opsi['catatan'] ?? '')) ?: null,
                'counter_price' => (int) ($opsi['counter_harga'] ?? 0) ?: null,
                'edited_payload' => $edit ?: null,
                'reject_reason' => trim((string) ($opsi['alasan'] ?? '')) ?: null,
            ]);
            return true;
        });
    }

    private function selesai(Approval $approval, string $hasil): array {
        $approval->update(['outcome' => $hasil, 'outcome_at' => now()]);
        $conv = $approval->conversation;
        if ($conv && $conv->status === 'waiting_human') $conv->update(['status' => 'agent']);
        return ['ok' => true, 'pesan' => $hasil];
    }
    private function log(Approval $approval, string $aksi, string $alasan, string $hasil): void {
        AgentLog::create(['store_id' => $approval->store_id, 'action' => $aksi,
            'context' => json_encode(['approval_id' => $approval->id, 'type' => $approval->type, 'via' => $approval->decided_via]),
            'reason' => $alasan, 'result' => $hasil]);
    }
    private function transisiOrder(Approval $approval, $orderId, string $dari, string $ke, bool $restock = false): ?\App\Models\Order {
        if (! $orderId) return null;
        return DB::transaction(function () use ($approval, $orderId, $dari, $ke, $restock) {
            $order = \App\Models\Order::whereKey($orderId)->where('store_id', $approval->store_id)->lockForUpdate()->first();
            if (! $order || $order->status !== $dari) return $order;
            // Deal kedaluwarsa tidak dilepas: pembatalan otomatis yang
            // mengembalikan stok dan kuota, bukan persetujuan terlambat.
            if ($ke === 'created' && $order->deal_expires_at && $order->deal_expires_at->isPast()
                && ! $order->deal_checkout_at) return $order;
            if ($restock && ! $order->deal_checkout_at && $order->product_id) {
                $produk = Product::whereKey($order->product_id)->where('store_id', $approval->store_id)->lockForUpdate()->first();
                if ($produk) {
                    $produk->increment('stock', $order->qty);
                    $produk->decrement('sold_count', min($order->qty, max(0, $produk->sold_count)));
                }
            }
            $order->update(['status' => $ke]);
            if ($ke === 'cancelled') \App\Support\KuponPromo::pulihkanKuota($order);
            return $order;
        });
    }
    private function pesanAgen($conv, string $body, Approval $approval, string $hasil, array $metaTambahan = []): void {
        Message::create(['conversation_id' => $conv->id, 'sender' => 'agent', 'body' => $body,
            'meta' => array_merge(['dari_persetujuan' => $approval->id], $metaTambahan)]);
        AgentLog::create(['store_id' => $conv->store_id, 'conversation_id' => $conv->id,
            'action' => 'approval:' . $approval->status, 'context' => json_encode(['approval_id' => $approval->id, 'type' => $approval->type, 'via' => $approval->decided_via]),
            'reason' => 'Keputusan ' . ($approval->decided_by ?? 'Pemilik') . ' pada Antrean Persetujuan.', 'result' => $hasil]);
    }
}
