<?php

namespace App\Providers;

use App\Models\Approval;
use App\Models\Conversation;
use App\Models\NegoLanjutan;
use App\Models\Order;
use App\Models\Review;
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
            // Lencana sidebar hanya menghitung data toko aktif sendiri.
            $view->with('lpLencana', $toko ? [
                'pesanan' => Order::where('store_id', $toko->id)->whereIn('status', ['created', 'waiting_approval'])->count(),
                'antrean' => Approval::where('store_id', $toko->id)->where('status', 'pending')->count(),
                'nego' => NegoLanjutan::where('store_id', $toko->id)->where('status', 'pending')->count(),
                'ulasan' => Review::whereNull('balasan_toko')->whereNull('disembunyikan_pada')->whereHas('product', fn ($q) => $q->where('store_id', $toko->id))->count(),
                'stok' => $toko->products()->where('is_active', true)->where('stock', '<=', 3)->count(),
                'kotak' => \Illuminate\Support\Facades\Schema::hasColumn('conversations', 'seller_last_read_message_id')
                    ? Conversation::where('store_id', $toko->id)->whereNull('archived_at')->whereNull('spam_at')
                        ->where('is_simulation', false)
                        ->whereExists(fn ($x) => $x->selectRaw('1')->from('messages')
                            ->whereColumn('messages.conversation_id', 'conversations.id')
                            ->where('messages.sender', 'buyer')
                            ->whereRaw('messages.id > COALESCE(conversations.seller_last_read_message_id, 0)'))->count()
                    : 0,
            ] : []);
        });
    }
}
