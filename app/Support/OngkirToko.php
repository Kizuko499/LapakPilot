<?php

namespace App\Support;

use App\Models\Store;
use App\Models\ZonaOngkir;
use Illuminate\Support\Facades\Schema;

/**
 * Mesin ongkir server LapakPilot.
 *
 * Dua mode per toko:
 * - flat (default lama): dalam kota dan luar kota, perilaku persis seperti
 *   sebelum fitur ini ada bila penjual belum mengatur apa pun.
 * - berat: tarif per kg pertama dan kg berikutnya menurut zona tujuan
 *   (dalam kota, daftar kota/provinsi khusus, sepulau, luar pulau).
 *
 * Semua angka final dari server. Berat produk yang belum diisi penjual
 * dihitung perkiraan 1.000 gram per pcs dan ditandai jujur.
 */
class OngkirToko
{
    public const BERAT_PERKIRAAN_GRAM = 1000;

    /** Provinsi ke pulau, untuk zona sepulau dan luar pulau. */
    private const PULAU = [
        'aceh' => 'Sumatera', 'sumatera utara' => 'Sumatera', 'sumatera barat' => 'Sumatera',
        'riau' => 'Sumatera', 'kepulauan riau' => 'Sumatera', 'jambi' => 'Sumatera',
        'sumatera selatan' => 'Sumatera', 'bangka belitung' => 'Sumatera',
        'kepulauan bangka belitung' => 'Sumatera', 'bengkulu' => 'Sumatera', 'lampung' => 'Sumatera',
        'banten' => 'Jawa', 'dki jakarta' => 'Jawa', 'jakarta' => 'Jawa', 'jawa barat' => 'Jawa',
        'jawa tengah' => 'Jawa', 'di yogyakarta' => 'Jawa', 'yogyakarta' => 'Jawa',
        'daerah istimewa yogyakarta' => 'Jawa', 'jawa timur' => 'Jawa',
        'kalimantan barat' => 'Kalimantan', 'kalimantan tengah' => 'Kalimantan',
        'kalimantan selatan' => 'Kalimantan', 'kalimantan timur' => 'Kalimantan',
        'kalimantan utara' => 'Kalimantan',
        'sulawesi utara' => 'Sulawesi', 'gorontalo' => 'Sulawesi', 'sulawesi tengah' => 'Sulawesi',
        'sulawesi barat' => 'Sulawesi', 'sulawesi selatan' => 'Sulawesi', 'sulawesi tenggara' => 'Sulawesi',
        'bali' => 'Bali dan Nusa Tenggara', 'nusa tenggara barat' => 'Bali dan Nusa Tenggara',
        'nusa tenggara timur' => 'Bali dan Nusa Tenggara',
        'maluku' => 'Maluku', 'maluku utara' => 'Maluku',
        'papua' => 'Papua', 'papua barat' => 'Papua', 'papua selatan' => 'Papua',
        'papua tengah' => 'Papua', 'papua pegunungan' => 'Papua', 'papua barat daya' => 'Papua',
    ];

    public static function normal(?string $teks): string
    {
        $teks = strtolower(trim((string) $teks));
        $teks = preg_replace('/^(kota|kabupaten|kab\.?)\s+/', '', $teks);
        return preg_replace('/\s+/', ' ', $teks);
    }

    public static function pulau(?string $provinsi): ?string
    {
        return self::PULAU[self::normal($provinsi)] ?? null;
    }

    public static function mode(Store $toko): string
    {
        return ($toko->shipping_mode ?? 'flat') === 'berat' ? 'berat' : 'flat';
    }

    /** Kurir pilihan toko yang sah: nama dan biaya dasar dari server. */
    public static function kurirToko(Store $toko): array
    {
        $daftar = $toko->shipping_couriers;
        if (is_string($daftar)) $daftar = json_decode($daftar, true);
        if (! is_array($daftar)) return [];
        $hasil = [];
        foreach ($daftar as $k) {
            $nama = trim((string) ($k['nama'] ?? ''));
            if ($nama === '') continue;
            $hasil[] = ['nama' => $nama, 'biaya_dasar' => max(0, (int) ($k['biaya_dasar'] ?? 0))];
        }
        return $hasil;
    }

