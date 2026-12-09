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
            $view->with('lpStore', Store::first());
            $view->with('lpPending', Approval::where('status', 'pending')->count());
        });
    }
}
