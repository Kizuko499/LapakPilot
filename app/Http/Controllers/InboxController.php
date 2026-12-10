<?php
namespace App\Http\Controllers;
use App\Models\AgentLog;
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
        return view('inbox.show', ['title' => 'Chat ' . $conversation->buyer_name,
            'conversation' => $conversation, 'logs' => $logs]);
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
        if ($conversation->status === 'human') {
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
    public function ownerReply(Request $request, Conversation $conversation) {
        $this->pastikanMilikToko($conversation);
        $data = $request->validate(['body' => ['required', 'string', 'max:1000']]);
        \App\Models\Message::create(['conversation_id' => $conversation->id, 'sender' => 'owner', 'body' => $data['body']]);
        return back();
    }
    public function returnToAgent(Conversation $conversation) {
        $this->pastikanMilikToko($conversation);
        $conversation->update(['status' => 'agent']);
        return back()->with('sukses', 'Chat dikembalikan ke agen.');
    }
}
