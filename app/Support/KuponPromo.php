<?php
namespace App\Support;
use App\Models\Kupon;
use App\Models\KuponEvent;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;

/**
 * Mesin kupon promo server. Semua angka potongan dihitung di sini dari
 * isi keranjang dan ongkir toko pemilik kupon, tidak pernah dari klien.
 * Potongan tidak pernah melebihi subtotal barang yang memenuhi syarat,
 * dan untuk gratis ongkir tidak pernah melebihi ongkir toko itu.
 */
class KuponPromo {
    public const JENIS = ['persen', 'nominal', 'gratis_ongkir', 'bogo', 'paket'];
    public const TARGET = ['semua', 'baru', 'pernah_beli', 'langganan', 'pengikut'];
    public const PEMICU = ['nego_macet' => 'Nego macet', 'ulang_tahun' => 'Ulang tahun pembeli', 'keranjang_ditinggalkan' => 'Keranjang ditinggalkan', 'pengikut' => 'Pengikut toko', 'promo_kilat' => 'Promo kilat beberapa jam'];

    public static function rp(int $n): string { return 'Rp' . number_format($n, 0, ',', '.'); }

    /** Item yang memenuhi syarat kupon: toko sama, produk/kategori cocok. */
    public static function itemLayak(Kupon $k, array $items): array {
        return array_values(array_filter($items, function ($it) use ($k) {
            $p = $it['product'];
            if ($k->store_id !== null && (int) $p->store_id !== (int) $k->store_id) return false;
            if ($k->product_id && (int) $p->id !== (int) $k->product_id) return false;
            if ($k->kategori) {
                $katProduk = (string) ($p->category ?? '');
                $katToko = (string) ($p->store->category ?? '');
                if (strcasecmp($katProduk, $k->kategori) !== 0 && strcasecmp($katToko, $k->kategori) !== 0) return false;
            }
            return true;
        }));
    }

    /** Target pembeli ditegakkan dari riwayat pesanan asli akun ini. */
    public static function targetCocok(Kupon $k, ?int $userId): array {
        $target = $k->target ?? 'semua';
        if ($target === 'semua') return [true, null];
        if (! $userId) return [false, 'Kupon ' . $k->kode . ' ' . $k->targetLabel() . ', masuk dulu supaya riwayat belanjamu bisa dicek.'];
        $pesanan = Order::where('user_id', $userId)->where('store_id', $k->store_id)
            ->whereIn('status', ['paid', 'packed', 'shipped', 'done'])->count();
        $selesai = Order::where('user_id', $userId)->where('store_id', $k->store_id)
            ->where('status', 'done')->count();
        return match ($target) {
            'baru' => $pesanan === 0 ? [true, null]
                : [false, 'Kupon ' . $k->kode . ' khusus pembeli baru di toko ini, akunmu sudah pernah pesan di toko ini.'],
            'pernah_beli' => $pesanan > 0 ? [true, null]
                : [false, 'Kupon ' . $k->kode . ' khusus yang pernah beli di toko ini, akunmu belum punya pesanan di toko ini.'],
            'pengikut' => \App\Models\TokoDiikuti::pengikutSah()->where('user_id', $userId)->where('store_id', $k->store_id)->exists()
                ? [true, null]
                : [false, 'Kupon ' . $k->kode . ' khusus pengikut toko ini, ikuti tokonya dulu ya.'],
            'langganan' => $selesai >= 2 ? [true, null]
                : [false, 'Kupon ' . $k->kode . ' khusus pelanggan setia dengan min. 2 pesanan selesai di toko ini, pesanan selesai akunmu ' . $selesai . '.'],
            default => [true, null],
        };
    }

    /** Pemakaian tercatat pembeli ini untuk kuota per pembeli. */
    public static function pakaiOleh(Kupon $k, ?int $userId): int {
        if (! $userId) return 0;
        $pakai = KuponEvent::where('kupon_id', $k->id)->where('user_id', $userId)
            ->where('jenis_event', 'pakai')->count();
        $batal = KuponEvent::where('kupon_id', $k->id)->where('user_id', $userId)
            ->where('jenis_event', 'batal')->count();
        return max(0, $pakai - $batal);
    }

