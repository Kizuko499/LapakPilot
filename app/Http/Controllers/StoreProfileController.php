<?php
namespace App\Http\Controllers;

use App\Models\Store;
use Illuminate\Http\Request;

class StoreProfileController extends Controller
{
    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:80'],
            'shipping_local_fee' => ['required', 'integer', 'min:0'],
            'shipping_outside_fee' => ['required', 'integer', 'min:0'],
        ]);
        Store::firstOrFail()->update($data);
        return back()->with('sukses', 'Profil toko disimpan. Ongkir baru langsung dipakai agen dan halaman checkout.');
    }
}