    /**
     * Hitung ongkir satu toko.
     * $items: [['product' => Product, 'qty' => int, 'total' => int], ...]
     * $tujuanLegacy: pilihan manual lama 'semarang' (dalam kota) atau 'luar',
     * hanya dipakai mode flat bila kota pembeli tidak diketahui.
     */
    public static function hitung(Store $toko, array $items, ?string $kota, ?string $provinsi = null,
        ?string $kurirNama = null, ?string $tujuanLegacy = null): array
    {
        $berat = 0;
        $beratDiperkirakan = false;
        $subtotal = 0;
        foreach ($items as $it) {
            $gram = $it['product']->weight_gram ?? null;
            if ($gram === null || (int) $gram < 1) {
                $gram = self::BERAT_PERKIRAAN_GRAM;
                $beratDiperkirakan = true;
            }
            $berat += (int) $gram * max(1, (int) $it['qty']);
            $subtotal += (int) ($it['total'] ?? 0);
        }
        $kg = max(1, (int) ceil($berat / 1000));
        $mode = self::mode($toko);
        $lokal = $kota !== null && trim($kota) !== ''
            && self::normal($kota) === self::normal($toko->city);

        $zona = null;
        $tarifPertama = null;
        $tarifBerikutnya = null;
        if ($mode === 'berat') {
            $zona = self::zonaCocok($toko, $kota, $provinsi, $lokal);
            if ($zona) {
                $tarifPertama = (int) $zona->tarif_kg_pertama;
                $tarifBerikutnya = (int) $zona->tarif_kg_berikutnya;
                $feeDasar = $tarifPertama + ($kg - 1) * $tarifBerikutnya;
                $labelZona = $zona->nama;
            } else {
                // Jujur: zona belum diatur atau tidak ada yang cocok,
                // pakai tarif flat lama supaya checkout tidak macet.
                $feeDasar = (int) ($lokal ? $toko->shipping_local_fee : $toko->shipping_outside_fee);
                $labelZona = $lokal ? 'dalam kota (tarif flat, zona belum diatur)'
                    : 'luar kota (tarif flat, zona belum cocok)';
            }
        } else {
            if ($kota !== null && trim($kota) !== '') {
                $feeDasar = (int) ($lokal ? $toko->shipping_local_fee : $toko->shipping_outside_fee);
                $labelZona = $lokal ? 'dalam kota ' . $toko->city : 'luar kota';
            } else {
                $lokalLegacy = $tujuanLegacy !== 'luar';
                $feeDasar = (int) ($lokalLegacy ? $toko->shipping_local_fee : $toko->shipping_outside_fee);
                $labelZona = $lokalLegacy ? 'dalam kota' : 'luar kota';
            }
        }

        // Kurir pilihan: hanya nama yang ada di pengaturan toko ini.
        // Nama asing atau milik toko lain diabaikan, biaya tidak pernah
        // diambil dari klien.
        $kurir = null;
        $biayaKurir = 0;
        $daftarKurir = self::kurirToko($toko);
        if ($daftarKurir !== []) {
            $pilih = collect($daftarKurir)->first(
                fn ($k) => self::normal($k['nama']) === self::normal($kurirNama));
            $pilih ??= $daftarKurir[0];
            $kurir = $pilih['nama'];
            $biayaKurir = (int) $pilih['biaya_dasar'];
        }

        $ambang = $toko->shipping_free_threshold !== null ? (int) $toko->shipping_free_threshold : null;
        $gratis = $ambang !== null && $ambang > 0 && $subtotal >= $ambang;
        $fee = $gratis ? 0 : $feeDasar + $biayaKurir;

        $label = $labelZona;
        if ($mode === 'berat') {
            $label .= ', ' . number_format($berat, 0, ',', '.') . ' gram dihitung ' . $kg . ' kg';
            if ($beratDiperkirakan) $label .= ' (sebagian berat perkiraan 1 kg per pcs)';
        }
        if ($kurir) $label .= ', kurir ' . $kurir;
        if ($gratis) $label .= ', gratis ongkir belanja di atas Rp' . number_format($ambang, 0, ',', '.');

        return [
            'toko' => $toko,
            'fee' => $fee,
            'fee_dasar' => $feeDasar,
            'label' => $label,
            'mode' => $mode,
            'zona' => $labelZona,
            'zona_id' => $zona?->id,
            'berat_gram' => $berat,
            'berat_diperkirakan' => $beratDiperkirakan,
            'kg_ditagih' => $kg,
            'tarif_kg_pertama' => $tarifPertama,
            'tarif_kg_berikutnya' => $tarifBerikutnya,
            'kurir' => $kurir,
            'biaya_kurir' => $biayaKurir,
            'gratis_ambang' => $gratis,
            'ambang_gratis' => $ambang,
            'subtotal_toko' => $subtotal,
            'kota_tujuan' => $kota ? trim($kota) : null,
            'provinsi_tujuan' => $provinsi ? trim($provinsi) : null,
        ];
    }

