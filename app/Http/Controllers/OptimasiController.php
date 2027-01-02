<?php

namespace App\Http\Controllers;

use App\Models\AktivitasKeamanan;
use App\Models\AgentLog;
use App\Models\Approval;
use App\Models\Conversation;
use App\Models\IzinStafToko;
use App\Models\Kupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductMedia;
use App\Support\KuponPromo;
use App\Support\StatusPesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Pusat Optimasi Penjual: satu halaman tindak lanjut dari data toko aktif.
 *
 * Semua kueri dibatasi store_id toko aktif. Harga lantai tidak pernah
 * ditulis ke halaman ini sebagai angka batas; saran counter dan kupon
 * penyelamat dihitung server agar tetap di atas batas aman toko.
 */
class OptimasiController extends Controller
{
    private const STATUS_AKTIF_PESANAN = ['waiting_approval', 'created', 'paid', 'packed'];

    public function index(Request $request)
    {
        return view('optimasi.index', $this->dataOptimasi($request) + ['bagianOptimasi' => 'semua']);
    }

    /** Data tugas optimasi dan staf, dipakai tab Tugas Optimasi dan Staf. */
    public function dataOptimasi(Request $request): array
    {
        $toko = $this->tokoAktif();
        $user = $request->user();
        $guardrail = $toko->guardrail()->first();
        $marginMin = max(0, (int) ($guardrail->min_margin_percent ?? 15));

        $persetujuanMenunggu = Approval::where('store_id', $toko->id)->where('status', 'pending')->count();
        $pesananPrioritas = $this->pesananPrioritas($toko->id);
        $pesananLama = Order::where('store_id', $toko->id)
            ->whereIn('status', self::STATUS_AKTIF_PESANAN)
            ->whereRaw('COALESCE(status_diubah_pada, created_at) < ?', [now()->subDay()])
            ->count();
        $stokHabis = Product::where('store_id', $toko->id)->where('is_active', true)->where('stock', '<=', 0)->count();
        $stokMenipis = Product::where('store_id', $toko->id)->where('is_active', true)
            ->whereBetween('stock', [1, 3])->count();
        $stokDaftar = Product::where('store_id', $toko->id)->where('is_active', true)
            ->where('stock', '<=', 3)->orderBy('stock')->orderBy('name')->limit(10)->get();
        $hargaTidakSehat = $this->hargaTidakSehat($toko->id, $marginMin);
        $tidakLaku = $this->tidakLaku($toko->id);
        $nego = $this->negoDaftar($toko->id, $marginMin);
        $gagalAntrean = $this->antreanGagal();
        $checkout = $this->pantauCheckout($toko->id);
        $onboarding = $this->onboarding($toko);
        $onboardingSelesai = collect($onboarding)->where('selesai', true)->count();

        $tugas = [];
        if ($persetujuanMenunggu > 0) {
            $tugas[] = ['skor' => 100, 'level' => 'Penting', 'judul' => $persetujuanMenunggu . ' keputusan menunggu persetujuan',
                'detail' => 'Agen berhenti pada chat terkait sampai kamu memutuskan. Putuskan dari antrean, jangan biarkan pembeli menunggu.',
                'url' => '/persetujuan', 'aksi' => 'Buka antrean'];
        }
        if ($pesananLama > 0) {
            $tugas[] = ['skor' => 95, 'level' => 'Penting', 'judul' => $pesananLama . ' pesanan macet lebih dari 24 jam',
                'detail' => 'Statusnya belum bergerak sehari. Cek pembayaran, kemasan, atau kabari pembeli hari ini.',
                'url' => '/pesanan', 'aksi' => 'Proses pesanan'];
        }
        if ($checkout['lambat'] > 0) {
            $tugas[] = ['skor' => 88, 'level' => 'Penting', 'judul' => $checkout['lambat'] . ' checkout menunggu lebih dari 24 jam',
                'detail' => 'Pembeli sudah checkout tetapi pesanan belum bergerak. Konfirmasi atau ingatkan sebelum batal sendiri.',
                'url' => '/pesanan?status=created', 'aksi' => 'Lihat checkout'];
        }
        if ($stokHabis > 0) {
            $tugas[] = ['skor' => 85, 'level' => 'Penting', 'judul' => $stokHabis . ' produk aktif stoknya habis',
                'detail' => 'Produk tetap tampil tetapi tidak bisa dibeli. Restock atau nonaktifkan sementara dari katalog.',
                'url' => '/katalog?stok=menipis', 'aksi' => 'Cek stok'];
        }
        if ($hargaTidakSehat['jumlah'] > 0) {
            $tugas[] = ['skor' => 80, 'level' => 'Perlu dicek', 'judul' => $hargaTidakSehat['jumlah'] . ' produk harganya tidak sehat',
                'detail' => 'Ada harga di bawah modal, margin terlalu tipis, atau batas nego yang membahayakan margin. Perbaiki sebelum promo.',
                'url' => '#katalog', 'aksi' => 'Lihat daftar'];
        }
        if ($nego['menunggu'] > 0) {
            $tugas[] = ['skor' => 75, 'level' => 'Peluang', 'judul' => $nego['menunggu'] . ' chat nego menunggu tindak lanjut',
                'detail' => 'Lihat skor peluang deal dan saran counter yang tetap di atas batas aman toko.',
                'url' => '#nego', 'aksi' => 'Lihat nego'];
        }
        if ($gagalAntrean['jumlah'] > 0) {
            $tugas[] = ['skor' => 70, 'level' => 'Perlu dicek', 'judul' => $gagalAntrean['jumlah'] . ' pekerjaan latar gagal',
                'detail' => 'Ada tugas antrean yang gagal di server. Baca ringkasan bahasa manusianya di bagian Pantauan.',
                'url' => '#pantauan', 'aksi' => 'Lihat pantauan'];
        }
        if ($stokMenipis > 0) {
            $tugas[] = ['skor' => 60, 'level' => 'Siapkan', 'judul' => $stokMenipis . ' produk stoknya tinggal 1 sampai 3',
                'detail' => 'Siapkan restock sebelum habis, terutama yang sering laku.',
                'url' => '/katalog?stok=menipis', 'aksi' => 'Siapkan restock'];
        }
        if ($tidakLaku['jumlah'] > 0) {
            $tugas[] = ['skor' => 50, 'level' => 'Peluang', 'judul' => $tidakLaku['jumlah'] . ' produk tidak laku 30 hari',
                'detail' => 'Pertimbangkan foto, judul, bundel, atau kupon yang marginnya tetap aman.',
                'url' => '#katalog', 'aksi' => 'Lihat produk'];
        }
        if ($onboardingSelesai < count($onboarding)) {
            $tugas[] = ['skor' => 40, 'level' => 'Siapkan', 'judul' => 'Checklist toko baru selesai ' . $onboardingSelesai . ' dari ' . count($onboarding),
                'detail' => 'Lengkapi langkah yang belum selesai supaya toko siap menerima pembeli dengan rapi.',
                'url' => '#onboarding', 'aksi' => 'Lengkapi toko'];
        }
        if ($tugas === []) {
            $tugas[] = ['skor' => 10, 'level' => 'Aman', 'judul' => 'Tidak ada tugas mendesak hari ini',
                'detail' => 'Antrean, pesanan, stok, dan harga terpantau aman dari data toko ini. Pakai waktu untuk promosi atau foto produk.',
                'url' => '/katalog', 'aksi' => 'Buka katalog'];
        }
        usort($tugas, fn ($a, $b) => $b['skor'] <=> $a['skor']);

        $impor = session('optimasi_impor');
        if (! is_array($impor) || ($impor['store_id'] ?? null) !== $toko->id
            || ($impor['user_id'] ?? null) !== $user->id || ($impor['kedaluwarsa'] ?? 0) < time()) {
            $impor = null;
        }

        return [
            'title' => 'Optimasi Penjual',
            'toko' => $toko,
            'tugas' => $tugas,
            'ringkas' => [
                'persetujuan' => $persetujuanMenunggu,
                'pesananLama' => $pesananLama,
                'stokHabis' => $stokHabis,
                'stokMenipis' => $stokMenipis,
                'hargaTidakSehat' => $hargaTidakSehat['jumlah'],
                'tidakLaku' => $tidakLaku['jumlah'],
            ],
            'stokDaftar' => $stokDaftar,
            'hargaTidakSehat' => $hargaTidakSehat['daftar'],
            'tidakLaku' => $tidakLaku['daftar'],
            'pesananPrioritas' => $pesananPrioritas,
            'labelStatus' => StatusPesanan::LABEL,
            'negoDaftar' => $nego['daftar'],
            'kecepatan' => $this->kecepatan($toko->id),
            'keamanan' => $this->keamanan($request),
            'stafDaftar' => IzinStafToko::siap()
                ? IzinStafToko::with('user')->where('store_id', $toko->id)->orderBy('email')->get()
                : collect(),
            'stafSiap' => IzinStafToko::siap(),
            'bolehKelolaStaf' => $user->adminToko(),
            'auditStaf' => AgentLog::where('store_id', $toko->id)
                ->where('action', 'like', 'staf:%')->latest()->limit(8)->get(),
            'onboarding' => $onboarding,
            'onboardingSelesai' => $onboardingSelesai,
            'checkout' => $checkout,
            'gagalAntrean' => $gagalAntrean,
            'errorManusia' => $this->errorManusia($toko->id, $gagalAntrean['daftar']),
            'geminiTerisi' => filled(config('services.gemini.key')),
            'impor' => $impor,
        ];
    }

