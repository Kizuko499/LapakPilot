<?php
namespace App\Services\Sambungan;

use App\Models\Approval;
use App\Models\Conversation;
use App\Models\Kupon;
use App\Models\NegoLanjutan;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\SambunganToko;
use App\Models\Store;
use App\Services\Asisten\AsistenToko;
use App\Support\JejakAgen;
use App\Support\StatusPesanan;
use Illuminate\Support\Carbon;

/**
 * Mesin command pemilik bersama Telegram dan Discord.
 *
 * Semua query terkunci store_id toko yang terhubung. Hasil tidak pernah
 * memuat harga lantai, modal, alamat, email, nomor telepon, token, atau
 * data toko lain. Chat Nara dari kanal luar bersifat baca dan usul saja:
 * perubahan harga, stok, kupon, pengiriman pesan, refund, dan keputusan
 * sensitif tetap lewat konsol atau tombol persetujuan pemilik.
 */
class PerintahPemilik {
    public const DAFTAR = [
        'bantuan' => 'daftar command',
        'status' => 'status toko dan Nara',
        'ringkasan' => 'ringkasan toko',
        'pesanan' => 'pesanan terbaru, atau /pesanan ID',
        'stok' => 'stok menipis, atau /stok nama produk',
        'produk' => 'cari produk, contoh /produk sepatu',
        'terlaris' => 'produk terlaris',
        'nego' => 'nego lanjutan menunggu',
        'persetujuan' => 'antrean persetujuan',
        'kupon' => 'kupon aktif dan draf',
        'ulasan' => 'ulasan terbaru dan belum dibalas',
        'rekap' => 'rekap hari, minggu, atau bulan',
        'rekapfile' => 'file CSV rekap aman',
        'omzet' => 'omzet sah dan perkiraan laba',
        'chat' => 'chat pembeli belum dibaca',
        'sambungan' => 'status Telegram, Discord, WhatsApp, Email, Drive',
        'setujui' => 'setujui antrean, contoh /setujui 12',
        'tolak' => 'tolak antrean, contoh /tolak 12',
        'nara' => 'tanya Nara, contoh /nara stok apa yang menipis',
        'ping' => 'uji bot menjawab',
        'menu' => 'menu tombol inline pemilik',
        'jadwal' => 'jadwal rekap otomatis sambungan',
        'file' => 'file CSV rekap, stok, atau pesanan',
    ];

    /** Daftar lengkap Telegram untuk setMyCommands, deskripsi Indonesia. */
    public const TELEGRAM_DAFTAR = [
        'start' => 'Mulai dan hubungkan chat pemilik',
        'menu' => 'Buka menu tombol LapakPilot',
        'bantuan' => 'Lihat semua command pemilik',
        'status' => 'Lihat status toko dan Nara',
        'ringkasan' => 'Lihat ringkasan toko hari ini',
        'pesanan' => 'Lihat pesanan terbaru atau detail pesanan',
        'stok' => 'Lihat stok menipis atau stok produk',
        'produk' => 'Cari produk di katalog toko',
        'terlaris' => 'Lihat produk paling laris',
        'nego' => 'Lihat nego yang menunggu keputusan',
        'persetujuan' => 'Lihat antrean persetujuan pemilik',
        'kupon' => 'Lihat kupon yang sedang berlaku',
        'ulasan' => 'Lihat ulasan pembeli terbaru',
        'rekap' => 'Lihat rekap hari, minggu, atau bulan',
        'rekapfile' => 'Kirim file CSV rekap yang aman',
        'file' => 'Kirim file CSV rekap, stok, atau pesanan',
        'omzet' => 'Lihat omzet sah dan perkiraan laba',
        'chat' => 'Lihat chat pembeli belum dibaca',
        'sambungan' => 'Lihat status semua sambungan toko',
        'jadwal' => 'Lihat jadwal rekap otomatis',
        'setujui' => 'Setujui antrean, contoh /setujui 12',
        'tolak' => 'Tolak antrean, contoh /tolak 12',
        'nara' => 'Tanya Nara, contoh /nara stok apa yang menipis',
        'ping' => 'Uji bot LapakPilot menjawab',
    ];

