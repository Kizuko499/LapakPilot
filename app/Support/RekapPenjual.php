<?php
namespace App\Support;

use App\Models\AgentLog;
use App\Models\Approval;
use App\Models\Conversation;
use App\Models\Kupon;
use App\Models\KuponEvent;
use App\Models\Message;
use App\Models\Order;
use App\Models\Store;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Mesin Rekap penjual: semua angka dihitung server dari data toko sendiri.
 * Satu bab = KPI + blok grafik + tabel detail. Blok yang datanya kosong
 * ditandai kosong agar view menampilkan keadaan kosong, bukan grafik karangan.
 */
class RekapPenjual
{
    public const BAB = [
        'keseluruhan' => 'Keseluruhan',
        'penjualan' => 'Penjualan',
        'produk' => 'Produk',
        'pesanan' => 'Pesanan',
        'pembayaran' => 'Pembayaran',
        'nego' => 'Nego',
        'kupon' => 'Kupon',
        'pelanggan' => 'Pelanggan',
        'agen' => 'Nara',
    ];

    private const WARNA = ['#1d4ed8', '#38bdf8', '#172554', '#7dd3fc', '#93c5fd', '#4ade80', '#2563eb', '#60a5fa'];

    private Store $store;
    private Carbon $dari;
    private Carbon $sampai;
    private Carbon $dariLalu;
    private Carbon $sampaiLalu;
    private bool $banding;
    private Collection $orders;
    private Collection $ordersLalu;
    private Collection $sah;
    private Collection $sahLalu;
    /** @var array<int,string> tanggal Y-m-d dalam periode */
    private array $tanggal = [];

    public function __construct(Store $store, Carbon $dari, Carbon $sampai, bool $banding = true)
    {
        $this->store = $store;
        $this->dari = $dari->copy()->startOfDay();
        $this->sampai = $sampai->copy()->endOfDay();
        $panjang = $this->dari->diffInDays($this->sampai->copy()->startOfDay()) + 1;
        $this->sampaiLalu = $this->dari->copy()->subDay()->endOfDay();
        $this->dariLalu = $this->sampaiLalu->copy()->subDays($panjang - 1)->startOfDay();
        $this->banding = $banding;
        for ($d = $this->dari->copy(); $d->lte($this->sampai); $d->addDay()) {
            $this->tanggal[] = $d->toDateString();
        }
        $this->orders = $this->ambilOrders($this->dari, $this->sampai);
        $this->ordersLalu = $this->ambilOrders($this->dariLalu, $this->sampaiLalu);
        // Omzet bersih satu definisi: pembayaran nyata dibayar sampai
        // selesai, demo dikeluarkan, refund selesai mengurangi nilai.
        $semua = $this->orders->concat($this->ordersLalu);
        $refund = OmzetSah::refundSelesai($semua);
        foreach ($semua as $o) $o->omzet_bersih = OmzetSah::nilai($o, $refund);
        $this->sah = OmzetSah::saring($this->orders);
        $this->sahLalu = OmzetSah::saring($this->ordersLalu);
    }

    private function ambilOrders(Carbon $dari, Carbon $sampai): Collection
    {
        return Order::with('product')->where('store_id', $this->store->id)
            ->whereBetween('created_at', [$dari, $sampai])->orderBy('created_at')->get();
    }

    public function periodeLabel(): string
    {
        return $this->dari->translatedFormat('d M Y') . ' sampai ' . $this->sampai->translatedFormat('d M Y');
    }

    public function periodeLaluLabel(): string
    {
        return $this->dariLalu->translatedFormat('d M Y') . ' sampai ' . $this->sampaiLalu->translatedFormat('d M Y');
    }

    public function jumlahHari(): int
    {
        return count($this->tanggal);
    }

    public static function rp(int|float $n): string
    {
        return ($n < 0 ? '-Rp' : 'Rp') . number_format(abs((int) round($n)), 0, ',', '.');
    }

    public static function angka(int|float $n): string
    {
        return number_format($n, 0, ',', '.');
    }

    /** KPI dengan delta persen terhadap periode sebelumnya (null bila tak bisa dibandingkan). */
    private function kpi(string $label, int|float $nilai, int|float $lalu, string $format = 'angka', string $ket = '', bool $tanpaDelta = false): array
    {
        $delta = null;
        if ($this->banding && ! $tanpaDelta && $lalu != 0) {
            $delta = round(($nilai - $lalu) / abs($lalu) * 100, 1);
        }
        return [
            'label' => $label,
            'nilai' => $format === 'rp' ? self::rp($nilai) : ($format === 'persen' ? self::angka($nilai) . '%' : self::angka($nilai)),
            'delta' => $delta,
            'baru' => $this->banding && ! $tanpaDelta && $lalu == 0 && $nilai != 0,
            'ket' => $ket,
        ];
    }

    /** Laba kotor periode ini, satu definisi untuk semua tab dan ekspor. */
    public function labaKotorPeriode(): int
    {
        return $this->labaKotor($this->sah);
    }

    /** Modal satu pesanan: snapshot modal pesanan bila kolomnya ada, selain itu modal katalog saat ini. */
    public static function modalPesanan($o): int
    {
        $atribut = method_exists($o, 'getAttributes') ? $o->getAttributes() : [];
        foreach (['cost_price_snapshot', 'modal_snapshot', 'cost_snapshot'] as $kolom) {
            if (array_key_exists($kolom, $atribut) && $atribut[$kolom] !== null) {
                return (int) $atribut[$kolom] * (int) $o->qty;
            }
        }
        return (int) ($o->product->cost_price ?? 0) * (int) $o->qty;
    }

    /** True bila laba masih estimasi karena modal memakai katalog saat ini, bukan snapshot pesanan. */
    public function labaEstimasi(): bool
    {
        return $this->sah->contains(function ($o) {
            $atribut = method_exists($o, 'getAttributes') ? $o->getAttributes() : [];
            foreach (['cost_price_snapshot', 'modal_snapshot', 'cost_snapshot'] as $kolom) {
                if (array_key_exists($kolom, $atribut) && $atribut[$kolom] !== null) return false;
            }
            return true;
        });
    }

    private function labaKotor(Collection $orders): int
    {
        $fee = (int) ($this->store->guardrail->platform_fee_percent ?? 6);
        return (int) $orders->sum(fn ($o) => ($o->omzet_bersih ?? $o->final_price) * (1 - $fee / 100) - self::modalPesanan($o));
    }

    /** Seri harian dari koleksi ber-created_at; $nilai mengambil nilai per baris. */
    private function harian(Collection $rows, callable $nilai, ?array $tanggal = null): array
    {
        $per = [];
        foreach ($rows as $r) {
            $tgl = $r->created_at->toDateString();
            $per[$tgl] = ($per[$tgl] ?? 0) + $nilai($r);
        }
        return array_map(fn ($t) => (int) round($per[$t] ?? 0), $tanggal ?? $this->tanggal);
    }

    private function tanggalLalu(): array
    {
        $hasil = [];
        for ($d = $this->dariLalu->copy(); $d->lte($this->sampaiLalu); $d->addDay()) {
            $hasil[] = $d->toDateString();
        }
        return $hasil;
    }

