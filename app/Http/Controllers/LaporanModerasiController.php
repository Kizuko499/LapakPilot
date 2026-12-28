<?php

namespace App\Http\Controllers;

use App\Models\LaporanModerasi;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;

/** Laporan dari pembeli masuk antrean moderasi admin platform. */
class LaporanModerasiController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'jenis' => ['required', 'in:produk,toko,pengguna'],
            'target_id' => ['required', 'integer', 'min:1'],
            'alasan' => ['required', 'string', 'min:5', 'max:120'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ], [
            'alasan.min' => 'Alasan laporan minimal 5 karakter supaya admin bisa meninjau.',
        ]);
        $pelapor = $request->user();
        if (! $pelapor || $pelapor->akunPenjual() || $pelapor->adminPlatform()) {
            abort(403, 'Laporan hanya dari akun pembeli.');
        }
        $ada = match ($data['jenis']) {
            'produk' => Product::whereKey($data['target_id'])->exists(),
            'toko' => Store::whereKey($data['target_id'])->exists(),
            'pengguna' => User::whereKey($data['target_id'])->exists(),
        };
        if (! $ada) {
            return back()->with('gagal', 'Yang kamu laporkan sudah tidak ditemukan.');
        }
        if ($data['jenis'] === 'pengguna' && (int) $data['target_id'] === $pelapor->id) {
            return back()->with('gagal', 'Kamu tidak bisa melaporkan akunmu sendiri.');
        }
        $sudah = LaporanModerasi::where('pelapor_id', $pelapor->id)
            ->where('jenis', $data['jenis'])->where('target_id', $data['target_id'])
            ->where('status', 'menunggu')->exists();
        if ($sudah) {
            return back()->with('sukses', 'Laporanmu untuk ini sudah masuk antrean moderasi. Terima kasih.');
        }
        LaporanModerasi::create([
            'pelapor_id' => $pelapor->id,
            'jenis' => $data['jenis'],
            'target_id' => $data['target_id'],
            'alasan' => trim($data['alasan']),
            'keterangan' => trim((string) ($data['keterangan'] ?? '')) ?: null,
            'status' => 'menunggu',
        ]);
        return back()->with('sukses', 'Laporan terkirim ke admin platform. Terima kasih sudah membantu menjaga LapakPilot.');
    }
}