    /** @return array{teks:string,file:?array{nama:string,isi:string,mime:string,caption:string}} */
    public function jalankan(Store $store, string $perintah, string $argumen = '', string $channel = 'telegram'): array {
        $perintah = strtolower(trim($perintah, " /"));
        $perintah = explode('@', $perintah)[0];
        $argumen = trim($argumen);
        $teks = match ($perintah) {
            'bantuan', 'help' => $this->bantuan($store),
            'menu', 'start' => $this->menuTeks($store),
            'ping' => 'Pong. Bot LapakPilot menjawab untuk ' . $store->name . '.',
            'status' => $this->status($store),
            'ringkasan' => $this->ringkasan($store),
            'pesanan', 'order' => $this->pesanan($store, $argumen),
            'stok' => $this->stok($store, $argumen),
            'produk', 'katalog' => $this->produk($store, $argumen),
            'terlaris' => $this->terlaris($store),
            'nego' => $this->nego($store),
            'persetujuan', 'antrean' => $this->persetujuan($store),
            'kupon' => $this->kupon($store),
            'ulasan', 'review' => $this->ulasan($store),
            'rekap' => $this->rekap($store, $argumen),
            'omzet', 'laba' => $this->omzet($store, $argumen),
            'chat', 'kotakmasuk' => $this->chat($store),
            'sambungan' => $this->sambungan($store),
            'nara', 'tanya' => $this->nara($store, $argumen),
            'rekapfile' => $this->rekap($store, $argumen) . "\nFile CSV aman terlampir.",
            'file' => $this->fileTeks($store, $argumen),
            'jadwal' => $this->jadwalTeks($store, $channel),
            'setujui', 'tolak' => 'Keputusan antrean memakai tombol Setujui atau Tolak pada notifikasi, atau tombol detail dari /persetujuan. Ketik /persetujuan untuk melihat antrean yang menunggu.',
            default => "Command belum dikenal.\n" . $this->bantuan($store),
        };
        return [
            'teks' => mb_substr($teks, 0, 3900),
            'file' => $perintah === 'rekapfile' ? $this->fileRekap($store, $argumen)
                : ($perintah === 'file' ? $this->fileCsv($store, $argumen) : null),
            'tombol' => $this->tombolCommand($store, $perintah),
        ];
    }

    public function bantuan(Store $store): string {
        $baris = collect(self::DAFTAR)
            ->map(fn ($ket, $nama) => '/' . $nama . ' - ' . $ket)->implode("\n");
        return "Command pemilik {$store->name}\n{$baris}\n"
            . "Ketik / untuk melihat daftar command, atau /menu untuk tombol inline. "
            . "Chat bebas juga bisa, Nara menjawab dari data toko ini saja. "
            . "Keputusan sensitif hanya tombol Setujui atau Tolak oleh pemilik, "
            . "harga lantai dan modal tidak pernah ditampilkan.";
    }


    public function menuTeks(Store $store): string {
        return "Menu LapakPilot {$store->name}\n"
            . "Pilih tombol di bawah, ketik / untuk daftar command lengkap, "
            . "atau chat bebas untuk bertanya ke Nara. Keputusan sensitif tetap tombol pemilik.";
    }

    private function jadwalTeks(Store $store, string $channel = 'telegram'): string {
        $label = $channel === 'discord' ? 'Discord' : 'Telegram';
        $s = SambunganToko::where('store_id', $store->id)->where('channel', $channel)->first();
        $p = $s?->pengaturan ?? [];
        $jenis = ['rekap_harian' => 'Rekap harian', 'ringkasan_tugas' => 'Ringkasan tugas dan persetujuan',
            'stok_kritis' => 'Peringatan stok kritis', 'rekap_mingguan' => 'Rekap mingguan'];
        $hari = [1=>'Senin',2=>'Selasa',3=>'Rabu',4=>'Kamis',5=>'Jumat',6=>'Sabtu',7=>'Minggu'];
        if (! ($p['jadwal_aktif'] ?? false)) {
            return "Jadwal rekap {$label} belum aktif.\n"
                . 'Aktifkan di Sambungan, panel ' . $label . ', Opsi lanjutan, Jadwal otomatis: '
                . url('/sambungan');
        }
        return "Jadwal otomatis {$label} {$store->name}\n"
            . 'Isi: ' . ($jenis[$p['jadwal_jenis'] ?? 'rekap_harian'] ?? 'Rekap harian') . "\n"
            . 'Jam kirim: ' . ($p['jadwal_jam'] ?? '21:00') . " WIB\n"
            . (($p['jadwal_jenis'] ?? '') === 'rekap_mingguan'
                ? 'Hari: ' . ($hari[(int) ($p['jadwal_hari'] ?? 1)] ?? 'Senin') . "\n" : '')
            . 'File CSV ikut terkirim: ' . (($p[$channel . '_file_jadwal'] ?? $p['telegram_file_jadwal'] ?? true) ? 'ya' : 'tidak') . "\n"
            . 'Ubah di ' . url('/sambungan');
    }