    /**
     * Kuota kupon kembali saat seluruh pesanan satu checkout batal,
     * tepat sekali per konsumsi kuota. Event pakai adalah penanda
     * konsumsi: pembatalan berurutan pesanan pesanan satu checkout
     * hanya memulihkan satu kali, diklaim di dalam kunci baris kupon.
     */
    public static function pulihkanKuota(Order $order): void {
        if (! $order->kupon_id || (int) $order->diskon_kupon <= 0) return;
        \Illuminate\Support\Facades\DB::transaction(function () use ($order) {
            $kupon = Kupon::whereKey($order->kupon_id)->lockForUpdate()->first();
            if (! $kupon) return;
            $segar = Order::whereKey($order->id)->lockForUpdate()->first();
            if (! $segar || $segar->status !== 'cancelled') return;
            // Kelompok satu checkout: pembeli, kupon, dan waktu buat yang
            // sama. Selama masih ada pesanan kelompok yang belum batal,
            // kuota belum kembali karena checkout itu belum batal penuh.
            $kelompok = Order::where('kupon_id', $segar->kupon_id)
                ->when($segar->user_id, fn ($q) => $q->where('user_id', $segar->user_id),
                    fn ($q) => $q->whereNull('user_id')->where('conversation_id', $segar->conversation_id))
                ->where('created_at', $segar->created_at)
                ->orderBy('id')->lockForUpdate()->get();
            if ($kelompok->isEmpty()) $kelompok = collect([$segar]);
            if ($kelompok->contains(fn ($o) => $o->status !== 'cancelled')) return;
            $idKelompok = $kelompok->pluck('id')->all();
            // Event pakai checkout ini. Jalur lama mencatatnya di pesanan
            // pertama checkout walau pesanan itu tanpa potongan, jadi
            // pesanan sewaktu dari pembeli yang sama ikut diperiksa.
            $idSewaktu = Order::when($segar->user_id, fn ($q) => $q->where('user_id', $segar->user_id),
                    fn ($q) => $q->whereNull('user_id')->where('conversation_id', $segar->conversation_id))
                ->where('created_at', $segar->created_at)->pluck('id')->all();
            $pakai = KuponEvent::where('kupon_id', $segar->kupon_id)
                ->where('jenis_event', 'pakai')
                ->whereIn('order_id', array_values(array_unique(array_merge($idKelompok, $idSewaktu))))
                ->orderBy('id')->lockForUpdate()->first();
            if (! $pakai) return; // Tanpa catatan konsumsi, tidak ada yang dipulihkan.
            $sudah = KuponEvent::where('kupon_id', $segar->kupon_id)
                ->where('jenis_event', 'batal')->where('order_id', $pakai->order_id)->exists();
            if ($sudah) return;
            Kupon::whereKey($kupon->id)->where('terpakai_count', '>', 0)->decrement('terpakai_count');
            // Event batal terikat ke pesanan event pakai, penanda klaimnya.
            KuponEvent::catat($kupon, 'batal', $segar->user_id, (int) $segar->diskon_kupon, 0, (int) $pakai->order_id);
        });
    }

