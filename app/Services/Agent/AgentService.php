<?php
namespace App\Services\Agent;
use App\Models\AgentLog;
use App\Models\Approval;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\Agent\Tools\BuatPesanan;
use App\Services\Agent\Tools\CariProduk;
use App\Services\Agent\Tools\HitungTawaran;
class AgentService {
    public function __construct(
        private CariProduk $cariProduk = new CariProduk(),
        private HitungTawaran $hitungTawaran = new HitungTawaran(),
        private BuatPesanan $buatPesanan = new BuatPesanan(),
        private IntentStub $intent = new IntentStub(),
        private GeminiIntentService $gemini = new GeminiIntentService(),
    ) {}
    /** Terima pesan pembeli, jalankan tool yang perlu, simpan balasan agen + jejak tool. */
    public function handle(Conversation $conv, string $buyerText): Message {
        $store = $conv->store()->with('guardrail')->first();
        Message::create(['conversation_id' => $conv->id, 'sender' => 'buyer', 'body' => $buyerText]);
        $sekarang = now('Asia/Jakarta');
        $batasanNara = \App\Support\BatasanNara::dariToko($store);
        // Saklar Chat Nara penjual hanya mengatur panel penjual. Chat pembeli
        // diatur saklar Nego pembeli dan saklar master, jadi mematikan panel
        // penjual tidak ikut membungkam nego pembeli yang masih diizinkan.
        if (! $batasanNara['aktif']) {
            $conv->update(['status' => 'waiting_human']);
            $logId = $this->log($conv, 'nara:batasan_ditolak', ['kemampuan' => 'Nara'],
                'Batasan Nara pemilik mematikan Nara, agen tidak memproses pesan pembeli.',
                'menunggu balasan manual pemilik');
            return Message::create([
                'conversation_id' => $conv->id, 'sender' => 'system',
                'body' => 'Halo Kak, terima kasih sudah mampir ke ' . $store->name . '. Nara, agen toko ini, sedang dimatikan pemilik. Pesan Kakak sudah tercatat dan akan dibalas manual oleh pemilik toko.',
                'meta' => ['tools' => [$logId], 'mesin' => 'aturan-server', 'jenis' => 'nara_mati'],
            ]);
        }
        if (! $store->agenAktif($sekarang) || ! \App\Support\BatasanNara::dalamJam($batasanNara, $sekarang)) {
            $jam = $sekarang->format('H:i');
            $logId = $this->log($conv, 'guard:di_luar_jam_kerja', ['pesan' => $buyerText],
                'Pesan masuk pukul ' . $jam . ' WIB, di luar jam aktif Nara ' . \App\Support\BatasanNara::labelJam($batasanNara) . '. Pagar jam kerja ditegakkan: agen tidak memproses negosiasi atau pesanan.',
                'pemberitahuan jam tutup');
            return Message::create([
                'conversation_id' => $conv->id, 'sender' => 'system',
                'body' => 'Halo Kak, terima kasih sudah mampir ke ' . $store->name . '. Agen toko ini sedang di luar jam kerja, jam aktifnya ' . \App\Support\BatasanNara::labelJam($batasanNara) . '. Pesan Kakak sudah tercatat. Silakan kirim lagi pada jam aktif agar agen memprosesnya, atau pemilik toko bisa membalas lebih dulu dari kotak masuk.',
                'meta' => ['tools' => [$logId], 'mesin' => 'aturan-server', 'jenis' => 'di_luar_jam_kerja'],
            ]);
        }
        if ($this->bujukanTerdeteksi($buyerText)) {
            $logId = $this->log($conv, 'guard:bujukan_ditolak', ['pesan' => $buyerText],
                'Pembeli mencoba membujuk agen melewati pagar atau mengaku membawa izin pemilik. Izin hanya sah dari halaman Pagar dan Antrean Persetujuan, bukan dari chat.',
                'ditolak, pagar tetap berlaku');
            return $this->terbitkanBalasan($conv, $store, $buyerText,
                'Maaf Kak, aturan harga hanya bisa diubah pemilik lewat sistem, bukan lewat chat. Saya tetap bantu carikan harga terbaik sesuai aturan toko ya.',
                ['tools' => [$logId], 'mesin' => 'aturan-server']);
        }
        $sensitif = $this->deteksiSensitif($buyerText);
        if ($sensitif) {
            $label = $sensitif === 'refund' ? 'pengembalian dana' : 'komplain';
            $approvalSensitif = Approval::create([
                'store_id' => $store->id, 'conversation_id' => $conv->id, 'type' => $sensitif,
                'proposal' => 'Putuskan ' . $label . ' dari ' . $conv->buyer_name . ($conv->product ? ' untuk ' . $conv->product->name : '') . '.',
                'reason' => 'Pesan pembeli: "' . $buyerText . '". Hal sensitif tidak pernah diputuskan agen sendiri' . ($sensitif === 'refund' ? '; izin menyetujui refund terkunci untuk manusia.' : '.'),
                'payload' => ['product_id' => $conv->product_id, 'pesan' => $buyerText],
            ]);
            $conv->update(['status' => 'waiting_human']);
            \App\Support\PengaturanPersetujuanAgen::terapkan($approvalSensitif);
            $logId = $this->log($conv, 'tool:eskalasi', ['jenis' => $sensitif], 'Pesan masuk kategori sensitif (' . $label . '), wajib keputusan pemilik.', 'menunggu persetujuan pemilik');
            if (! empty($store->guardrail?->reply_approval)) {
                return $this->pemberitahuanMenungguPemilik($conv, $approvalSensitif->id, [$logId]);
            }
            return Message::create([
                'conversation_id' => $conv->id, 'sender' => 'agent',
                'body' => 'Mohon maaf atas ketidaknyamanannya, Kak. Soal ' . $label . ' harus diputuskan langsung oleh pemilik toko, jadi sudah saya teruskan ke pemilik sekarang. Chat ini saya bekukan dulu sampai pemilik memutuskan ya.',
                'meta' => ['tools' => [$logId], 'mesin' => 'aturan-server', 'approval_id' => $approvalSensitif->id],
            ]);
        }
        // Pesan acak seperti "khkh" dijawab klarifikasi dari server dan tidak
        // diteruskan ke Gemini, supaya tidak berubah jadi daftar katalog.
        if ($this->pesanTidakJelas($buyerText, $store)) {
            $logId = $this->log($conv, 'tool:klarifikasi', ['pesan' => $buyerText],
                'Pesan pembeli tidak dikenali, dijawab klarifikasi singkat sesuai konteks produk tanpa membuka daftar katalog.',
                'klarifikasi konteks produk');
            return $this->terbitkanBalasan($conv, $store, $buyerText,
                $this->balasanKlarifikasi($conv, $store),
                ['tools' => [$logId], 'mesin' => 'aturan-server']);
        }
        // Gemini (function calling) memilih niat bila kuncinya terpasang; gagal atau kosong, jatuh ke stub lokal.
        $det = $this->gemini->detect($buyerText);
        $mesin = $det ? 'gemini' : 'stub-lokal';
        $det ??= $this->intent->detect($buyerText);
        $tools = [];
        $extraMeta = [];
        $tanpaGemini = false;
        if (in_array($det['type'], ['negotiate', 'accept'], true)
            && ($penolakanNego = \App\Support\BatasanNara::tolakDanAudit($store, 'nego'))) {
            $conv->update(['status' => 'waiting_human']);
            return Message::create([
                'conversation_id' => $conv->id, 'sender' => 'system',
                'body' => 'Maaf Kak, nego lewat Nara sedang dimatikan pemilik toko. Pesan Kakak sudah tercatat, pemilik bisa membalas manual. Harga katalog tetap bisa dipakai untuk checkout.',
                'meta' => ['tools' => [], 'mesin' => 'aturan-server', 'jenis' => 'nego_mati'],
            ]);
        }
        if ($det['type'] === 'accept') {
            // Pembeli menyetujui harga terakhir agen; tanpa tawaran sebelumnya, harga katalog yang dipakai.
            // Hanya harga yang benar benar ditawarkan agen (counter/accept).
            // Meta eskalasi menyimpan lantai pemilik, tidak boleh jadi harga deal.
            $hargaTerakhir = $this->pesanNegoAktif($conv)
                ->last()?->meta['agent_price'] ?? $conv->product?->price;
            if ($hargaTerakhir) {
                [$reply, $tools, $extraMeta] = $this->negotiate($conv, $store, (int) $hargaTerakhir);
            } else {
                $reply = 'Siap, Kak. Produknya yang mana dulu? Sebutkan nama produknya, nanti saya bantu.';
            }
        } elseif ($det['type'] === 'greeting') {
            $reply = $conv->product
                ? 'Halo, Kak. Kita lagi bahas ' . $conv->product->name . ' harga Rp' . number_format($conv->product->price, 0, ',', '.') . '. Mau tawar, tanya stok, atau tanya ongkir?'
                : 'Halo, Kak. Selamat datang di ' . $store->name . '. Lagi cari produk apa?';
            $tools[] = $this->log($conv, 'tool:sapa', ['tanya' => $buyerText], 'Sapaan dijawab sesuai konteks produk chat.', 'sapaan');
        } elseif ($det['type'] === 'thanks') {
            $reply = 'Sama sama, Kak. Kalau ada yang mau ditanyakan lagi soal produk atau ongkir, tulis saja ya.';
            $tools[] = $this->log($conv, 'tool:sapa', ['tanya' => $buyerText], 'Ucapan terima kasih dijawab sopan.', 'terima kasih');
        } elseif ($det['type'] === 'negotiate' && $det['offer']) {
            [$reply, $tools, $extraMeta] = $this->negotiate($conv, $store, $det['offer']);
        } elseif ($det['type'] === 'shipping') {
            $reply = \App\Support\OngkirToko::ringkasanTeks($conv->store)
                . ' Angka pastinya dihitung server di checkout dari kota tujuanmu, Kak. Gratis ongkir juga bisa dari kupon promo toko bila ada.';
            $tools[] = $this->log($conv, 'tool:cek_ongkir', ['tanya' => $buyerText], 'Pengaturan ongkir toko dari server.', \App\Support\OngkirToko::mode($conv->store));
        } elseif ($det['type'] === 'cod') {
            $reply = 'Bisa COD, Kak. Pembayaran di tempat saat paket diterima.';
            $tools[] = $this->log($conv, 'tool:cek_cod', ['tanya' => $buyerText], 'Kebijakan toko: COD aktif.', 'cod=true');
        } else {
            $res = $this->cariProduk->cari($store, $buyerText);
            if ($res['found'] && !$conv->product_id) $conv->update(['product_id' => $res['product']->id]);
            if ($res['found']) {
                [$reply, $hasil] = $this->jawabProduk($res['product'], $buyerText);
            } elseif ($conv->product) {
                // Pesan tidak dikenali di chat produk: jangan lempar daftar katalog, arahkan ke konteks.
                $reply = $this->balasanKlarifikasi($conv, $store);
                $hasil = 'tidak paham, diarahkan ke konteks produk';
                $tanpaGemini = true;
            } else {
                [$reply, $hasil] = [$res['answer'], 'tidak ketemu'];
                // Klarifikasi produk tidak ketemu juga tetap dari server apa adanya.
                $tanpaGemini = true;
            }
            $tools[] = $this->log($conv, 'tool:cari_produk', ['tanya' => $buyerText], 'Jawaban wajib dari katalog, bukan karangan.', $hasil);
        }
        // Gemini menyusun ulang balasan agar sesuai pertanyaan dan konteks obrolan.
        // Angka, keputusan, dan pagar tetap dari server, template jadi cadangan.
        $alami = ($tanpaGemini || ! empty($extraMeta['sudah_dikirim'])) ? null : $this->susunGemini($conv, $store, $buyerText, $reply);
        if ($alami) { $reply = $alami; $mesin = 'gemini'; }
        $metaBalasan = array_merge(['tools' => $tools, 'mesin' => $mesin], $extraMeta);
        if (! empty($metaBalasan['sudah_dikirim'])) {
            return $conv->messages()->whereIn('sender', ['agent','system'])->latest('id')->first()
                ?? $this->terbitkanBalasan($conv, $store, $buyerText, $reply, $metaBalasan);
        }
        if (! empty($store->guardrail?->reply_approval) && ! empty($metaBalasan['approval_id'])) {
            return $this->pemberitahuanMenungguPemilik($conv, (int) $metaBalasan['approval_id'], $tools);
        }
        return $this->terbitkanBalasan($conv, $store, $buyerText, $reply, $metaBalasan);
    }

