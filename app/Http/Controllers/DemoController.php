<?php
namespace App\Http\Controllers;
use Illuminate\Support\Facades\Artisan;
class DemoController extends Controller {
    public function index() {
        return view('cara-pakai', ['title' => 'Cara Pakai', 'resetAktif' => (bool) env('ALLOW_DEMO_RESET', false)]);
    }
    public function reset() {
        abort_unless(env('ALLOW_DEMO_RESET', false), 403, 'Atur ulang demo tidak aktif di lingkungan ini.');
        Artisan::call('migrate:fresh', ['--seed' => true, '--force' => true]);
        return redirect('/')->with('sukses', 'Data demo diatur ulang ke kondisi awal Berkah Sneakers.');
    }
}