    /**
     * Evaluasi satu kupon terhadap keranjang.
     * $items: [['product'=>Product,'qty'=>int,'total'=>int], ...]
     * $ongkirToko: ongkir toko pemilik kupon menurut server.
     * Hasil: ok, diskon, alokasi [product_id=>potongan], alasan.
     */
    public static function evaluasi(Kupon $k, array $items, ?int $userId, int $ongkirToko = 0): array {
        $gagal = fn ($alasan) => ['ok' => false, 'diskon' => 0, 'alokasi' => [], 'alasan' => $alasan, 'subtotal_layak' => 0];
        if (($k->status ?? 'aktif') === 'draft') return $gagal('Kupon ' . $k->kode . ' masih draft dan belum diterbitkan penjual.');
        if (! $k->aktif || ($k->status ?? 'aktif') === 'nonaktif') return $gagal('Kupon ' . $k->kode . ' sudah tidak aktif.');
        if ($k->kedaluwarsa()) return $gagal('Kupon ' . $k->kode . ' sudah kedaluwarsa sejak ' . $k->berlaku_sampai->translatedFormat('d M Y H.i') . ' WIB.');
        if ($k->belumMulai()) return $gagal('Kupon ' . $k->kode . ' baru berlaku mulai ' . $k->mulai_pada->translatedFormat('d M Y H.i') . ' WIB.');
        if ($k->kuotaHabis()) return $gagal('Kuota kupon ' . $k->kode . ' sudah habis.');
        if ($k->kuota_per_pembeli !== null && self::pakaiOleh($k, $userId) >= $k->kuota_per_pembeli) {
            return $gagal('Kupon ' . $k->kode . ' sudah kamu pakai ' . $k->kuota_per_pembeli . ' kali, batas per pembeli tercapai.');
        }
        [$cocok, $alasanTarget] = self::targetCocok($k, $userId);
        if (! $cocok) return $gagal($alasanTarget);

        $adaToko = $k->store_id === null || collect($items)->contains(fn ($it) => (int) $it['product']->store_id === (int) $k->store_id);
        if (! $adaToko) {
            return $gagal('Belum bisa dipakai: tidak ada barang dari ' . ($k->store->name ?? 'toko pemilik kupon') . ' di keranjangmu. Kupon ' . $k->kode . ' hanya berlaku untuk barang dari toko itu.');
        }
        $layak = self::itemLayak($k, $items);
        if ($layak === []) {
            $syarat = $k->product_id ? 'produk ' . ($k->product->name ?? 'tertentu') : 'kategori ' . $k->kategori;
            return $gagal('Kupon ' . $k->kode . ' hanya untuk ' . $syarat . ' di ' . ($k->store->name ?? 'toko ini') . ', barang seperti itu belum ada di keranjangmu.');
        }
        $subtotal = (int) array_sum(array_column($layak, 'total'));
        $qty = (int) array_sum(array_column($layak, 'qty'));
        if ($subtotal < (int) $k->min_belanja) {
            return ['ok' => false, 'diskon' => 0, 'alokasi' => [], 'subtotal_layak' => $subtotal,
                'alasan' => 'Kupon ' . $k->kode . ' belum memenuhi syarat: min. belanja ' . self::rp((int) $k->min_belanja) . ' untuk barang yang memenuhi syarat di ' . ($k->store->name ?? 'toko ini') . ', keranjangmu ' . self::rp($subtotal) . ', kurang ' . self::rp((int) $k->min_belanja - $subtotal) . '.'];
        }
        if ($k->maks_belanja && $subtotal > (int) $k->maks_belanja) {
            return ['ok' => false, 'diskon' => 0, 'alokasi' => [], 'subtotal_layak' => $subtotal,
                'alasan' => 'Kupon ' . $k->kode . ' hanya untuk belanja maks. ' . self::rp((int) $k->maks_belanja) . ', barang yang memenuhi syarat di keranjangmu ' . self::rp($subtotal) . '.'];
        }
        if (($k->min_qty ?? 0) > 0 && $qty < (int) $k->min_qty) {
            return ['ok' => false, 'diskon' => 0, 'alokasi' => [], 'subtotal_layak' => $subtotal,
                'alasan' => 'Kupon ' . $k->kode . ' butuh min. ' . $k->min_qty . ' item yang memenuhi syarat, keranjangmu baru ' . $qty . ' item.'];
        }

        [$diskon, $alokasi] = self::hitung($k, $layak, $ongkirToko);
        if ($diskon <= 0) {
            $alasan = match ($k->jenis ?? 'persen') {
                'bogo' => 'Kupon ' . $k->kode . ' butuh ' . (max(1, (int) $k->beli_qty) + max(1, (int) $k->gratis_qty)) . ' item yang memenuhi syarat dalam satu toko, keranjangmu baru ' . $qty . ' item.',
                'paket' => 'Kupon ' . $k->kode . ' butuh paket ' . max(2, (int) $k->paket_qty) . ' item yang memenuhi syarat dan harga paketnya harus lebih hemat dari harga normal.',
                'gratis_ongkir' => 'Ongkir toko ini untuk alamatmu Rp0, jadi kupon ' . $k->kode . ' belum memberi potongan.',
                default => 'Kupon ' . $k->kode . ' belum bisa dipakai: potongannya Rp0 untuk isi keranjangmu.',
            };
            return ['ok' => false, 'diskon' => 0, 'alokasi' => [], 'subtotal_layak' => $subtotal, 'alasan' => $alasan];
        }
        return ['ok' => true, 'diskon' => $diskon, 'alokasi' => $alokasi, 'subtotal_layak' => $subtotal, 'alasan' => null];
    }