    private function labelTanggal(): array
    {
        return array_map(fn ($t) => Carbon::parse($t)->translatedFormat('d M'), $this->tanggal);
    }

    /** Blok garis/area (opsional batang di belakang + seri periode lalu putus-putus). */
    private function blokGaris(string $judul, string $ket, array $seri, string $format = 'rp', bool $batang = false): array
    {
        $lebar = 600; $tinggi = 200; $padKiri = 8; $padAtas = 14; $padBawah = 8;
        $maks = 0;
        foreach ($seri as $s) {
            $maks = max($maks, (int) max(array_merge([0], $s['nilai'])));
        }
        $n = max(1, count($this->tanggal));
        $x = fn ($i) => $n === 1 ? $lebar / 2 : $padKiri + $i * ($lebar - 2 * $padKiri) / ($n - 1);
        $y = fn ($v) => $maks > 0 ? $padAtas + (1 - $v / $maks) * ($tinggi - $padAtas - $padBawah) : $tinggi - $padBawah;
        $seriSiap = [];
        foreach ($seri as $idx => $s) {
            $titik = [];
            foreach ($s['nilai'] as $i => $v) {
                $titik[] = round($x($i), 1) . ',' . round($y($v), 1);
            }
            $seriSiap[] = [
                'label' => $s['label'], 'warna' => $s['warna'] ?? self::WARNA[$idx % count(self::WARNA)],
                'putus' => $s['putus'] ?? false, 'titik' => implode(' ', $titik),
                'area' => $idx === 0 && ! ($s['putus'] ?? false)
                    ? $padKiri . ',' . ($tinggi - $padBawah) . ' ' . implode(' ', $titik) . ' ' . round($x($n - 1), 1) . ',' . ($tinggi - $padBawah)
                    : null,
                'total' => $format === 'rp' ? self::rp(array_sum($s['nilai'])) : self::angka(array_sum($s['nilai'])),
            ];
        }
        $batangSiap = [];
        if ($batang && $maks > 0) {
            $lebarBatang = max(2, ($lebar - 2 * $padKiri) / $n * 0.62);
            foreach ($seri[0]['nilai'] as $i => $v) {
                $batangSiap[] = ['x' => round($x($i) - $lebarBatang / 2, 1), 'y' => round($y($v), 1),
                    'w' => round($lebarBatang, 1), 'h' => round($tinggi - $padBawah - $y($v), 1),
                    'judul' => $this->labelTanggal()[$i] . ': ' . ($format === 'rp' ? self::rp($v) : self::angka($v))];
            }
        }
        return ['jenis' => 'garis', 'judul' => $judul, 'ket' => $ket, 'seri' => $seriSiap,
            'batang' => $batangSiap, 'labelx' => $this->labelTanggal(),
            'maksLabel' => $format === 'rp' ? self::rp($maks) : self::angka($maks),
            'kosong' => $maks <= 0];
    }

    /** Blok batang horizontal dari baris [label, nilai]. */
    private function blokBatang(string $judul, string $ket, array $baris, string $format = 'rp'): array
    {
        $maks = max(1, (int) collect($baris)->max('nilai'));
        $siap = array_map(function ($b) use ($format, $maks) {
            $persen = (int) round($b['nilai'] / $maks * 100);
            return [
                'label' => $b['label'],
                'teks' => $format === 'rp' ? self::rp($b['nilai']) : self::angka($b['nilai']),
                'persen' => $persen,
                // Satu rumpun biru menurut besar nilai, bukan warna acak per baris.
                'warna' => $b['warna'] ?? ($persen >= 90 ? '#1d4ed8' : ($persen >= 60 ? '#2563eb' : ($persen >= 35 ? '#38bdf8' : '#7dd3fc'))),
                'teratas' => $persen >= 100 && $b['nilai'] > 0,
            ];
        }, array_values($baris));
        return ['jenis' => 'batang', 'judul' => $judul, 'ket' => $ket, 'baris' => $siap,
            'kosong' => collect($baris)->sum('nilai') <= 0];
    }

    /** Irisan donut/pie siap gambar (dash/offset lingkaran r=46). */
    private function irisan(array $baris, string $format): array
    {
        $total = max(1, (int) collect($baris)->sum('nilai'));
        $offset = 0; $hasil = [];
        foreach (array_values($baris) as $i => $b) {
            $dash = round($b['nilai'] / $total * 289.03, 2);
            $hasil[] = ['label' => $b['label'], 'nilai' => (int) $b['nilai'],
                'persen' => (int) round($b['nilai'] / $total * 100),
                'teks' => $format === 'rp' ? self::rp($b['nilai']) : self::angka($b['nilai']),
                'warna' => $b['warna'] ?? self::WARNA[$i % count(self::WARNA)],
                'dash' => $dash, 'offset' => $offset];
            $offset += $dash;
        }
        return $hasil;
    }

    private function blokDonut(string $judul, string $ket, array $baris, string $format = 'angka', bool $pie = false): array
    {
        return ['jenis' => $pie ? 'pie' : 'donut', 'judul' => $judul, 'ket' => $ket,
            'irisan' => $this->irisan($baris, $format),
            'kosong' => collect($baris)->sum('nilai') <= 0];
    }

    /** Batang bertumpuk harian: $seri = [label => nilai harian]. */
    private function blokTumpuk(string $judul, string $ket, array $seri, string $format = 'angka'): array
    {
        $totalHari = [];
        foreach ($this->tanggal as $i => $t) {
            $totalHari[$i] = array_sum(array_map(fn ($s) => $s['nilai'][$i] ?? 0, $seri));
        }
        $maks = max(1, (int) max(array_merge([0], $totalHari)));
        $kolom = [];
        foreach ($this->tanggal as $i => $t) {
            $segmen = [];
            foreach ($seri as $idx => $s) {
                $v = (int) ($s['nilai'][$i] ?? 0);
                if ($v <= 0) continue;
                $segmen[] = ['label' => $s['label'], 'warna' => $s['warna'] ?? self::WARNA[$idx % count(self::WARNA)],
                    'tinggi' => round($v / $maks * 100, 1),
                    'judul' => $s['label'] . ' ' . Carbon::parse($t)->translatedFormat('d M') . ': '
                        . ($format === 'rp' ? self::rp($v) : self::angka($v))];
            }
            $kolom[] = ['label' => Carbon::parse($t)->translatedFormat('d M'), 'segmen' => $segmen];
        }
        $legenda = array_map(fn ($s, $i) => ['label' => $s['label'],
            'warna' => $s['warna'] ?? self::WARNA[$i % count(self::WARNA)],
            'total' => $format === 'rp' ? self::rp(array_sum($s['nilai'])) : self::angka(array_sum($s['nilai']))],
            array_values($seri), array_keys(array_values($seri)));
        return ['jenis' => 'tumpuk', 'judul' => $judul, 'ket' => $ket, 'kolom' => $kolom,
            'legenda' => $legenda, 'kosong' => array_sum($totalHari) <= 0];
    }

