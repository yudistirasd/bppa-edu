<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePeserta
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->role !== 'peserta') {
            abort(403, 'Akses khusus peserta.');
        }

        return $next($request);
    }
}