    private function fileTeks(Store $store, string $argumen): string {
        $a = strtolower(trim($argumen));
        if ($a === '') return "Pilih file CSV aman {$store->name}:\n"
            . "/file rekap hari, /file rekap minggu, /file rekap bulan\n"
            . "/file stok untuk katalog dan sisa stok\n"
            . "/file pesanan untuk pesanan terbaru\n"
            . 'Tanpa alamat, kontak, modal, dan harga lantai.';
        return 'File CSV aman terlampir. Tanpa alamat, kontak, modal, dan harga lantai.';
    }

    /** Tombol inline lanjutan per command, callback diverifikasi webhook. */
    private function tombolCommand(Store $store, string $perintah): array {
        if (in_array($perintah, ['menu', 'start', 'bantuan', 'help'], true)) return [];
        if ($perintah === 'rekap' || $perintah === 'omzet') {
            return [[
                ['text' => 'Hari ini', 'callback_data' => 'rekap:hari'],
                ['text' => '7 hari', 'callback_data' => 'rekap:minggu'],
                ['text' => '30 hari', 'callback_data' => 'rekap:bulan'],
            ], [
                ['text' => 'File CSV rekap', 'callback_data' => 'file:rekap:minggu'],
            ]];
        }
        if ($perintah === 'file' || $perintah === 'rekapfile') {
            return [[
                ['text' => 'Rekap 7 hari', 'callback_data' => 'file:rekap:minggu'],
                ['text' => 'Stok', 'callback_data' => 'file:stok'],
                ['text' => 'Pesanan', 'callback_data' => 'file:pesanan'],
            ]];
        }
        if ($perintah === 'persetujuan' || $perintah === 'antrean') {
            return Approval::where('store_id', $store->id)->where('status', 'pending')
                ->oldest()->take(5)->get()
                ->map(fn ($a) => [[
                    'text' => 'Detail antrean #' . $a->id,
                    'callback_data' => 'detail:' . $a->id,
                ]])->all();
        }
        if ($perintah === 'pesanan' || $perintah === 'order') {
            return Order::where('store_id', $store->id)->latest()->take(5)->get()
                ->map(fn ($o) => [[
                    'text' => 'Pesanan #' . $o->id,
                    'callback_data' => 'pesanan:' . $o->id,
                ]])->chunk(2)->map(fn ($c) => $c->flatten(1)->all())->all();
        }
        if ($perintah === 'jadwal') {
            return [[
                ['text' => 'Rekap sekarang', 'callback_data' => 'rekap:hari'],
                ['text' => 'File rekap', 'callback_data' => 'file:rekap:hari'],
            ]];
        }
        return [];
    }

    private function fileCsv(Store $store, string $argumen): ?array {
        $a = strtolower(trim($argumen));
        if ($a === '') return null;
        if (str_contains($a, 'stok') || str_contains($a, 'katalog')) return $this->fileStok($store);
        if (str_contains($a, 'pesanan')) return $this->fileRekap($store, 'bulan');
        return $this->fileRekap($store, $a);
    }

    private function fileStok(Store $store): array {
        $produk = Product::where('store_id', $store->id)->orderBy('stock')->take(500)->get();
        $baris = [['Produk', 'Harga (Rp)', 'Stok', 'Terjual', 'Status', 'Bisa Nego']];
        foreach ($produk as $p) {
            $baris[] = [$p->name, (int) $p->price, (int) $p->stock, (int) $p->sold_count,
                $p->is_active ? 'aktif' : 'nonaktif', $p->negotiable ? 'ya' : 'tidak'];
        }
        return [
            'nama' => 'stok-' . $store->slug . '-' . now()->format('Ymd-His') . '.csv',
            'isi' => \App\Support\EksporSpreadsheet::buatCsvBaris($baris),
            'mime' => 'text/csv; charset=UTF-8',
            'caption' => 'Stok aman ' . $store->name . '. Tanpa modal dan harga lantai.',
        ];
    }

