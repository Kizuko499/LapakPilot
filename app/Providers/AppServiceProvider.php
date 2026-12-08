<?php

namespace App\Providers;

use App\Models\Approval;
use App\Models\Store;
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
        View::composer(['layouts.console', 'dashboard', 'pagar.edit', 'misc.segera'], function ($view) {
            $view->with('lpStore', Store::first());
            $view->with('lpPending', Approval::where('status', 'pending')->count());
        });
    }
}