    private function pesananPrioritas(int $storeId)
    {
        return Order::with(['product', 'user'])
            ->where('store_id', $storeId)
            ->whereIn('status', self::STATUS_AKTIF_PESANAN)
            ->orderByRaw("CASE status WHEN 'waiting_approval' THEN 0 WHEN 'created' THEN 1 WHEN 'paid' THEN 2 ELSE 3 END")
            ->orderByRaw('COALESCE(status_diubah_pada, created_at) ASC')
            ->limit(12)->get()
            ->map(function (Order $o) {
                $sejak = $o->status_diubah_pada ?? $o->created_at;
                $o->setAttribute('umur_jam', $sejak ? max(0, (int) $sejak->diffInHours(now())) : 0);
                $o->setAttribute('pengingat', $o->umur_jam >= 48 ? 'Sudah 2 hari lebih, tindak hari ini'
                    : ($o->umur_jam >= 24 ? 'Sudah lebih dari 24 jam' : null));
                return $o;
            });
    }

    private function hargaTidakSehat(int $storeId, int $marginMin): array
    {
        $basis = Product::where('store_id', $storeId)->where('is_active', true)
            ->where(function ($q) use ($marginMin) {
                $q->where(fn ($x) => $x->where('cost_price', '>', 0)->whereColumn('price', '<', 'cost_price'))
                    ->orWhere(fn ($x) => $x->where('cost_price', '>', 0)->whereNotNull('floor_price')
                        ->whereColumn('floor_price', '<', 'cost_price'))
                    ->orWhere(fn ($x) => $x->whereNotNull('floor_price')->whereColumn('floor_price', '>', 'price'))
                    ->orWhere(fn ($x) => $x->where('negotiable', true)
                        ->where(fn ($y) => $y->whereNull('floor_price')->orWhere('floor_price', '<=', 0)));
                if ($marginMin > 0) {
                    // Margin (harga-modal)/harga di bawah batas pagar toko.
                    $q->orWhereRaw('cost_price > 0 AND price > 0 AND (price - cost_price) * 100 < ? * price', [$marginMin]);
                }
            });
        $daftar = (clone $basis)->orderBy('name')->limit(10)->get()->map(function (Product $p) use ($marginMin) {
            $alasan = [];
            if ($p->cost_price > 0 && $p->price < $p->cost_price) $alasan[] = 'harga jual di bawah modal';
            if ($p->cost_price > 0 && $p->floor_price && $p->floor_price < $p->cost_price) $alasan[] = 'batas nego di bawah modal';
            if ($p->floor_price && $p->floor_price > $p->price) $alasan[] = 'batas nego di atas harga jual';
            if ($p->negotiable && empty($p->floor_price)) $alasan[] = 'nego aktif tetapi batas aman belum diisi';
            if ($marginMin > 0 && $p->cost_price > 0 && $p->price > $p->cost_price
                && ($p->price - $p->cost_price) * 100 < $marginMin * $p->price) {
                $alasan[] = 'margin di bawah ' . $marginMin . ' persen sesuai pagar toko';
            }
            $p->setAttribute('alasan_tidak_sehat', implode(', ', array_unique($alasan)) ?: 'perlu dicek');
            return $p;
        });
        return ['jumlah' => (clone $basis)->count(), 'daftar' => $daftar];
    }

