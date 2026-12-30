<?php
namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Services\Sambungan\SambunganService;
use App\Support\PesananPenjual;
use App\Support\RiwayatNegoChat;
use App\Support\StatusPesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class OrderAdminController extends Controller
{
    public const LABEL = StatusPesanan::LABEL;
    private const ALUR = StatusPesanan::ALUR;
    private const STATUS_OMZET = ['paid', 'packed', 'shipped', 'done'];

    public function index(Request $request, SambunganService $sambungan)
    {
        $store = $this->tokoAktif();
        $saring = $this->saringDariRequest($request);
        $orders = $this->kueriSaring($store, $saring)
            ->with(['product', 'user'])
            ->latest()->paginate(10)->withQueryString();
        $hitung = $store->orders()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        $detail = null;
        if ($request->filled('detail')) {
            $detail = Order::where('store_id', $store->id)->find((int) $request->query('detail'));
            if ($detail) $detail = $this->muatDetail($detail, $request);
        }

        return view('pesanan.index', [
            'title' => 'Pesanan', 'store' => $store, 'orders' => $orders,
            'status' => $saring['status'], 'saring' => $saring,
            'hitung' => $hitung, 'label' => self::LABEL, 'alur' => self::ALUR,
            'ringkasan' => $this->ringkasan($store),
            'peringatan' => $this->peringatanToko($store),
            'sambungan' => $sambungan->semua($store),
            'pengirimEmailAktif' => $sambungan->pengirimEmailAktif(),
            'detail' => $detail,
        ]);
    }

    /** Fragmen detail untuk laci geser kanan, IDOR ditolak 404. */
    public function detail(Request $request, Order $order)
    {
        $this->pastikanMilikToko($order);
        return view('pesanan._detail', ['o' => $this->muatDetail($order, $request), 'store' => $this->tokoAktif()]);
    }

    /** Fragmen daftar riwayat nego dan chat, dipaginasi server per 20 pesan. */
    public function riwayatChat(Request $request, Order $order)
    {
        $this->pastikanMilikToko($order);
        $order->load('conversation:id,store_id,status');
        $saringNego = RiwayatNegoChat::saring($request);

        return response()
            ->view('pesanan._riwayat-chat-list', [
                'o' => $order,
                'saringNego' => $saringNego,
                'riwayatNego' => RiwayatNegoChat::paginasi($order->conversation, $saringNego),
            ])
            ->header('Cache-Control', 'no-store, private');
    }

    private function muatDetail(Order $order, ?Request $request = null): Order
    {
        $order->load(['product', 'user', 'conversation:id,store_id,status', 'pengajuanRefund', 'peristiwaPengiriman']);
        $order->auditPembayaran = \App\Models\AgentLog::where('store_id', $order->store_id)
            ->where(fn ($q) => $q->where('context', 'like', '%"order_id":' . (int) $order->id . ',%')
                ->orWhere('context', 'like', '%"order_id":' . (int) $order->id . '}%'))
            ->latest('id')->limit(20)->get();
        $saringNego = $request
            ? RiwayatNegoChat::saring($request)
            : ['q' => '', 'status' => 'semua', 'urut' => 'terbaru', 'halaman' => 1];
        $order->riwayatNegoData = [
            'saringNego' => $saringNego,
            'riwayatNego' => RiwayatNegoChat::paginasi($order->conversation, $saringNego),
        ];

        return $order;
    }

    public function updateStatus(Request $request, Order $order, SambunganService $sambungan)
    {
        $this->pastikanMilikToko($order);
        $data = $request->validate(['status' => ['required', 'in:created,paid,packed,shipped,done,cancelled']]);
        $hasil = $this->transisi($order->id, $data['status']);
        if ($hasil === 'akhir') {
            return back()->with('gagal', 'Pesanan #' . $order->id . ' sudah berstatus akhir, tidak diubah.');
        }
        if ($hasil === 'terkirim') {
            return back()->with('gagal', 'Pesanan #' . $order->id . ' sudah dikirim, tidak bisa dibatalkan dan stok tidak dikembalikan. Selesaikan atau tangani retur lewat persetujuan pemilik.');
        }
        if ($hasil === 'belum_checkout') {
            return back()->with('gagal', 'Pesanan #' . $order->id . ' adalah deal nego yang belum checkout, pembeli belum memberi alamat dan pembayaran. Tunggu checkout pembeli dulu.');
        }
        if ($hasil === 'refund') {
            return back()->with('gagal', 'Pesanan #' . $order->id . ' sudah dibayar, tidak bisa dibatalkan sepihak. Tangani lewat pengajuan refund pembeli supaya dana tercatat kembali.');
        }
        if ($hasil !== 'ok') {
            return back()->with('gagal', 'Status pesanan #' . $order->id . ' hanya bisa maju satu langkah ke ' . self::LABEL[$hasil] . ' atau dibatalkan sebelum dikirim.');
        }
        $pesan = 'Pesanan #' . $order->id . ' sekarang ' . self::LABEL[$data['status']] . '.';
        $order->refresh()->load('product');
        $kabar = SambunganService::ringkasanNotifikasi(
            $sambungan->notifikasiPesanan($this->tokoAktif(), $order, 'sekarang ' . StatusPesanan::labelPesanan($order)));
        if ($kabar) $pesan .= ' ' . $kabar;
        return back()->with('sukses', $pesan);
    }

    /**
     * Bulk update status: hanya pesanan milik toko, hanya transisi satu langkah
     * yang sah untuk tiap pesanan. Yang tidak sah dilewati dan dilaporkan,
     * bukan dipaksa. Pembatalan massal mengembalikan stok dan sold_count
     * persis sekali per pesanan di dalam transaksi terkunci.
     */
    public function bulkStatus(Request $request, SambunganService $sambungan)
    {
        $store = $this->tokoAktif();
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer'],
            'status' => ['required', 'in:paid,packed,shipped,done,cancelled'],
            'konfirmasi' => ['accepted'],
        ], ['konfirmasi.accepted' => 'Centang konfirmasi dulu sebelum mengubah banyak pesanan sekaligus.']);
        $ids = Order::where('store_id', $store->id)->whereIn('id', $data['ids'])->pluck('id');
        $berhasil = [];
        $dilewati = [];
        foreach ($ids as $id) {
            $hasil = $this->transisi((int) $id, $data['status']);
            if ($hasil === 'ok') $berhasil[] = (int) $id;
            else $dilewati[] = (int) $id;
        }
        $asing = count(array_diff(array_map('intval', $data['ids']), $ids->map(fn ($i) => (int) $i)->all()));
        $pesan = count($berhasil) . ' pesanan diubah ke ' . self::LABEL[$data['status']] . '.';
        if ($dilewati) $pesan .= ' Dilewati karena transisi tidak sah atau status akhir: #' . implode(', #', $dilewati) . '.';
        if ($asing > 0) $pesan .= ' ' . $asing . ' pesanan bukan milik toko ini ditolak.';
        if ($berhasil) {
            $contoh = Order::with('product')->find($berhasil[0]);
            $kabar = SambunganService::ringkasanNotifikasi($sambungan->notifikasiPesanan(
                $store, $contoh, count($berhasil) . ' pesanan sekaligus diubah ke ' . self::LABEL[$data['status']] . ' (#' . implode(', #', $berhasil) . ')'));
            if ($kabar) $pesan .= ' ' . $kabar;
        }
        return back()->with('sukses', $pesan);
    }

    /** Satu transisi sah dengan kunci baris, dipakai aksi tunggal dan bulk. */
    private function transisi(int $orderId, string $statusBaru): string
    {
        return DB::transaction(function () use ($orderId, $statusBaru) {
            $o = Order::whereKey($orderId)->lockForUpdate()->first();
            if (! $o || $o->status === 'cancelled' || $o->status === 'done' || $o->status === 'waiting_approval') return 'akhir';
            $idx = array_search($o->status, self::ALUR, true);
            if ($idx === false) return 'akhir';
            if ($statusBaru === 'cancelled' && $o->status === 'shipped') return 'terkirim';
            // Deal nego belum checkout belum punya alamat/pembayaran: tidak boleh dimajukan.
            if ($statusBaru !== 'cancelled' && ! $o->deal_checkout_at && ! $o->payment_method && $o->source !== 'nara_manual') return 'belum_checkout';
            // Pesanan terbayar tidak dibatalkan sepihak tanpa jalur refund.
            if ($statusBaru === 'cancelled' && in_array($o->status, ['paid', 'packed'], true)
                && $o->payment_method && $o->payment_method !== 'cod') return 'refund';
            // QRIS berbukti menunggu verifikasi masih created: uang mungkin
            // sudah masuk, batal sepihak melewati jalur refund.
            if ($statusBaru === 'cancelled' && $o->payment_method === 'qris_manual'
                && ($o->payment_proof_path || in_array($o->payment_status, ['menunggu_verifikasi', 'terverifikasi'], true))) return 'refund';
            $berikut = self::ALUR[$idx + 1] ?? null;
            if ($statusBaru !== 'cancelled' && $statusBaru !== $berikut) return $berikut ?? 'akhir';
            // QRIS manual hanya menjadi Dibayar lewat verifikasi bukti bayar.
            if ($statusBaru === 'paid' && $o->payment_method === 'qris_manual'
                && $o->payment_status !== 'terverifikasi') return 'paid';
            if ($statusBaru === 'cancelled' && $o->product_id) {
                $produk = Product::whereKey($o->product_id)->lockForUpdate()->first();
                if ($produk) {
                    $produk->increment('stock', $o->qty);
                    $produk->decrement('sold_count', min($o->qty, max(0, $produk->sold_count)));
                }
            }
            $o->update(['status' => $statusBaru]);
            if ($statusBaru === 'cancelled') \App\Support\KuponPromo::pulihkanKuota($o);
            return 'ok';
        });
    }

    /** Catatan internal penjual, hanya toko pemilik, tidak dibuka ke pembeli. */
    public function catatan(Request $request, Order $order)
    {
        $this->pastikanMilikToko($order);
        $data = $request->validate(['seller_note' => ['nullable', 'string', 'max:1000']]);
        $order->update(['seller_note' => trim((string) ($data['seller_note'] ?? '')) ?: null]);
        return back()->with('sukses', 'Catatan internal pesanan #' . $order->id . ' tersimpan. Catatan ini hanya terlihat penjual.');
    }

    /** Data ekspor pesanan mengikuti saringan aktif, hanya toko sendiri. */
    private function dataEkspor(Request $request): array
    {
        $store = $this->tokoAktif();
        $orders = $this->kueriSaring($store, $this->saringDariRequest($request))
            ->with(['product', 'user'])->latest()->limit(1000)->get();
        $kolom = [
            ['label' => 'ID Pesanan', 'jenis' => 'angka'],
            ['label' => 'Tanggal', 'jenis' => 'tanggal'],
            ['label' => 'Jam', 'jenis' => 'jam'],
            ['label' => 'Pembeli', 'jenis' => 'teks'],
            ['label' => 'Produk', 'jenis' => 'teks'],
            ['label' => 'Qty', 'jenis' => 'angka'],
            ['label' => 'Total (Rp)', 'jenis' => 'rp'],
            ['label' => 'Hemat Pembeli (Rp)', 'jenis' => 'rp'],
            ['label' => 'Sumber', 'jenis' => 'teks'],
            ['label' => 'Status', 'jenis' => 'teks'],
            ['label' => 'Metode Bayar', 'jenis' => 'teks'],
            ['label' => 'Kupon', 'jenis' => 'teks'],
            ['label' => 'Umur', 'jenis' => 'teks'],
            ['label' => 'Catatan Internal', 'jenis' => 'teks'],
        ];
        $baris = $orders->map(fn ($o) => [
            $o->id, $o->created_at, $o->created_at, $o->buyer_name,
            $o->product->name ?? 'Produk', $o->qty, (int) $o->final_price,
            PesananPenjual::hemat($o), PesananPenjual::labelSumber($o),
            StatusPesanan::labelPesanan($o), PesananPenjual::labelMetode($o->payment_method),
            $o->kupon_kode ?? '', PesananPenjual::umur($o), $o->seller_note ?? '',
        ])->all();
        $total = ['', '', '', '', 'TOTAL ' . $orders->count() . ' pesanan'
            . ($orders->count() >= 1000 ? ' (batas ekspor 1000 terbaru, saring rentang tanggal untuk sisanya)' : ''),
            (int) $orders->sum('qty'),
            (int) $orders->sum('final_price'), (int) $orders->sum(fn ($o) => PesananPenjual::hemat($o)),
            '', '', '', '', '', ''];
        return ['pesanan-' . $store->slug . '-' . now()->format('Ymd-Hi'), $kolom, $baris, $total];
    }

    public function eksporXlsx(Request $request)
    {
        [$dasar, $kolom, $baris, $total] = $this->dataEkspor($request);
        return \App\Support\EksporSpreadsheet::xlsx($dasar . '.xlsx', 'Pesanan', $kolom, $baris, $total);
    }

    public function eksporCsv(Request $request)
    {
        [$dasar, $kolom, $baris, $total] = $this->dataEkspor($request);
        return \App\Support\EksporSpreadsheet::csv($dasar . '.csv', $kolom, $baris, $total);
    }

    /** Cetak massal label kirim atau invoice PDF untuk pesanan terpilih milik toko. */
    public function cetakPdf(Request $request)
    {
        $store = $this->tokoAktif();
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer'],
            'jenis' => ['required', 'in:label,invoice'],
        ], ['ids.required' => 'Pilih minimal satu pesanan untuk dicetak.']);
        $orders = Order::where('store_id', $store->id)->whereIn('id', $data['ids'])
            ->with(['product', 'user'])->orderBy('id')->get();
        abort_if($orders->isEmpty(), 404);
        $view = $data['jenis'] === 'label' ? 'pesanan.pdf-label' : 'pesanan.pdf-invoice';
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView($view, [
            'store' => $store, 'orders' => $orders, 'dibuatPada' => now(),
        ])->setPaper('a4', 'portrait');
        return $pdf->download($data['jenis'] . '-pesanan-' . $store->slug . '-' . now()->format('Ymd-Hi') . '.pdf');
    }

    /** Saringan dari query, disanitasi server. */
    private function saringDariRequest(Request $request): array
    {
        $status = $request->query('status');
        $sumber = $request->query('sumber');
        $dari = $this->tanggalAman($request->query('dari'));
        $sampai = $this->tanggalAman($request->query('sampai'));
        if ($dari && $sampai && $dari->gt($sampai)) [$dari, $sampai] = [$sampai, $dari];
        $min = max(0, (int) $request->query('min', 0));
        $max = max(0, (int) $request->query('max', 0));
        if ($max > 0 && $min > $max) [$min, $max] = [$max, $min];
        return [
            'q' => trim((string) $request->query('q', '')),
            'status' => array_key_exists((string) $status, self::LABEL) ? $status : null,
            'sumber' => in_array($sumber, ['agent', 'human', 'nara_manual'], true) ? $sumber : null,
            'dari' => $dari?->format('Y-m-d'),
            'sampai' => $sampai?->format('Y-m-d'),
            'min' => $min ?: null,
            'max' => $max ?: null,
        ];
    }

    private function tanggalAman($nilai): ?Carbon
    {
        if (! is_string($nilai) || trim($nilai) === '') return null;
        try {
            $tanggal = Carbon::createFromFormat('Y-m-d', trim($nilai))->startOfDay();
            // Tanggal overflow seperti 31 Februari ditolak, bukan digeser.
            return $tanggal->format('Y-m-d') === trim($nilai) ? $tanggal : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function kueriSaring($store, array $s)
    {
        return $store->orders()
            ->when($s['status'], fn ($q) => $q->where('status', $s['status']))
            ->when($s['sumber'], fn ($q) => $q->where('source', $s['sumber']))
            ->when($s['dari'], fn ($q) => $q->where('created_at', '>=', $s['dari'] . ' 00:00:00'))
            ->when($s['sampai'], fn ($q) => $q->where('created_at', '<=', $s['sampai'] . ' 23:59:59'))
            ->when($s['min'], fn ($q) => $q->where('final_price', '>=', $s['min']))
            ->when($s['max'], fn ($q) => $q->where('final_price', '<=', $s['max']))
            ->when($s['q'] !== '', function ($q) use ($s) {
                $qari = $s['q'];
                $nomor = ltrim($qari, '#');
                $q->where(function ($w) use ($qari, $nomor) {
                    $pola = '%' . addcslashes($qari, '%_\\') . '%';
                    $w->where('buyer_name', 'like', $pola)
                        ->orWhereHas('product', fn ($p) => $p->where('name', 'like', $pola));
                    if (ctype_digit($nomor)) $w->orWhere('id', (int) $nomor);
                });
            });
    }

    /** Ringkasan atas dari data server toko sendiri. */
    private function ringkasan($store): array
    {
        $hariIni = \App\Support\OmzetSah::query($store->orders())
            ->whereBetween('orders.created_at', [today()->startOfDay(), today()->endOfDay()]);
        $tigaPuluh = $store->orders()->with('product')
            ->whereNotIn('status', ['cancelled', 'waiting_approval'])
            ->where('created_at', '>=', now()->subDays(30))->get();
        $grafik = [];
        for ($i = 6; $i >= 0; $i--) {
            $hari = today()->subDays($i);
            $grafik[] = [
                'label' => $hari->translatedFormat('D'),
                'tanggal' => $hari->translatedFormat('d M'),
                'omzet' => \App\Support\OmzetSah::totalQuery($store->orders()->whereBetween('orders.created_at', [$hari->copy()->startOfDay(), $hari->copy()->endOfDay()])),
            ];
        }
        return [
            'omzet_hari_ini' => \App\Support\OmzetSah::totalQuery(clone $hariIni),
            'pesanan_hari_ini' => (int) (clone $hariIni)->count(),
            'perlu_proses' => (int) $store->orders()
                ->whereIn('status', ['waiting_approval', 'created', 'paid', 'packed'])->count(),
            'rata_rata' => $tigaPuluh->isEmpty() ? 0 : (int) round($tigaPuluh->avg('final_price')),
            'hemat' => (int) $tigaPuluh->sum(fn ($o) => PesananPenjual::hemat($o)),
            'grafik' => $grafik,
            'grafik_maks' => max(1, collect($grafik)->max('omzet')),
        ];
    }

    /** Hitung peringatan aktif di seluruh pesanan berjalan toko. */
    private function peringatanToko($store): array
    {
        $aktif = $store->orders()->with('product')
            ->whereNotIn('status', ['done', 'cancelled'])->latest()->limit(200)->get();
        $hitung = ['macet' => 0, 'deal' => 0, 'stok' => 0];
        $contoh = [];
        foreach ($aktif as $o) {
            foreach (PesananPenjual::peringatan($o) as $p) {
                $hitung[$p['jenis']] = ($hitung[$p['jenis']] ?? 0) + 1;
                if (count($contoh) < 5) $contoh[] = ['id' => $o->id, 'teks' => $p['teks']];
            }
        }
        return ['hitung' => $hitung, 'total' => array_sum($hitung), 'contoh' => $contoh];
    }
}
