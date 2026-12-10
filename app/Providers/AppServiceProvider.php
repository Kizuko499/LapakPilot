<?php

namespace App\Providers;

use App\Models\Approval;
use App\Models\Store;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Tanggal di seluruh aplikasi memakai nama bulan Indonesia (Des, Jan, dst).
        \Illuminate\Support\Carbon::setLocale('id');
        // Di balik proxy HTTPS (Railway), URL aset harus dipaksa https agar tidak diblokir browser sebagai mixed content.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
        View::composer(['layouts.console', 'dashboard', 'pagar.edit', 'misc.segera'], function ($view) {
            // Konsol menampilkan toko milik pengguna yang masuk; pengunjung tanpa akun melihat toko demo.
            $toko = (auth()->user()?->store_id ? Store::find(auth()->user()->store_id) : null) ?? Store::first();
            $view->with('lpStore', $toko);
            $view->with('lpPending', Approval::where('status', 'pending')
                ->when($toko, fn ($q) => $q->where('store_id', $toko->id))->count());
        });
    }
}