    private function tidakLaku(int $storeId): array
    {
        $basis = Product::where('store_id', $storeId)->where('is_active', true)->where('stock', '>', 0)
            ->where('created_at', '<=', now()->subDays(30))
            ->whereDoesntHave('orders', fn ($q) => $q->where('store_id', $storeId)
                ->where('created_at', '>=', now()->subDays(30))
                ->whereNotIn('status', ['cancelled']));
        return [
            'jumlah' => (clone $basis)->count(),
            'daftar' => (clone $basis)->orderBy('sold_count')->orderBy('created_at')->limit(10)->get(),
        ];
    }

    /** Batas aman internal: tidak pernah dikirim sebagai angka ke halaman. */
    private function batasAman(Product $produk, int $marginMin): int
    {
        $dariModal = $produk->cost_price > 0
            ? (int) ceil($produk->cost_price * (100 + $marginMin) / 100)
            : 0;
        return max((int) ($produk->floor_price ?? 0), $dariModal);
    }

    private function negoDaftar(int $storeId, int $marginMin): array
    {
        $chats = Conversation::with(['product', 'user'])
            ->withCount('messages')
            ->where('store_id', $storeId)
            ->where('status', '!=', 'closed')
            ->where('is_simulation', false)
            ->latest('updated_at')->limit(8)->get();

        $daftar = $chats->map(function (Conversation $c) use ($storeId, $marginMin) {
            $pesananPembeli = Order::where('store_id', $storeId)
                ->when($c->user_id, fn ($q) => $q->where('user_id', $c->user_id),
                    fn ($q) => $q->where('buyer_name', $c->buyer_name));
            $riwayat = [
                'pesanan' => (clone $pesananPembeli)->count(),
                'selesai' => (clone $pesananPembeli)->where('status', 'done')->count(),
                'total' => (int) (clone $pesananPembeli)->whereNotIn('status', ['cancelled'])->sum('final_price'),
                'chat' => Conversation::where('store_id', $storeId)
                    ->when($c->user_id, fn ($q) => $q->where('user_id', $c->user_id),
                        fn ($q) => $q->where('buyer_name', $c->buyer_name))->count(),
            ];
            $persetujuan = Approval::where('store_id', $storeId)->where('conversation_id', $c->id)
                ->latest()->first();
            $tawaran = (int) ($persetujuan->payload['offer'] ?? 0) ?: null;
            $produk = $c->product;
            $counter = null;
            $kuponPersen = null;
            if ($produk && $produk->price > 0) {
                $aman = $this->batasAman($produk, $marginMin);
                if ($aman > 0 && $aman <= $produk->price) {
                    $target = $tawaran
                        ? (int) round((max($tawaran, $aman) + $produk->price) / 2)
                        : (int) round($produk->price * 0.95);
                    $counter = min((int) $produk->price, max($aman, (int) (ceil($target / 500) * 500)));
                    $persen = (int) floor(($produk->price - $aman) * 100 / $produk->price);
                    $kuponPersen = $persen >= 3 ? min(20, $persen) : null;
                }
            }
            $faktor = [];
            $skor = 30;
            if ($riwayat['selesai'] > 0) { $skor += min(20, $riwayat['selesai'] * 8); $faktor[] = 'pernah menyelesaikan pesanan'; }
            if ($c->messages_count >= 4) { $skor += 12; $faktor[] = 'chat sudah berjalan ' . $c->messages_count . ' pesan'; }
            elseif ($c->messages_count >= 2) { $skor += 6; $faktor[] = 'pembeli membalas chat'; }
            $jam = max(0, (int) $c->updated_at->diffInHours(now()));
            if ($jam <= 6) { $skor += 15; $faktor[] = 'aktif dalam 6 jam terakhir'; }
            elseif ($jam <= 48) { $skor += 8; $faktor[] = 'aktif dalam 2 hari terakhir'; }
            else { $skor -= 10; $faktor[] = 'sudah lama tidak membalas'; }
            if ($tawaran && $produk && $produk->price > 0) {
                $skor += (int) round(20 * min(1, $tawaran / $produk->price));
                $faktor[] = 'tawaran sudah dekat ke harga jual';
            }
            if ($produk && $produk->stock <= 0) { $skor -= 20; $faktor[] = 'stok produk habis'; }
            if ($persetujuan && $persetujuan->status === 'pending') $faktor[] = 'menunggu keputusan pemilik';
            $c->setAttribute('riwayat_pembeli', $riwayat);
            $c->setAttribute('tawaran', $tawaran);
            $c->setAttribute('counter_aman', $counter);
            $c->setAttribute('kupon_persen_aman', $kuponPersen);
            $c->setAttribute('skor_deal', max(5, min(95, $skor)));
            $c->setAttribute('faktor_deal', $faktor ?: ['data pembeli masih sedikit']);
            return $c;
        });

        return [
            'daftar' => $daftar,
            'menunggu' => Conversation::where('store_id', $storeId)->where('is_simulation', false)
                ->whereIn('status', ['waiting_human', 'human'])->count(),
        ];
    }