    /** Funnel dari tahap berurutan [label, nilai]. */
    private function blokFunnel(string $judul, string $ket, array $tahap): array
    {
        $awal = max(1, (int) ($tahap[0]['nilai'] ?? 0));
        $baris = [];
        foreach (array_values($tahap) as $i => $t) {
            $baris[] = ['label' => $t['label'], 'nilai' => (int) $t['nilai'],
                'teks' => self::angka($t['nilai']),
                'persen' => (int) round($t['nilai'] / $awal * 100),
                'dariSebelum' => $i > 0 && $tahap[$i - 1]['nilai'] > 0
                    ? round($t['nilai'] / $tahap[$i - 1]['nilai'] * 100, 1) : null,
                'warna' => self::WARNA[$i % count(self::WARNA)]];
        }
        return ['jenis' => 'funnel', 'judul' => $judul, 'ket' => $ket, 'baris' => $baris,
            'kosong' => collect($tahap)->sum('nilai') <= 0];
    }

    /** Heatmap hari (Senin..Minggu) x jam 0..23 dari koleksi ber-created_at. */
    private function blokHeatmap(string $judul, string $ket, Collection $rows): array
    {
        $sel = array_fill(0, 7, array_fill(0, 24, 0));
        foreach ($rows as $r) {
            $sel[$r->created_at->dayOfWeekIso - 1][(int) $r->created_at->format('G')]++;
        }
        $maks = max(1, (int) collect($sel)->flatten()->max());
        $hari = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        $baris = [];
        $puncak = ['hari' => $hari[0], 'jam' => 0, 'nilai' => 0];
        foreach ($sel as $i => $jam) {
            foreach ($jam as $j => $v) {
                if ($v > $puncak['nilai']) $puncak = ['hari' => $hari[$i], 'jam' => $j, 'nilai' => $v];
            }
            $baris[] = ['hari' => $hari[$i], 'total' => (int) array_sum($jam), 'sel' => array_map(fn ($v, $j) => [
                'nilai' => $v, 'opasitas' => $v > 0 ? round(0.22 + 0.78 * $v / $maks, 2) : 0,
                'judul' => $hari[$i] . ' pukul ' . str_pad((string) $j, 2, '0', STR_PAD_LEFT) . '.00, ' . $v . ' pesanan',
            ], $jam, array_keys($jam))];
        }
        $totalHari = array_map(fn ($jam) => (int) array_sum($jam), $sel);
        $hariTeramai = $hari[array_search(max($totalHari), $totalHari, true)];
        return ['jenis' => 'heatmap', 'judul' => $judul, 'ket' => $ket, 'baris' => $baris,
            'maks' => $maks, 'total' => $rows->count(), 'puncak' => $puncak,
            'ringkas' => $rows->isEmpty() ? null : 'Paling ramai ' . $puncak['hari'] . ' pukul '
                . str_pad((string) $puncak['jam'], 2, '0', STR_PAD_LEFT) . '.00, ' . $puncak['nilai'] . ' pesanan',
            'hariTeramai' => $hariTeramai, 'kosong' => $rows->isEmpty()];
    }

    /** Scatter dari titik [x, y, label]; titik sama persis digabung, ukuran titik menunjukkan jumlahnya. */
    private function blokScatter(string $judul, string $ket, array $titik, string $labelX, string $labelY, string $formatX = 'angka', string $formatY = 'rp'): array
    {
        $lebar = 640; $tinggi = 260; $kiri = 76; $kanan = 24; $atas = 18; $bawah = 44;
        $maksX = max(1, (float) collect($titik)->max('x'));
        $maksY = max(1, (float) collect($titik)->max('y'));
        // Sumbu mulai dari nol agar jarak titik jujur, ruang napas 12 persen di ujung.
        $skalaX = $maksX * 1.12;
        $skalaY = $maksY * 1.12;
        $grup = collect($titik)->groupBy(fn ($t) => $t['x'] . '|' . $t['y'])->map(function ($g) use ($kiri, $kanan, $atas, $bawah, $lebar, $tinggi, $skalaX, $skalaY) {
            $t = $g->first();
            $jumlah = $g->count();
            return [
                'cx' => round($kiri + $t['x'] / $skalaX * ($lebar - $kiri - $kanan), 1),
                'cy' => round($tinggi - $bawah - $t['y'] / $skalaY * ($tinggi - $atas - $bawah), 1),
                'r' => round(min(11, 4.5 + sqrt($jumlah) * 1.8), 1),
                'jumlah' => $jumlah,
                'judul' => $t['label'] . ($jumlah > 1 ? ', ' . $jumlah . ' pesanan sama persis' : ''),
            ];
        })->values()->all();
        $fmt = fn ($v, $f) => $f === 'rp' ? self::rp($v) : self::angka($v);
        $ticksY = [];
        foreach ([0, 0.25, 0.5, 0.75, 1] as $rasio) {
            $nilai = $maksY * $rasio;
            $ticksY[] = ['y' => round($tinggi - $bawah - $nilai / $skalaY * ($tinggi - $atas - $bawah), 1),
                'label' => $fmt((int) round($nilai), $formatY)];
        }
        $ticksX = [];
        $langkahX = $maksX <= 5 ? 1 : (int) ceil($maksX / 5);
        for ($x = 0; $x <= $maksX; $x += $langkahX) {
            $ticksX[] = ['x' => round($kiri + $x / $skalaX * ($lebar - $kiri - $kanan), 1),
                'label' => $fmt((int) $x, $formatX)];
        }
        return ['jenis' => 'scatter', 'judul' => $judul, 'ket' => $ket, 'titik' => $grup,
            'labelX' => $labelX, 'labelY' => $labelY,
            'maksX' => $fmt($maksX, $formatX), 'maksY' => $fmt($maksY, $formatY),
            'ticksX' => $ticksX, 'ticksY' => $ticksY,
            'jumlahTitik' => count($titik), 'jumlahGrup' => count($grup),
            'ringkas' => count($titik) >= 3 ? count($titik) . ' data, ' . count($grup) . ' titik tampil' : null,
            'kosong' => count($titik) < 3,
            'pesanKosong' => 'Scatter butuh minimal 3 titik data, periode ini baru ada ' . count($titik) . '.'];
    }

    private function grupNilai(Collection $rows, callable $kunci, callable $nilai): array
    {
        return $rows->groupBy($kunci)
            ->map(fn ($g, $k) => ['label' => (string) $k, 'nilai' => (int) round($g->sum($nilai))])
            ->sortByDesc('nilai')->values()->all();
    }

    private function atasLain(array $baris, int $maks = 5): array
    {
        if (count($baris) <= $maks) return $baris;
        $atas = array_slice($baris, 0, $maks);
        $atas[] = ['label' => 'Lainnya', 'nilai' => (int) collect(array_slice($baris, $maks))->sum('nilai')];
        return $atas;
    }

    private function tabelPesanan(Collection $orders): array
    {
        return [
            'judul' => 'Detail pesanan periode ini',
            'kolom' => ['Tanggal', 'Jam', 'ID Pesanan', 'Produk', 'Pembeli', 'Qty', 'Harga Final (Rp)', 'Sumber', 'Status'],
            'baris' => $orders->sortByDesc('created_at')->values()->map(fn ($o) => [
                $o->created_at->format('d/m/Y'), $o->created_at->format('H:i'), $o->id,
                $o->product->name ?? 'Produk terhapus', $o->buyer_name, $o->qty, (int) $o->final_price,
                $o->source === 'agent' ? 'Nara' : 'Manual', StatusPesanan::label($o->status),
            ])->all(),
            'total' => ['', '', '', '', 'TOTAL', (int) $orders->sum('qty'), (int) $orders->sum('final_price'), '', $orders->count() . ' pesanan'],
        ];
    }

