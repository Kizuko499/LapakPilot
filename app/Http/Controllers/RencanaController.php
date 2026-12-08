<?php
namespace App\Http\Controllers;
use App\Models\Store;
use App\Services\Agent\RencanaService;
use Illuminate\Http\Request;
class RencanaController extends Controller {
    public function store(Request $request, RencanaService $rencana) {
        $data = $request->validate(['perintah' => ['required', 'string', 'max:300']]);
        $langkah = $rencana->jalankan(Store::firstOrFail(), $data['perintah']);
        return back()->with('rencana', $langkah)->with('perintah_terakhir', $data['perintah']);
    }
}
