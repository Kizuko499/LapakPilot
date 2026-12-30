<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['penjual' => \App\Http\Middleware\PastikanPenjual::class, 'pembeli' => \App\Http\Middleware\PastikanPembeli::class, 'izin.staf' => \App\Http\Middleware\IzinStaf::class, 'admin.platform' => \App\Http\Middleware\PastikanAdminPlatform::class, 'admin.izin' => \App\Http\Middleware\PastikanIzinAdmin::class]);
        $middleware->redirectGuestsTo(fn () => '/toko/masuk');
        // Unduhan berkas agen dilindungi tanda tangan URL atau token hash plus kepemilikan toko.
        $middleware->validateCsrfTokens(except: ['agen/berkas/*']);
        $middleware->append(\App\Http\Middleware\HeaderKeamanan::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Secret sambungan tidak pernah di-flash kembali ke session saat
        // validasi gagal, sama seperti password bawaan Laravel.
        $exceptions->dontFlash([
            'bot_token', 'webhook_secret', 'webhook_url', 'access_token',
            'app_secret', 'verify_token', 'client_secret', 'smtp_password',
            'password', 'password_confirmation', 'current_password', 'kata_sandi_lama', 'kode', 'token',
            'kredensial', 'kode_2fa', 'secret', 'api_key',
        ]);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
