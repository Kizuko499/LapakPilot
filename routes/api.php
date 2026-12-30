<?php

use App\Http\Controllers\ApiController;
use Illuminate\Support\Facades\Route;

// API publik baca-saja, dibatasi 60 permintaan per menit per IP.
Route::middleware('throttle:60,1')->prefix('v1')->group(function () {
    Route::get('/toko', [ApiController::class, 'toko']);
    Route::get('/toko/{store:slug}', [ApiController::class, 'detailToko']);
    Route::get('/produk/{product}', [ApiController::class, 'produk']);
});

// API per toko untuk agen AI luar, API key izin sempit, usul wajib konfirmasi manusia.
Route::middleware('throttle:60,1')->prefix('v1/toko-saya')->group(function () {
    Route::get('/katalog', [\App\Http\Controllers\ApiTokoController::class, 'katalog']);
    Route::get('/stok', [\App\Http\Controllers\ApiTokoController::class, 'stok']);
    Route::get('/pesanan', [\App\Http\Controllers\ApiTokoController::class, 'pesanan']);
    Route::get('/ringkasan', [\App\Http\Controllers\ApiTokoController::class, 'ringkasan']);
    Route::post('/usul', [\App\Http\Controllers\ApiTokoController::class, 'usul'])->middleware('throttle:10,1');
});
Route::post('/mcp', [\App\Http\Controllers\ApiTokoController::class, 'mcp'])->middleware('throttle:60,1');

// Webhook sambungan penjual. Telegram memakai secret header bila diatur,
// WhatsApp memakai kredensial Meta per toko, tanda tangan webhook wajib sah.
Route::post('/webhook/discord', [\App\Http\Controllers\SambunganWebhookController::class, 'discord'])->middleware('throttle:60,1');
Route::post('/webhook/telegram', [\App\Http\Controllers\SambunganWebhookController::class, 'telegram'])->middleware('throttle:60,1');
Route::get('/webhook/whatsapp', [\App\Http\Controllers\SambunganWebhookController::class, 'whatsappVerifikasi']);
Route::post('/webhook/whatsapp', [\App\Http\Controllers\SambunganWebhookController::class, 'whatsapp'])->middleware('throttle:60,1');

// Worker WhatsApp perangkat tertaut. Semua endpoint fail-closed HMAC
// turunan APP_KEY, QR dan auth state tidak pernah publik.
Route::middleware('throttle:180,1')->prefix('internal/whatsapp-taut')->group(function () {
    Route::post('/sinkron', [\App\Http\Controllers\WhatsappTautWorkerController::class, 'sinkron']);
    Route::post('/sesi/{sesi}/auth', [\App\Http\Controllers\WhatsappTautWorkerController::class, 'auth'])->whereNumber('sesi');
    Route::post('/sesi/{sesi}/peristiwa', [\App\Http\Controllers\WhatsappTautWorkerController::class, 'peristiwa'])->whereNumber('sesi');
    Route::post('/sesi/{sesi}/pesan/klaim', [\App\Http\Controllers\WhatsappTautWorkerController::class, 'klaim'])->whereNumber('sesi');
    Route::post('/pesan/{pesan}/hasil', [\App\Http\Controllers\WhatsappTautWorkerController::class, 'hasil'])->whereNumber('pesan');
    Route::post('/sesi/{sesi}/masuk', [\App\Http\Controllers\WhatsappTautWorkerController::class, 'masuk'])->whereNumber('sesi');
});

// API admin platform, token Bearer per admin, hanya baca dan simulasi.
Route::middleware('throttle:60,1')->prefix('admin/v1')->group(function () {
    Route::get('/ringkasan', [\App\Http\Controllers\ApiAdminController::class, 'ringkasan']);
    Route::get('/laporan', [\App\Http\Controllers\ApiAdminController::class, 'laporan']);
    Route::get('/sengketa', [\App\Http\Controllers\ApiAdminController::class, 'sengketa']);
    Route::get('/pantau', [\App\Http\Controllers\ApiAdminController::class, 'pantau']);
    Route::post('/simulasi', [\App\Http\Controllers\ApiAdminController::class, 'simulasi']);
});
