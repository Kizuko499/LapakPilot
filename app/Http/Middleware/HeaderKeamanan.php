<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Header keamanan dasar untuk semua respons web dan API. */
class HeaderKeamanan
{
    public function handle(Request $request, Closure $next): Response
    {
        $respons = $next($request);
        $respons->headers->set('X-Content-Type-Options', 'nosniff');
        $respons->headers->set('X-Frame-Options', 'DENY');
        $respons->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $respons->headers->set('Permissions-Policy', 'camera=(self), microphone=(self), geolocation=()');
        $respons->headers->set('Content-Security-Policy',
            "default-src 'self'; img-src 'self' data: blob: https:; media-src 'self' blob: https:; "
            . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
            . "font-src 'self' data: https://fonts.gstatic.com; "
            . "script-src 'self' 'unsafe-inline'; connect-src 'self' https: wss:; "
            . "frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
        if ($request->isSecure() || app()->environment('production')) {
            $respons->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        return $respons;
    }
}
