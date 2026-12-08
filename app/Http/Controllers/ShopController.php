<?php
namespace App\Http\Controllers;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Services\Agent\AgentService;
use Illuminate\Http\Request;
class ShopController extends Controller {
    public function index() {
        $store = Store::firstOrFail();
        return view('shop.index', ['store' => $store,
            'products' => $store->products()->where('is_active', true)->orderBy('name')->get()]);
    }
    public function product(Product $product) {
        return view('shop.product', ['store' => Store::firstOrFail(), 'product' => $product]);
    }
    public function startChat(Request $request, AgentService $agent) {
        $data = $request->validate([
            'buyer_name' => ['required', 'string', 'max:60'],
            'product_id' => ['nullable', 'integer'],
            'pesan_awal' => ['nullable', 'string', 'max:300'],
        ]);
        $conv = Conversation::create(['store_id' => Store::firstOrFail()->id,
            'buyer_name' => $data['buyer_name'], 'product_id' => $data['product_id'] ?? null, 'status' => 'agent']);
        if (!empty($data['pesan_awal'])) $agent->handle($conv, $data['pesan_awal']);
        return redirect('/toko/chat/' . $conv->id);
    }
    public function chat(Conversation $conversation) {
        return view('shop.chat', ['store' => Store::firstOrFail(), 'conversation' => $conversation,
            'messages' => $conversation->messages()->orderBy('id')->get()]);
    }
    public function send(Request $request, Conversation $conversation, AgentService $agent) {
        $data = $request->validate(['body' => ['required', 'string', 'max:1000']]);
        if ($conversation->status === 'agent') {
            $agent->handle($conversation, $data['body']);
        } else {
            Message::create(['conversation_id' => $conversation->id, 'sender' => 'buyer', 'body' => $data['body']]);
        }
        return back();
    }
    public function orders(Request $request) {
        $nama = $request->query('nama');
        $orders = $nama ? Order::with('product')->where('buyer_name', $nama)->latest()->get() : collect();
        return view('shop.orders', ['store' => Store::firstOrFail(), 'orders' => $orders, 'nama' => $nama]);
    }
}