    /** Susun satu bab: ['kpi'=>[], 'blok'=>[], 'tabel'=>[]]. */
    public function bab(string $bab): array
    {
        return match ($bab) {
            'penjualan' => $this->babPenjualan(),
            'produk' => $this->babProduk(),
            'pesanan' => $this->babPesanan(),
            'pembayaran' => $this->babPembayaran(),
            'nego' => $this->babNego(),
            'kupon' => $this->babKupon(),
            'pelanggan' => $this->babPelanggan(),
            'agen' => $this->babAgen(),
            default => $this->babKeseluruhan(),
        };
    }

    private function seriOmzet(): array
    {
        $seri = [['label' => 'Omzet periode ini', 'warna' => '#1d4ed8',
            'nilai' => $this->harian($this->sah, fn ($o) => $o->omzet_bersih)]];
        if ($this->banding) {
            $seri[] = ['label' => 'Periode sebelumnya', 'warna' => '#93c5fd', 'putus' => true,
                'nilai' => $this->harian($this->sahLalu, fn ($o) => $o->omzet_bersih, $this->tanggalLalu())];
        }
        return $seri;
    }

    private function babKeseluruhan(): array
    {
        $omzet = (int) $this->sah->sum('omzet_bersih');
        $omzetLalu = (int) $this->sahLalu->sum('omzet_bersih');
        $agen = $this->orders->where('source', 'agent')->count();
        $agenLalu = $this->ordersLalu->where('source', 'agent')->count();
        $eskalasi = Approval::where('store_id', $this->store->id)
            ->whereBetween('created_at', [$this->dari, $this->sampai])->count();
        $eskalasiLalu = Approval::where('store_id', $this->store->id)
            ->whereBetween('created_at', [$this->dariLalu, $this->sampaiLalu])->count();
        $perProduk = $this->atasLain($this->grupNilai($this->sah, fn ($o) => $o->product->name ?? 'Produk terhapus', fn ($o) => $o->omzet_bersih));
        $perStatus = $this->grupNilai($this->orders, fn ($o) => StatusPesanan::label($o->status), fn ($o) => 1);
        $perMetode = $this->grupNilai($this->orders, fn ($o) => $this->grupMetode($o->payment_method), fn ($o) => 1);
        $hemat = $this->hematPerProduk();
        return [
            'kpi' => [
                $this->kpi('Omzet periode ini', $omzet, $omzetLalu, 'rp', 'Hanya pesanan dibayar sampai selesai yang dihitung'),
                $this->kpi('Pesanan', $this->orders->count(), $this->ordersLalu->count()),
                $this->kpi('Dibuat Nara sendiri', $this->orders->count() ? round($agen / $this->orders->count() * 100) : 0,
                    $this->ordersLalu->count() ? round($agenLalu / $this->ordersLalu->count() * 100) : 0, 'persen'),
                $this->kpi('Naik ke pemilik', $eskalasi, $eskalasiLalu, 'angka', 'Antrean persetujuan yang dibuat periode ini'),
            ],
            'blok' => [
                $this->blokGaris('Omzet ' . $this->jumlahHari() . ' hari terakhir',
                    'Batang omzet harian, garis biru tua trennya. Angka dari pesanan asli toko, arahkan kursor ke batang untuk nilai rupiahnya.'
                    . ($this->banding ? ' Garis putus-putus adalah periode sebelumnya.' : ''),
                    $this->seriOmzet(), 'rp', true),
                $this->blokDonut('Omzet per produk', 'Hanya pesanan dibayar sampai selesai yang dihitung.', $perProduk, 'rp'),
                $this->blokDonut('Status pesanan', 'Jumlah pesanan periode ini per status.', $perStatus),
                $this->blokDonut('Metode pembayaran', 'Dari checkout tercatat. Pesanan lama sebelum pencatatan tampil Belum tercatat.', $perMetode),
                $this->blokBatang('Hemat dari nego dan kupon per produk',
                    'Selisih harga katalog dan harga final pesanan periode ini, dihitung server. Total ' . self::rp(collect($hemat)->sum('nilai')) . '.',
                    $hemat, 'rp'),
            ],
            'tabel' => $this->tabelPesanan($this->orders),
        ];
    }

    private function grupMetode(?string $m): string
    {
        return ! $m ? 'Belum tercatat' : ($m === 'cod' ? 'COD' : (str_starts_with($m, 'ewallet') ? 'E-Wallet' : 'Virtual Account'));
    }

    private function hematPerProduk(): array
    {
        return collect($this->grupNilai($this->sah, fn ($o) => $o->product->name ?? 'Produk terhapus',
            fn ($o) => max(0, (int) ($o->product->price ?? 0) * $o->qty - $o->final_price)))
            ->filter(fn ($b) => $b['nilai'] > 0)->take(5)->values()->all();
    }

