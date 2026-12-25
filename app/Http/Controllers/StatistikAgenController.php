<?php

namespace App\Http\Controllers;

use App\Support\RekapOptimasiTab;

/** URL lama statistik diarahkan ke tab Nara Rekap dan Optimasi. */
class StatistikAgenController extends Controller
{
    public function index()
    {
        return redirect(RekapOptimasiTab::url('nara', ['bab' => 'agen']));
    }
}