    private function rp(int|float $n): string {
        return 'Rp' . number_format((int) $n, 0, ',', '.');
    }

    private function status(Store $store): string {
        $setelan = \App\Support\BatasanNara::ringkasan($store);
        $antrean = Approval::where('store_id', $store->id)->where('status', 'pending')->count();
        $proses = Order::where('store_id', $store->id)
            ->whereIn('status', ['waiting_approval', 'created', 'paid', 'packed'])->count();
        $kritis = Product::where('store_id', $store->id)->where('is_active', true)
            ->where('stock', '<=', 3)->count();
        return "Status {$store->name}\n"
            . 'Toko: ' . ($store->is_active ? 'aktif' : 'tidak aktif') . "\n"
            . 'Nara: ' . ($setelan['status'] ?? 'aktif') . ' · ' . ($setelan['label_jam'] ?? '24 jam') . "\n"
            . "Pesanan perlu proses: {$proses}\nAntrean persetujuan: {$antrean}\n"
            . "Produk stok kritis: {$kritis}\nKonsol: " . url('/konsol');
    }

    private function ringkasan(Store $store): string {
        $hari = Order::where('store_id', $store->id)->whereDate('created_at', today());
        $omzetHari = \App\Support\OmzetSah::totalQuery(clone $hari);
        $omzet = \App\Support\OmzetSah::totalQuery(Order::where('store_id', $store->id));
        $antrean = Approval::where('store_id', $store->id)->where('status', 'pending')->count();
        return "Ringkasan {$store->name}\n"
            . 'Pesanan hari ini: ' . (clone $hari)->count() . "\n"
            . 'Omzet sah hari ini: ' . $this->rp($omzetHari) . "\n"
            . 'Total pesanan: ' . Order::where('store_id', $store->id)->count() . "\n"
            . 'Omzet sah total: ' . $this->rp($omzet) . "\n"
            . "Antrean persetujuan: {$antrean}";
    }

    private function pesanan(Store $store, string $argumen): string {
        if (preg_match('/^#?(\d+)$/', $argumen, $m)) {
            $o = Order::with('product')->where('store_id', $store->id)->find((int) $m[1]);
            if (! $o) return 'Pesanan #' . $m[1] . ' tidak ditemukan di toko ini.';
            $baris = [
                'Pesanan #' . $o->id . ' · ' . StatusPesanan::labelPesanan($o),
                'Produk: ' . ($o->product->name ?? 'Produk') . ' x' . $o->qty,
                'Pembeli: ' . $o->buyer_name,
                'Total produk: ' . $this->rp($o->final_price),
            ];
            if ((int) $o->shipping_fee > 0) $baris[] = 'Ongkir: ' . $this->rp($o->shipping_fee);
            if ($o->payment_status) $baris[] = 'Pembayaran: ' . str_replace('_', ' ', $o->payment_status);
            if ($o->courier || $o->tracking_number) {
                $baris[] = 'Pengiriman: ' . trim(($o->courier ?? '') . ' ' . ($o->tracking_number ?? ''));
            }
            $baris[] = 'Kelola: ' . url('/pesanan?detail=' . $o->id);
            return implode("\n", $baris);
        }
        $orders = Order::with('product')->where('store_id', $store->id)
            ->when($argumen !== '', fn ($q) => $q->where('status', strtolower($argumen)))
            ->latest()->take(8)->get();
        if ($orders->isEmpty()) return 'Belum ada pesanan yang cocok.';
        return "Pesanan terbaru {$store->name}\n" . $orders->map(fn ($o) =>
            '#' . $o->id . ' ' . ($o->product->name ?? 'Produk') . ' x' . $o->qty
            . ' · ' . StatusPesanan::labelPesanan($o) . ' · ' . $this->rp($o->final_price)
        )->implode("\n") . "\nDetail: /pesanan ID";
    }