    private function babPenjualan(): array
    {
        $omzet = (int) $this->sah->sum('omzet_bersih');
        $omzetLalu = (int) $this->sahLalu->sum('omzet_bersih');
        $aov = $this->sah->count() ? (int) round($omzet / $this->sah->count()) : 0;
        $aovLalu = $this->sahLalu->count() ? (int) round($omzetLalu / $this->sahLalu->count()) : 0;
        $hariNama = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        $perHari = array_fill(0, 7, 0);
        foreach ($this->sah as $o) {
            $perHari[$o->created_at->dayOfWeekIso - 1] += $o->omzet_bersih;
        }
        $scatter = $this->sah->map(fn ($o) => ['x' => (int) $o->qty, 'y' => (int) $o->omzet_bersih,
            'label' => ($o->product->name ?? 'Produk') . ': ' . $o->qty . ' pcs, ' . self::rp($o->omzet_bersih)])->all();
        $harian = [];
        foreach ($this->tanggal as $t) {
            $hariIni = $this->sah->filter(fn ($o) => $o->created_at->toDateString() === $t);
            $harian[] = [Carbon::parse($t)->translatedFormat('d M Y'), $hariIni->count(),
                (int) $hariIni->sum('qty'), (int) $hariIni->sum('omzet_bersih')];
        }
        return [
            'kpi' => [
                $this->kpi('Omzet', $omzet, $omzetLalu, 'rp'),
                $this->kpi('Pesanan sah', $this->sah->count(), $this->sahLalu->count(), 'angka', 'Hanya dibayar, dikemas, dikirim, dan selesai'),
                $this->kpi('Rata-rata per pesanan', $aov, $aovLalu, 'rp'),
                $this->kpi('Unit terjual', (int) $this->sah->sum('qty'), (int) $this->sahLalu->sum('qty')),
                $this->kpi($this->labaEstimasi() ? 'Estimasi laba kotor' : 'Laba kotor', $this->labaKotor($this->sah), $this->labaKotor($this->sahLalu), 'rp',
                    $this->labaEstimasi() ? 'Estimasi: modal memakai harga modal katalog saat ini, belum snapshot modal pesanan' : 'Omzet dikurangi snapshot modal pesanan dan biaya platform'),
                $this->kpi('Diskon kupon', (int) $this->sah->sum('diskon_kupon'), (int) $this->sahLalu->sum('diskon_kupon'), 'rp'),
            ],
            'blok' => [
                $this->blokGaris('Tren omzet harian', 'Area dan garis omzet pesanan sah per hari' . ($this->banding ? ', garis putus-putus periode sebelumnya.' : '.'), $this->seriOmzet(), 'rp', true),
                $this->blokTumpuk('Omzet harian per sumber', 'Batang bertumpuk: bagian Nara dan manual tiap hari.', [
                    ['label' => 'Nara', 'warna' => '#1d4ed8', 'nilai' => $this->harian($this->sah->where('source', 'agent'), fn ($o) => $o->omzet_bersih)],
                    ['label' => 'Manual', 'warna' => '#7dd3fc', 'nilai' => $this->harian($this->sah->where('source', '!=', 'agent'), fn ($o) => $o->omzet_bersih)],
                ], 'rp'),
                $this->blokBatang('Omzet per hari dalam seminggu', 'Total omzet sah menurut nama hari pada periode ini.',
                    array_map(fn ($v, $i) => ['label' => $hariNama[$i], 'nilai' => (int) $v], $perHari, array_keys($perHari)), 'rp'),
                $this->blokHeatmap('Jam pesanan masuk', 'Jumlah pesanan masuk per hari dan jam. Makin pekat, makin ramai.', $this->orders),
                $this->blokScatter('Qty lawan harga final', 'Satu titik satu pesanan sah. Titik yang lebih besar berarti beberapa pesanan sama persis.',
                    $scatter, 'Qty per pesanan', 'Harga final', 'angka', 'rp'),
            ],
            'tabel' => ['judul' => 'Penjualan per hari', 'kolom' => ['Tanggal', 'Pesanan sah', 'Unit', 'Omzet (Rp)'],
                'baris' => $harian, 'total' => ['TOTAL', $this->sah->count(), (int) $this->sah->sum('qty'), $omzet],
                'ringkas' => $omzet > 0 ? 'Hari terlaris ' . collect($harian)->sortByDesc(3)->first()[0]
                    . ', ' . self::rp(collect($harian)->max(3)) : 'Belum ada omzet sah pada periode ini'],
        ];
    }

    private function babProduk(): array
    {
        $produk = $this->store->products()->orderBy('name')->get();
        $perProduk = $this->sah->groupBy('product_id');
        $barisTabel = [];
        $scatter = [];
        $tanpaJualan = 0;
        foreach ($produk as $p) {
            $g = $perProduk->get($p->id, collect());
            if ($g->isEmpty()) $tanpaJualan++;
            $barisTabel[] = [$p->name, $p->category ?? '-', (int) $p->price, (int) $p->stock,
                $g->count(), (int) $g->sum('qty'), (int) $g->sum('omzet_bersih'),
                (int) $g->sum(fn ($o) => max(0, (int) $p->price * $o->qty - $o->final_price))];
            if ($g->isNotEmpty()) {
                $scatter[] = ['x' => (int) $p->price, 'y' => (int) $g->sum('qty'),
                    'label' => $p->name . ': ' . self::rp($p->price) . ', terjual ' . $g->sum('qty') . ' pcs'];
            }
        }
        usort($barisTabel, fn ($a, $b) => $b[6] <=> $a[6]);
        $omzetProduk = $this->atasLain($this->grupNilai($this->sah, fn ($o) => $o->product->name ?? 'Produk terhapus', fn ($o) => $o->omzet_bersih), 8);
        $unitProduk = collect($this->grupNilai($this->sah, fn ($o) => $o->product->name ?? 'Produk terhapus', fn ($o) => $o->qty))->take(8)->all();
        return [
            'kpi' => [
                $this->kpi('Produk di katalog', $produk->count(), 0, 'angka', 'Semua produk toko, aktif dan nonaktif', true),
                $this->kpi('Produk aktif', $produk->where('is_active', true)->count(), 0, 'angka', '', true),
                $this->kpi('Unit terjual', (int) $this->sah->sum('qty'), (int) $this->sahLalu->sum('qty')),
                $this->kpi('Tanpa penjualan', $tanpaJualan, 0, 'angka', 'Produk tanpa pesanan sah periode ini', true),
                $this->kpi('Stok kritis', $produk->where('is_active', true)->where('stock', '<=', 3)->count(),
                    0, 'angka', 'Stok aktif tersisa 3 atau kurang', true),
            ],
            'blok' => [
                $this->blokBatang('Omzet per produk', 'Delapan produk teratas menurut omzet sah periode ini.', $omzetProduk, 'rp'),
                $this->blokDonut('Pangsa omzet produk', 'Bagian tiap produk dari omzet sah periode ini.', $omzetProduk, 'rp'),
                $this->blokBatang('Unit terjual per produk', 'Delapan produk terlaris menurut jumlah pcs.', $unitProduk, 'angka'),
                $this->blokScatter('Harga katalog lawan unit terjual', 'Tiap titik satu produk yang terjual periode ini.',
                    $scatter, 'Harga katalog', 'Unit terjual', 'rp', 'angka'),
            ],
            'tabel' => ['judul' => 'Detail produk periode ini',
                'kolom' => ['Produk', 'Kategori', 'Harga (Rp)', 'Stok', 'Pesanan', 'Unit', 'Omzet (Rp)', 'Hemat pembeli (Rp)'],
                'baris' => $barisTabel, 'total' => null],
        ];
    }

