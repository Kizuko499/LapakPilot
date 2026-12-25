<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Support\NotifikasiPenjual;
use Illuminate\Http\Request;

class NotifikasiPenjualController extends Controller
{
    /** Isi panel dimuat saat lonceng diklik, bukan ditanam di semua halaman. */
    public function index(Request $request)
    {
        $pengguna = $request->user();
        $toko = $pengguna?->store_id ? Store::find($pengguna->store_id) : null;
        abort_unless($pengguna && $toko, 403);

        $item = NotifikasiPenjual::untukToko($toko, $pengguna);

        return response()->json([
            'alasan' => NotifikasiPenjual::alasanDitahan($toko),
            'belum' => $item->where('belum', true)->count(),
            'item' => $item->map(fn (array $x) => [
                'kunci' => $x['kunci'],
                'jenis' => $x['jenis'],
                'label' => $x['label'],
                'judul' => $x['judul'],
                'isi' => $x['isi'],
                'waktu' => $x['waktu']?->diffForHumans(),
                'belum' => $x['belum'],
            ])->values(),
        ])->header('Cache-Control', 'no-store');
    }

    /**
     * Klik item notifikasi: tandai dibaca di server dulu, lalu menuju
     * halaman terkait. Kunci asing atau toko lain ditolak 403.
     */
    public function tandai(Request $request)
    {
        $pengguna = $request->user();
        $toko = $pengguna?->store_id ? Store::find($pengguna->store_id) : null;
        abort_unless($pengguna && $toko, 403);

        $data = $request->validate([
            'kunci' => ['nullable', 'string', 'max:120'],
            'semua' => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('semua')) {
            $semua = NotifikasiPenjual::untukToko($toko, $pengguna, 100);
            NotifikasiPenjual::tandai($toko, $pengguna, $semua->pluck('kunci')->all());
            return back()->with('sukses', 'Semua notifikasi ditandai sudah dibaca.');
        }

        $kunci = (string) ($data['kunci'] ?? '');
        abort_if($kunci === '', 422);
        $sah = NotifikasiPenjual::tandai($toko, $pengguna, [$kunci]);
        abort_if($sah->isEmpty(), 403);

        return redirect($sah->first()['url']);
    }
}
