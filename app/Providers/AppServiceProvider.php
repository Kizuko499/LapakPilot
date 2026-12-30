<?php

namespace App\Providers;

use App\Models\Approval;
use App\Models\Conversation;
use App\Models\NegoLanjutan;
use App\Models\Order;
use App\Models\Product;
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
        \Illuminate\Pagination\Paginator::defaultView('vendor.pagination.lapak');
        \Illuminate\Pagination\Paginator::defaultSimpleView('vendor.pagination.lapak');
        // Di balik proxy HTTPS (Railway), URL aset harus dipaksa https agar tidak diblokir browser sebagai mixed content.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
        // Notifikasi sambungan peristiwa toko. Dikirim sesudah commit agar
        // checkout yang batal tidak mengabari apa pun, dan hanya ke kanal
        // terhubung yang saklar jenisnya nyala.
        $kabar = function (Store $store, string $jenis, string $teks, ?Approval $approval = null) {
            \Illuminate\Support\Facades\DB::afterCommit(function () use ($store, $jenis, $teks, $approval) {
                try {
                    app(\App\Services\Sambungan\SambunganService::class)
                        ->notifikasiJenis($store, $jenis, $teks, $approval);
                } catch (\Throwable) {
                    // Kegagalan kanal tidak boleh menggagalkan peristiwa toko.
                }
            });
        };
        Approval::created(function (Approval $approval) use ($kabar) {
            if ($approval->status !== 'pending' || ! $approval->store) return;
            $kabar($approval->store, 'deal',
                'Antrean persetujuan #' . $approval->id . ' menunggu keputusan pemilik: '
                . \Illuminate\Support\Str::limit((string) $approval->proposal, 300)
                . ' Putuskan di ' . url('/persetujuan'), $approval);
        });
        Order::created(function (Order $order) use ($kabar) {
            if (! $order->store) return;
            $order->loadMissing('product');
            $kabar($order->store, 'pesanan',
                'Pesanan baru #' . $order->id . ' ' . $order->store->name . '. Pembeli ' . $order->buyer_name
                . ', ' . ($order->product->name ?? 'Produk') . ' x' . $order->qty
                . ', total Rp' . number_format($order->final_price, 0, ',', '.')
                . '. Kelola di ' . url('/pesanan?detail=' . $order->id));
        });
        \App\Models\NegoLanjutan::created(function ($nego) use ($kabar) {
            if ($nego->status !== 'pending' || ! $nego->store) return;
            $nego->loadMissing('product');
            $kabar($nego->store, 'nego',
                'Nego lanjutan menunggu persetujuan pemilik untuk ' . ($nego->product->name ?? 'produk')
                . ($nego->tawaran_pembeli ? ', tawaran pembeli Rp' . number_format($nego->tawaran_pembeli, 0, ',', '.') : '')
                . '. Putuskan di ' . url('/nego-lanjutan'));
        });
        // Pesan pembeli di Kotak Masuk mengabari pemilik lewat sambungan
        // sesuai saklar jenis Pesan Kotak Masuk. Isi chat tidak ikut
        // dikirim keluar, hanya penanda dan tautan masuk.
        \App\Models\Message::created(function ($pesan) use ($kabar) {
            if ($pesan->sender !== 'buyer') return;
            $pesan->loadMissing('conversation.store');
            $percakapan = $pesan->conversation;
            if (! $percakapan || $percakapan->is_simulation || ! $percakapan->store) return;
            $kabar($percakapan->store, 'chat',
                'Pesan baru di Kotak Masuk ' . $percakapan->store->name
                . ' dari ' . ($percakapan->buyer_name ?: 'pembeli')
                . '. Balas di ' . url('/kotak-masuk/' . $percakapan->id));
        });
        Review::created(function (Review $review) use ($kabar) {
            $review->loadMissing('product.store');
            if (! $review->product?->store) return;
            $kabar($review->product->store, 'ulasan',
                'Ulasan baru ' . $review->rating . ' bintang untuk ' . $review->product->name
                . ' dari ' . $review->buyer_name . ': ' . \Illuminate\Support\Str::limit((string) $review->body, 300)
                . ' Balas di ' . url('/ulasan'));
        });
        Product::updated(function (Product $product) use ($kabar) {
            $sebelum = (int) $product->getOriginal('stock');
            if (! $product->is_active || $sebelum <= 3 || (int) $product->stock > 3 || ! $product->store) return;
            $kabar($product->store, 'stok',
                'Stok menipis: ' . $product->name . ' sisa ' . $product->stock
                . ' di ' . $product->store->name . '. Cek di ' . url('/katalog?stok=menipis'));
        });
        View::composer(['layouts.console', 'dashboard', 'pagar.edit', 'misc.segera'], function ($view) {
            // Konsol menampilkan toko milik pengguna yang masuk; pengunjung tanpa akun melihat toko demo.
            $toko = (auth()->user()?->store_id ? Store::find(auth()->user()->store_id) : null) ?? Store::first();
            $view->with('lpStore', $toko);
            $view->with('lpPending', Approval::where('status', 'pending')
                ->when($toko, fn ($q) => $q->where('store_id', $toko->id))->count());
            $view->with('lpNotifBelum', \App\Support\NotifikasiPenjual::belumDibaca($toko, auth()->user()));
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
