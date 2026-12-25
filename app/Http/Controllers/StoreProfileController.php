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
            'contact_phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'address' => ['sometimes', 'nullable', 'string', 'max:300'],
            // Form Profil pengguna tidak mengubah ongkir. Form Pagar tetap
            // mengirim kedua ongkir dan validasinya tetap wajib bila dikirim.
            'shipping_local_fee' => ['sometimes', 'required', 'integer', 'min:0'],
            'shipping_outside_fee' => ['sometimes', 'required', 'integer', 'min:0'],
        ]);
        $this->tokoAktif()->update($data);
        return back()->with('sukses', 'Profil toko disimpan. Ongkir baru langsung dipakai agen dan halaman checkout.');
    }
}