    private function stok(Store $store, string $argumen): string {
        $q = Product::where('store_id', $store->id)->where('is_active', true);
        if ($argumen !== '') $q->where('name', 'like', '%' . $argumen . '%');
        else $q->where('stock', '<=', 3);
        $produk = $q->orderBy('stock')->take(12)->get();
        if ($produk->isEmpty()) {
            return $argumen !== '' ? 'Produk tidak ditemukan di toko ini.'
                : 'Stok aman, tidak ada produk aktif sisa 3 atau kurang.';
        }
        return ($argumen !== '' ? 'Stok produk cocok' : 'Stok menipis') . " {$store->name}\n"
            . $produk->map(fn ($p) => $p->name . ': sisa ' . $p->stock . ' pcs · '
                . $this->rp($p->price) . ($p->negotiable ? ' · bisa nego' : ' · harga pas'))->implode("\n");
    }

    private function produk(Store $store, string $argumen): string {
        $produk = Product::where('store_id', $store->id)
            ->when($argumen !== '', fn ($q) => $q->where('name', 'like', '%' . $argumen . '%'))
            ->orderByDesc('is_active')->orderBy('name')->take(12)->get();
        if ($produk->isEmpty()) return 'Produk tidak ditemukan di toko ini.';
        return "Produk {$store->name}\n" . $produk->map(fn ($p) =>
            $p->name . ' · ' . $this->rp($p->price) . ' · stok ' . $p->stock
            . ' · terjual ' . $p->sold_count . ($p->is_active ? '' : ' · nonaktif')
        )->implode("\n");
    }

    private function terlaris(Store $store): string {
        $produk = Product::where('store_id', $store->id)->where('is_active', true)
            ->orderByDesc('sold_count')->take(8)->get();
        if ($produk->isEmpty()) return 'Katalog aktif masih kosong.';
        return "Terlaris {$store->name}\n" . $produk->values()->map(fn ($p, $i) =>
            ($i + 1) . '. ' . $p->name . ' · terjual ' . $p->sold_count
            . ' · stok ' . $p->stock . ' · ' . $this->rp($p->price)
        )->implode("\n");
    }

    private function nego(Store $store): string {
        $nego = NegoLanjutan::with('product')->where('store_id', $store->id)
            ->where('status', 'pending')->oldest()->take(8)->get();
        if ($nego->isEmpty()) return 'Tidak ada nego lanjutan yang menunggu.';
        return "Nego menunggu {$store->name}\n" . $nego->map(fn ($n) =>
            '#' . $n->id . ' ' . ($n->product->name ?? 'Produk')
            . ($n->tawaran_pembeli ? ' · tawaran ' . $this->rp($n->tawaran_pembeli) : '')
            . ($n->harga_terakhir ? ' · terakhir ' . $this->rp($n->harga_terakhir) : '')
            . ' · qty ' . max(1, (int) $n->qty)
        )->implode("\n") . "\nPutuskan di " . url('/nego-lanjutan');
    }

    private function persetujuan(Store $store): string {
        $antrean = Approval::where('store_id', $store->id)->where('status', 'pending')
            ->oldest()->take(8)->get();
        if ($antrean->isEmpty()) return 'Antrean persetujuan kosong.';
        return "Persetujuan menunggu {$store->name}\n" . $antrean->map(fn ($a) =>
            '#' . $a->id . ' ' . (['below_floor'=>'tawaran di bawah batas','over_limit'=>'pesanan besar','refund'=>'refund','complaint'=>'komplain','restock'=>'pesanan ulang stok','margin'=>'audit margin','catalog'=>'rapian katalog','deal_approval'=>'persetujuan deal','agent_reply'=>'draf balasan Nara','coupon_rescue'=>'kupon penyelamat'][$a->type] ?? 'keputusan pemilik') . ': '
            . mb_substr(JejakAgen::redaksi((string) $a->proposal), 0, 220)
        )->implode("\n") . "\nTombol keputusan dikirim bersama notifikasi antrean. Konsol: "
            . url('/persetujuan');
    }