    /** Hitung potongan + alokasi per produk. Selalu dibatasi subtotal/ongkir. */
    public static function hitung(Kupon $k, array $layak, int $ongkirToko = 0): array {
        $subtotal = (int) array_sum(array_column($layak, 'total'));
        if ($subtotal <= 0) return [0, []];
        $jenis = $k->jenis ?? 'persen';
        $alokasi = [];
        if ($jenis === 'persen') {
            // Hitungan lama dipertahankan persis: per barang, bulat ke bawah.
            foreach ($layak as $it) {
                $d = intdiv((int) $it['total'] * (int) $k->persen, 100);
                if ($d > 0) $alokasi[$it['product']->id] = ($alokasi[$it['product']->id] ?? 0) + $d;
            }
            $diskon = array_sum($alokasi);
        } elseif ($jenis === 'nominal') {
            $diskon = min((int) $k->nominal, $subtotal);
            $alokasi = self::alokasiProporsional($layak, $diskon);
        } elseif ($jenis === 'gratis_ongkir') {
            $batas = $k->nominal > 0 ? (int) $k->nominal : $ongkirToko;
            $diskon = min($batas, max(0, $ongkirToko), $subtotal);
            $alokasi = self::alokasiProporsional($layak, $diskon);
        } elseif ($jenis === 'bogo') {
            $beli = max(1, (int) $k->beli_qty); $gratis = max(1, (int) $k->gratis_qty);
            $unit = self::unitTerurut($layak);
            $diskon = 0;
            foreach (array_chunk($unit, $beli + $gratis) as $grup) {
                if (count($grup) < $beli + $gratis) continue;
                // Item termurah dalam grup yang gratis, jujur dan jelas.
                foreach (array_slice($grup, -$gratis) as $u) {
                    $alokasi[$u['product_id']] = ($alokasi[$u['product_id']] ?? 0) + $u['harga'];
                    $diskon += $u['harga'];
                }
            }
        } elseif ($jenis === 'paket') {
            $isi = max(2, (int) $k->paket_qty); $hargaPaket = max(0, (int) $k->paket_harga);
            $unit = self::unitTerurut($layak);
            $diskon = 0;
            foreach (array_chunk($unit, $isi) as $grup) {
                if (count($grup) < $isi) continue;
                $normal = array_sum(array_column($grup, 'harga'));
                $hemat = max(0, $normal - $hargaPaket);
                if ($hemat <= 0) continue;
                $sisa = $hemat;
                foreach ($grup as $i => $u) {
                    $bagian = $i === count($grup) - 1 ? $sisa : intdiv($hemat * $u['harga'], max(1, $normal));
                    $bagian = min($bagian, $u['harga'], $sisa);
                    $alokasi[$u['product_id']] = ($alokasi[$u['product_id']] ?? 0) + $bagian;
                    $sisa -= $bagian;
                }
                $diskon += $hemat - $sisa;
            }
        } else {
            return [0, []];
        }
        // Batas maks potongan dan subtotal selalu menang.
        $batasAkhir = $subtotal;
        if ($k->maks_potongan) $batasAkhir = min($batasAkhir, (int) $k->maks_potongan);
        if ($jenis === 'gratis_ongkir') $batasAkhir = min($batasAkhir, max(0, $ongkirToko));
        if ($diskon > $batasAkhir) {
            $alokasi = self::pangkasAlokasi($alokasi, $batasAkhir);
            $diskon = array_sum($alokasi);
        }
        // Kupon platform (tanpa toko pemilik) tidak boleh menembus lantai
        // efektif atau modal toko mana pun. Potongan dipangkas per produk
        // sampai harga akhir tepat di lantai, bukan disubsidi diam diam.
        // Kupon milik toko sendiri tetap keputusan pemilik toko itu.
        if ($k->store_id === null && $diskon > 0) {
            $batasPerProduk = [];
            foreach ($layak as $it) {
                $produk = $it['product'];
                $lantai = $produk instanceof Product
                    ? AntreanPersetujuan::lantaiEfektif($produk, $produk->store ?? null)
                    : max((int) ($produk->floor_price ?? 0), (int) ($produk->cost_price ?? 0));
                $batasPerProduk[$produk->id] = ($batasPerProduk[$produk->id] ?? 0)
                    + max(0, (int) $it['total'] - $lantai * max(1, (int) $it['qty']));
            }
            foreach ($alokasi as $pid => $potongan) {
                $alokasi[$pid] = min((int) $potongan, (int) ($batasPerProduk[$pid] ?? 0));
                if ($alokasi[$pid] <= 0) unset($alokasi[$pid]);
            }
            $diskon = array_sum($alokasi);
        }
        return [(int) $diskon, $alokasi];
    }

