<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AkunAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->status_akun !== 'Aktif') {
            return response()->json([
                'message' => 'Akun kamu sedang dinonaktifkan. Silakan hubungi Super Admin.',
            ], 403);
        }

        return $next($request);
    }
}