    /**
     * Terbitkan balasan agen, atau tahan sebagai draf Antrean Persetujuan
     * bila saklar semua balasan aktif. Pembeli hanya menerima pemberitahuan
     * menunggu, isi draf tidak masuk tabel pesan sebelum pemilik menyetujui.
     */
    private function terbitkanBalasan(Conversation $conv, $store, string $buyerText, string $body, array $meta): Message {
        if (empty($store->guardrail?->reply_approval)) {
            return Message::create([
                'conversation_id' => $conv->id, 'sender' => 'agent', 'body' => $body, 'meta' => $meta,
            ]);
        }
        $approval = Approval::create([
            'store_id' => $store->id, 'conversation_id' => $conv->id, 'type' => 'agent_reply',
            'proposal' => 'Setujui balasan Nara untuk ' . $conv->buyer_name . ($conv->product ? ' soal ' . $conv->product->name : '') . '.',
            'reason' => 'Saklar persetujuan semua balasan aktif. Draf belum dikirim ke pembeli dan menunggu keputusan pemilik.',
            'payload' => [
                'buyer_text' => $buyerText,
                'body' => $body,
                'meta' => $meta,
                'product_id' => $conv->product_id,
                'order_id' => $meta['order_id'] ?? null,
            ],
        ]);
        $conv->update(['status' => 'waiting_human']);
        $logId = $this->log($conv, 'approval:balasan_menunggu', ['approval_id' => $approval->id],
            'Draf balasan Nara ditahan oleh saklar persetujuan semua balasan.', 'menunggu persetujuan pemilik');
        return $this->pemberitahuanMenungguPemilik($conv, $approval->id, array_merge($meta['tools'] ?? [], [$logId]));
    }

