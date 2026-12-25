<?php
namespace App\Http\Controllers;
use App\Models\Store;
use App\Services\Agent\RencanaService;
use Illuminate\Http\Request;
class RencanaController extends Controller {
    public function store(Request $request, RencanaService $rencana) {
        $data = $request->validate(['perintah' => ['required', 'string', 'max:300']]);
        $wajib = array_merge(['chat', 'katalog'], \App\Support\BatasanNara::kemampuanSemuaUntukPesan($data['perintah']));
        if ($tolak = \App\Support\BatasanNara::tolakSalahSatu($this->tokoAktif(), $wajib)) {
            return back()->with('gagal', $tolak[0]);
        }
        $langkah = $rencana->jalankan($this->tokoAktif(), $data['perintah']);
        return back()->with('rencana', $langkah)->with('perintah_terakhir', $data['perintah']);
    }
}