    private static function unitTerurut(array $layak): array {
        $unit = [];
        foreach ($layak as $it) {
            for ($i = 0; $i < (int) $it['qty']; $i++) {
                $unit[] = ['product_id' => $it['product']->id, 'harga' => (int) $it['product']->price];
            }
        }
        usort($unit, fn ($a, $b) => $b['harga'] <=> $a['harga']);
        return $unit;
    }
    private static function alokasiProporsional(array $layak, int $diskon): array {
        if ($diskon <= 0) return [];
        $subtotal = (int) array_sum(array_column($layak, 'total'));
        $alokasi = []; $sisa = $diskon;
        foreach (array_values($layak) as $i => $it) {
            $bagian = $i === count($layak) - 1 ? $sisa : intdiv($diskon * (int) $it['total'], max(1, $subtotal));
            $bagian = max(0, min($bagian, (int) $it['total'], $sisa));
            if ($bagian > 0) $alokasi[$it['product']->id] = ($alokasi[$it['product']->id] ?? 0) + $bagian;
            $sisa -= $bagian;
        }
        return $alokasi;
    }
    private static function pangkasAlokasi(array $alokasi, int $batas): array {
        $total = array_sum($alokasi);
        if ($total <= $batas) return $alokasi;
        $hasil = []; $sisa = $batas; $kunci = array_keys($alokasi);
        foreach ($kunci as $i => $pid) {
            $bagian = $i === count($kunci) - 1 ? $sisa : intdiv($batas * $alokasi[$pid], max(1, $total));
            $bagian = max(0, min($bagian, $alokasi[$pid], $sisa));
            if ($bagian > 0) $hasil[$pid] = $bagian;
            $sisa -= $bagian;
        }
        return $hasil;
    }

    /** Statistik asli dari event tercatat. Konversi pakai per klaim. */
    /** Statistik banyak kupon dalam satu query kelompok, menghindari N+1. */
    public static function statistikBanyak($kupons): void {
        $ids = collect($kupons)->pluck('id')->all();
        $baris = $ids ? KuponEvent::whereIn('kupon_id', $ids)
            ->selectRaw("kupon_id, jenis_event, COUNT(*) jumlah, COALESCE(SUM(potongan),0) potongan, COALESCE(SUM(omzet),0) omzet")
            ->groupBy('kupon_id', 'jenis_event')->get()->groupBy('kupon_id') : collect();
        foreach ($kupons as $k) {
            $event = collect($baris->get($k->id, []))->keyBy('jenis_event');
            $klaim = (int) ($event->get('klaim')->jumlah ?? 0);
            $pakai = (int) ($event->get('pakai')->jumlah ?? 0);
            $k->statistik = [
                'dilihat' => (int) ($event->get('dilihat')->jumlah ?? 0), 'klaim' => $klaim, 'pakai' => $pakai,
                'potongan' => (int) ($event->get('pakai')->potongan ?? 0),
                'omzet' => (int) ($event->get('pakai')->omzet ?? 0),
                'konversi' => $klaim > 0 ? round($pakai / $klaim * 100, 1) : null,
                'mulai' => $k->statistik_mulai_at ?? $k->created_at,
            ];
        }
    }