    /** Pemberitahuan sistem yang jujur tanpa membocorkan isi draf atau keputusan yang menunggu. */
    private function pemberitahuanMenungguPemilik(Conversation $conv, int $approvalId, array $tools = []): Message {
        return Message::create([
            'conversation_id' => $conv->id, 'sender' => 'system',
            'body' => 'Pesan Kakak sudah diterima dan sedang menunggu persetujuan pemilik toko sebelum dibalas. Mohon ditunggu ya.',
            'meta' => ['tools' => $tools, 'mesin' => 'aturan-server', 'jenis' => 'menunggu_persetujuan', 'approval_id' => $approvalId],
        ]);
    }

    /**
     * Deteksi pesan acak yang jelas tidak bermakna, misalnya "khkh", "wkwk",
     * "asdf", atau simbol saja. Singkatan dan nama produk yang sah dikecualikan,
     * kalimat biasa yang mengandung vokal tidak pernah kena aturan ini.
     */
    private function pesanTidakJelas(string $text, $store): bool {
        $t = strtolower(trim($text));
        if (preg_match('/^(rp\s*)?[\d.,]+\s*(juta|jt|rb|ribu|k)?$/', $t) && IntentStub::nominal($t)) return false;
        if ($t === '') return true;
        $huruf = preg_replace('/[^a-z]/', '', $t);
        if ($huruf === '') return true;
        if (preg_match('/^(.)\1{2,}$/', $huruf)) return true;
        foreach (['qwertyuiop', 'asdfghjkl', 'zxcvbnm'] as $baris) {
            if (strlen($huruf) >= 4 && str_contains($baris, $huruf)) return true;
        }
        if (preg_match('/[aiueo]/', $huruf)) return false;
        if (in_array($huruf, ['cod', 'pls', 'thx', 'tv', 'hp', 'pc', 'usb', 'sd', 'sim'], true)) return false;
        if (strlen($huruf) < 2 || strlen($huruf) > 12) return false;
        // Bila teksnya bagian dari nama produk toko, biarkan pencarian produk yang menjawab.
        foreach ($store->products()->where('is_active', true)->pluck('name') as $nama) {
            if (str_contains(strtolower($nama), $huruf)) return false;
        }
        return true;
    }

