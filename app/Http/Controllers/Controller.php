<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /**
     * Toko yang sedang dikelola di konsol: toko milik pengguna yang masuk,
     * atau toko demo (toko pertama) untuk pengunjung tanpa akun.
     */
    protected function tokoAktif(): \App\Models\Store
    {
        // Baca store_id langsung dari atribut agar tidak kena relasi basi
        // tepat sesudah pengguna membuka toko dalam sesi yang sama.
        $storeId = auth()->user()?->store_id;
        return ($storeId ? \App\Models\Store::find($storeId) : null) ?? \App\Models\Store::firstOrFail();
    }

    /** Tolak akses ke data milik toko lain. */
    protected function pastikanMilikToko($model): void
    {
        abort_if($model->store_id !== $this->tokoAktif()->id, 404);
    }
}
