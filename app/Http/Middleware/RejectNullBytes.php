<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tolak request yang memuat karakter null byte (\0) pada input.
 *
 * Temuan pemindaian OWASP ZAP (D-12): null byte pada kolom jam membuat validator
 * date_format melempar ValueError sehingga server membalas HTTP 500. Pengguna wajar
 * tidak pernah mengirim karakter ini, jadi request ditolak dengan 400.
 */
class RejectNullBytes
{
    public function handle(Request $request, Closure $next): Response
    {
        $hasNull = false;
        $input = $request->all();
        array_walk_recursive($input, function ($value) use (&$hasNull) {
            if (is_string($value) && str_contains($value, "\0")) {
                $hasNull = true;
            }
        });

        abort_if($hasNull, 400, 'Input tidak valid.');

        return $next($request);
    }
}
