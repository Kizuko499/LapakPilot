<?php
namespace App\Http\Controllers;
use App\Models\AgentLog;
use App\Models\Approval;
use App\Models\Conversation;
use App\Models\Product;
use App\Models\Store;
use App\Services\Agent\AgentService;
use Illuminate\Http\Request;
class InboxController extends Controller {
    public function index() {
        $sid = $this->tokoAktif()->id;
        $convs = Conversation::with('product')->where('store_id', $sid)->latest()->get();
        return view('inbox.index', ['title' => 'Kotak Masuk', 'conversations' => $convs,
            'products' => Product::where('store_id', $sid)->where('is_active', true)->get()]);
    }
    public function show(Conversation $conversation) {
        $this->pastikanMilikToko($conversation);
        $conversation->load(['messages', 'product']);
        $logs = AgentLog::where('conversation_id', $conversation->id)->latest()->get();
        $approvalKomplain = Approval::where('conversation_id', $conversation->id)
            ->whereIn('type', ['complaint', 'refund'])->latest()->first();
        $isKomplain = $approvalKomplain !== null || $conversation->channel === 'penjual';
        return view('inbox.show', ['title' => 'Chat ' . $conversation->buyer_name,
            'conversation' => $conversation, 'logs' => $logs,
            'isKomplain' => $isKomplain,
            'balasanCepat' => $isKomplain ? $this->balasanCepatKomplain($conversation) : []]);
    }
    public function store(Request $request) {
        $data = $request->validate(['buyer_name' => ['required', 'string', 'max:60'], 'product_id' => ['nullable', 'exists:products,id']]);
        $store = $this->tokoAktif();
        $conv = Conversation::create(['store_id' => $store->id, 'buyer_name' => $data['buyer_name'],
            'product_id' => $data['product_id'] ?? null, 'channel' => 'simulasi', 'status' => 'agent']);
        return redirect('/kotak-masuk/' . $conv->id);
    }
    public function send(Request $request, Conversation $conversation, AgentService $agent) {
        $this->pastikanMilikToko($conversation);
        $data = $request->validate(['body' => ['required', 'string', 'max:1000']]);
        if (in_array($conversation->status, ['human', 'owner'], true)) {
            \App\Models\Message::create(['conversation_id' => $conversation->id, 'sender' => 'buyer', 'body' => $data['body']]);
            return back()->with('sukses', 'Pesan pembeli tercatat. Agen sedang diam karena chat kamu ambil alih.');
        }
        if ($conversation->status === 'waiting_human') {
            \App\Models\Message::create(['conversation_id' => $conversation->id, 'sender' => 'buyer', 'body' => $data['body']]);
            return back()->with('sukses', 'Pesan pembeli tercatat. Chat sedang menunggu keputusan pemilik di Antrean Persetujuan.');
        }
        $agent->handle($conversation, $data['body']);
        return back();
    }
    public function ambilAlih(Conversation $conversation) {
        $this->pastikanMilikToko($conversation);
        if ($conversation->status !== 'human') {
            $conversation->update(['status' => 'human']);
            AgentLog::create(['store_id' => $conversation->store_id, 'conversation_id' => $conversation->id,
                'action' => 'ambil_alih_penjual', 'context' => json_encode(['status' => 'human']),
                'reason' => 'Penjual mengambil alih chat dari Agen AI.', 'result' => 'Agen berhenti membalas otomatis.']);
        }
        return back()->with('sukses', 'Chat diambil alih penjual. Agen AI berhenti membalas otomatis.');
    }
    public function ownerReply(Request $request, Conversation $conversation) {
        $this->pastikanMilikToko($conversation);
        $data = $request->validate(['body' => ['required', 'string', 'max:1000']]);
        $baruAmbilAlih = $conversation->status !== 'human';
        \App\Models\Message::create(['conversation_id' => $conversation->id, 'sender' => 'owner', 'body' => $data['body']]);
        if (in_array($conversation->status, ['agent', 'waiting_human', 'owner'], true)) {
            $conversation->update(['status' => 'human']);
        }
        if ($baruAmbilAlih) {
            AgentLog::create(['store_id' => $conversation->store_id, 'conversation_id' => $conversation->id,
                'action' => 'ambil_alih_penjual', 'context' => json_encode(['status' => 'human']),
                'reason' => 'Penjual membalas langsung sebagai penjual.', 'result' => 'Agen berhenti membalas otomatis.']);
        }
        return back()->with('sukses', 'Balasan penjual terkirim. Agen berhenti menjawab sampai chat diserahkan kembali.');
    }
    public function returnToAgent(Conversation $conversation) {
        $this->pastikanMilikToko($conversation);
        $conversation->update(['status' => 'agent']);
        AgentLog::create(['store_id' => $conversation->store_id, 'conversation_id' => $conversation->id,
            'action' => 'serahkan_ke_agen', 'context' => json_encode(['status' => 'agent']),
            'reason' => 'Penjual menyerahkan chat kembali ke Agen AI.', 'result' => 'Agen lanjut membalas di dalam pagar pemilik.']);
        return back()->with('sukses', 'Chat diserahkan ke Agen AI. Agen lanjut membalas di dalam pagar pemilik.');
    }
    /** Template awal untuk komplain. Penjual memilih lalu mengedit teksnya sebelum menekan kirim. */
    private function balasanCepatKomplain(Conversation $conversation): array {
        $nama = $conversation->buyer_name;
        $produk = $conversation->product?->name;
        $konteks = $produk ? ' untuk ' . $produk : '';
        return [
            ['label' => 'Minta maaf dan periksa', 'teks' => 'Halo Kak ' . $nama . ', mohon maaf atas kendala' . $konteks . '. Saya pemilik toko dan sedang memeriksa pesanan Kakak sekarang. Saya kabari hasil pemeriksaannya di chat ini ya.'],
            ['label' => 'Minta foto atau video', 'teks' => 'Halo Kak ' . $nama . ', mohon maaf atas kendalanya. Boleh kirim foto atau video bagian yang bermasalah' . $konteks . ' di chat ini? Bukti itu membantu saya memeriksa dan menentukan penyelesaian yang tepat.'],
            ['label' => 'Salah kirim', 'teks' => 'Halo Kak ' . $nama . ', mohon maaf barang yang diterima tidak sesuai. Saya periksa catatan pengiriman' . $konteks . ' dulu, lalu saya kabari pilihan penyelesaiannya di chat ini.'],
            ['label' => 'Barang rusak', 'teks' => 'Halo Kak ' . $nama . ', mohon maaf barangnya rusak. Tolong jangan dibuang dulu ya. Saya periksa kondisinya dari bukti yang Kakak kirim, lalu saya putuskan penyelesaian penggantian atau pengembalian dananya.'],
            ['label' => 'Proses pengembalian dana', 'teks' => 'Halo Kak ' . $nama . ', permohonan pengembalian dana' . $konteks . ' sedang saya periksa sebagai pemilik toko. Keputusan dan langkah berikutnya saya kabari di chat ini, mohon ditunggu ya.'],
        ];
    }
}