    private function babPesanan(): array
    {
        $selesai = $this->orders->where('status', 'done')->count();
        $batal = $this->orders->where('status', 'cancelled')->count();
        $tingkat = $this->orders->count() ? round($selesai / $this->orders->count() * 100) : 0;
        $tingkatLalu = $this->ordersLalu->count()
            ? round($this->ordersLalu->where('status', 'done')->count() / $this->ordersLalu->count() * 100) : 0;
        $rank = ['created' => 1, 'paid' => 2, 'packed' => 3, 'shipped' => 4, 'done' => 5];
        $tahap = [];
        foreach (StatusPesanan::ALUR as $i => $status) {
            $tahap[] = ['label' => StatusPesanan::label($status),
                'nilai' => $this->orders->filter(fn ($o) => ($rank[$o->status] ?? 0) >= $i + 1)->count()];
        }
        return [
            'kpi' => [
                $this->kpi('Total pesanan', $this->orders->count(), $this->ordersLalu->count()),
                $this->kpi('Selesai', $selesai, $this->ordersLalu->where('status', 'done')->count()),
                $this->kpi('Dibatalkan', $batal, $this->ordersLalu->where('status', 'cancelled')->count()),
                $this->kpi('Tingkat selesai', $tingkat, $tingkatLalu, 'persen'),
                $this->kpi('Menunggu persetujuan', $this->orders->where('status', 'waiting_approval')->count(),
                    $this->ordersLalu->where('status', 'waiting_approval')->count()),
            ],
            'blok' => [
                $this->blokFunnel('Funnel alur pesanan', 'Pesanan yang sudah mencapai tiap tahap. Deal menunggu persetujuan dan pesanan batal tidak masuk funnel.', $tahap),
                $this->blokTumpuk('Pesanan harian per kelompok status', 'Batang bertumpuk jumlah pesanan masuk tiap hari.', [
                    ['label' => 'Selesai', 'warna' => '#4ade80', 'nilai' => $this->harian($this->orders->where('status', 'done'), fn ($o) => 1)],
                    ['label' => 'Berjalan', 'warna' => '#1d4ed8', 'nilai' => $this->harian($this->orders->reject(fn ($o) => in_array($o->status, ['done', 'cancelled'], true)), fn ($o) => 1)],
                    ['label' => 'Dibatalkan', 'warna' => '#172554', 'nilai' => $this->harian($this->orders->where('status', 'cancelled'), fn ($o) => 1)],
                ]),
                $this->blokDonut('Status pesanan', 'Jumlah pesanan periode ini per status.',
                    $this->grupNilai($this->orders, fn ($o) => StatusPesanan::label($o->status), fn ($o) => 1)),
                $this->blokHeatmap('Jam pesanan masuk', 'Heatmap jumlah pesanan menurut hari dan jam masuknya.', $this->orders),
                $this->blokGaris('Pesanan masuk harian', 'Jumlah pesanan masuk per hari' . ($this->banding ? ', garis putus-putus periode sebelumnya.' : '.'),
                    array_filter([
                        ['label' => 'Periode ini', 'warna' => '#1d4ed8', 'nilai' => $this->harian($this->orders, fn ($o) => 1)],
                        $this->banding ? ['label' => 'Periode sebelumnya', 'warna' => '#93c5fd', 'putus' => true,
                            'nilai' => $this->harian($this->ordersLalu, fn ($o) => 1, $this->tanggalLalu())] : null,
                    ]), 'angka'),
            ],
            'tabel' => $this->tabelPesanan($this->orders),
        ];
    }

    private function babPembayaran(): array
    {
        $tercatat = $this->orders->filter(fn ($o) => ! empty($o->payment_method));
        $cod = $this->orders->where('payment_method', 'cod');
        $nonCod = $tercatat->where('payment_method', '!=', 'cod');
        $perMetodeDetail = $this->orders->groupBy(fn ($o) => PesananPenjual::labelMetode($o->payment_method));
        $barisTabel = $perMetodeDetail->map(fn ($g, $nama) => [$nama, $g->count(),
            (int) $g->sum('omzet_bersih'),
            $g->count() ? (int) round($g->sum('final_price') / $g->count()) : 0,
            $g->where('status', 'done')->count()])->sortByDesc(1)->values()->all();
        return [
            'kpi' => [
                $this->kpi('Metode tercatat', $tercatat->count(), $this->ordersLalu->filter(fn ($o) => ! empty($o->payment_method))->count()),
                $this->kpi('COD', $cod->count(), $this->ordersLalu->where('payment_method', 'cod')->count()),
                $this->kpi('Non-COD', $nonCod->count(), $this->ordersLalu->filter(fn ($o) => ! empty($o->payment_method) && $o->payment_method !== 'cod')->count()),
                $this->kpi('Belum tercatat', $this->orders->count() - $tercatat->count(),
                    $this->ordersLalu->count() - $this->ordersLalu->filter(fn ($o) => ! empty($o->payment_method))->count(),
                    'angka', 'Pesanan sebelum pencatatan metode aktif'),
                $this->kpi('Omzet COD', (int) $cod->sum('omzet_bersih'),
                    (int) $this->ordersLalu->where('payment_method', 'cod')->sum('omzet_bersih'), 'rp'),
                $this->kpi('Pembayaran demo, bukan omzet', OmzetSah::totalDemo($this->orders),
                    OmzetSah::totalDemo($this->ordersLalu), 'rp', 'E-wallet dan Virtual Account masih simulasi demo'),
            ],
            'blok' => [
                $this->blokDonut('Metode pembayaran', 'Kelompok metode dari checkout tercatat.', $this->grupNilai($this->orders, fn ($o) => $this->grupMetode($o->payment_method), fn ($o) => 1), 'angka', true),
                $this->blokBatang('Omzet per metode', 'Omzet sah pesanan dibayar sampai selesai menurut metode persisnya.',
                    $this->grupNilai($this->sah, fn ($o) => PesananPenjual::labelMetode($o->payment_method), fn ($o) => $o->omzet_bersih), 'rp'),
                $this->blokTumpuk('Pesanan harian per kelompok metode', 'Batang bertumpuk jumlah pesanan tiap hari.', [
                    ['label' => 'COD', 'warna' => '#38bdf8', 'nilai' => $this->harian($cod, fn ($o) => 1)],
                    ['label' => 'Non-COD', 'warna' => '#1d4ed8', 'nilai' => $this->harian($nonCod, fn ($o) => 1)],
                    ['label' => 'Belum tercatat', 'warna' => '#93c5fd', 'nilai' => $this->harian($this->orders->filter(fn ($o) => empty($o->payment_method)), fn ($o) => 1)],
                ]),
            ],
            'tabel' => ['judul' => 'Detail metode pembayaran',
                'kolom' => ['Metode', 'Pesanan', 'Omzet sah (Rp)', 'Rata-rata (Rp)', 'Selesai'],
                'baris' => $barisTabel, 'total' => null],
        ];
    }

    private function percakapan(Carbon $dari, Carbon $sampai): Collection
    {
        return Conversation::with('product')->withCount('messages')
            ->where('store_id', $this->store->id)
            ->where(fn ($q) => $q->whereNull('channel')->orWhere('channel', '!=', 'penjual'))
            ->whereBetween('created_at', [$dari, $sampai])->orderByDesc('created_at')->get();
    }

