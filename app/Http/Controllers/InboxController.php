<?php
namespace App\Http\Controllers;

use App\Models\AgentLog;
use App\Models\Approval;
use App\Models\BalasanCepatKotak;
use App\Models\Conversation;
use App\Models\Kupon;
use App\Models\Message;
use App\Models\Order;
use App\Models\Product;
use App\Services\Agent\AgentService;
use App\Services\Sambungan\SambunganService;
use App\Support\KotakMasukPenjual;
use App\Support\StatusPesanan;
use App\Support\Uang;
use Illuminate\Http\Request;

class InboxController extends Controller {
    public function index(Request $request) {
        return view('inbox.index', $this->dataRuang($request, null, false));
    }

    public function show(Request $request, Conversation $conversation) {
        $this->pastikanMilikToko($conversation);
        $this->tandaiDibaca($conversation);
        return view('inbox.show', $this->dataRuang($request, $conversation->fresh(), true));
    }

    /** Satu ruang kerja tiga kolom dipakai daftar dan detail chat. */
    private function dataRuang(Request $request, ?Conversation $terpilih, bool $eksplisit): array {
        $store = $this->tokoAktif();
        $saringan = [
            'q' => trim((string) $request->query('q', '')),
            'folder' => (string) $request->query('folder', 'aktif'),
            'status' => (string) $request->query('status', ''),
            'channel' => (string) $request->query('channel', ''),
            'prioritas' => (string) $request->query('prioritas', ''),
            'urut' => (string) $request->query('urut', 'prioritas'),
        ];
        $daftar = KotakMasukPenjual::daftar($store, $saringan);
        $terpilih ??= $daftar->first();
        if ($terpilih) {
            $terpilih->load(['messages', 'product', 'user']);
            KotakMasukPenjual::hiasi($terpilih);
        }
        $isKomplain = false;
        $logs = collect();
        $persetujuan = collect();
        $pesananPembeli = collect();
        if ($terpilih) {
            $logs = AgentLog::where('store_id', $store->id)
                ->where('conversation_id', $terpilih->id)->latest('id')->limit(30)->get();
            $persetujuan = Approval::where('store_id', $store->id)
                ->where('conversation_id', $terpilih->id)->where('status', 'pending')
                ->latest('id')->get();
            $isKomplain = $persetujuan->contains(fn ($a) => in_array($a->type, ['complaint', 'refund'], true))
                || $terpilih->channel === 'penjual';
            $pesananPembeli = Order::where('store_id', $store->id)->with('product')
                ->where(fn ($q) => $q->where('conversation_id', $terpilih->id)
                    ->when($terpilih->user_id, fn ($x) => $x->orWhere('user_id', $terpilih->user_id)))
                ->latest('id')->limit(6)->get();
        }
        return [
            'title' => $terpilih && $eksplisit ? 'Chat ' . $terpilih->buyer_name : 'Kotak Masuk',
            'store' => $store,
            'conversations' => $daftar,
            'conversation' => $terpilih,
            'terpilihEksplisit' => $eksplisit,
            'saringan' => $saringan,
            'hitungFolder' => KotakMasukPenjual::hitungFolder($store),
            'statistik' => KotakMasukPenjual::statistik($store),
            'products' => Product::where('store_id', $store->id)->where('is_active', true)
                ->orderBy('name')->get(),
            'kupons' => Kupon::where('store_id', $store->id)->berlaku()->with('product')
                ->latest('id')->limit(10)->get(),
            'sambungan' => app(SambunganService::class)->semua($store),
            'channels' => Conversation::where('store_id', $store->id)->distinct()
                ->orderBy('channel')->pluck('channel'),
            'logs' => $logs,
            'persetujuanMenunggu' => $persetujuan,
            'pesananPembeli' => $pesananPembeli,
            'isKomplain' => $isKomplain,
            'ringkasan' => $terpilih ? KotakMasukPenjual::ringkasan($terpilih) : null,
            'usulanAgen' => $terpilih ? KotakMasukPenjual::usulanBalasan($terpilih) : '',
            'balasanCepat' => $terpilih ? KotakMasukPenjual::balasanCepatBawaan($terpilih, $isKomplain) : [],
            'balasanTersimpan' => BalasanCepatKotak::where('store_id', $store->id)
                ->where('active', true)->orderByDesc('use_count')->orderBy('label')->get(),
            'hasilSimulasi' => session('hasil_simulasi'),
        ];
    }