    /** Zona aktif yang cocok, urutan prioritas dari yang paling khusus. */
    public static function zonaCocok(Store $toko, ?string $kota, ?string $provinsi, bool $lokal): ?ZonaOngkir
    {
        if (! Schema::hasTable('shipping_zones')) return null;
        $zonas = $toko->relationLoaded('zonaOngkir')
            ? $toko->zonaOngkir->where('aktif', true)->sortBy('urutan')->values()
            : ZonaOngkir::where('store_id', $toko->id)->where('aktif', true)
                ->orderBy('urutan')->orderBy('id')->get();
        if ($zonas->isEmpty()) return null;

        if ($lokal) {
            $z = $zonas->firstWhere('jenis', 'dalam_kota');
            if ($z) return $z;
        }
        $kotaNormal = self::normal($kota);
        $provNormal = self::normal($provinsi);
        foreach ($zonas->where('jenis', 'khusus') as $z) {
            $kotas = array_map(fn ($x) => self::normal($x), ZonaOngkir::daftar($z->kota_list));
            $provs = array_map(fn ($x) => self::normal($x), ZonaOngkir::daftar($z->provinsi_list));
            if (($kotaNormal !== '' && in_array($kotaNormal, $kotas, true))
                || ($provNormal !== '' && in_array($provNormal, $provs, true))) {
                return $z;
            }
        }
        $pulauToko = self::pulau($toko->province ?? null);
        $pulauTujuan = self::pulau($provinsi);
        if ($pulauToko && $pulauTujuan) {
            $jenis = $pulauToko === $pulauTujuan ? 'sepulau' : 'luar_pulau';
            $z = $zonas->firstWhere('jenis', $jenis);
            if ($z) return $z;
        }
        // Provinsi tujuan belum dikenal: zona luar pulau jadi penampung
        // terakhir bila ada, selain itu null agar pemanggil jujur memakai flat.
        if ($kota !== null && trim($kota) !== '' && ! $lokal) {
            return $zonas->firstWhere('jenis', 'luar_pulau');
        }
        return null;
    }

    /** Snapshot untuk disimpan di pesanan, tanpa objek model. */
    public static function snapshot(array $hasil): array
    {
        return collect($hasil)->except(['toko'])->all();
    }

    /** Teks ringkas ongkir toko untuk dikutip agen dan asisten. */
    public static function ringkasanTeks(Store $toko): string
    {
        $rp = fn ($n) => 'Rp' . number_format((int) $n, 0, ',', '.');
        if (self::mode($toko) !== 'berat') {
            $teks = 'Ongkir flat ' . $rp($toko->shipping_local_fee) . ' untuk '
                . ($toko->city ?: 'dalam kota') . ' dan ' . $rp($toko->shipping_outside_fee)
                . ' untuk luar kota';
        } else {
            $zonas = Schema::hasTable('shipping_zones')
                ? ZonaOngkir::where('store_id', $toko->id)->where('aktif', true)
                    ->orderBy('urutan')->orderBy('id')->get()
                : collect();
            if ($zonas->isEmpty()) {
                $teks = 'Ongkir dihitung dari berat dan zona tujuan, tarif pastinya tampil di checkout '
                    . 'sesudah kota tujuan diisi. Sementara ini tarif flat ' . $rp($toko->shipping_local_fee)
                    . ' dalam kota dan ' . $rp($toko->shipping_outside_fee) . ' luar kota';
            } else {
                $teks = 'Ongkir dihitung dari berat barang dan zona tujuan: ' . $zonas->map(fn ($z) =>
                    $z->nama . ' ' . $rp($z->tarif_kg_pertama) . ' per kg pertama'
                    . ((int) $z->tarif_kg_berikutnya !== (int) $z->tarif_kg_pertama
                        ? ' dan ' . $rp($z->tarif_kg_berikutnya) . ' per kg berikutnya' : '')
                )->implode(', ');
            }
        }
        $ambang = $toko->shipping_free_threshold !== null ? (int) $toko->shipping_free_threshold : 0;
        if ($ambang > 0) {
            $teks .= '. Gratis ongkir untuk belanja di toko ini mulai ' . $rp($ambang);
        }
        return $teks . '.';
    }
}