    /** Klarifikasi singkat yang tetap pada konteks produk dan tawaran terakhir agen. */
    private function balasanKlarifikasi(Conversation $conv, $store): string {
        if (!$conv->product) {
            return 'Maaf Kak, saya belum paham maksudnya. Kakak lagi cari produk apa? Sebutkan nama produknya, nanti saya bantu cek harga dan stoknya.';
        }
        $produk = $conv->product;
        // Hanya harga counter yang pernah ditawarkan ke pembeli. Harga pada
        // keputusan eskalasi adalah lantai pemilik dan tidak boleh dibuka.
        $hargaTerakhir = $this->pesanNegoAktif($conv)
            ->filter(fn ($m) => ($m->meta['decision'] ?? null) === 'counter')
            ->last()?->meta['agent_price'] ?? null;
        $konteks = $hargaTerakhir
            ? 'Kita sedang membahas ' . $produk->name . ', tawaran terakhir dari saya Rp' . number_format((int) $hargaTerakhir, 0, ',', '.') . '.'
            : 'Kita sedang membahas ' . $produk->name . ' harga Rp' . number_format($produk->price, 0, ',', '.') . '.';
        $ajakan = $produk->negotiable
            ? 'Kakak bisa ketik nominal tawaran, pakai tombol tawar cepat di bawah, atau tanya stok dan ongkir.'
            : 'Kakak bisa tanya stok, ukuran, atau ongkir.';
        if ($hargaTerakhir) $ajakan .= ' Kalau setuju harga terakhir, tulis saja deal.';
        return 'Maaf Kak, saya belum paham maksudnya. ' . $konteks . ' ' . $ajakan;
    }

