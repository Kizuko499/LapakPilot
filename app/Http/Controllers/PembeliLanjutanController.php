<?php
namespace App\Http\Controllers;
use App\Models\Conversation;
use App\Models\Kupon;
use App\Models\Message;
use App\Models\NegoLanjutan;
use App\Models\Order;
use App\Models\PoinPenukaran;
use App\Models\Product;
use App\Models\Store;
use App\Models\TokoDiikuti;
use App\Support\PoinHemat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PembeliLanjutanController extends Controller {
    /** Chat penjual langsung dari detail produk, terpisah dari agen nego. */
    public function chatPenjualProduk(Product $product) {
        abort_unless($product->is_active && ! $product->archived_at && $product->store?->is_active, 404);
        abort_if(auth()->user()?->akunPenjual(), 403, 'Akun penjual tidak bisa chat sebagai pembeli.');
        $conv = Conversation::firstOrCreate(
            ['store_id' => $product->store_id, 'user_id' => auth()->id(), 'channel' => 'penjual', 'product_id' => $product->id],
            ['buyer_name' => auth()->user()->name, 'status' => 'owner']);
        if ($conv->wasRecentlyCreated) \App\Models\ProductEvent::catat($product, 'chat');
        if ($conv->status === 'agent') $conv->update(['status' => 'owner']);
        if ($conv->messages()->count() === 0) {
            Message::create(['conversation_id' => $conv->id, 'sender' => 'system',
                'body' => 'Chat penjual untuk ' . $product->name . '. Tulis pertanyaanmu, pemilik toko yang membalas di sini.']);
        }
        return redirect('/toko/chat/' . $conv->id);
    }

    public function ikutiToko(Store $store) {
        abort_unless($store->is_active, 404);
        if (auth()->user()?->akunPenjual()) {
            TokoDiikuti::where('user_id', auth()->id())->delete();
            abort(403, 'Akun penjual tidak bisa mengikuti toko mana pun.');
        }
        $ada = TokoDiikuti::where('user_id', auth()->id())->where('store_id', $store->id)->first();
        if ($ada) { $ada->delete(); return back()->with('sukses', 'Berhenti mengikuti ' . $store->name . '.'); }
        TokoDiikuti::create(['user_id' => auth()->id(), 'store_id' => $store->id]);
        return back()->with('sukses', 'Mengikuti ' . $store->name . '. Produk baru dan promo toko ini muncul di Notifikasi.');
    }

    /** Harga terakhir yang benar benar ditawarkan agen, bukan harga lantai eskalasi. */
    public static function hargaTerakhirNego(Conversation $conv): int {
        $pesan = $conv->messages()->where('sender', 'agent')->orderByDesc('id')->get()
            ->first(fn ($m) => in_array($m->meta['decision'] ?? null, ['counter', 'accept'], true) && isset($m->meta['agent_price']));
        if ($pesan) return (int) $pesan->meta['agent_price'];
        $order = Order::where('conversation_id', $conv->id)->where('status', 'cancelled')->latest('id')->first();
        if ($order && $order->qty > 0) return intdiv((int) $order->final_price, (int) $order->qty);
        return (int) ($conv->product?->price ?? 0);
    }

    public function negoLanjutan() {
        $user = auth()->user();
        $pengajuan = NegoLanjutan::with(['conversation', 'store.guardrail', 'product', 'counterKupon'])
            ->where('user_id', $user->id)->latest()->get();
        foreach ($pengajuan as $n) \App\Support\NegoLanjutanPenjual::segarkanKedaluwarsa($n);
        $pengajuan = $pengajuan->map(fn ($n) => $n->fresh(['conversation', 'store.guardrail', 'product', 'counterKupon']));
        $convIds = $pengajuan->where('status', 'pending')->pluck('conversation_id');
        $kandidat = Conversation::with(['store', 'product', 'messages'])
            ->where('user_id', $user->id)->whereNotNull('product_id')
            ->where(fn ($q) => $q->whereNull('channel')->orWhere('channel', '!=', 'penjual'))
            ->latest()->get()
            ->filter(function ($c) use ($convIds) {
                if (! $c->product || ! $c->product->negotiable || $convIds->contains($c->id)) return false;
                $aktif = Order::where('conversation_id', $c->id)
                    ->whereIn('status', ['waiting_approval', 'created', 'paid', 'packed', 'shipped'])->exists();
                if ($aktif) return false;
                $adaNego = $c->messages->contains(fn ($m) => $m->sender === 'buyer')
                    || Order::where('conversation_id', $c->id)->where('status', 'cancelled')->exists();
                return $adaNego;
            })
            ->map(fn ($c) => ['conv' => $c, 'harga' => self::hargaTerakhirNego($c)])->values();
        return view('shop.nego-lanjutan', ['store' => null, 'pengajuan' => $pengajuan, 'kandidat' => $kandidat]);
    }

    public function ajukanNegoLanjutan(Conversation $conversation) {
        abort_unless($conversation->user_id !== null && $conversation->user_id === auth()->id(), 403);
        abort_if(auth()->user()?->akunPenjual(), 403, 'Akun penjual tidak bisa menawar sebagai pembeli.');
        abort_if($conversation->channel === 'penjual', 403, 'Chat penjual bukan chat nego agen.');
        abort_unless($conversation->product && $conversation->product->negotiable
            && $conversation->product->is_active && ! $conversation->product->archived_at
            && $conversation->store?->is_active, 403);
        \App\Support\DealKedaluwarsa::cek(auth()->id(), $conversation->id);
        $aktif = Order::where('conversation_id', $conversation->id)
            ->whereIn('status', ['waiting_approval', 'created', 'paid', 'packed', 'shipped'])->exists();
        if ($aktif) return back()->with('gagal', 'Masih ada pesanan aktif dari nego ini, selesaikan dulu sebelum mengajukan lanjut nego.');
        $pending = NegoLanjutan::where('conversation_id', $conversation->id)->where('status', 'pending')->exists();
        if ($pending) return back()->with('gagal', 'Pengajuan lanjut nego ini masih menunggu persetujuan penjual.');
        $ditolakBaru = NegoLanjutan::where('conversation_id', $conversation->id)->where('status', 'rejected')
            ->where('decided_at', '>', now()->subHours(24))->exists();
        if ($ditolakBaru) return back()->with('gagal', 'Penjual baru saja menolak lanjut nego ini. Coba lagi besok, atau beli di harga katalog.');
        if (NegoLanjutan::where('user_id', auth()->id())->where('created_at', '>', now()->subDay())->count() >= 5) {
            return back()->with('gagal', 'Batas pengajuan lanjut nego hari ini tercapai. Coba lagi besok.');
        }
        $conversation->loadMissing(['store.guardrail', 'product']);
        $guardrail = $conversation->store?->guardrail;
        $stub = new \App\Services\Agent\IntentStub();
        $tawaran = null;
        foreach ($conversation->messages()->where('sender', 'buyer')->orderByDesc('id')->limit(30)->get() as $m) {
            $det = $stub->detect($m->body);
            if ($det['type'] === 'negotiate' && $det['offer']) { $tawaran = (int) $det['offer']; break; }
        }
        $ronde = $conversation->messages()->where('sender', 'agent')->get()
            ->filter(fn ($m) => in_array($m->meta['decision'] ?? null, ['counter', 'accept'], true)
                && isset($m->meta['agent_price']))->count();
        $orderBatal = Order::where('conversation_id', $conversation->id)->latest('id')->first();
        $nego = NegoLanjutan::create(['conversation_id' => $conversation->id, 'user_id' => auth()->id(),
            'store_id' => $conversation->store_id, 'product_id' => $conversation->product_id,
            'harga_terakhir' => self::hargaTerakhirNego($conversation), 'status' => 'pending',
            'tawaran_pembeli' => $tawaran, 'qty' => max(1, (int) ($orderBatal?->qty ?? 1)),
            'ronde_saat_pengajuan' => $ronde,
            'maks_ronde' => max(1, (int) ($guardrail?->nego_maks_ronde ?? 3)),
            'batas_keputusan_at' => now()->addHours(max(1, (int) ($guardrail?->nego_batas_keputusan_jam ?? 24)))]);
        $nego->load(['product', 'store.guardrail', 'conversation', 'user']);
        $rekomendasi = \App\Support\NegoLanjutanPenjual::rekomendasi($nego);
        $nego->update(['rekomendasi' => $rekomendasi['aksi'],
            'rekomendasi_alasan' => implode(' ', $rekomendasi['alasan'])]);
        Message::create(['conversation_id' => $conversation->id, 'sender' => 'system',
            'body' => 'Pembeli mengajukan lanjut nego dari harga terakhir. Menunggu persetujuan penjual, agen belum membuka nego lagi.']);
        // Aturan otomatis pemilik hanya jalan bila lolos pagar server.
        // Sensitif, bawah lantai, dan nilai besar tetap menunggu manusia.
        $dibukaOtomatis = false;
        foreach (\App\Models\NegoLanjutanAutoRule::where('store_id', $conversation->store_id)->where('active', true)->get() as $rule) {
            if (\App\Support\NegoLanjutanPenjual::alasanOtomatisDitolak($nego, $rule) !== null) continue;
            $hasil = app(NegoLanjutanController::class)->jalankanKeputusan($nego,
                $rule->action === 'counter_tengah' ? 'counter_tengah' : 'setuju',
                ['via' => 'otomatis', 'auto_rule_id' => $rule->id,
                    'alasan' => 'Dibuka aturan otomatis pemilik: ' . $rule->name . '.']);
            if ($hasil['ok']) {
                $dibukaOtomatis = true;
                $rule->increment('run_count');
                $rule->update(['last_run_at' => now()]);
            }
            break;
        }
        return redirect('/toko/nego-lanjutan')->with('sukses', $dibukaOtomatis
            ? 'Pengajuan lanjut nego disetujui aturan otomatis pemilik di dalam pagar toko. Chat nego dibuka lagi.'
            : 'Pengajuan lanjut nego terkirim. Penjual harus menyetujui dulu sebelum nego dibuka lagi.');
    }

    /** Menu penjual khusus nego lanjutan. */
    public function negoLanjutanPenjual() {
        $store = auth()->user()->store;
        abort_unless($store, 403);
        $daftar = NegoLanjutan::with(['conversation', 'user', 'product'])
            ->where('store_id', $store->id)->latest()->get();
        return view('nego-lanjutan.index', ['title' => 'Nego Lanjutan', 'daftar' => $daftar]);
    }

    public function putuskanNegoLanjutan(NegoLanjutan $nego, Request $request) {
        $store = auth()->user()->store;
        abort_unless($store && $nego->store_id === $store->id, 403);
        $setuju = $request->input('keputusan') === 'setuju';
        $hasil = DB::transaction(function () use ($nego, $setuju) {
            $n = NegoLanjutan::whereKey($nego->id)->lockForUpdate()->first();
            if (! $n || $n->status !== 'pending') return false;
            $n->update(['status' => $setuju ? 'approved' : 'rejected', 'decided_at' => now()]);
            $conv = Conversation::whereKey($n->conversation_id)->lockForUpdate()->first();
            if ($conv) {
                if ($setuju) $conv->update(['status' => 'agent']);
                Message::create(['conversation_id' => $conv->id, 'sender' => 'system', 'body' => $setuju
                    ? 'Penjual menyetujui lanjut nego. Chat nego dibuka lagi dari harga terakhir Rp' . number_format($n->harga_terakhir, 0, ',', '.') . ', silakan tawar lagi ya, Kak.'
                    : 'Penjual belum menyetujui lanjut nego untuk saat ini. Kamu tetap bisa membeli di harga katalog atau menawar produk lain.']);
            }
            return true;
        });
        return back()->with($hasil ? 'sukses' : 'gagal', $hasil
            ? ($setuju ? 'Lanjut nego disetujui, chat nego pembeli dibuka lagi.' : 'Lanjut nego ditolak, pembeli dikabari di chat.')
            : 'Pengajuan ini sudah diputuskan sebelumnya.');
    }

    public function tukarPoin(Request $request) {
        abort_if(auth()->user()?->akunPenjual(), 403, 'Akun penjual tidak bisa menukar poin pembeli.');
        $data = $request->validate(['kupon_id' => ['required', 'integer']]);
        $hasil = DB::transaction(function () use ($data) {
            $user = \App\Models\User::whereKey(auth()->id())->lockForUpdate()->first();
            if (! $user) return ['ok' => false, 'pesan' => 'Akun tidak ditemukan.'];
            $kupon = Kupon::with('store')->whereKey($data['kupon_id'])->berlaku()
                ->whereHas('store', fn ($t) => $t->where('is_active', true))->first();
            if (! $kupon) return ['ok' => false, 'pesan' => 'Kupon toko peserta itu sudah tidak aktif.'];
            // Poin tidak boleh hangus untuk kupon yang targetnya bukan
            // pembeli ini dan pasti ditolak saat checkout.
            [$cocokTarget, $alasanTarget] = \App\Support\KuponPromo::targetCocok($kupon, $user->id);
            if (! $cocokTarget) return ['ok' => false, 'pesan' => $alasanTarget . ' Poinmu tidak dipotong.'];
            if ($kupon->kuotaHabis()) return ['ok' => false, 'pesan' => 'Kuota kupon ' . $kupon->kode . ' sudah habis. Poinmu tidak dipotong.'];
            if ($kupon->kuota_per_pembeli !== null
                && \App\Support\KuponPromo::pakaiOleh($kupon, $user->id) >= $kupon->kuota_per_pembeli) {
                return ['ok' => false, 'pesan' => 'Kupon ' . $kupon->kode . ' sudah mencapai batas pemakaianmu. Poinmu tidak dipotong.'];
            }
            if ($kupon->product_id && (! $kupon->product || ! $kupon->product->is_active || $kupon->product->archived_at)) {
                return ['ok' => false, 'pesan' => 'Produk kupon ' . $kupon->kode . ' sudah tidak dijual. Poinmu tidak dipotong.'];
            }
            $ringkas = PoinHemat::ringkasan($user->id);
            if ($ringkas['saldo'] < PoinHemat::POIN_TUKAR) {
                return ['ok' => false, 'pesan' => 'Poinmu belum cukup. Butuh ' . PoinHemat::POIN_TUKAR . ' poin, saldomu ' . $ringkas['saldo'] . ' poin.'];
            }
            PoinPenukaran::create([
                'user_id' => $user->id, 'store_id' => $kupon->store_id,
                'kupon_id' => $kupon->id, 'poin' => PoinHemat::POIN_TUKAR, 'kupon_kode' => $kupon->kode,
            ]);
            return ['ok' => true, 'kupon' => $kupon];
        });
        if (! $hasil['ok']) return back()->with('gagal', $hasil['pesan']);
        $kupon = $hasil['kupon'];
        session(['kupon_pilihan' => $kupon->kode, 'kupon_pilihan_id' => $kupon->id, 'kupon_sumber' => 'poin']);
        return redirect('/toko/kupon')->with('sukses', PoinHemat::POIN_TUKAR . ' poin ditukar. Kupon aktif ' . $kupon->kode
            . ' dari ' . $kupon->store->name . ' dipilih untuk checkout berikutnya, potongannya tetap dari kupon toko itu.');
    }
}