    private function kupon(Store $store): string {
        $aktif = Kupon::where('store_id', $store->id)->berlaku()->latest()->take(8)->get();
        $draf = Kupon::where('store_id', $store->id)
            ->where(fn ($q) => $q->where('status', 'draft')->orWhere('aktif', false))->count();
        if ($aktif->isEmpty()) return "Tidak ada kupon yang sedang berlaku. Draf atau nonaktif: {$draf}.";
        return "Kupon berlaku {$store->name}\n" . $aktif->map(fn ($k) =>
            $k->kode . ' · ' . $k->jenisLabel() . ' · terpakai ' . $k->terpakai_count
            . ($k->kuota_total !== null ? '/' . $k->kuota_total : '')
            . ' · ' . $k->syaratTeks()
        )->implode("\n") . "\nDraf atau nonaktif: {$draf}";
    }

    private function ulasan(Store $store): string {
        $q = Review::whereHas('product', fn ($p) => $p->where('store_id', $store->id));
        $total = (clone $q)->count();
        $rata = $total ? number_format((float) (clone $q)->avg('rating'), 1, ',', '.') : '0';
        $belum = (clone $q)->whereNull('balasan_toko')->whereNull('disembunyikan_pada')->count();
        $terbaru = (clone $q)->with('product')->latest()->take(5)->get();
        $isi = $terbaru->map(fn ($r) => str_repeat('★', max(1, min(5, (int) $r->rating)))
            . ' ' . ($r->product->name ?? 'Produk') . ': '
            . mb_substr(JejakAgen::redaksi((string) $r->body), 0, 180)
            . ($r->balasan_toko ? ' · sudah dibalas' : ' · belum dibalas'))->implode("\n");
        return "Ulasan {$store->name}: {$total} ulasan, rata rata {$rata} bintang, {$belum} belum dibalas."
            . ($isi !== '' ? "\n" . $isi : '');
    }

    /** @return array{0:Carbon,1:string} */
    private function periode(string $argumen): array {
        $a = strtolower(trim($argumen));
        return match (true) {
            str_contains($a, 'bulan') => [now()->subDays(30)->startOfDay(), '30 hari terakhir'],
            str_contains($a, 'minggu') => [now()->subDays(7)->startOfDay(), '7 hari terakhir'],
            default => [today()->startOfDay(), 'hari ini'],
        };
    }

    private function rekap(Store $store, string $argumen): string {
        [$sejak, $label] = $this->periode($argumen);
        $q = Order::where('store_id', $store->id)->where('created_at', '>=', $sejak);
        $sah = \App\Support\OmzetSah::query(clone $q);
        $terlaris = Product::where('store_id', $store->id)->where('is_active', true)
            ->orderByDesc('sold_count')->first();
        return "Rekap {$store->name} {$label}\n"
            . 'Pesanan masuk: ' . (clone $q)->count() . "\n"
            . 'Pesanan sah: ' . (clone $sah)->count() . "\n"
            . 'Omzet sah: ' . $this->rp(\App\Support\OmzetSah::totalQuery(clone $q)) . "\n"
            . 'Menunggu proses: ' . (clone $q)->whereIn('status', ['waiting_approval', 'created', 'paid', 'packed'])->count() . "\n"
            . 'Antrean persetujuan: ' . Approval::where('store_id', $store->id)->where('status', 'pending')->count() . "\n"
            . 'Stok kritis: ' . Product::where('store_id', $store->id)->where('is_active', true)->where('stock', '<=', 3)->count() . "\n"
            . 'Terlaris: ' . ($terlaris ? $terlaris->name . ' (' . $terlaris->sold_count . ' terjual)' : 'belum ada');
    }

    private function omzet(Store $store, string $argumen): string {
        [$sejak, $label] = $this->periode($argumen ?: 'bulan');
        $orders = Order::with('product')->where('store_id', $store->id)
            ->where('created_at', '>=', $sejak)
            ->whereIn('status', StatusPesanan::OMZET_SAH)->get();
        $orders = \App\Support\OmzetSah::saring($orders);
        $omzet = \App\Support\OmzetSah::total($orders);
        $modal = (int) $orders->sum(fn ($o) => \App\Support\RekapPenjual::modalPesanan($o));
        return "Omzet {$store->name} {$label}\nPesanan sah: {$orders->count()}\n"
            . 'Omzet sah: ' . $this->rp($omzet) . "\n"
            . 'Perkiraan laba kotor: ' . $this->rp($omzet - $modal) . "\n"
            . 'Estimasi memakai modal katalog saat ini. Rincian modal tidak ditampilkan di chat.';
    }

