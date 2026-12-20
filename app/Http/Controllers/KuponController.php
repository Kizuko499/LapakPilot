<?php
namespace App\Http\Controllers;
use App\Models\Kupon;
use Illuminate\Http\Request;
class KuponController extends Controller {
    public function index() {
        return view('kupon.index', ['title' => 'Kupon Promo',
            'kupons' => Kupon::where('store_id', $this->tokoAktif()->id)->latest()->get()]);
    }
    public function store(Request $request) {
        $data = $request->validate(['kode' => 'required|string|max:30|regex:/^[A-Za-z0-9-]+$/',
            'persen' => 'required|integer|min:1|max:90',
            'min_belanja' => 'nullable|integer|min:0|max:100000000',
            'berlaku_sampai' => 'nullable|date|after:now']);
        Kupon::updateOrCreate(['store_id' => $this->tokoAktif()->id, 'kode' => strtoupper($data['kode'])],
            ['persen' => $data['persen'], 'aktif' => true,
             'min_belanja' => $data['min_belanja'] ?? 0,
             'berlaku_sampai' => $data['berlaku_sampai'] ?? null]);
        return back()->with('sukses', 'Kupon ' . strtoupper($data['kode']) . ' aktif, diskon ' . $data['persen'] . ' persen.');
    }
    public function toggle(Kupon $kupon) {
        abort_unless($kupon->store_id === $this->tokoAktif()->id, 403);
        $kupon->update(['aktif' => ! $kupon->aktif]);
        return back()->with('sukses', 'Kupon ' . $kupon->kode . ($kupon->aktif ? ' diaktifkan.' : ' dimatikan.'));
    }
}
