<?php

namespace App\Http\Controllers;

use App\Services\Agent\StatistikAgen;

class StatistikAgenController extends Controller
{
    public function index(StatistikAgen $statistik)
    {
        $toko = $this->tokoAktif();

        return view('statistik-agen.index', [
            'title' => 'Statistik Agen',
            'toko' => $toko,
            'statistik' => $statistik->untukToko($toko),
        ]);
    }
}