    private function babNego(): array
    {
        $conv = $this->percakapan($this->dari, $this->sampai);
        $convLalu = $this->percakapan($this->dariLalu, $this->sampaiLalu);
        $pesan = Message::whereIn('conversation_id', $conv->pluck('id'))->get();
        $pesanLalu = Message::whereIn('conversation_id', $convLalu->pluck('id'))->get();
        $convJadiPesananLalu = $this->ordersLalu->filter(fn ($o) => ! empty($o->conversation_id))
            ->pluck('conversation_id')->unique()->count();
        $pesananDariConv = $this->orders->filter(fn ($o) => ! empty($o->conversation_id));
        $convJadiPesanan = $pesananDariConv->pluck('conversation_id')->unique()->count();
        $hematTotal = (int) collect($this->hematPerProduk())->sum('nilai');
        $dibalas = $pesan->where('sender', 'agent')->pluck('conversation_id')->unique()->count();
        $barisTabel = $conv->take(100)->map(function ($c) {
            $terkait = $this->orders->where('conversation_id', $c->id);
            return [$c->created_at->format('d/m/Y H:i'), $c->buyer_name ?? '-', $c->product->name ?? '-',
                $c->messages_count, $terkait->count(), (int) $terkait->sum('final_price')];
        })->all();
        return [
            'kpi' => [
                $this->kpi('Percakapan nego', $conv->count(), $convLalu->count()),
                $this->kpi('Pesan pembeli', $pesan->where('sender', 'buyer')->count(), $pesanLalu->where('sender', 'buyer')->count(), 'angka', 'Di percakapan periode ini'),
                $this->kpi('Balasan Nara', $pesan->where('sender', 'agent')->count(), $pesanLalu->where('sender', 'agent')->count()),
                $this->kpi('Jadi pesanan', $convJadiPesanan, $convJadiPesananLalu, 'angka', 'Percakapan yang menghasilkan pesanan'),
                $this->kpi('Konversi nego', $conv->count() ? round($convJadiPesanan / $conv->count() * 100) : 0, $convLalu->count() ? round($convJadiPesananLalu / $convLalu->count() * 100) : 0, 'persen'),
                $this->kpi('Total hemat pembeli', $hematTotal, 0, 'rp', 'Selisih harga katalog dan final, 5 produk teratas', true),
            ],
            'blok' => [
                $this->blokFunnel('Funnel nego', 'Dari percakapan masuk sampai pesanan selesai, data asli periode ini.', [
                    ['label' => 'Percakapan masuk', 'nilai' => $conv->count()],
                    ['label' => 'Dibalas Nara', 'nilai' => $dibalas],
                    ['label' => 'Jadi pesanan', 'nilai' => $convJadiPesanan],
                    ['label' => 'Pesanan selesai', 'nilai' => $pesananDariConv->where('status', 'done')->count()],
                ]),
                $this->blokGaris('Percakapan masuk harian', 'Jumlah percakapan nego baru per hari.',
                    [['label' => 'Percakapan', 'warna' => '#1d4ed8', 'nilai' => $this->harian($conv, fn ($c) => 1)]], 'angka', true),
                $this->blokBatang('Hemat dari nego dan kupon per produk', 'Selisih harga katalog dan harga final pesanan periode ini.', $this->hematPerProduk(), 'rp'),
                $this->blokDonut('Sumber pesanan', 'Pesanan dibuat Nara lewat nego atau manual di luar nego.',
                    $this->grupNilai($this->orders, fn ($o) => $o->source === 'agent' ? 'Nara' : 'Manual', fn ($o) => 1)),
                $this->blokHeatmap('Jam percakapan masuk', 'Heatmap percakapan nego menurut hari dan jam.', $conv),
            ],
            'tabel' => ['judul' => 'Detail percakapan nego', 'kolom' => ['Masuk', 'Pembeli', 'Produk', 'Pesan', 'Pesanan terkait', 'Nilai pesanan (Rp)'],
                'baris' => $barisTabel, 'total' => null],
        ];
    }

    private function babKupon(): array
    {
        $kuponIds = Kupon::where('store_id', $this->store->id)->pluck('id');
        $events = KuponEvent::with('kupon')->whereIn('kupon_id', $kuponIds)
            ->whereBetween('created_at', [$this->dari, $this->sampai])->get();
        $eventsLalu = KuponEvent::whereIn('kupon_id', $kuponIds)
            ->whereBetween('created_at', [$this->dariLalu, $this->sampaiLalu])->get();
        $pakai = $events->where('jenis_event', 'pakai');
        $perKupon = $events->groupBy(fn ($e) => $e->kupon->kode ?? 'Kupon terhapus');
        $barisTabel = $perKupon->map(function ($g, $kode) {
            $klaim = $g->where('jenis_event', 'klaim')->count();
            $pakaiK = $g->where('jenis_event', 'pakai');
            return [$kode, $g->where('jenis_event', 'dilihat')->count(), $klaim, $pakaiK->count(),
                (int) $pakaiK->sum('potongan'), (int) $pakaiK->sum('omzet'),
                $klaim > 0 ? round($pakaiK->count() / $klaim * 100, 1) . '%' : '-'];
        })->sortByDesc(3)->values()->all();
        return [
            'kpi' => [
                $this->kpi('Kupon toko', $kuponIds->count(), 0, 'angka', '', true),
                $this->kpi('Dilihat', $events->where('jenis_event', 'dilihat')->count(), $eventsLalu->where('jenis_event', 'dilihat')->count()),
                $this->kpi('Diklaim', $events->where('jenis_event', 'klaim')->count(), $eventsLalu->where('jenis_event', 'klaim')->count()),
                $this->kpi('Dipakai', $pakai->count(), $eventsLalu->where('jenis_event', 'pakai')->count()),
                $this->kpi('Total potongan', (int) $pakai->sum('potongan'), (int) $eventsLalu->where('jenis_event', 'pakai')->sum('potongan'), 'rp'),
                $this->kpi('Omzet berkupon', (int) $pakai->sum('omzet'), (int) $eventsLalu->where('jenis_event', 'pakai')->sum('omzet'), 'rp'),
            ],
            'blok' => [
                $this->blokFunnel('Funnel kupon', 'Dari kupon dilihat sampai dipakai di pesanan, dari event tercatat.', [
                    ['label' => 'Dilihat', 'nilai' => $events->where('jenis_event', 'dilihat')->count()],
                    ['label' => 'Diklaim', 'nilai' => $events->where('jenis_event', 'klaim')->count()],
                    ['label' => 'Dipakai', 'nilai' => $pakai->count()],
                ]),
                $this->blokBatang('Potongan per kupon', 'Total potongan yang benar-benar terpakai per kode.',
                    collect($this->grupNilai($pakai, fn ($e) => $e->kupon->kode ?? 'Kupon terhapus', fn ($e) => $e->potongan))->take(8)->all(), 'rp'),
                $this->blokDonut('Omzet per kupon', 'Omzet pesanan yang memakai tiap kode kupon.',
                    $this->atasLain($this->grupNilai($pakai, fn ($e) => $e->kupon->kode ?? 'Kupon terhapus', fn ($e) => $e->omzet)), 'rp', true),
                $this->blokGaris('Kupon dipakai harian', 'Jumlah pemakaian kupon per hari.',
                    [['label' => 'Dipakai', 'warna' => '#1d4ed8', 'nilai' => $this->harian($pakai, fn ($e) => 1)]], 'angka', true),
            ],
            'tabel' => ['judul' => 'Detail kupon periode ini',
                'kolom' => ['Kode', 'Dilihat', 'Diklaim', 'Dipakai', 'Potongan (Rp)', 'Omzet (Rp)', 'Konversi klaim'],
                'baris' => $barisTabel, 'total' => null],
        ];
    }

    private function kunciPelanggan($o): string
    {
        return $o->user_id ? 'u' . $o->user_id : 'n' . mb_strtolower(trim((string) $o->buyer_name));
    }

