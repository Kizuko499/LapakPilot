<?php

namespace App\Http\Controllers;

use App\Services\DigestService;

class DigestController extends Controller
{
    public function index()
    {
        return view('digest.index', $this->dataDigest());
    }

    /** Data digest mingguan, tampil di tab Ringkasan Rekap dan Optimasi. */
    public function dataDigest(): array
    {
        $store = $this->tokoAktif();
        return [
            'title' => 'Digest Mingguan',
            'store' => $store,
            'digests' => $store->weeklyDigests()->latest('week_start')->limit(8)->get(),
        ];
    }

    public function buat(DigestService $digest)
    {
        $digest->buat($this->tokoAktif());
        return back()->with('sukses', 'Digest minggu ini sudah dibuat dari data terbaru tokomu.');
    }
}
