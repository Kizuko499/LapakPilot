<?php
namespace App\Http\Controllers;
use App\Models\AgentLog;
use App\Models\Approval;
use App\Models\Message;
use App\Models\Product;
use App\Services\Agent\Tools\BuatPesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class ApprovalController extends Controller {
    public function index() {
        $sid = $this->tokoAktif()->id;
        return view('persetujuan.index', [
            'title' => 'Persetujuan',
            'pending' => Approval::with('conversation.product')->where('store_id', $sid)->where('status', 'pending')->latest()->get(),
            'riwayat' => Approval::with('conversation')->where('store_id', $sid)->where('status', '!=', 'pending')->latest()->limit(10)->get(),
        ]);
    }
    public function approve(Approval $approval, BuatPesanan $buatPesanan) {
        $this->pastikanMilikToko($approval);
        if (! $this->klaimKeputusan($approval, 'approved')) return back();
        $approval->refresh();
        $conv = $approval->conversation;
        if ($approval->type === 'restock') {
            $payload = $approval->payload ?? [];
            $po = null;
            $produkRestock = $this->produkMilikApproval($approval, $payload['product_id'] ?? null);
            $supplier = !empty($payload['supplier_id'])
                ? \App\Models\Supplier::where('store_id', $approval->store_id)->find($payload['supplier_id']) : null;
            if ($supplier && $produkRestock) {
                $po = \App\Models\PurchaseOrder::create([
                    'store_id' => $approval->store_id, 'supplier_id' => $supplier->id,
                    'product_id' => $produkRestock->id, 'qty' => (int) ($payload['order_qty'] ?? $payload['suggested_qty'] ?? 0),
                    'unit_price' => (int) ($payload['unit_price'] ?? 0), 'total' => (int) ($payload['total_cost'] ?? 0),
                    'status' => 'dibuat',
                ]);
            }
            \App\Models\AgentLog::create(['store_id' => $approval->store_id, 'action' => 'approval:disetujui',
                'context' => json_encode(['approval_id' => $approval->id, 'type' => 'restock', 'po_id' => $po?->id]),
                'reason' => 'Pemilik menyetujui usul pesanan ulang.', 'result' => $approval->proposal]);
            return back()->with('sukses', $po
                ? 'Disetujui. Purchase Order #' . $po->id . ' dibuat ke pemasok terpilih senilai Rp' . number_format($po->total, 0, ',', '.') . '.'
                : 'Usul pesanan ulang disetujui dan tercatat. Tinggal pesan ke pemasok sesuai jumlah usul.');
        }
        if ($approval->type === 'margin') {
            $payload = $approval->payload ?? [];
            $product = $this->produkMilikApproval($approval, $payload['product_id'] ?? null);
            if ($product) {
                $product->update(['price' => (int) $payload['new_price']]);
                \App\Models\AgentLog::create(['store_id' => $approval->store_id, 'action' => 'approval:disetujui',
                    'context' => json_encode(['approval_id' => $approval->id, 'type' => 'margin']),
                    'reason' => 'Pemilik menyetujui usul audit margin.', 'result' => 'Harga ' . $product->name . ' menjadi Rp' . number_format((int) $payload['new_price'], 0, ',', '.')]);
                return back()->with('sukses', 'Harga ' . $product->name . ' diperbarui ke Rp' . number_format((int) $payload['new_price'], 0, ',', '.') . ' sesuai usul audit margin.');
            }
            return back();
        }
        if ($approval->type === 'catalog') {
            $payload = $approval->payload ?? [];
            $product = $this->produkMilikApproval($approval, $payload['product_id'] ?? null);
            if ($product) {
                $product->update(['description' => $payload['after'] ?? $product->description]);
                \App\Models\AgentLog::create(['store_id' => $approval->store_id, 'action' => 'approval:disetujui',
                    'context' => json_encode(['approval_id' => $approval->id, 'type' => 'catalog']),
                    'reason' => 'Pemilik menyetujui deskripsi terstruktur.', 'result' => 'Deskripsi ' . $product->name . ' diperbarui.']);
                return back()->with('sukses', 'Deskripsi ' . $product->name . ' sudah memakai format terstruktur di etalase.');
            }
            return back();
        }
        if ($approval->type === 'agent_reply' && $conv) {
            $payload = $approval->payload ?? [];
            $order = $this->transisiOrderPayload($approval, $payload['order_id'] ?? null, 'waiting_approval', 'created');
            $meta = is_array($payload['meta'] ?? null) ? $payload['meta'] : [];
            Message::create([
                'conversation_id' => $conv->id, 'sender' => 'agent',
                'body' => (string) ($payload['body'] ?? ''),
                'meta' => array_merge($meta, ['dari_persetujuan' => $approval->id]),
            ]);
            AgentLog::create(['store_id' => $conv->store_id, 'conversation_id' => $conv->id,
                'action' => 'approval:approved', 'context' => json_encode(['approval_id' => $approval->id, 'type' => 'agent_reply', 'order_id' => $order?->id]),
                'reason' => 'Pemilik menyetujui draf balasan agen.', 'result' => 'balasan agen terkirim ke pembeli']);
            if (!in_array($conv->status, ['human', 'owner'], true)) $conv->update(['status' => 'agent']);
            return back()->with('sukses', 'Balasan agen disetujui dan sudah terkirim ke pembeli.');
        }
        if ($conv) {
            $payload = $approval->payload ?? [];
            $product = $this->produkMilikApproval($approval, $payload['product_id'] ?? null);
            if ($approval->type === 'below_floor' && $product) {
                $hasil = $buatPesanan->buatDisetujui($approval->store, $conv, $product, 1, (int) $payload['floor_price'], 'human');
                $pesan = $hasil['ok']
                    ? 'Kabar baik, Kak. Pemilik menyetujui harga spesial Rp' . number_format((int) $payload['floor_price'], 0, ',', '.') . ' + gratis ongkir untuk ' . $product->name . '. Pesanan #' . $hasil['order']->id . ' sudah saya buat ya.'
                    : 'Kabar baik, Kak. Pemilik menyetujui harganya, tetapi stoknya baru saja habis. Mohon maaf ya.';
                $this->pesanAgen($conv, $pesan, $approval, 'disetujui, pesanan dibuat lewat tool buat_pesanan');
            } elseif ($approval->type === 'over_limit' && $product) {
                $hasil = $buatPesanan->buatDisetujui($approval->store, $conv, $product, (int) ($payload['qty'] ?? 1), (int) $payload['price'], 'human');
                $pesan = $hasil['ok']
                    ? 'Pemilik sudah menyetujui, Kak. Pesanan #' . $hasil['order']->id . ' untuk ' . $product->name . ' sudah saya buat sekarang.'
                    : 'Pemilik sudah menyetujui, Kak, tetapi stoknya baru saja habis. Mohon maaf ya.';
                $this->pesanAgen($conv, $pesan, $approval, 'disetujui, pesanan dibuat lewat tool buat_pesanan');
            } elseif ($approval->type === 'deal_approval') {
                $order = $this->transisiOrderPayload($approval, $payload['order_id'] ?? null, 'waiting_approval', 'created');
                $this->pesanAgen($conv, 'Kabar baik, Kak. Toko menyetujui deal kita, pesanan #' . ($order->id ?? '-') . ' lanjut. Tekan bar Beli Sekarang di bawah untuk checkout sebelum harga dealnya kedaluwarsa 24 jam dari deal dibuat.', $approval, 'deal disetujui toko, pesanan lanjut');
            } elseif ($approval->type === 'refund') {
                $this->pesanAgen($conv, 'Pemilik sudah menyetujui pengembalian dana untuk pesananmu, Kak. Dana dikembalikan lewat metode pembayaran awal dalam 1 sampai 3 hari kerja. Mohon maaf atas ketidaknyamanannya.', $approval, 'refund disetujui pemilik secara manual');
            } elseif ($approval->type === 'complaint') {
                $this->pesanAgen($conv, 'Pemilik sudah membaca komplainmu dan menyetujui pengiriman barang pengganti, Kak. Penggantinya kami kirim hari ini juga. Mohon maaf atas ketidaknyamanannya.', $approval, 'komplain disetujui pemilik, barang pengganti dikirim');
            } else {
                $this->pesanAgen($conv, 'Usulan kamu sudah disetujui pemilik, Kak. Saya lanjutkan prosesnya ya.', $approval, 'disetujui pemilik');
            }
            $conv->update(['status' => 'agent']);
        }
        return back()->with('sukses', 'Persetujuan diberikan. Agen sudah melanjutkan chat dan menjalankan keputusannya.');
    }
    public function reject(Approval $approval) {
        $this->pastikanMilikToko($approval);
        if (! $this->klaimKeputusan($approval, 'rejected')) return back();
        $approval->refresh();
        $conv = $approval->conversation;
        if ($conv) {
            $payload = $approval->payload ?? [];
            if ($approval->type === 'deal_approval') {
                $this->transisiOrderPayload($approval, $payload['order_id'] ?? null, 'waiting_approval', 'cancelled', true);
            }
            if ($approval->type === 'agent_reply') {
                $order = $this->transisiOrderPayload($approval, $payload['order_id'] ?? null, 'waiting_approval', 'cancelled', true);
                Message::create(['conversation_id' => $conv->id, 'sender' => 'system',
                    'body' => 'Maaf Kak, pemilik belum menyetujui balasan agen untuk pesan terakhir, jadi balasan itu tidak dikirim. Kakak bisa mengirim pesan lagi atau menunggu pemilik membalas langsung.',
                    'meta' => ['jenis' => 'balasan_agen_ditolak', 'approval_id' => $approval->id]]);
                AgentLog::create(['store_id' => $conv->store_id, 'conversation_id' => $conv->id,
                    'action' => 'approval:rejected', 'context' => json_encode(['approval_id' => $approval->id, 'type' => 'agent_reply', 'order_id' => $order?->id]),
                    'reason' => 'Pemilik menolak draf balasan agen.', 'result' => 'draf tidak terkirim']);
                if (!in_array($conv->status, ['human', 'owner'], true)) $conv->update(['status' => 'agent']);
                return back()->with('sukses', 'Draf balasan agen ditolak dan tidak dikirim ke pembeli.');
            }
            $pesan = $approval->type === 'deal_approval'
                ? 'Maaf Kak, toko belum bisa menyetujui deal ini, jadi pesanannya dibatalkan dan stoknya dikembalikan. Kalau mau, kita bisa nego lagi dari awal.'
                : ($approval->type === 'below_floor'
                ? 'Maaf Kak, pemilik belum bisa menyetujui harga itu. Penawaran terbaik dari saya tetap Rp' . number_format((int) ($payload['last_agent_price'] ?? 0), 0, ',', '.') . ' ya.'
                : ($approval->type === 'refund'
                    ? 'Maaf Kak, pemilik belum bisa menyetujui pengembalian dana untuk pesanan ini.'
                    : 'Maaf Kak, pemilik belum bisa menyetujui usulan itu untuk saat ini.'));
            $this->pesanAgen($conv, $pesan, $approval, 'ditolak pemilik, agen menahan harga terakhir');
            $conv->update(['status' => 'agent']);
        }
        return back()->with('sukses', 'Usulan ditolak. Agen sudah memberi tahu pembeli dengan sopan.');
    }
    public function takeover(Approval $approval) {
        $this->pastikanMilikToko($approval);
        $conv = $approval->conversation;
        if ($conv) {
            $conv->update(['status' => 'human']);
            return redirect('/kotak-masuk/' . $conv->id)->with('sukses', 'Chat diambil alih. Agen berhenti menjawab sampai kamu mengembalikannya.');
        }
        return back();
    }
    /** Produk payload hanya sah bila milik toko approval ini. */
    private function produkMilikApproval(Approval $approval, $productId): ?Product
    {
        if (! $productId) return null;
        return Product::where('store_id', $approval->store_id)->find($productId);
    }

    /** Pesanan payload hanya sah bila milik toko approval ini. */
    private function orderMilikApproval(Approval $approval, $orderId): ?\App\Models\Order
    {
        if (! $orderId) return null;
        return \App\Models\Order::with('product')->where('store_id', $approval->store_id)->find($orderId);
    }

    /**
     * Klaim keputusan secara atomik. Klik ganda Setujui/Tolak bersamaan
     * hanya satu yang menang, sisanya berhenti sebelum menjalankan aksi.
     */
    private function klaimKeputusan(Approval $approval, string $status): bool
    {
        return DB::transaction(function () use ($approval, $status) {
            $locked = Approval::whereKey($approval->id)->lockForUpdate()->first();
            if (! $locked || $locked->status !== 'pending') return false;
            $locked->update(['status' => $status, 'decided_by' => 'Pemilik', 'decided_at' => now()]);
            return true;
        });
    }

    /** Transisi pesanan payload dengan kunci baris dan cek ulang status. */
    private function transisiOrderPayload(Approval $approval, $orderId, string $dari, string $ke, bool $restock = false): ?\App\Models\Order
    {
        if (! $orderId) return null;
        return DB::transaction(function () use ($approval, $orderId, $dari, $ke, $restock) {
            $order = \App\Models\Order::whereKey($orderId)->where('store_id', $approval->store_id)->lockForUpdate()->first();
            if (! $order || $order->status !== $dari) return $order;
            if ($restock && ! $order->deal_checkout_at && $order->product_id) {
                $produk = Product::whereKey($order->product_id)->lockForUpdate()->first();
                if ($produk) {
                    $produk->increment('stock', $order->qty);
                    $produk->decrement('sold_count', min($order->qty, max(0, $produk->sold_count)));
                }
            }
            $order->update(['status' => $ke]);
            return $order;
        });
    }

    private function pesanAgen($conv, string $body, Approval $approval, string $hasil): void {
        Message::create(['conversation_id' => $conv->id, 'sender' => 'agent', 'body' => $body,
            'meta' => ['dari_persetujuan' => $approval->id]]);
        AgentLog::create(['store_id' => $conv->store_id, 'conversation_id' => $conv->id,
            'action' => 'approval:' . $approval->status, 'context' => json_encode(['approval_id' => $approval->id, 'type' => $approval->type]),
            'reason' => 'Keputusan pemilik pada Antrean Persetujuan.', 'result' => $hasil]);
    }
}
