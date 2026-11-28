<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan HTTP (temuan OWASP ZAP: CSP dan anti-clickjacking belum diset).
 * Dipasang sebagai middleware global sehingga halaman galat (404, 419) juga terlindungi.
 * Berkas statis di public/ tidak melewati Laravel; header untuknya diatur di public/.htaccess.
 *
 * CSP masih mengizinkan 'unsafe-inline' karena view memakai script dan handler inline;
 * memindahkannya ke berkas JS tercatat sebagai utang teknis.
 */
class SecurityHeaders
{
    private const CSP = "default-src 'self'; "
        . "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; "
        . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
        . "font-src 'self' https://fonts.gstatic.com data:; "
        . "img-src 'self' data:; "
        . "connect-src 'self'; "
        . "frame-ancestors 'self'; form-action 'self'; base-uri 'self'; object-src 'none'";

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        // Jangan umumkan versi PHP (ZAP: "Server Leaks Information via X-Powered-By").
        $response->headers->remove('X-Powered-By');
        if (! app()->runningInConsole()) {
            header_remove('X-Powered-By');
        }

        // Server pengembangan Vite (npm run dev) memuat skrip dari port lain; CSP hanya untuk aset hasil build.
        if (! Vite::isRunningHot()) {
            $response->headers->set('Content-Security-Policy', self::CSP);
        }

        return $response;
    }
}
