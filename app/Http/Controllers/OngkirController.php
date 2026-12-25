<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ZonaOngkir;
use App\Support\OngkirToko;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Pengaturan ongkir toko: mode flat lama atau berat dan zona.
 * Rute di bawah /profil-toko, jadi middleware izin staf sudah membatasi
 * ke pemilik atau Admin. Pemeriksaan di sini pagar kedua.
 */
class OngkirController extends Controller
{
    private function pastikanAdmin(): void
    {
        abort_unless(auth()->user()?->adminToko(), 403,
            'Pengaturan ongkir hanya untuk pemilik toko atau staf Admin.');
    }

    public function simpan(Request $request)
    {
        $this->pastikanAdmin();
        $data = $request->validate([
            'shipping_mode' => ['required', 'in:flat,berat'],
            'province' => ['nullable', 'string', 'max:80'],
            'shipping_local_fee' => ['required', 'integer', 'min:0', 'max:10000000'],
            'shipping_outside_fee' => ['required', 'integer', 'min:0', 'max:10000000'],
            'shipping_free_threshold' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'zona' => ['nullable', 'array', 'max:12'],
            'zona.*.id' => ['nullable', 'integer'],
            'zona.*.nama' => ['nullable', 'string', 'max:80'],
            'zona.*.jenis' => ['nullable', 'in:dalam_kota,khusus,sepulau,luar_pulau'],
            'zona.*.kota_list' => ['nullable', 'string', 'max:1000'],
            'zona.*.provinsi_list' => ['nullable', 'string', 'max:1000'],
            'zona.*.tarif_kg_pertama' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'zona.*.tarif_kg_berikutnya' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'zona.*.aktif' => ['nullable', 'boolean'],
            'zona.*.hapus' => ['nullable', 'boolean'],
            'kurir' => ['nullable', 'array', 'max:8'],
            'kurir.*.nama' => ['nullable', 'string', 'max:60'],
            'kurir.*.biaya_dasar' => ['nullable', 'integer', 'min:0', 'max:10000000'],
        ], [
            'shipping_mode.in' => 'Mode ongkir harus flat atau berat dan zona.',
            'zona.max' => 'Zona ongkir maksimal 12 baris.',
            'kurir.max' => 'Kurir pilihan maksimal 8 baris.',
        ]);
        $toko = $this->tokoAktif();

        $kurirs = [];
        foreach ((array) ($data['kurir'] ?? []) as $k) {
            $nama = trim((string) ($k['nama'] ?? ''));
            if ($nama === '') continue;
            if (collect($kurirs)->contains(fn ($x) => OngkirToko::normal($x['nama']) === OngkirToko::normal($nama))) continue;
            $kurirs[] = ['nama' => $nama, 'biaya_dasar' => (int) ($k['biaya_dasar'] ?? 0)];
        }

        DB::transaction(function () use ($data, $toko, $kurirs) {
            $toko->update([
                'shipping_mode' => $data['shipping_mode'],
                'province' => filled($data['province'] ?? null) ? trim($data['province']) : null,
                'shipping_local_fee' => $data['shipping_local_fee'],
                'shipping_outside_fee' => $data['shipping_outside_fee'],
                'shipping_free_threshold' => ! empty($data['shipping_free_threshold'])
                    ? (int) $data['shipping_free_threshold'] : null,
                'shipping_couriers' => $kurirs !== [] ? $kurirs : null,
            ]);
            $urutan = 0;
            foreach ((array) ($data['zona'] ?? []) as $z) {
                $nama = trim((string) ($z['nama'] ?? ''));
                // ID zona selalu dicari di dalam toko ini. ID toko lain
                // tidak pernah tersentuh, barisnya dianggap zona baru.
                $zona = ! empty($z['id'])
                    ? ZonaOngkir::where('store_id', $toko->id)->find((int) $z['id'])
                    : null;
                if (! empty($z['hapus'])) {
                    $zona?->delete();
                    continue;
                }
                if ($nama === '') continue;
                $isi = [
                    'store_id' => $toko->id,
                    'nama' => $nama,
                    'jenis' => $z['jenis'] ?? 'khusus',
                    'kota_list' => filled($z['kota_list'] ?? null) ? trim($z['kota_list']) : null,
                    'provinsi_list' => filled($z['provinsi_list'] ?? null) ? trim($z['provinsi_list']) : null,
                    'tarif_kg_pertama' => (int) ($z['tarif_kg_pertama'] ?? 0),
                    'tarif_kg_berikutnya' => (int) ($z['tarif_kg_berikutnya'] ?? $z['tarif_kg_pertama'] ?? 0),
                    'urutan' => $urutan++,
                    'aktif' => ! empty($z['aktif']),
                ];
                if ($zona) $zona->update($isi);
                else ZonaOngkir::create($isi);
            }
        });

        return back()->with('sukses', $data['shipping_mode'] === 'berat'
            ? 'Ongkir berat dan zona disimpan. Checkout pembeli sekarang menghitung dari berat keranjang dan zona kota tujuan.'
            : 'Ongkir flat disimpan. Checkout pembeli memakai tarif dalam kota dan luar kota seperti sebelumnya.');
    }

    /** Pratinjau simulasi tarif untuk penjual, dihitung mesin yang sama dengan checkout. */
    public function simulasi(Request $request)
    {
        $this->pastikanAdmin();
        $data = $request->validate([
            'sim_kota' => ['nullable', 'string', 'max:80'],
            'sim_provinsi' => ['nullable', 'string', 'max:80'],
            'sim_berat_gram' => ['required', 'integer', 'min:1', 'max:1000000'],
            'sim_subtotal' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'sim_kurir' => ['nullable', 'string', 'max:60'],
        ]);
        $toko = $this->tokoAktif()->load('zonaOngkir');
        $produkSimulasi = new Product([
            'store_id' => $toko->id, 'name' => 'Simulasi', 'price' => (int) ($data['sim_subtotal'] ?? 0),
            'weight_gram' => (int) $data['sim_berat_gram'],
        ]);
        $hasil = OngkirToko::hitung($toko,
            [['product' => $produkSimulasi, 'qty' => 1, 'total' => (int) ($data['sim_subtotal'] ?? 0)]],
            $data['sim_kota'] ?? null, $data['sim_provinsi'] ?? null, $data['sim_kurir'] ?? null);
        unset($hasil['toko']);
        return back()->withInput()->with('simulasiOngkir', $hasil);
    }
}