    public static function statistik(Kupon $k): array {
        $basis = KuponEvent::where('kupon_id', $k->id);
        $dilihat = (clone $basis)->where('jenis_event', 'dilihat')->count();
        $klaim = (clone $basis)->where('jenis_event', 'klaim')->count();
        $pakai = (clone $basis)->where('jenis_event', 'pakai')->count();
        $potongan = (int) (clone $basis)->where('jenis_event', 'pakai')->sum('potongan');
        $omzet = (int) (clone $basis)->where('jenis_event', 'pakai')->sum('omzet');
        return ['dilihat' => $dilihat, 'klaim' => $klaim, 'pakai' => $pakai,
            'potongan' => $potongan, 'omzet' => $omzet,
            'konversi' => $klaim > 0 ? round($pakai / $klaim * 100, 1) : null,
            'mulai' => $k->statistik_mulai_at ?? $k->created_at];
    }

    /**
     * Peringatan margin untuk penjual saja. Memakai harga lantai dan modal
     * katalog toko sendiri, tidak pernah dikirim ke pembeli.
     */
    public static function peringatanMargin(Store $store, array $data): array {
        $produk = Product::where('store_id', $store->id)->where('is_active', true)
            ->when(! empty($data['product_id']), fn ($q) => $q->where('id', $data['product_id']))
            ->when(! empty($data['kategori']), fn ($q) => $q->where('category', $data['kategori']))
            ->get();
        if ($produk->isEmpty()) $produk = Product::where('store_id', $store->id)->where('is_active', true)->get();
        $peringatan = [];
        foreach ($produk as $p) {
            $hargaSesudah = null;
            $jenis = $data['jenis'] ?? 'persen';
            if ($jenis === 'persen') $hargaSesudah = $p->price - intdiv($p->price * (int) ($data['persen'] ?? 0), 100);
            elseif ($jenis === 'nominal') $hargaSesudah = max(0, $p->price - (int) ($data['nominal'] ?? 0));
            elseif ($jenis === 'bogo') {
                $beli = max(1, (int) ($data['beli_qty'] ?? 1)); $gratis = max(1, (int) ($data['gratis_qty'] ?? 1));
                $hargaSesudah = intdiv($p->price * $beli, $beli + $gratis);
            } elseif ($jenis === 'paket') {
                $isi = max(2, (int) ($data['paket_qty'] ?? 2));
                $hargaSesudah = intdiv(max(0, (int) ($data['paket_harga'] ?? 0)), $isi);
            }
            if ($hargaSesudah === null) continue;
            if ($p->floor_price && $hargaSesudah < $p->floor_price) {
                $peringatan[] = $p->name . ': harga sesudah kupon sekitar ' . self::rp($hargaSesudah) . ' per item, di bawah harga lantai ' . self::rp((int) $p->floor_price) . '.';
            } elseif ($p->cost_price && $hargaSesudah < $p->cost_price) {
                $peringatan[] = $p->name . ': harga sesudah kupon sekitar ' . self::rp($hargaSesudah) . ' per item, di bawah modal ' . self::rp((int) $p->cost_price) . '.';
            }
            if (count($peringatan) >= 5) break;
        }
        return $peringatan;
    }