    /** Buat percakapan mode uji berlabel simulasi, bukan chat pembeli nyata. */
    public function store(Request $request) {
        $data = $request->validate([
            'buyer_name' => ['required', 'string', 'max:60'],
            'product_id' => ['nullable', 'integer'],
        ]);
        $store = $this->tokoAktif();
        $produk = $this->produkSendiri($data['product_id'] ?? null);
        $conv = Conversation::create([
            'store_id' => $store->id, 'buyer_name' => $data['buyer_name'],
            'product_id' => $produk?->id, 'channel' => 'simulasi', 'status' => 'agent',
            'is_simulation' => true,
        ]);
        return redirect('/kotak-masuk/' . $conv->id)
            ->with('sukses', 'Mode uji simulasi dimulai. Pesan di sini tidak terkirim ke pembeli nyata dan tidak membuat pesanan.');
    }

    public function send(Request $request, Conversation $conversation, AgentService $agent) {
        $this->pastikanMilikToko($conversation);
        $data = $request->validate(['body' => ['required', 'string', 'max:1000']]);
        if ($conversation->simulasi()) {
            $hasil = KotakMasukPenjual::evaluasiSimulasi(
                $this->tokoAktif(), $conversation->product, $data['body']);
            Message::create(['conversation_id' => $conversation->id, 'sender' => 'buyer',
                'body' => $data['body'], 'meta' => ['simulasi' => true]]);
            Message::create(['conversation_id' => $conversation->id, 'sender' => 'agent',
                'body' => '[SIMULASI] ' . $hasil['balasan'],
                'meta' => ['simulasi' => true, 'keputusan' => $hasil['keputusan']]]);
            return back()->with('hasil_simulasi', $hasil)
                ->with('sukses', 'Simulasi selesai. Tidak ada pesanan, persetujuan, atau kiriman nyata yang dibuat.');
        }
        // Di chat nyata endpoint ini hanya simulasi pagar seperti label
        // UI-nya. Penjual tidak boleh menyuntikkan pesan atas nama pembeli
        // atau memicu agen, deal, dan pesanan dari chat pembeli asli.
        $hasil = KotakMasukPenjual::evaluasiSimulasi(
            $this->tokoAktif(), $conversation->product, $data['body']);
        return back()->with('hasil_simulasi', $hasil)
            ->with('sukses', 'Simulasi selesai. Tidak ada pesan pembeli, pesanan, persetujuan, atau kiriman nyata yang dibuat.');
    }