    private function kecepatan(int $storeId): array
    {
        $foto = Schema::hasTable('product_media')
            ? ProductMedia::where('store_id', $storeId)->where('type', 'foto')
            : null;
        $totalFoto = $foto ? (clone $foto)->count() : 0;
        $webp = $foto ? (clone $foto)->where(fn ($q) => $q->where('mime', 'image/webp')
            ->orWhere('path', 'like', '%.webp'))->count() : 0;
        $ukuranRata = $foto && $totalFoto > 0 ? (int) round((clone $foto)->avg('size') ?? 0) : 0;
        return [
            'totalFoto' => $totalFoto,
            'webp' => $webp,
            'webpPersen' => $totalFoto > 0 ? (int) round($webp * 100 / $totalFoto) : null,
            'ukuranRataKb' => $ukuranRata > 0 ? (int) round($ukuranRata / 1024) : null,
            'cache' => (string) config('cache.default', 'database'),
            'antrean' => (string) config('queue.default', 'database'),
        ];
    }

    private function keamanan(Request $request): array
    {
        $user = $request->user();
        $sesi = collect();
        if (Schema::hasTable('sessions')) {
            try {
                $sesi = DB::table('sessions')->where('user_id', $user->id)
                    ->orderByDesc('last_activity')->limit(10)->get()
                    ->map(function ($s) use ($request) {
                        $ua = (string) ($s->user_agent ?? '');
                        $perangkat = str_contains($ua, 'Android') ? 'Android'
                            : (str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') ? 'iPhone atau iPad'
                            : (str_contains($ua, 'Windows') ? 'Windows'
                            : (str_contains($ua, 'Macintosh') ? 'Mac' : 'Perangkat lain')));
                        return [
                            'perangkat' => $perangkat,
                            'ip' => $s->ip_address ?? null,
                            'terakhir' => $s->last_activity ? Carbon::createFromTimestamp($s->last_activity) : null,
                            'ini' => hash_equals((string) $request->session()->getId(), (string) $s->id),
                        ];
                    });
            } catch (\Throwable) {
                $sesi = collect();
            }
        }
        $riwayat = collect();
        if (Schema::hasTable('aktivitas_keamanan')) {
            try {
                $riwayat = AktivitasKeamanan::where('user_id', $user->id)->latest()->limit(8)->get();
            } catch (\Throwable) {
                $riwayat = collect();
            }
        }
        return ['sesi' => $sesi, 'riwayat' => $riwayat, 'duaFaktor' => filled($user->two_factor_confirmed_at ?? null)];
    }

    private function onboarding($toko): array
    {
        $adaProduk = Product::where('store_id', $toko->id)->where('is_active', true)->exists();
        $adaFoto = Product::where('store_id', $toko->id)->where('is_active', true)
            ->where(fn ($q) => $q->whereNotNull('image')->where('image', '!=', '')
                ->orWhereHas('media', fn ($m) => $m->where('type', 'foto')))->exists();
        return [
            ['judul' => 'Profil toko lengkap', 'selesai' => filled($toko->name) && filled($toko->city)
                && filled($toko->category) && filled($toko->description),
                'detail' => 'Nama, kota, kategori, dan deskripsi membantu pembeli percaya.', 'url' => '/pengaturan-nara?tab=lanjutan#pagar-harga'],
            ['judul' => 'Produk aktif pertama', 'selesai' => $adaProduk,
                'detail' => 'Minimal satu produk aktif dengan harga dan stok benar.', 'url' => '/katalog/baru'],
            ['judul' => 'Foto produk terpasang', 'selesai' => $adaFoto,
                'detail' => 'Foto jelas membuat katalog lebih meyakinkan. WebP lebih ringan bila tersedia.', 'url' => '/katalog'],
            ['judul' => 'Pagar harga dan jam aktif Nara', 'selesai' => $toko->guardrail()->exists(),
                'detail' => 'Batas nego, jam agen, dan margin aman diatur pemilik.', 'url' => '/pengaturan-nara?tab=lanjutan#pagar-harga'],
            ['judul' => 'Kupon promo pertama', 'selesai' => Kupon::where('store_id', $toko->id)->exists(),
                'detail' => 'Kupon kecil untuk pembeli pertama, tetap cek margin.', 'url' => '/kupon'],
            ['judul' => 'Pesanan pertama masuk', 'selesai' => Order::where('store_id', $toko->id)->exists(),
                'detail' => 'Setelah ini pantau pesanan prioritas dan tab Ringkasan.', 'url' => '/pesanan'],
        ];
    }

    private function pantauCheckout(int $storeId): array
    {
        $lambat = Order::where('store_id', $storeId)->where('status', 'created')
            ->whereNotNull('deal_checkout_at')->where('deal_checkout_at', '<', now()->subDay())->count();
        $menunggu = Order::where('store_id', $storeId)->where('status', 'created')->count();
        $selesaiCheckout = Order::where('store_id', $storeId)->whereNotNull('deal_checkout_at')
            ->where('created_at', '>=', now()->subDays(30))->limit(200)->get(['created_at', 'deal_checkout_at']);
        $rataJam = $selesaiCheckout->isNotEmpty()
            ? round($selesaiCheckout->avg(fn ($o) => max(0, $o->created_at->diffInMinutes($o->deal_checkout_at))) / 60, 1)
            : null;
        return ['lambat' => $lambat, 'menunggu' => $menunggu, 'rataJam' => $rataJam,
            'sampel' => $selesaiCheckout->count()];
    }

    private function antreanGagal(): array
    {
        if (! Schema::hasTable('failed_jobs')) {
            return ['jumlah' => 0, 'daftar' => collect(), 'siap' => false];
        }
        try {
            return [
                'jumlah' => DB::table('failed_jobs')->count(),
                'daftar' => DB::table('failed_jobs')->orderByDesc('failed_at')->limit(5)
                    ->get(['id', 'queue', 'failed_at', 'exception']),
                'siap' => true,
            ];
        } catch (\Throwable) {
            return ['jumlah' => 0, 'daftar' => collect(), 'siap' => false];
        }
    }

    private function errorManusia(int $storeId, $gagalDaftar): array
    {
        $hasil = [];
        foreach ($gagalDaftar as $g) {
            $hasil[] = ['waktu' => $g->failed_at ?? null, 'sumber' => 'Antrean ' . ($g->queue ?? 'default'),
                'pesan' => $this->bahasaManusia((string) ($g->exception ?? ''))];
        }
        AgentLog::where('store_id', $storeId)
            ->where(fn ($q) => $q->where('result', 'like', '%gagal%')->orWhere('result', 'like', '%error%'))
            ->latest()->limit(5)->get()
            ->each(function ($log) use (&$hasil) {
                $hasil[] = ['waktu' => $log->created_at, 'sumber' => 'Agen toko',
                    'pesan' => $this->bahasaManusia(trim(($log->action ?? '') . ' ' . ($log->result ?? '')))];
            });
        return array_slice($hasil, 0, 8);
    }

