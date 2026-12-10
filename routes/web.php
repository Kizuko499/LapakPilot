<?php
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuardrailController;
use App\Http\Controllers\InboxController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\RekapController;
use App\Http\Controllers\OrderAdminController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\StoreProfileController;
use App\Http\Controllers\RencanaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\MarginController;
use Illuminate\Support\Facades\Route;
Route::get('/', [ShopController::class, 'index']);
// Pintu lama diarahkan ke pintu baru.
Route::get('/masuk', [AuthController::class, 'showLogin']);
Route::get('/daftar', [AuthController::class, 'showRegister']);
Route::post('/keluar', [AuthController::class, 'logout']);
// Masuk penjual dan demo pemilik 1 klik.
Route::get('/konsol/login', [AuthController::class, 'showSellerLogin']);
Route::post('/konsol/login', [AuthController::class, 'sellerLogin']);
Route::post('/konsol/login/demo', [AuthController::class, 'demoSellerLogin']);
// Buka toko untuk pengguna yang sudah masuk.
Route::middleware('auth')->group(function () {
    Route::get('/buka-toko', [AuthController::class, 'showOpenStore']);
    Route::post('/buka-toko', [AuthController::class, 'openStore']);
    Route::post('/toko/akun/profil', [ShopController::class, 'updateProfile']);
});
// Konsol penjual: hanya penjual yang masuk dan punya toko.
Route::middleware('penjual')->group(function () {
    Route::get('/konsol', [DashboardController::class, 'index']);
    Route::get('/kotak-masuk', [InboxController::class, 'index']);
    Route::post('/kotak-masuk', [InboxController::class, 'store']);
    Route::get('/kotak-masuk/{conversation}', [InboxController::class, 'show']);
    Route::post('/kotak-masuk/{conversation}/pesan', [InboxController::class, 'send']);
    Route::post('/kotak-masuk/{conversation}/balasan-pemilik', [InboxController::class, 'ownerReply']);
    Route::post('/kotak-masuk/{conversation}/kembalikan', [InboxController::class, 'returnToAgent']);
    Route::get('/katalog', [ProductController::class, 'index']);
    Route::get('/katalog/baru', [ProductController::class, 'create']);
    Route::post('/katalog', [ProductController::class, 'store']);
    Route::get('/katalog/{product}/ubah', [ProductController::class, 'edit']);
    Route::put('/katalog/{product}', [ProductController::class, 'update']);
    Route::delete('/katalog/{product}', [ProductController::class, 'destroy']);
    Route::get('/persetujuan', [ApprovalController::class, 'index']);
    Route::post('/persetujuan/{approval}/setujui', [ApprovalController::class, 'approve']);
    Route::post('/persetujuan/{approval}/tolak', [ApprovalController::class, 'reject']);
    Route::post('/persetujuan/{approval}/ambil-alih', [ApprovalController::class, 'takeover']);
    Route::get('/margin', [MarginController::class, 'index']);
    Route::post('/margin/audit', [MarginController::class, 'audit']);
    Route::post('/katalog/{product}/rapikan', [ProductController::class, 'rapikan']);
    Route::get('/pesanan', [OrderAdminController::class, 'index']);
    Route::post('/pesanan/{order}/status', [OrderAdminController::class, 'updateStatus']);
    Route::get('/pemasok', [SupplierController::class, 'index']);
    Route::get('/pemasok/baru', [SupplierController::class, 'create']);
    Route::post('/pemasok', [SupplierController::class, 'store']);
    Route::get('/pemasok/{supplier}/ubah', [SupplierController::class, 'edit']);
    Route::put('/pemasok/{supplier}', [SupplierController::class, 'update']);
    Route::delete('/pemasok/{supplier}', [SupplierController::class, 'destroy']);
    Route::post('/profil-toko', [StoreProfileController::class, 'update']);
    Route::get('/rekap', [RekapController::class, 'index']);
    Route::get('/rekap/ekspor.csv', [RekapController::class, 'eksporCsv']);
    Route::get('/rekap/ekspor.pdf', [RekapController::class, 'eksporPdf']);
    Route::get('/digest', [\App\Http\Controllers\DigestController::class, 'index']);
    Route::post('/digest/buat', [\App\Http\Controllers\DigestController::class, 'buat']);
    Route::post('/rekap/usul/{product}', [RekapController::class, 'usul']);
    Route::post('/rencana', [RencanaController::class, 'store']);
    Route::post('/demo/reset', [DemoController::class, 'reset']);
    Route::get('/pagar', [GuardrailController::class, 'edit']);
    Route::post('/pagar', [GuardrailController::class, 'update']);
});
Route::get('/cara-pakai', [DemoController::class, 'index']);
Route::get('/developers', fn () => view('developers', ['title' => 'API Publik']));
Route::get('/offline', fn () => view('offline'));

Route::redirect('/toko', '/');
Route::get('/toko/masuk', [AuthController::class, 'showBuyerLogin']);
Route::post('/toko/masuk', [AuthController::class, 'buyerLogin']);
Route::post('/toko/masuk/demo', [AuthController::class, 'demoBuyerLogin']);
Route::get('/toko/daftar', [AuthController::class, 'showBuyerRegister']);
Route::post('/toko/daftar', [AuthController::class, 'buyerRegister']);
Route::get('/toko/produk/{product}', [ShopController::class, 'product']);
Route::post('/toko/chat', [ShopController::class, 'startChat']);
Route::get('/toko/chat/{conversation}', [ShopController::class, 'chat']);
Route::post('/toko/chat/{conversation}/pesan', [ShopController::class, 'send']);
Route::get('/toko/pesanan', [ShopController::class, 'orders']);
Route::get('/toko/keranjang', [ShopController::class, 'cart']);
Route::post('/toko/keranjang/{product}', [ShopController::class, 'addToCart']);
Route::post('/toko/keranjang-ubah', [ShopController::class, 'updateCart']);
Route::get('/toko/checkout', [ShopController::class, 'checkoutForm']);
Route::post('/toko/checkout', [ShopController::class, 'checkout']);
Route::get('/toko/notifikasi', [ShopController::class, 'notifications']);
Route::get('/toko/akun', [ShopController::class, 'account']);
Route::post('/toko/akun', [ShopController::class, 'setAccount']);
// Halaman etalase per toko; ditaruh paling akhir supaya tidak menelan rute /toko/* yang khusus.
Route::get('/toko/{store:slug}', [ShopController::class, 'storefront']);