    private function babPelanggan(): array
    {
        $grup = $this->sah->groupBy(fn ($o) => $this->kunciPelanggan($o));
        $grupLalu = $this->sahLalu->groupBy(fn ($o) => $this->kunciPelanggan($o));
        $ulang = $grup->filter(fn ($g) => $g->count() >= 2)->count();
        // Baru = pesanan sah pertama pelanggan ini jatuh di dalam periode.
        $sebelum = OmzetSah::query(Order::where('store_id', $this->store->id))
            ->where('created_at', '<', $this->dari)->get()
            ->map(fn ($o) => $this->kunciPelanggan($o))->unique();
        $baru = $grup->keys()->reject(fn ($k) => $sebelum->contains($k))->count();
        $barisTabel = $grup->map(fn ($g) => [
            $g->first()->buyer_name ?? '-', $g->count(), (int) $g->sum('qty'), (int) $g->sum('omzet_bersih'),
            (int) round($g->sum('omzet_bersih') / max(1, $g->count())),
            $g->max('created_at')->format('d/m/Y'),
        ])->sortByDesc(3)->values()->all();
        $scatter = $grup->map(fn ($g) => ['x' => $g->count(), 'y' => (int) $g->sum('omzet_bersih'),
            'label' => ($g->first()->buyer_name ?? 'Pembeli') . ': ' . $g->count() . ' pesanan, ' . self::rp($g->sum('omzet_bersih'))])->values()->all();
        return [
            'kpi' => [
                $this->kpi('Pelanggan berbelanja', $grup->count(), $grupLalu->count(), 'angka', 'Dari pesanan sah, dihitung per akun atau nama'),
                $this->kpi('Pembeli baru', $baru, 0, 'angka', 'Pesanan sah pertamanya di periode ini', true),
                $this->kpi('Pembeli ulang', $ulang, $grupLalu->filter(fn ($g) => $g->count() >= 2)->count(), 'angka', 'Minimal 2 pesanan sah periode ini'),
                $this->kpi('Rata-rata belanja', $grup->count() ? (int) round($this->sah->sum('omzet_bersih') / $grup->count()) : 0,
                    $grupLalu->count() ? (int) round($this->sahLalu->sum('omzet_bersih') / $grupLalu->count()) : 0, 'rp'),
            ],
            'blok' => [
                $this->blokBatang('Pelanggan teratas', 'Delapan pelanggan dengan belanja sah terbesar periode ini.',
                    collect($this->grupNilai($this->sah, fn ($o) => $o->buyer_name ?? '-', fn ($o) => $o->omzet_bersih))->take(8)->all(), 'rp'),
                $this->blokDonut('Baru lawan lama', 'Pelanggan yang pertama kali berbelanja sah di periode ini melawan yang sudah pernah sebelumnya.', [
                    ['label' => 'Pembeli baru', 'nilai' => $baru, 'warna' => '#38bdf8'],
                    ['label' => 'Sudah pernah belanja', 'nilai' => $grup->count() - $baru, 'warna' => '#1d4ed8'],
                ]),
                $this->blokScatter('Pesanan lawan total belanja', 'Tiap titik satu pelanggan periode ini.',
                    $scatter, 'Jumlah pesanan', 'Total belanja', 'angka', 'rp'),
                $this->blokHeatmap('Jam pelanggan memesan', 'Heatmap pesanan masuk menurut hari dan jam.', $this->orders),
            ],
            'tabel' => ['judul' => 'Detail pelanggan periode ini',
                'kolom' => ['Pembeli', 'Pesanan sah', 'Unit', 'Total belanja (Rp)', 'Rata-rata (Rp)', 'Terakhir belanja'],
                'baris' => $barisTabel, 'total' => null],
        ];
    }

    private function babAgen(): array
    {
        $agen = $this->orders->where('source', 'agent');
        $agenLalu = $this->ordersLalu->where('source', 'agent');
        $approvals = Approval::where('store_id', $this->store->id)
            ->whereBetween('created_at', [$this->dari, $this->sampai])->get();
        $approvalsLalu = Approval::where('store_id', $this->store->id)
            ->whereBetween('created_at', [$this->dariLalu, $this->sampaiLalu])->get();
        $logsLalu = AgentLog::where('store_id', $this->store->id)
            ->whereBetween('created_at', [$this->dariLalu, $this->sampaiLalu])->count();
        $convLalu = $this->percakapan($this->dariLalu, $this->sampaiLalu);
        $logs = AgentLog::where('store_id', $this->store->id)
            ->whereBetween('created_at', [$this->dari, $this->sampai])->orderByDesc('created_at')->get();
        $conv = $this->percakapan($this->dari, $this->sampai);
        $labelStatus = ['approved' => 'Disetujui', 'rejected' => 'Ditolak', 'pending' => 'Menunggu'];
        $barisTabel = $logs->take(100)->map(fn ($l) => [
            $l->created_at->format('d/m/Y H:i'), JejakAgen::label($l),
            JejakAgen::hasil($l) ?: '-', JejakAgen::alasan($l) ?: '-',
        ])->all();
        return [
            'kpi' => [
                $this->kpi('Pesanan oleh Nara', $agen->count(), $agenLalu->count()),
                $this->kpi('Omzet Nara', (int) $agen->sum('omzet_bersih'),
                    (int) $agenLalu->sum('omzet_bersih'), 'rp'),
                $this->kpi('Naik ke pemilik', $approvals->count(), $approvalsLalu->count()),
                $this->kpi('Disetujui pemilik', $approvals->where('status', 'approved')->count(), $approvalsLalu->where('status', 'approved')->count()),
                $this->kpi('Aksi Nara tercatat', $logs->count(), $logsLalu, 'angka', 'Baris log Nara periode ini'),
                $this->kpi('Percakapan ditangani', $conv->count(), $convLalu->count()),
            ],
            'blok' => [
                $this->blokGaris('Pesanan Nara lawan manual', 'Jumlah pesanan masuk per hari menurut sumbernya.', [
                    ['label' => 'Nara', 'warna' => '#1d4ed8', 'nilai' => $this->harian($agen, fn ($o) => 1)],
                    ['label' => 'Manual', 'warna' => '#7dd3fc', 'nilai' => $this->harian($this->orders->where('source', '!=', 'agent'), fn ($o) => 1)],
                ], 'angka'),
                $this->blokTumpuk('Antrean persetujuan harian', 'Batang bertumpuk antrean yang dibuat tiap hari menurut keputusan akhirnya.', [
                    ['label' => 'Disetujui', 'warna' => '#4ade80', 'nilai' => $this->harian($approvals->where('status', 'approved'), fn ($a) => 1)],
                    ['label' => 'Menunggu', 'warna' => '#38bdf8', 'nilai' => $this->harian($approvals->where('status', 'pending'), fn ($a) => 1)],
                    ['label' => 'Ditolak', 'warna' => '#172554', 'nilai' => $this->harian($approvals->where('status', 'rejected'), fn ($a) => 1)],
                ]),
                $this->blokDonut('Keputusan antrean', 'Status antrean persetujuan yang dibuat periode ini.',
                    $this->grupNilai($approvals, fn ($a) => $labelStatus[$a->status] ?? $a->status, fn ($a) => 1)),
                $this->blokBatang('Aksi Nara terbanyak', 'Jenis aksi Nara yang paling sering tercatat di log.',
                    collect($this->grupNilai($logs, fn ($l) => JejakAgen::label($l), fn ($l) => 1))->take(8)->all(), 'angka'),
                $this->blokFunnel('Funnel kerja Nara', 'Dari percakapan masuk sampai pesanan Nara selesai.', [
                    ['label' => 'Percakapan masuk', 'nilai' => $conv->count()],
                    ['label' => 'Pesanan oleh Nara', 'nilai' => $agen->count()],
                    ['label' => 'Selesai', 'nilai' => $agen->where('status', 'done')->count()],
                ]),
            ],
            'tabel' => ['judul' => 'Log aksi Nara periode ini', 'kolom' => ['Waktu', 'Aksi', 'Hasil', 'Alasan'],
                'baris' => $barisTabel, 'total' => null],
        ];
    }
}