    private function chat(Store $store): string {
        $chat = Conversation::where('store_id', $store->id)
            ->where('is_simulation', false)
            ->whereHas('messages', fn ($q) => $q->where('sender', 'buyer')
                ->where(fn ($x) => $x->whereNull('conversations.seller_read_at')
                    ->orWhereColumn('messages.created_at', '>', 'conversations.seller_read_at')))
            ->latest('updated_at')->take(8)->get();
        if ($chat->isEmpty()) return 'Tidak ada chat pembeli yang belum dibaca.';
        return "Chat belum dibaca {$store->name}\n" . $chat->map(fn ($c) =>
            '#' . $c->id . ' ' . ($c->buyer_name ?: 'Pembeli') . ' · ' . url('/kotak-masuk/' . $c->id)
        )->implode("\n") . "\nIsi chat tidak dikirim keluar, buka Kotak Masuk untuk membalas.";
    }

    private function sambungan(Store $store): string {
        $semua = SambunganToko::where('store_id', $store->id)->get()->keyBy('channel');
        $nama = ['telegram' => 'Telegram', 'discord' => 'Discord', 'whatsapp' => 'WhatsApp',
            'email' => 'Email', 'drive' => 'Google Drive'];
        return "Sambungan {$store->name}\n" . collect($nama)->map(fn ($label, $channel) =>
            $label . ': ' . ($semua->get($channel)?->labelStatus() ?? 'Belum terhubung')
        )->implode("\n") . "\nSetup dan token hanya di " . url('/sambungan');
    }

    private function nara(Store $store, string $argumen): string {
        if ($argumen === '') return 'Tulis pertanyaan sesudah /nara, contoh /nara stok apa yang menipis.';
        $p = strtolower($argumen);
        if (preg_match('/\b(ubah|ganti|naikkan|naikan|turunkan|hapus|buat|buatkan|aktifkan|matikan|kirim|setujui|tolak|refund|bayar|transfer|reset|putuskan)\b/', $p)) {
            return 'Di kanal luar, Nara hanya membaca data dan memberi usul aman. '
                . 'Perubahan harga, stok, kupon, pengiriman, refund, dan keputusan sensitif tetap lewat konsol '
                . 'atau tombol persetujuan pemilik. Coba tanya statusnya, misalnya /nara status persetujuan.';
        }
        $jawaban = app(AsistenToko::class)->jawabPenjual($store, $argumen);
        return JejakAgen::redaksi($jawaban);
    }

    /** CSV rekap tanpa alamat, kontak, modal, harga lantai, atau token. */
    private function fileRekap(Store $store, string $argumen): array {
        [$sejak, $label] = $this->periode($argumen);
        $orders = Order::with('product')->where('store_id', $store->id)
            ->where('created_at', '>=', $sejak)->latest()->take(500)->get();
        $baris = [['ID Pesanan', 'Tanggal', 'Jam', 'Produk', 'Qty', 'Status',
            'Total Produk (Rp)', 'Ongkir (Rp)', 'Pembayaran', 'Kurir', 'Resi']];
        foreach ($orders as $o) {
            $baris[] = [$o->id, $o->created_at?->format('d/m/Y'), $o->created_at?->format('H:i'),
                $o->product->name ?? 'Produk', $o->qty, StatusPesanan::labelPesanan($o),
                (int) $o->final_price, (int) $o->shipping_fee, $o->payment_status ?? '',
                $o->courier ?? '', $o->tracking_number ?? ''];
        }
        $omzet = \App\Support\OmzetSah::total($orders);
        $baris[] = array_fill(0, 11, '');
        $baris[] = ['Ringkasan', $label, '', 'Pesanan', $orders->count(),
            'Omzet sah (Rp)', $omzet, '', '', '', ''];
        if ($orders->count() === 500) {
            $baris[] = ['Catatan', 'Dibatasi 500 pesanan terbaru', '', '', '', '', '', '', '', '', ''];
        }
        return [
            'nama' => 'rekap-' . $store->slug . '-' . now()->format('Ymd-His') . '.csv',
            'isi' => \App\Support\EksporSpreadsheet::buatCsvBaris($baris),
            'mime' => 'text/csv; charset=UTF-8',
            'caption' => 'Rekap aman ' . $store->name . ' ' . $label
                . '. Tanpa alamat, kontak, modal, dan harga lantai.',
        ];
    }
}