    /** Jalankan skenario pagar sebagai simulasi murni tanpa efek nyata. */
    public function simulasi(Request $request) {
        $data = $request->validate([
            'skenario' => ['nullable', 'string', 'in:' . implode(',', array_keys(KotakMasukPenjual::SKENARIO))],
            'body' => ['nullable', 'string', 'max:1000'],
            'product_id' => ['nullable', 'integer'],
        ]);
        $store = $this->tokoAktif();
        $produk = $this->produkSendiri($data['product_id'] ?? null)
            ?? Product::where('store_id', $store->id)->where('is_active', true)->first();
        $teks = trim((string) ($data['body'] ?? ''));
        if ($teks === '') {
            $teks = KotakMasukPenjual::teksSkenario($data['skenario'] ?? 'stok', $produk);
        }
        $hasil = KotakMasukPenjual::evaluasiSimulasi($store, $produk, $teks);
        $label = KotakMasukPenjual::SKENARIO[$data['skenario'] ?? 'stok'][0] ?? 'Skenario bebas';
        $conv = Conversation::create([
            'store_id' => $store->id, 'buyer_name' => 'Simulasi: ' . $label,
            'product_id' => $produk?->id, 'channel' => 'simulasi', 'status' => 'agent',
            'is_simulation' => true,
        ]);
        Message::create(['conversation_id' => $conv->id, 'sender' => 'buyer', 'body' => $teks,
            'meta' => ['simulasi' => true, 'skenario' => $data['skenario'] ?? 'bebas']]);
        Message::create(['conversation_id' => $conv->id, 'sender' => 'agent',
            'body' => '[SIMULASI] ' . $hasil['balasan'],
            'meta' => ['simulasi' => true, 'keputusan' => $hasil['keputusan']]]);
        return redirect('/kotak-masuk/' . $conv->id)->with('hasil_simulasi', $hasil)
            ->with('sukses', 'Simulasi pagar selesai. Tidak ada pesanan, persetujuan, atau kiriman nyata yang dibuat.');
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
        $data = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
            'balasan_id' => ['nullable', 'integer'],
        ]);
        if (! empty($data['balasan_id'])) {
            BalasanCepatKotak::where('store_id', $conversation->store_id)
                ->where('id', $data['balasan_id'])->increment('use_count');
        }
        if ($conversation->simulasi()) {
            Message::create(['conversation_id' => $conversation->id, 'sender' => 'owner',
                'body' => '[SIMULASI] ' . $data['body'], 'meta' => ['simulasi' => true]]);
            return back()->with('sukses', 'Balasan simulasi tercatat di chat uji saja, tidak terkirim ke pembeli nyata.');
        }
        $baruAmbilAlih = $conversation->status !== 'human';
        Message::create(['conversation_id' => $conversation->id, 'sender' => 'owner', 'body' => $data['body']]);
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
        if ($conversation->approvals()->where('status', 'pending')->exists()) {
            return back()->with('gagal', 'Chat belum diserahkan ke agen karena masih ada persetujuan menunggu keputusan pemilik. Putuskan dulu di Antrean Persetujuan.');
        }
        $conversation->update(['status' => 'agent']);
        AgentLog::create(['store_id' => $conversation->store_id, 'conversation_id' => $conversation->id,
            'action' => 'serahkan_ke_agen', 'context' => json_encode(['status' => 'agent']),
            'reason' => 'Penjual menyerahkan chat kembali ke Agen AI.', 'result' => 'Agen lanjut membalas di dalam pagar pemilik.']);
        return back()->with('sukses', 'Chat diserahkan ke Agen AI. Agen lanjut membalas di dalam pagar pemilik.');
    }

    /** Tandai, arsip, spam, pengingat, dan baca. Tidak ada hapus permanen. */
    public function aksi(Request $request, Conversation $conversation) {
        $this->pastikanMilikToko($conversation);
        $data = $request->validate([
            'aksi' => ['required', 'string', 'in:tandai,lepas_tandai,arsip,pulihkan,spam,bukan_spam,dibaca,belum_dibaca,pengingat,hapus_pengingat'],
            'pengingat_jam' => ['nullable', 'integer', 'min:1', 'max:720'],
            'pengingat_catatan' => ['nullable', 'string', 'max:200'],
        ]);
        $pesan = $this->terapkanAksi($conversation, $data);
        return back()->with('sukses', $pesan);
    }

    public function bulk(Request $request) {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer'],
            'aksi' => ['required', 'string', 'in:tandai,lepas_tandai,arsip,pulihkan,spam,bukan_spam,dibaca,belum_dibaca,pengingat,hapus_pengingat,ambil_alih,serahkan_agen'],
            'pengingat_jam' => ['nullable', 'integer', 'min:1', 'max:720'],
        ]);
        // Hanya chat toko sendiri yang disentuh. Id toko lain diabaikan
        // dan tidak pernah diubah.
        $convs = Conversation::where('store_id', $this->tokoAktif()->id)
            ->whereIn('id', $data['ids'])->get();
        $diterapkan = 0; $dilewati = 0;
        foreach ($convs as $conv) {
            if ($data['aksi'] === 'ambil_alih') {
                if ($conv->status !== 'human') $conv->update(['status' => 'human']);
                $diterapkan++;
            } elseif ($data['aksi'] === 'serahkan_agen') {
                if ($conv->approvals()->where('status', 'pending')->exists()) { $dilewati++; continue; }
                $conv->update(['status' => 'agent']);
                $diterapkan++;
            } else {
                $this->terapkanAksi($conv, $data);
                $diterapkan++;
            }
        }
        return back()->with('sukses', 'Aksi massal diterapkan ke ' . $diterapkan
            . ' chat toko kamu.'
            . ($dilewati ? ' ' . $dilewati . ' chat dilewati karena persetujuannya masih menunggu keputusan pemilik.' : '')
            . ' Tidak ada chat yang dihapus permanen.');
    }

    private function terapkanAksi(Conversation $c, array $data): string {
        switch ($data['aksi']) {
            case 'tandai': $c->update(['flagged_at' => now()]); return 'Chat ditandai untuk ditindaklanjuti.';
            case 'lepas_tandai': $c->update(['flagged_at' => null]); return 'Tanda chat dilepas.';
            case 'arsip': $c->update(['archived_at' => now()]); return 'Chat diarsipkan. Riwayatnya tetap tersimpan dan bisa dipulihkan.';
            case 'pulihkan': $c->update(['archived_at' => null, 'spam_at' => null]); return 'Chat dipulihkan ke daftar aktif.';
            case 'spam': $c->update(['spam_at' => now()]); return 'Chat ditandai spam. Riwayatnya tetap tersimpan, tidak dihapus permanen.';
            case 'bukan_spam': $c->update(['spam_at' => null]); return 'Chat dikeluarkan dari spam.';
            case 'dibaca': $this->tandaiDibaca($c); return 'Chat ditandai sudah dibaca.';
            case 'belum_dibaca':
                $c->update(['seller_read_at' => null, 'seller_last_read_message_id' => 0]);
                return 'Chat ditandai belum dibaca.';
            case 'pengingat':
                $jam = (int) ($data['pengingat_jam'] ?? 24);
                $c->update(['reminder_at' => now()->addHours($jam),
                    'reminder_note' => $data['pengingat_catatan'] ?? $c->reminder_note]);
                return 'Pengingat dipasang ' . $jam . ' jam dari sekarang.';
            case 'hapus_pengingat':
                $c->update(['reminder_at' => null, 'reminder_note' => null]);
                return 'Pengingat chat dihapus.';
        }
        return 'Aksi diterapkan.';
    }

    private function tandaiDibaca(Conversation $c): void {
        $terakhir = (int) ($c->messages()->max('id') ?? 0);
        $c->update(['seller_read_at' => now(), 'seller_last_read_message_id' => $terakhir]);
    }

    /**
     * Kartu aksi di chat: produk, kupon, checkout, status pesanan.
     * Dikirim sebagai pemberitahuan toko atas klik penjual, agen tetap
     * pada statusnya, angka dan kode selalu dari server toko sendiri.
     */
    public function kartu(Request $request, Conversation $conversation) {
        $this->pastikanMilikToko($conversation);
        $data = $request->validate([
            'jenis' => ['required', 'string', 'in:produk,kupon,checkout,status'],
            'product_id' => ['nullable', 'integer'],
            'kupon_id' => ['nullable', 'integer'],
            'order_id' => ['nullable', 'integer'],
        ]);
        $store = $this->tokoAktif();
        if ($conversation->simulasi()) {
            return back()->with('gagal', 'Kartu chat tidak dikirim dari mode simulasi. '
                . 'Simulasi tidak membuat kiriman nyata.');
        }
        $meta = ['kartu' => $data['jenis']];
        if ($data['jenis'] === 'produk') {
            $produk = $this->produkSendiri($data['product_id'] ?? $conversation->product_id, true);
            abort_unless($produk, 422);
            $body = 'Kartu produk: ' . $produk->name . ' · ' . Uang::penuh((int) $produk->price)
                . ' · stok ' . (int) $produk->stock . ' pcs. Buka produknya di /toko/produk/' . $produk->id;
            $meta += ['product_id' => $produk->id, 'harga' => (int) $produk->price];
        } elseif ($data['jenis'] === 'kupon') {
            $kupon = Kupon::where('store_id', $store->id)->berlaku()
                ->findOrFail($data['kupon_id'] ?? 0);
            $body = 'Kartu kupon: pakai kode ' . $kupon->kode . ' untuk ' . $kupon->jenisLabel()
                . ' (' . $kupon->syaratTeks() . '). Masukkan kodenya saat checkout ya, Kak.';
            $meta += ['kupon_id' => $kupon->id, 'kode' => $kupon->kode];
        } elseif ($data['jenis'] === 'checkout') {
            $order = $this->pesananSendiri($conversation, $data['order_id'] ?? null);
            if ($order && in_array($order->status, ['waiting_approval', 'created'], true)) {
                $body = 'Kartu checkout: pesanan #' . $order->id . ' senilai '
                    . Uang::penuh((int) $order->final_price)
                    . ' menunggu checkout di /toko/pesanan/' . $order->id . '/checkout'
                    . ($order->deal_expires_at ? '. Harga deal berlaku s.d. ' . $order->deal_expires_at->translatedFormat('d M Y H.i') . ' WIB.' : '.');
                $meta += ['order_id' => $order->id];
            } elseif ($conversation->product) {
                $p = $conversation->product;
                $body = 'Kartu checkout: ' . $p->name . ' ' . Uang::penuh((int) $p->price)
                    . '. Tekan Beli Sekarang di halaman produk /toko/produk/' . $p->id . ' untuk checkout ya, Kak.';
                $meta += ['product_id' => $p->id];
            } else {
                return back()->with('gagal', 'Belum ada produk atau pesanan yang bisa diarahkan ke checkout.');
            }
        } else {
            $order = $this->pesananSendiri($conversation, $data['order_id'] ?? null);
            if (! $order) return back()->with('gagal', 'Pembeli ini belum punya pesanan di toko kamu.');
            $body = 'Kartu status pesanan #' . $order->id . ': ' . StatusPesanan::labelPesanan($order)
                . ' · ' . ($order->product?->name ?? 'produk') . ' x' . max(1, (int) $order->qty)
                . ' · ' . Uang::penuh((int) $order->final_price) . '.';
            $meta += ['order_id' => $order->id, 'status' => $order->status];
        }
        Message::create(['conversation_id' => $conversation->id, 'sender' => 'system',
            'body' => $body, 'meta' => $meta]);
        return back()->with('sukses', 'Kartu ' . $data['jenis'] . ' terkirim ke chat pembeli.');
    }

    public function simpanBalasanCepat(Request $request) {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:60'],
            'body' => ['required', 'string', 'max:1000'],
        ]);
        BalasanCepatKotak::create(['store_id' => $this->tokoAktif()->id] + $data);
        return back()->with('sukses', 'Balasan cepat tersimpan. Memilihnya hanya mengisi kotak teks, tidak terkirim sendiri.');
    }

    public function hapusBalasanCepat(BalasanCepatKotak $balasan) {
        abort_if($balasan->store_id !== $this->tokoAktif()->id, 404);
        $balasan->delete();
        return back()->with('sukses', 'Balasan cepat dihapus.');
    }

    /** Saklar notifikasi Kotak Masuk per sambungan toko sendiri. */
    public function notifikasi(Request $request, string $channel) {
        $data = $request->validate(['aktif' => ['required', 'boolean']]);
        $s = app(SambunganService::class)->satu($this->tokoAktif(), $channel);
        $pengaturan = $s->pengaturan ?? [];
        $pengaturan['kotak_masuk'] = (bool) $data['aktif'];
        $s->update(['pengaturan' => $pengaturan]);
        $jujur = $s->status === 'terhubung'
            ? 'Sambungan ini terhubung.'
            : 'Sambungan ini belum terhubung, jadi belum ada notifikasi yang benar benar terkirim lewat jalur ini.';
        return back()->with('sukses', 'Notifikasi Kotak Masuk lewat ' . ucfirst($channel)
            . ' ' . ($data['aktif'] ? 'diaktifkan' : 'dimatikan') . '. ' . $jujur);
    }

    private function produkSendiri(?int $id, bool $wajibTampilPembeli = false): ?Product {
        if (! $id) return null;
        return Product::where('store_id', $this->tokoAktif()->id)
            ->when($wajibTampilPembeli, fn ($q) => $q->where('is_active', true)->whereNull('archived_at'))
            ->findOrFail($id);
    }

    private function pesananSendiri(Conversation $c, ?int $id): ?Order {
        $q = Order::where('store_id', $c->store_id)->with('product')
            ->where(fn ($x) => $x->where('conversation_id', $c->id)
                ->when($c->user_id, fn ($y) => $y->orWhere('user_id', $c->user_id)));
        return $id ? $q->findOrFail($id) : $q->latest('id')->first();
    }
}
