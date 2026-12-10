<?php

use App\Http\Controllers\ApiController;
use Illuminate\Support\Facades\Route;

// API publik baca-saja, dibatasi 60 permintaan per menit per IP.
Route::middleware('throttle:60,1')->prefix('v1')->group(function () {
    Route::get('/toko', [ApiController::class, 'toko']);
    Route::get('/toko/{store:slug}', [ApiController::class, 'detailToko']);
    Route::get('/produk/{product}', [ApiController::class, 'produk']);
});
