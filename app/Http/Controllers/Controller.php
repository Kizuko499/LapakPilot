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
        return auth()->user()?->store ?? \App\Models\Store::firstOrFail();
    }

    /** Tolak akses ke data milik toko lain. */
    protected function pastikanMilikToko($model): void
    {
        abort_if($model->store_id !== $this->tokoAktif()->id, 404);
    }
}
