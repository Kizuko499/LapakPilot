<?php
namespace App\Http\Controllers;

use App\Models\PeringatanProduk;
use App\Models\Product;
use App\Support\PantauHarga;
use Illuminate\Http\Request;

class PantauHargaController extends Controller
{
    public function simpan(Request $request, Product $product)
    {
        $data = $request->validate([
            'persen_target' => ['nullable', 'integer', 'in:5,10,15'],
            'harga_target' => ['nullable', 'integer', 'min:1000', 'max:100000000'],
            'kabari_aplikasi' => ['nullable', 'boolean'],
            'kabari_email' => ['nullable', 'boolean'],
            'sekali_saja' => ['nullable', 'boolean'],
            'kembali' => ['nullable', 'string', 'max:300'],
        ]);
        $persen = isset($data['persen_target']) ? (int) $data['persen_target'] : null;
        $target = $persen
            ? PantauHarga::targetPersen((int) $product->price, $persen)
            : (int) ($data['harga_target'] ?? PantauHarga::targetPersen((int) $product->price, 10));
        if (! $persen && empty($data['harga_target'])) $persen = 10;

        try {
            [, $pesan] = PantauHarga::simpan(
                $request->user(), $product, $target, $persen,
                $request->boolean('kabari_aplikasi', true),
                $request->boolean('kabari_email'),
                $request->boolean('sekali_saja', true),
            );
        } catch (\DomainException $e) {
            if ($request->expectsJson()) return response()->json(['ok' => false, 'pesan' => $e->getMessage()], 422);
            return back()->withInput()->with('gagal', $e->getMessage());
        }

        if ($request->expectsJson()) {
            $pantau = PantauHarga::untukProduk($request->user(), $product);
            return response()->json(['ok' => true, 'pesan' => $pesan,
                'target' => $pantau?->harga_target, 'aktif' => (bool) $pantau?->aktif]);
        }
        $kembali = $this->kembaliAman($data['kembali'] ?? null);
        return ($kembali ? redirect($kembali) : back())->with('sukses', $pesan);
    }

    public function berhenti(Request $request, PeringatanProduk $pantau)
    {
        try {
            PantauHarga::berhenti($request->user(), $pantau);
        } catch (\DomainException $e) {
            abort(403, $e->getMessage());
        }
        if ($request->expectsJson()) return response()->json(['ok' => true, 'pesan' => 'Pantauan dihentikan.']);
        return back()->with('sukses', 'Pantauan ' . ($pantau->product->name ?? 'produk') . ' dihentikan.');
    }

    private function kembaliAman(?string $url): ?string
    {
        if (! $url || ! str_starts_with($url, '/') || str_starts_with($url, '//')) return null;
        return preg_match('#^/(toko|konsol)(/|$|\?)#', $url) ? $url : null;
    }
}