    /**
     * Pagar kupon usulan Nara. Kupon hanya boleh aktif sendiri bila saklar
     * kupon otomatis pemilik menyala DAN semua pagar lolos: persen di dalam
     * batas kupon otomatis dan batas diskon agen (0 tetap 0, tidak pernah
     * berubah jadi 50), min. belanja, kuota, masa berlaku, dan maks.
     * potongan mengikuti pagar pemilik, serta tidak ada peringatan margin
     * menembus harga lantai atau modal. Di luar itu kupon lahir sebagai
     * draf nonaktif menunggu pemilik. Nilai usulan yang lebih longgar dari
     * pagar dipangkas ke pagar, nilai yang lebih ketat dipertahankan.
     *
     * @param array $usulan persen, dan opsional min_belanja, kuota_total,
     *                      berlaku_hari, maks_potongan dari usulan Nara.
     * @return array{boleh_aktif:bool,alasan:array<int,string>,data:array}
     *         data siap digabung ke pembuatan kupon persen.
     */
    public static function pagarNara(Store $store, array $usulan): array {
        $store->loadMissing('guardrail');
        $g = $store->guardrail;
        $persen = (int) ($usulan['persen'] ?? 0);
        $alasan = [];
        if (! $g || ! $g->kupon_otomatis) {
            $alasan[] = 'saklar kupon otomatis pemilik mati';
        }
        // Batas diskon agen 0 berarti pemilik melarang diskon agen sama
        // sekali. Null berarti pagar belum diatur, kupon otomatis tidak
        // boleh mengarang batas sendiri.
        $maksPersen = $g === null ? 0 : min(
            (int) ($g->kupon_otomatis_maks_persen ?? 0),
            $g->max_discount_percent === null ? 0 : (int) $g->max_discount_percent,
        );
        if ($persen < 1) $alasan[] = 'diskon usulan 0 persen';
        elseif ($maksPersen < 1) $alasan[] = 'batas diskon agen pemilik 0 persen';
        elseif ($persen > $maksPersen) $alasan[] = 'diskon ' . $persen . ' persen melewati pagar pemilik maks. ' . $maksPersen . ' persen';

        $minPagar = max(0, (int) ($g->kupon_otomatis_min_belanja ?? 0));
        $minBelanja = max($minPagar, (int) ($usulan['min_belanja'] ?? 0));
        $kuotaPagar = (int) ($g->kupon_otomatis_kuota ?? 0);
        if ($kuotaPagar < 1) $alasan[] = 'kuota kupon otomatis pemilik belum diatur';
        $kuotaUsulan = (int) ($usulan['kuota_total'] ?? 0);
        $kuota = $kuotaUsulan > 0 ? min($kuotaUsulan, max(1, $kuotaPagar)) : max(1, $kuotaPagar);
        $hariPagar = (int) ($g->kupon_otomatis_hari ?? 0);
        if ($hariPagar < 1 || $hariPagar > 90) $alasan[] = 'masa berlaku kupon otomatis pemilik belum diatur wajar';
        $hariUsulan = (int) ($usulan['berlaku_hari'] ?? 0);
        $hari = $hariUsulan > 0 ? min($hariUsulan, max(1, min(90, $hariPagar))) : max(1, min(90, $hariPagar));

        // Maks. potongan per transaksi diturunkan dari batas pesanan
        // otomatis pemilik: potongan tidak melewati persen usulan dari
        // batas itu. Usulan yang lebih kecil dipertahankan, yang lebih
        // besar dipangkas. Tanpa batas pesanan, tidak ada dasar cap yang
        // disetujui pemilik, jadi kupon tidak boleh aktif sendiri.
        $batasPesanan = (int) ($g->auto_order_limit ?? 0);
        $capPagar = $batasPesanan > 0 && $persen > 0 ? intdiv($batasPesanan * $persen, 100) : 0;
        if ($capPagar < 1) $alasan[] = 'maks. potongan belum bisa diturunkan dari batas pesanan pemilik';
        $capUsulan = (int) ($usulan['maks_potongan'] ?? 0);
        $maksPotongan = $capUsulan > 0 && $capPagar > 0 ? min($capUsulan, $capPagar) : ($capPagar > 0 ? $capPagar : null);

        $peringatan = $persen > 0 ? self::peringatanMargin($store, ['jenis' => 'persen', 'persen' => $persen]) : [];
        if ($peringatan !== []) {
            $alasan[] = 'peringatan margin, harga sesudah kupon menembus harga lantai atau modal sebagian produk';
        }

        return [
            'boleh_aktif' => $alasan === [],
            'alasan' => $alasan,
            'peringatan_margin' => $peringatan,
            'data' => [
                'jenis' => 'persen', 'persen' => $persen,
                'min_belanja' => $minBelanja,
                'kuota_total' => $kuota, 'kuota_per_pembeli' => 1,
                'maks_potongan' => $maksPotongan,
                'berlaku_sampai' => now()->addDays($hari),
                'target' => 'semua',
            ],
        ];
    }