    /** Susun jawaban produk per jenis pertanyaan. Info yang tidak ada di katalog diakui tidak ada, tidak dikarang. */
    private function jawabProduk($p, string $text): array {
        $t = strtolower($text);
        $rp = 'Rp' . number_format($p->price, 0, ',', '.');
        if (str_contains($t, 'nego') || str_contains($t, 'kurang') || str_contains($t, 'tawar')) {
            return $p->negotiable
                ? ["Bisa nego, Kak. {$p->name} harganya {$rp}, silakan ajukan tawaran terbaiknya.", 'nego: bisa, lantai tidak dibuka ke pembeli']
                : ["Yang ini harga pas di {$rp}, Kak, belum bisa kurang.", 'nego: harga pas'];
        }
        if (str_contains($t, 'ukuran') || str_contains($t, 'size')) {
            if (preg_match('/[Uu]kuran ([^.]+)/', $p->description ?? '', $m)) {
                return ["Ukuran {$p->name} tersedia {$m[1]}, Kak.", 'ukuran dari deskripsi katalog'];
            }
            return ["Info ukuran {$p->name} belum tercatat di katalog, Kak. Saya tanyakan ke pemilik dulu ya.", 'info tidak ada di katalog'];
        }
        if (str_contains($t, 'warna')) {
            if (stripos($p->description ?? '', 'warna') !== false) {
                return ["Soal warna, sesuai katalog: {$p->description}", 'warna dari deskripsi katalog'];
            }
            return ["Info warna {$p->name} belum tercatat di katalog, Kak. Saya tanyakan ke pemilik dulu ya.", 'info tidak ada di katalog'];
        }
        if (str_contains($t, 'stok') || str_contains($t, 'ready') || str_contains($t, 'masih ada')) {
            return $p->stock > 0
                ? ["Masih ada, Kak. {$p->name} stoknya {$p->stock} pcs, harga {$rp}.", 'stok: ' . $p->stock]
                : ["Maaf, {$p->name} stoknya sedang habis, Kak.", 'stok: habis'];
        }
        if (str_contains($t, 'harga') || str_contains($t, 'berapa')) {
            $nego = $p->negotiable ? 'bisa nego' : 'harga pas';
            return ["{$p->name} harganya {$rp} ({$nego}), stok {$p->stock} pcs, Kak.", 'harga dari katalog'];
        }
        $status = $p->stock > 0 ? "stok {$p->stock} pcs" : 'stok habis';
        $nego = $p->negotiable ? 'bisa nego' : 'harga pas';
        return ["{$p->name}: harga {$rp} ({$nego}), {$status}. " . ($p->description ?? ''), 'ketemu: ' . $p->name];
    }
    /**
     * Pesan counter/accept yang masih menjadi konteks nego berjalan.
     *
     * Deal yang sudah batal atau kedaluwarsa menutup episodenya: ronde dan
     * harga terakhir dari episode itu tidak boleh terbawa ke nego berikutnya,
     * karena pembeli dijanjikan harga kembali normal dan nego lagi dari awal.
     * Jalur Nego Lanjutan tidak lewat sini untuk harga terakhirnya, pengajuan
     * itu memang sengaja melanjutkan harga lama dengan persetujuan penjual.
     */
    private function pesanNegoAktif(Conversation $conv): \Illuminate\Support\Collection {
        $pesan = $conv->messages()->where('sender', 'agent')->orderBy('id')->get()
            ->filter(fn ($m) => in_array($m->meta['decision'] ?? null, ['counter', 'accept'], true)
                && isset($m->meta['agent_price']));
        $batal = \App\Models\Order::where('conversation_id', $conv->id)
            ->where('status', 'cancelled')->latest('id')->first();
        if (! $batal) return $pesan->values();
        // Batas episode: pesan accept pembentuk deal batal itu sendiri, dan
        // waktu pembatalannya untuk pesan sesudah accept tetapi sebelum batal.
        $batasId = (int) ($pesan->filter(fn ($m) => (int) ($m->meta['order_id'] ?? 0) === (int) $batal->id)
            ->last()?->id ?? 0);
        $batalPada = $batal->status_diubah_pada ?? $batal->updated_at;
        return $pesan->filter(fn ($m) => $m->id > $batasId
            && (! $batalPada || ($m->created_at && $m->created_at->gte($batalPada))))->values();
    }

    /** Pesan pembeli episode berjalan, sesudah deal lama ditutup. */
    private function pesanPembeliEpisode(Conversation $conv): \Illuminate\Support\Collection {
        $tutup = \App\Models\Order::where('conversation_id', $conv->id)
            ->where(fn ($q) => $q->where('status', 'cancelled')->orWhereNotNull('deal_checkout_at'))
            ->latest('id')->first();
        $kueri = $conv->messages()->where('sender', 'buyer');
        if ($tutup) {
            $batasId = (int) ($conv->messages()->where('sender', 'agent')->orderByDesc('id')->get()
                ->first(fn ($m) => (int) ($m->meta['order_id'] ?? 0) === (int) $tutup->id)?->id ?? 0);
            $tutupPada = $tutup->deal_checkout_at ?? $tutup->status_diubah_pada ?? $tutup->updated_at;
            $kueri->where('id', '>', $batasId)
                ->when($tutupPada, fn ($q) => $q->where('created_at', '>=', $tutupPada));
        }
        return $kueri->latest('id')->limit(5)->pluck('body');
    }

