<?php
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuardrailController;
use App\Http\Controllers\InboxController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\RekapController;
use App\Http\Controllers\RencanaController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\DemoController;
use Illuminate\Support\Facades\Route;
Route::get('/', [DashboardController::class, 'index']);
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
Route::get('/rekap', [RekapController::class, 'index']);
Route::post('/rekap/usul/{product}', [RekapController::class, 'usul']);
Route::post('/rencana', [RencanaController::class, 'store']);
Route::get('/cara-pakai', [DemoController::class, 'index']);
Route::post('/demo/reset', [DemoController::class, 'reset']);
Route::get('/pagar', [GuardrailController::class, 'edit']);
Route::post('/pagar', [GuardrailController::class, 'update']);
foreach ([
] as $slug => $judul) {
    Route::get('/' . $slug, fn () => view('misc.segera', ['title' => $judul, 'judul' => $judul]));
}

Route::get('/toko', [ShopController::class, 'index']);
Route::get('/toko/produk/{product}', [ShopController::class, 'product']);
Route::post('/toko/chat', [ShopController::class, 'startChat']);
Route::get('/toko/chat/{conversation}', [ShopController::class, 'chat']);
Route::post('/toko/chat/{conversation}/pesan', [ShopController::class, 'send']);
Route::get('/toko/pesanan', [ShopController::class, 'orders']);
