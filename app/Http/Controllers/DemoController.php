<?php
namespace App\Http\Controllers;
use Illuminate\Support\Facades\Artisan;
class DemoController extends Controller {
    public function index() {
        return view('cara-pakai', ['title' => 'Cara Pakai', 'resetAktif' => (bool) env('ALLOW_DEMO_RESET', false)]);
    }
    public function reset() {
        abort_unless(env('ALLOW_DEMO_RESET', false), 403, 'Atur ulang demo tidak aktif di lingkungan ini.');
        // Atur ulang menghapus seluruh data termasuk toko terdaftar, jadi hanya untuk konteks toko demo.
        if (auth()->check() && auth()->user()->store_id !== \App\Models\Store::first()?->id) {
            return redirect('/cara-pakai')->with('sukses', 'Atur ulang demo hanya tersedia untuk toko demo, bukan untuk toko terdaftar.');
        }
        Artisan::call('migrate:fresh', ['--seed' => true, '--force' => true]);
        return redirect('/cara-pakai')->with('sukses', 'Data demo diatur ulang ke kondisi awal marketplace.');
    }
}