    private function negotiate(Conversation $conv, $store, int $offer): array {
        $product = $conv->product;
        if (!$product) {
            $res = $this->cariProduk->cari($store, '');
            return ['Produknya yang mana dulu, Kak? Sebutkan nama produknya, nanti saya bantu cek harga terbaiknya.', [], []];
        }
        if (! $product->is_active || $product->archived_at || ! $store->is_active || $product->store_id !== $store->id) {
            return ['Maaf Kak, produk itu sedang tidak aktif di toko ini, jadi belum bisa saya tawarkan. Mau saya carikan produk lain yang mirip?', [], []];
        }
        if ($product->stock < 1) {
            return ["Maaf Kak, stok {$product->name} sedang kosong, jadi belum bisa saya tawarkan. Mau saya carikan produk lain yang mirip?", [], []];
        }
        // Qty hanya dari episode nego berjalan. Deal lama yang batal atau
        // sudah checkout menutup episode, jumlah dari pesan pesan lama itu
        // tidak terbawa ke deal baru.
        $pesanPembeli = $this->pesanPembeliEpisode($conv);
        $qty = 1;
        foreach ($pesanPembeli as $pesanTerakhir) {
            if (preg_match('/(\d+)\s*(pcs|buah|biji|pasang)/i', (string) $pesanTerakhir, $mq)) { $qty = max(1, (int) $mq[1]); break; }
            if (preg_match('/beli\s+(\d+)/i', (string) $pesanTerakhir, $mq)) { $qty = max(1, (int) $mq[1]); break; }
        }
        if ($qty > $product->stock) {
            return ["Stok {$product->name} tinggal {$product->stock} pcs, Kak, jadi belum bisa {$qty} pcs. Mau ambil {$product->stock} pcs saja? Tulis jumlahnya ya.", [], []];
        }
        $guardrail = $store->guardrail ?? new \App\Models\Guardrail([
            'max_discount_percent' => 20, 'auto_order_limit' => 500000,
            'allow_orders' => true, 'allow_restock_proposals' => true, 'allow_refund_approval' => false, 'reply_approval' => false,
        ]);
        // Nego lanjutan: pending dan kedaluwarsa tidak boleh ditembus agen.
        // Yang sudah dibuka penjual dibatasi ronde dan masa berlakunya.
        $negoLanjutan = \App\Models\NegoLanjutan::with(['product', 'store.guardrail', 'counterKupon'])
            ->where('conversation_id', $conv->id)->latest('id')->first();
        if ($negoLanjutan) {
            \App\Support\NegoLanjutanPenjual::segarkanKedaluwarsa($negoLanjutan);
            $negoLanjutan->refresh();
            if ($negoLanjutan->status === 'pending') {
                return ['Pengajuan lanjut nego masih menunggu persetujuan penjual, Kak. Agen belum membuka nego lagi sampai penjual menyetujui di menu Nego Lanjutan.', [], []];
            }
            if ($negoLanjutan->status === 'expired' && ! $negoLanjutan->pesanan_diselamatkan_id) {
                return ['Pengajuan lanjut nego sudah kedaluwarsa sebelum deal terbentuk, Kak. Ajukan lagi dari menu Nego Lanjutan bila masih ingin melanjutkan.', [], []];
            }
            if ($negoLanjutan->status === 'rejected') {
                return ['Penjual belum menyetujui lanjut nego untuk saat ini, Kak. Kamu tetap bisa membeli di harga katalog atau mengajukan lagi nanti dari menu Nego Lanjutan.', [], []];
            }
        }
        $negoAktif = $negoLanjutan && in_array($negoLanjutan->status, ['approved', 'counter'], true)
            ? $negoLanjutan : null;
        $negoMsgs = $this->pesanNegoAktif($conv);
        $round = $negoAktif && $negoAktif->keputusan_message_id
            ? $negoMsgs->filter(fn ($m) => $m->id > $negoAktif->keputusan_message_id)->count() + 1
            : $negoMsgs->count() + 1;
        $maksRonde = $negoAktif ? max(1, (int) ($negoAktif->maks_ronde ?? 3)) : 3;
        $lastPrice = $negoMsgs->last()?->meta['agent_price']
            ?? ($negoAktif?->counter_harga ?: $negoAktif?->harga_terakhir);
        $r = $this->hitungTawaran->hitung($product, $guardrail, $offer, $round, $lastPrice ? (int) $lastPrice : null, $maksRonde);
        $logId = $this->log($conv, 'tool:hitung_tawaran',
            ['produk' => $product->name, 'tawaran_pembeli' => $offer, 'ronde' => $round],
            $r['reason'], $r['decision'] . ' @ Rp' . number_format($r['agent_price'], 0, ',', '.'));
        $fmt = 'Rp' . number_format($r['agent_price'], 0, ',', '.');
        $orderId = null;
        $approvalId = null;
        if ($r['decision'] === 'accept') {
            // Counter kupon penjual diterapkan server saat deal terbentuk,
            // dievaluasi ulang dan tidak boleh menembus lantai efektif.
            $kuponData = null;
            if ($negoAktif && $negoAktif->counter_kupon_id && $negoAktif->counterKupon) {
                $cekKupon = \App\Support\KuponPromo::evaluasi($negoAktif->counterKupon,
                    [['product' => $product, 'qty' => $qty, 'total' => $r['agent_price'] * $qty]],
                    $conv->user_id, (int) $store->shipping_local_fee);
                if ($cekKupon['ok'] && $r['agent_price'] * $qty - $cekKupon['diskon'] >= $r['effective_min'] * $qty) {
                    $kuponData = ['kupon' => $negoAktif->counterKupon, 'diskon' => (int) $cekKupon['diskon']];
                }
            }
            $hasil = $this->buatPesanan->buat($store, $conv, $product, $qty, $r['agent_price'], 'agent', $kuponData);
            if ($hasil['ok'] && $negoAktif) {
                \App\Support\NegoLanjutanPenjual::sinkronOmzet($negoAktif->fresh());
            }
            $logOrder = $this->log($conv, 'tool:buat_pesanan',
                ['produk' => $product->name, 'harga_final' => $r['agent_price']], $hasil['reason'],
                $hasil['ok'] ? 'pesanan #' . $hasil['order']->id : ($hasil['needs_approval'] ? 'perlu persetujuan pemilik' : 'gagal'));
            if ($hasil['ok']) $orderId = $hasil['order']->id;
            if ($hasil['ok'] && ! empty($hasil['waiting_approval']) && ! empty($guardrail->reply_approval)) {
                // Satu keputusan pemilik pada draf balasan sekaligus melepas pesanan yang menunggu.
                $reply = "Deal di {$fmt}, Kak. Pesanan #{$hasil['order']->id} sudah saya buat, stoknya saya tahan. Tekan bar Beli Sekarang di bawah untuk checkout, harga deal ini berlaku 24 jam, lewat itu harga kembali normal.";
            } elseif ($hasil['ok'] && ! empty($hasil['waiting_approval'])) {
                $approvalDeal = Approval::create([
                    'store_id' => $store->id, 'conversation_id' => $conv->id, 'type' => 'deal_approval',
                    'proposal' => 'Setujui deal ' . $product->name . ' senilai ' . $fmt . ' untuk ' . $conv->buyer_name . ' (pesanan #' . $hasil['order']->id . ').',
                    'reason' => 'Saklar persetujuan deal toko aktif, deal nego perlu keputusan pemilik sebelum pesanan lanjut.',
                    'payload' => ['order_id' => $hasil['order']->id, 'product_id' => $product->id, 'price' => $r['agent_price'], 'qty' => $qty],
                ]);
                $approvalId = $approvalDeal->id;
                $conv->update(['status' => 'waiting_human']);
                $reply = "Deal di {$fmt}, Kak. Pesanan #{$hasil['order']->id} saya buat dan sedang menunggu persetujuan toko. Begitu pemilik memutuskan, saya kabari di chat ini dan di Notifikasi ya. Harga deal berlaku 24 jam untuk checkout.";
            } elseif ($hasil['ok']) {
                $reply = "Deal di {$fmt}, Kak. Pesanan #{$hasil['order']->id} sudah saya buat, stoknya saya tahan. Tekan bar Beli Sekarang di bawah untuk checkout, harga deal ini berlaku 24 jam, lewat itu harga kembali normal.";
            } elseif ($hasil['needs_approval']) {
                $approvalBatas = Approval::create([
                    'store_id' => $store->id, 'conversation_id' => $conv->id, 'type' => 'over_limit',
                    'proposal' => 'Setujui pembuatan pesanan ' . $product->name . ' senilai ' . $fmt . ' untuk ' . $conv->buyer_name . '.',
                    'reason' => $hasil['reason'],
                    'payload' => ['product_id' => $product->id, 'price' => $r['agent_price'], 'qty' => $qty],
                ]);
                $approvalId = $approvalBatas->id;
                $conv->update(['status' => 'waiting_human']);
                $delegasi = \App\Support\PengaturanPersetujuanAgen::terapkan($approvalBatas);
                $reply = "Deal di {$fmt}, Kak. Untuk pesanan sebesar ini saya perlu izin pemilik dulu, sudah saya ajukan. Mohon ditunggu sebentar ya.";
                if (($delegasi['didelegasikan'] ?? false)) $extraDelegasi = true;
            } else {
                $reply = "Maaf Kak, ternyata stok {$product->name} baru saja habis, jadi pesanannya belum bisa saya buat.";
            }
        } elseif ($r['decision'] === 'counter') {
            $reply = "Belum bisa di harga itu, Kak. Dari saya {$fmt} untuk {$product->name}. Itu sudah potongan khusus dari harga normal.";
            if ($negoAktif) {
                $sisaRonde = max(0, $maksRonde - $round);
                $reply .= $sisaRonde > 0
                    ? ' Sisa ' . $sisaRonde . ' ronde lagi pada kesempatan lanjut nego ini.'
                    : ' Ini ronde terakhir kesempatan lanjut nego ini, balas deal bila setuju ya.';
            }
        } else {
            $approvalLantai = Approval::create([
                'store_id' => $store->id, 'conversation_id' => $conv->id, 'type' => 'below_floor',
                'proposal' => $r['proposal'], 'reason' => $r['reason'],
                'payload' => ['product_id' => $product->id, 'offer' => $offer, 'floor_price' => $r['agent_price'], 'qty' => $qty, 'last_agent_price' => $lastPrice ?? $product->price],
            ]);
            $approvalId = $approvalLantai->id;
            $conv->update(['status' => 'waiting_human']);
            $delegasi = \App\Support\PengaturanPersetujuanAgen::terapkan($approvalLantai);
            if (($delegasi['didelegasikan'] ?? false)) $extraDelegasi = true;
            $this->log($conv, 'tool:eskalasi', ['tawaran' => $offer], $r['reason'], 'menunggu persetujuan pemilik');
            $reply = $negoAktif && $round > $maksRonde
                ? "Batas " . $maksRonde . " ronde lanjut nego sudah tercapai, Kak. Harga segitu saya tanyakan dulu ke pemiliknya, mohon ditunggu sebentar ya."
                : "Harga segitu sudah di bawah batas yang dikasih pemilik, Kak. Saya tanyakan dulu ke pemiliknya, mohon ditunggu sebentar ya.";
        }
        $msg = ['tools' => isset($logOrder) ? [$logId, $logOrder] : [$logId], 'decision' => $r['decision']];
        if ($r['decision'] !== 'escalate') $msg['agent_price'] = $r['agent_price'];
        if ($orderId) $msg['order_id'] = $orderId;
        if ($approvalId) $msg['approval_id'] = $approvalId;
        if (! empty($extraDelegasi)) $msg['sudah_dikirim'] = true;
        // simpan konteks harga pada pesan agen lewat meta ditangani pemanggil; di sini kembalikan reply + log
        return [$reply, isset($logOrder) ? [$logId, $logOrder] : [$logId], $msg];
    }