    private function bahasaManusia(string $mentah): string
    {
        $t = strtolower($mentah);
        return match (true) {
            str_contains($t, 'timeout') || str_contains($t, 'timed out') =>
                'Layanan tujuan terlalu lama menjawab. Coba lagi nanti, data toko tidak berubah karena kegagalan ini.',
            str_contains($t, 'connection') || str_contains($t, 'could not resolve') || str_contains($t, 'curl') =>
                'Koneksi ke layanan luar bermasalah. Periksa jaringan atau layanan tujuan, lalu ulangi dari menu terkait.',
            str_contains($t, 'sqlstate') || str_contains($t, 'database') =>
                'Database menolak atau gagal menyimpan data. Jangan ulangi berkali-kali, catat jamnya dan periksa data terakhir.',
            str_contains($t, 'class') && str_contains($t, 'not found') =>
                'Ada bagian program yang belum terpasang lengkap di server. Paket pemasangan perlu diperiksa.',
            str_contains($t, 'permission') || str_contains($t, 'denied') =>
                'Izin akses ditolak. Periksa akun atau izin berkas yang dipakai proses ini.',
            default => 'Proses latar gagal dan sudah dicatat server. Buka menu terkait untuk mengulangi secara manual bila masih diperlukan.',
        };
    }

    /** Langkah 1 impor: baca CSV atau XLSX, tampilkan pratinjau dan error per baris. Belum menulis produk. */
    public function imporPratinjau(Request $request)
    {
        $request->validate([
            'berkas' => ['required', 'file', 'max:1024', 'extensions:csv,txt,xlsx'],
        ], [
            'berkas.required' => 'Pilih berkas CSV atau XLSX dulu.',
            'berkas.max' => 'Berkas impor maksimal 1 MB.',
            'berkas.extensions' => 'Berkas impor harus CSV atau XLSX.',
        ]);
        $toko = $this->tokoAktif();
        $berkas = $request->file('berkas');
        try {
            $barisMentah = strtolower($berkas->getClientOriginalExtension()) === 'xlsx'
                ? $this->bacaXlsx($berkas->getRealPath())
                : $this->bacaCsv($berkas->getRealPath());
        } catch (\Throwable $e) {
            return back()->with('gagal', 'Berkas tidak bisa dibaca: ' . $e->getMessage());
        }
        if (count($barisMentah) < 1) {
            return back()->with('gagal', 'Berkas kosong. Pakai template impor katalog supaya kepala kolomnya benar.');
        }
        if (count($barisMentah) > 200) {
            return back()->with('gagal', 'Sekali impor maksimal 200 produk. Bagi berkasnya jadi beberapa bagian.');
        }

        $namaAda = Product::where('store_id', $toko->id)->pluck('name')
            ->map(fn ($n) => Str::lower(trim($n)))->all();
        $valid = [];
        $error = [];
        foreach ($barisMentah as $i => $r) {
            $no = $i + 2;
            $nama = trim((string) ($r['nama'] ?? ''));
            $kategori = trim((string) ($r['kategori'] ?? ''));
            $deskripsi = trim((string) ($r['deskripsi'] ?? ''));
            $harga = $this->angkaBulat($r['harga_jual'] ?? null);
            $lantai = $this->angkaBulat($r['harga_lantai'] ?? null, true);
            $modal = $this->angkaBulat($r['harga_modal'] ?? null, true);
            $stok = $this->angkaBulat($r['stok'] ?? null);
            $nego = in_array(Str::lower(trim((string) ($r['bisa_nego'] ?? ''))), ['ya', '1', 'true'], true);
            $aktif = ! in_array(Str::lower(trim((string) ($r['aktif'] ?? 'ya'))), ['tidak', '0', 'false'], true);
            $salah = [];
            if ($nama === '' || mb_strlen($nama) > 120) $salah[] = 'nama kosong atau lebih dari 120 karakter';
            if ($nama !== '' && in_array(Str::lower($nama), $namaAda, true)) $salah[] = 'nama sudah ada di katalog atau berulang di berkas ini';
            if (mb_strlen($kategori) > 60) $salah[] = 'kategori lebih dari 60 karakter';
            if (mb_strlen($deskripsi) > 1200) $salah[] = 'deskripsi lebih dari 1200 karakter';
            if ($harga === null || $harga < 1000) $salah[] = 'harga_jual harus angka bulat minimal 1000';
            if ($lantai === false || ($lantai !== null && $harga !== null && ($lantai < 0 || $lantai > $harga))) $salah[] = 'harga_lantai harus antara 0 dan harga_jual';
            if ($modal === false || ($modal !== null && $modal < 0)) $salah[] = 'harga_modal tidak boleh negatif';
            if ($lantai !== null && $lantai !== false && $modal !== null && $modal !== false && $lantai < $modal) $salah[] = 'harga_lantai tidak boleh di bawah harga_modal';
            if ($stok === null || $stok < 0) $salah[] = 'stok harus angka bulat tidak negatif';
            if ($nego && empty($lantai)) $salah[] = 'bisa_nego ya wajib mengisi harga_lantai';
            if ($salah) {
                $error[] = ['baris' => $no, 'nama' => $nama, 'pesan' => implode('; ', $salah) . '.'];
                continue;
            }
            $namaAda[] = Str::lower($nama);
            $valid[] = [
                'baris' => $no, 'name' => $nama, 'category' => $kategori ?: null,
                'description' => $deskripsi ?: null, 'price' => $harga,
                'floor_price' => $lantai, 'cost_price' => $modal, 'stock' => $stok,
                'negotiable' => $nego, 'is_active' => $aktif,
            ];
        }

        session(['optimasi_impor' => [
            'token' => Str::random(40),
            'store_id' => $toko->id,
            'user_id' => $request->user()->id,
            'berkas' => $berkas->getClientOriginalName(),
            'valid' => $valid,
            'error' => $error,
            'kedaluwarsa' => time() + 900,
        ]]);
        return redirect('/rekap-optimasi?tab=tugas#impor')->with('sukses',
            'Pratinjau siap: ' . count($valid) . ' baris valid, ' . count($error)
            . ' baris bermasalah. Belum ada produk yang ditulis sebelum kamu menekan Terapkan.');
    }

