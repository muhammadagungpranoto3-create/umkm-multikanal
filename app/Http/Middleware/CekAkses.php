<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Dipakai sebagai middleware "akses:<modul>", mis. akses:stok (5.1)
class CekAkses
{
    public function handle(Request $request, Closure $next, string $modul): Response
    {
        abort_unless(in_array($modul, $request->session()->get('user.tabs', []), true), 403, 'Tidak diizinkan.');

        return $next($request);
    }
}