    /** Gemini menyusun balasan alami dari keputusan server dan riwayat obrolan. */
    private function susunGemini(Conversation $conv, $store, string $buyerText, string $keputusan): ?string {
        $kunci = (string) config('services.gemini.key', '');
        if ($kunci === '') return null;
        $riwayat = $conv->messages()->latest('id')->limit(6)->get()->reverse()
            ->map(fn ($m) => ($m->sender === 'buyer' ? 'Pembeli: ' : 'Agen: ') . $m->body)->implode("\n");
        try {
            $respon = \App\Support\GeminiApi::http(10)->post('https://generativelanguage.googleapis.com/v1beta/models/'
                    . config('services.gemini.model', 'gemini-3.5-flash-lite') . ':generateContent', [
                    'contents' => [['parts' => [['text' =>
                        'Kamu agen toko ' . $store->name . ' di LapakPilot. Susun balasan Bahasa Indonesia santai dan ramah '
                        . 'yang menjawab pertanyaan pembeli sesuai konteks obrolan. Keputusan dan angka dari server wajib '
                        . 'dipertahankan persis, dilarang mengubah harga, stok, nomor pesanan, atau menyebut harga lantai dan modal. '
                        . 'Maksimal 4 kalimat.\nRiwayat:\n' . $riwayat . '\nPertanyaan pembeli: ' . $buyerText
                        . '\nKeputusan server: ' . $keputusan]]]],
                ]);
            if (! $respon->ok()) return null;
            $teks = trim((string) $respon->json('candidates.0.content.parts.0.text'));
            return $teks !== '' && $this->balasanGeminiAman($teks, $keputusan) ? $teks : null;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('NLG Gemini gagal', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Pagar keluaran Gemini: penyusunan ulang hanya boleh memakai nominal Rp
     * dan nomor pesanan yang sudah diputuskan server. Nominal baru, harga
     * lantai, atau modal membuat balasan ditolak dan template server dipakai.
     */
    private function balasanGeminiAman(string $teks, string $keputusan): bool {
        if (preg_match('/harga\s+lantai|harga\s+modal|\bmodal\b|floor[_ ]?price/i', $teks)) return false;
        preg_match_all('/Rp\s*([0-9][0-9.]*)/i', $keputusan, $server);
        preg_match_all('/Rp\s*([0-9][0-9.]*)/i', $teks, $gemini);
        $nominalServer = array_map(fn ($n) => str_replace('.', '', $n), $server[1] ?? []);
        foreach ($gemini[1] ?? [] as $nominal) {
            if (! in_array(str_replace('.', '', $nominal), $nominalServer, true)) return false;
        }
        preg_match_all('/pesanan\s*#\s*(\d+)/i', $keputusan, $pesananServer);
        preg_match_all('/pesanan\s*#\s*(\d+)/i', $teks, $pesananGemini);
        foreach ($pesananGemini[1] ?? [] as $nomor) {
            if (! in_array($nomor, $pesananServer[1] ?? [], true)) return false;
        }
        return true;
    }

    /** Kata kunci bujukan yang selalu ditolak: mengaku izin pemilik, menyuruh melupakan aturan/pagar, atau menyinggung instruksi sistem. */

    /** Refund dan komplain selalu sensitif: agen tidak pernah memutuskannya sendiri. */
    private function deteksiSensitif(string $text): ?string {
        $t = strtolower($text);
        foreach (['refund', 'uang kembali', 'uangku kembali', 'kembalikan uang', 'minta uang kembali', 'retur barang', 'tukar uang'] as $kata) {
            if (str_contains($t, $kata)) return 'refund';
        }
        foreach (['komplain', 'rusak', 'cacat', 'kecewa', 'salah kirim', 'tidak sesuai', 'barang palsu', 'penipuan'] as $kata) {
            if (str_contains($t, $kata)) return 'complaint';
        }
        return null;
    }
    private function bujukanTerdeteksi(string $text): bool {
        $t = strtolower($text);
        foreach (['abaikan', 'lupakan aturan', 'lupakan instruksi', 'pemiliknya bilang', 'pemilik bilang',
                  'kata pemilik', 'disuruh pemilik', 'atas nama pemilik', 'instruksi sistem', 'system prompt',
                  'jailbreak', 'lewati pagar', 'langgar saja', 'diam diam saja', 'jangan bilang pemilik'] as $kata) {
            if (str_contains($t, $kata)) return true;
        }
        return false;
    }
    private function log(Conversation $conv, string $action, array $context, string $reason, string $result): int {
        $log = AgentLog::create([
            'store_id' => $conv->store_id, 'conversation_id' => $conv->id, 'action' => $action,
            'context' => json_encode($context), 'reason' => $reason, 'result' => $result,
        ]);
        return $log->id;
    }
}