    /** Langkah 2 impor: terapkan hanya baris valid dari pratinjau sesi ini, dicek ulang terhadap katalog. */
    public function imporTerapkan(Request $request)
    {
        $data = $request->validate(['token' => ['required', 'string']]);
        $toko = $this->tokoAktif();
        $impor = session('optimasi_impor');
        if (! is_array($impor) || ! hash_equals((string) ($impor['token'] ?? ''), $data['token'])
            || ($impor['store_id'] ?? null) !== $toko->id
            || ($impor['user_id'] ?? null) !== $request->user()->id
            || ($impor['kedaluwarsa'] ?? 0) < time()) {
            return redirect('/rekap-optimasi?tab=tugas#impor')->with('gagal', 'Pratinjau impor sudah kedaluwarsa atau bukan milik sesi ini. Unggah ulang berkasnya.');
        }
        $dibuat = 0;
        $dilewati = 0;
        DB::transaction(function () use ($impor, $toko, &$dibuat, &$dilewati) {
            foreach ($impor['valid'] as $r) {
                if (($r['floor_price'] ?? null) !== null && ($r['cost_price'] ?? null) !== null
                    && (int) $r['floor_price'] < (int) $r['cost_price']) { $dilewati++; continue; }
                $sudahAda = Product::where('store_id', $toko->id)
                    ->whereRaw('LOWER(name) = ?', [Str::lower($r['name'])])->exists();
                if ($sudahAda) { $dilewati++; continue; }
                Product::create([
                    'store_id' => $toko->id, 'name' => $r['name'], 'category' => $r['category'],
                    'description' => $r['description'], 'price' => $r['price'],
                    'floor_price' => $r['floor_price'], 'cost_price' => $r['cost_price'],
                    'stock' => $r['stock'], 'negotiable' => $r['negotiable'],
                    'is_active' => $r['is_active'], 'statistik_mulai_at' => now(),
                ]);
                $dibuat++;
            }
        });
        session()->forget('optimasi_impor');
        return redirect('/rekap-optimasi?tab=tugas#impor')->with('sukses',
            'Impor diterapkan: ' . $dibuat . ' produk masuk katalog'
            . ($dilewati ? ', ' . $dilewati . ' dilewati karena namanya sudah ada saat diterapkan' : '') . '.');
    }

    private function kepalaKanonik(array $kepala): array
    {
        $alias = [
            'nama' => 'nama', 'nama_produk' => 'nama', 'produk' => 'nama', 'name' => 'nama',
            'kategori' => 'kategori', 'category' => 'kategori',
            'deskripsi' => 'deskripsi', 'description' => 'deskripsi',
            'harga_jual' => 'harga_jual', 'harga_jual_rp' => 'harga_jual', 'harga' => 'harga_jual', 'price' => 'harga_jual',
            'harga_lantai' => 'harga_lantai', 'harga_lantai_rp' => 'harga_lantai', 'floor_price' => 'harga_lantai',
            'harga_modal' => 'harga_modal', 'harga_modal_rp' => 'harga_modal', 'modal' => 'harga_modal', 'cost_price' => 'harga_modal',
            'stok' => 'stok', 'stock' => 'stok',
            'bisa_nego' => 'bisa_nego', 'nego' => 'bisa_nego', 'negotiable' => 'bisa_nego',
            'aktif' => 'aktif', 'is_active' => 'aktif',
        ];
        return array_map(function ($h) use ($alias) {
            $k = trim(preg_replace('/[^a-z0-9]+/', '_', Str::lower(trim((string) $h))), '_');
            return $alias[$k] ?? $k;
        }, $kepala);
    }

    private function barisDariSel(array $kepala, array $sel): array
    {
        $r = [];
        foreach ($kepala as $j => $kolom) {
            $r[$kolom] = $sel[$j] ?? '';
        }
        return $r;
    }