    public static function kodeAcak(Store $store, string $awalan = 'HEMAT'): string {
        $awalan = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $awalan)) ?: 'HEMAT';
        $awalan = substr($awalan, 0, 10);
        do {
            $kode = $awalan . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
        } while (Kupon::where('store_id', $store->id)->where('kode', $kode)->exists());
        return $kode;
    }

    /** Template cepat, isinya tetap harus disetujui penjual saat disimpan. */
    public static function template(): array {
        return [
            ['nama' => 'HEMAT10', 'kode' => 'HEMAT10', 'jenis' => 'persen', 'persen' => 10, 'min_belanja' => 100000,
                'ikon' => 'hemat10', 'keterangan' => 'Diskon 10 persen untuk belanja mulai Rp100.000.', 'lencana' => 'Hemat 10%'],
            ['nama' => 'Pengguna Baru', 'kode' => 'PENGGUNABARU', 'jenis' => 'persen', 'persen' => 15, 'target' => 'baru', 'kuota_per_pembeli' => 1,
                'ikon' => 'pengguna-baru', 'keterangan' => 'Khusus pembeli baru, satu kali per akun.', 'lencana' => 'Hemat 15%'],
            ['nama' => 'Gratis Ongkir', 'kode' => 'GRATISONGKIR', 'jenis' => 'gratis_ongkir', 'nominal' => 0, 'min_belanja' => 100000,
                'ikon' => 'gratis-ongkir', 'keterangan' => 'Ongkir toko ini ditanggung kupon.', 'lencana' => 'Ongkir Rp0'],
            ['nama' => 'Akhir Pekan', 'kode' => 'AKHIRPEKAN', 'jenis' => 'persen', 'persen' => 20, 'min_belanja' => 150000, 'maks_potongan' => 50000,
                'ikon' => 'akhir-pekan', 'keterangan' => 'Diskon akhir pekan, atur jadwalnya di tahap tiga.', 'lencana' => 'Hemat 20%'],
            ['nama' => 'Promo Kilat', 'kode' => 'PROMOKILAT', 'jenis' => 'persen', 'persen' => 25, 'kuota_total' => 50, 'maks_potongan' => 75000,
                'ikon' => 'promo-kilat', 'keterangan' => 'Kuota terbatas, pakai jadwal promo kilat 3 jam.', 'lencana' => 'Hemat 25%'],
            ['nama' => 'Pengikut Toko', 'kode' => 'PENGIKUT', 'jenis' => 'persen', 'persen' => 12, 'target' => 'pengikut',
                'ikon' => 'pengikut', 'keterangan' => 'Khusus pembeli yang mengikuti toko ini.', 'lencana' => 'Hemat 12%'],
            ['nama' => 'Ulang Tahun', 'kode' => 'ULANGTAHUN', 'jenis' => 'nominal', 'nominal' => 20000, 'min_belanja' => 150000, 'kuota_per_pembeli' => 1,
                'ikon' => 'ulang-tahun', 'keterangan' => 'Potongan nominal untuk momen ulang tahun pembeli.', 'lencana' => 'Hemat Rp20 rb'],
            ['nama' => 'Keranjang Ditinggalkan', 'kode' => 'BALIKLAGI', 'jenis' => 'nominal', 'nominal' => 15000, 'min_belanja' => 100000, 'kuota_per_pembeli' => 1,
                'ikon' => 'keranjang-ditinggalkan', 'keterangan' => 'Ajak pembeli kembali menyelesaikan keranjangnya.', 'lencana' => 'Hemat Rp15 rb'],
        ];
    }
}