    private function bacaCsv(string $path): array
    {
        $isi = (string) file_get_contents($path);
        $isi = preg_replace('/^\xEF\xBB\xBF/', '', $isi);
        $barisPertama = strtok($isi, "\r\n") ?: '';
        $pemisah = substr_count($barisPertama, ';') > substr_count($barisPertama, ',') ? ';' : ',';
        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $isi);
        rewind($fh);
        $kepala = null;
        $hasil = [];
        while (($sel = fgetcsv($fh, 0, $pemisah)) !== false) {
            if ($sel === [null] || collect($sel)->every(fn ($s) => trim((string) $s) === '')) continue;
            if ($kepala === null) {
                $kepala = $this->kepalaKanonik($sel);
                foreach (['nama', 'harga_jual', 'stok'] as $wajib) {
                    if (! in_array($wajib, $kepala, true)) {
                        fclose($fh);
                        throw new \RuntimeException('kolom ' . $wajib . ' tidak ada. Unduh template impor katalog.');
                    }
                }
                continue;
            }
            $hasil[] = $this->barisDariSel($kepala, array_map(fn ($s) => trim((string) $s), $sel));
        }
        fclose($fh);
        return $hasil;
    }

    /** Pembaca XLSX minimal tanpa paket baru: sheet pertama, shared strings, inline string, angka. */
    private function bacaXlsx(string $path): array
    {
        if (! class_exists(\ZipArchive::class)) {
            throw new \RuntimeException('server belum punya ekstensi zip untuk membaca XLSX, pakai CSV.');
        }
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('berkas XLSX rusak atau bukan XLSX asli.');
        }
        // Batas dekompresi: berkas unggahan maks 1 MB, isi terurai tidak
        // boleh meledak. Periksa metadata zip sebelum membaca isinya.
        if ($zip->numFiles > 100) {
            $zip->close();
            throw new \RuntimeException('berkas XLSX berisi terlalu banyak bagian, maksimal 100.');
        }
        $totalTerurai = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $ukuran = (int) ($stat['size'] ?? 0);
            $totalTerurai += $ukuran;
            if ($ukuran > 5 * 1024 * 1024 || $totalTerurai > 10 * 1024 * 1024) {
                $zip->close();
                throw new \RuntimeException('isi XLSX sesudah diurai terlalu besar, maksimal 10 MB. Bagi katalognya jadi berkas lebih kecil.');
            }
        }
        $shared = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            if (strlen($sharedXml) > 5 * 1024 * 1024) throw new \RuntimeException('isi XLSX sesudah diurai terlalu besar.');
            foreach ($this->xmlAman($sharedXml)->si ?? [] as $si) {
                if (count($shared) >= 5000) throw new \RuntimeException('teks bersama XLSX terlalu banyak, maksimal 5000.');
                $teks = '';
                foreach ($si->xpath('.//*[local-name()="t"]') ?: [] as $t) $teks .= (string) $t;
                $shared[] = $teks;
            }
        }
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($sheetXml === false) {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $nama = $zip->getNameIndex($i);
                if (preg_match('#^xl/worksheets/sheet\d+\.xml$#', (string) $nama)) {
                    $sheetXml = $zip->getFromIndex($i);
                    break;
                }
            }
        }
        $zip->close();
        if ($sheetXml === false) {
            throw new \RuntimeException('lembar kerja XLSX tidak ditemukan.');
        }
        if (strlen($sheetXml) > 5 * 1024 * 1024) throw new \RuntimeException('isi XLSX sesudah diurai terlalu besar.');
        $sheet = $this->xmlAman($sheetXml);
        $kepala = null;
        $hasil = [];
        $jumlahBaris = 0;
        foreach ($sheet->xpath('//*[local-name()="row"]') ?: [] as $row) {
            if (++$jumlahBaris > 1000) throw new \RuntimeException('baris XLSX terlalu banyak, sekali impor maksimal 200 produk.');
            $sel = [];
            foreach ($row->xpath('./*[local-name()="c"]') ?: [] as $c) {
                $ref = (string) $c['r'];
                $kolom = 0;
                if (preg_match('/^([A-Z]+)/', $ref, $m)) {
                    foreach (str_split($m[1]) as $huruf) $kolom = $kolom * 26 + (ord($huruf) - 64);
                    $kolom--;
                } else {
                    $kolom = count($sel);
                }
                $tipe = (string) $c['t'];
                if ($tipe === 's') {
                    $nilai = $shared[(int) $c->v] ?? '';
                } elseif ($tipe === 'inlineStr') {
                    $nilai = '';
                    foreach ($c->xpath('.//*[local-name()="t"]') ?: [] as $t) $nilai .= (string) $t;
                } else {
                    $nilai = (string) ($c->v ?? '');
                }
                if ($kolom > 31) throw new \RuntimeException('kolom XLSX terlalu banyak, pakai kepala kolom template impor.');
                if (mb_strlen($nilai) > 5000) throw new \RuntimeException('satu sel XLSX terlalu panjang.');
                $sel[$kolom] = trim($nilai);
            }
            if ($sel === [] || collect($sel)->every(fn ($s) => trim((string) $s) === '')) continue;
            ksort($sel);
            $maks = max(array_keys($sel));
            $rapi = [];
            for ($i = 0; $i <= $maks; $i++) $rapi[] = $sel[$i] ?? '';
            if ($kepala === null) {
                $kepala = $this->kepalaKanonik($rapi);
                foreach (['nama', 'harga_jual', 'stok'] as $wajib) {
                    if (! in_array($wajib, $kepala, true)) {
                        throw new \RuntimeException('kolom ' . $wajib . ' tidak ada. Pakai kepala kolom template impor atau hasil ekspor katalog.');
                    }
                }
                continue;
            }
            $hasil[] = $this->barisDariSel($kepala, $rapi);
        }
        return $hasil;
    }

    private function xmlAman(string $xml): \SimpleXMLElement
    {
        if (stripos($xml, '<!DOCTYPE') !== false) {
            throw new \RuntimeException('berkas XLSX berisi deklarasi yang tidak diizinkan.');
        }
        $sebelum = libxml_use_internal_errors(true);
        $hasil = simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
        libxml_use_internal_errors($sebelum);
        if ($hasil === false) {
            throw new \RuntimeException('isi XLSX tidak bisa dibaca.');
        }
        return $hasil;
    }

    /** Angka bulat rupiah dari teks CSV atau sel XLSX. false berarti terisi tetapi tidak valid. */
    private function angkaBulat($nilai, bool $bolehKosong = false)
    {
        $t = trim((string) ($nilai ?? ''));
        if ($t === '') return $bolehKosong ? null : null;
        $t = str_ireplace(['rp', ' '], '', $t);
        if (preg_match('/^-?\d+\.0+$/', $t)) $t = substr($t, 0, strpos($t, '.'));
        $t = str_replace('.', '', $t);
        if (str_contains($t, ',')) {
            [$utuh, $desimal] = array_pad(explode(',', $t, 2), 2, '');
            if (trim($desimal, '0') !== '') return false;
            $t = $utuh;
        }
        return preg_match('/^-?\d+$/', $t) ? (int) $t : false;
    }

    /** Unduh alamat pesanan terpilih sebagai teks, hanya pesanan toko aktif. */
    public function alamatUnduh(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer'],
        ], ['ids.required' => 'Centang minimal satu pesanan dulu.']);
        $toko = $this->tokoAktif();
        $orders = Order::with('product')->where('store_id', $toko->id)
            ->whereIn('id', $data['ids'])->orderBy('id')->get();
        abort_if($orders->isEmpty(), 404);
        $baris = ['Alamat kirim ' . $toko->name . ' (' . $orders->count() . ' pesanan)', ''];
        foreach ($orders as $o) {
            $baris[] = 'Pesanan #' . $o->id . ' · ' . $o->buyer_name;
            $baris[] = ($o->product->name ?? 'Produk') . ' x' . $o->qty;
            $baris[] = filled($o->shipping_address) ? $o->shipping_address : 'Alamat belum tercatat di pesanan ini.';
            $baris[] = '';
        }
        return response(implode("\n", $baris), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="alamat-pesanan-' . $toko->slug . '.txt"',
        ]);
    }

    /**
     * Kupon penyelamat nego: hanya dibuat saat pemilik mengklik, lahir
     * nonaktif sebagai draft, dan persennya dibatasi margin aman server.
     */
    public function kuponPenyelamat(Request $request, Conversation $conversation)
    {
        $toko = $this->tokoAktif();
        abort_unless($conversation->store_id === $toko->id, 404);
        $produk = $conversation->product;
        if (! $produk || $produk->store_id !== $toko->id) {
            return back()->with('gagal', 'Chat ini belum terhubung ke produk toko ini, kupon penyelamat tidak dibuat.');
        }
        $marginMin = max(0, (int) ($toko->guardrail()->value('min_margin_percent') ?? 15));
        $aman = $this->batasAman($produk, $marginMin);
        $persen = $produk->price > 0 && $aman > 0
            ? (int) floor(($produk->price - $aman) * 100 / $produk->price)
            : 0;
        $persen = min(20, $persen);
        if ($persen < 3) {
            return back()->with('gagal', 'Margin ' . $produk->name . ' belum cukup aman untuk kupon penyelamat. Perbaiki harga atau modal dulu, kupon tidak dibuat.');
        }
        $kupon = Kupon::create([
            'store_id' => $toko->id,
            'kode' => KuponPromo::kodeAcak($toko, 'PENYELAMAT'),
            'jenis' => 'persen', 'persen' => $persen,
            'product_id' => $produk->id,
            'min_belanja' => (int) $produk->price,
            'kuota_total' => 1, 'kuota_per_pembeli' => 1,
            'aktif' => false, 'status' => 'draft',
            'berlaku_sampai' => now()->addDays(3),
            'sumber' => 'optimasi',
            'catatan_pagar' => 'Kupon penyelamat nego dibuat pemilik dari halaman Optimasi, wajib ditinjau sebelum diaktifkan.',
            'statistik_mulai_at' => now(),
        ]);
        return redirect('/kupon?ubah=' . $kupon->id)->with('sukses',
            'Kupon penyelamat ' . $kupon->kode . ' dibuat sebagai draft nonaktif untuk ' . $produk->name
            . '. Tinjau dulu di sini, aktifkan hanya bila kamu setuju.');
    }

    /** Cabut semua sesi lain milik pengguna ini, sesi yang sedang dipakai tetap hidup. */
    public function cabutSesiLain(Request $request)
    {
        $request->validate(['konfirmasi' => ['accepted']],
            ['konfirmasi.accepted' => 'Centang konfirmasi dulu sebelum mencabut sesi perangkat lain.']);
        if (! Schema::hasTable('sessions')) {
            return back()->with('gagal', 'Tabel sesi belum tersedia di server ini, belum ada sesi yang dicabut.');
        }
        $jumlah = DB::table('sessions')->where('user_id', $request->user()->id)
            ->where('id', '!=', $request->session()->getId())->delete();
        AktivitasKeamanan::catat($request->user(), 'Sesi perangkat lain dicabut dari Optimasi', $request);
        return back()->with('sukses', $jumlah > 0
            ? $jumlah . ' sesi perangkat lain dicabut. Sesi yang sedang kamu pakai tetap aktif.'
            : 'Tidak ada sesi perangkat lain. Sesi yang sedang kamu pakai tetap aktif.');
    }

    /** Backup JSON toko aktif. Tanpa kata sandi, token, kunci API, atau data toko lain. */
    public function backupJson(Request $request)
    {
        if ($redirect = \App\Support\VerifikasiSegar::wajib($request, 'unduh backup JSON toko')) return $redirect;
        $toko = $this->tokoAktif();
        $batas = 1000;
        $data = [
            'dibuat_pada' => now()->toIso8601String(),
            'catatan' => 'Backup data toko dari LapakPilot. Maksimal ' . $batas . ' baris per bagian. Tidak berisi kata sandi, token, atau kunci API.',
            'toko' => $toko->only(['id', 'name', 'slug', 'city', 'category', 'description', 'tone',
                'agent_open_time', 'agent_close_time', 'is_active', 'shipping_local_fee', 'shipping_outside_fee']),
            'pagar' => $toko->guardrail()->first()?->only(['max_discount_percent', 'auto_order_limit',
                'allow_orders', 'allow_restock_proposals', 'allow_refund_approval', 'platform_fee_percent',
                'min_margin_percent', 'nego_maks_ronde']),
            'produk' => Product::where('store_id', $toko->id)->orderBy('id')->limit($batas)
                ->get(['id', 'name', 'category', 'description', 'price', 'floor_price', 'cost_price',
                    'stock', 'negotiable', 'sold_count', 'is_active', 'created_at', 'updated_at'])->toArray(),
            'pesanan' => Order::where('store_id', $toko->id)->orderBy('id')->limit($batas)
                ->get(['id', 'product_id', 'buyer_name', 'qty', 'final_price', 'source', 'status',
                    'kupon_kode', 'diskon_kupon', 'payment_method', 'shipping_address', 'created_at', 'updated_at'])->toArray(),
            'kupon' => Kupon::where('store_id', $toko->id)->orderBy('id')->limit($batas)
                ->get(['id', 'kode', 'jenis', 'persen', 'nominal', 'aktif', 'status', 'min_belanja',
                    'product_id', 'kategori', 'kuota_total', 'terpakai_count', 'berlaku_sampai'])->toArray(),
            'izin_staf' => Schema::hasTable('izin_staf_toko')
                ? IzinStafToko::where('store_id', $toko->id)->get(['email', 'peran', 'izin', 'aktif', 'diterima_pada'])->toArray()
                : [],
        ];
        return response(json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="backup-toko-' . $toko->slug . '-' . now()->format('Ymd-Hi') . '.json"',
        ]);
    }

}
