<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class WajibGantiPassword
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->wajib_ganti_password) {
            return response()->json([
                'message' => 'Silakan ganti password terlebih dahulu sebelum menggunakan sistem.',
                'wajib_ganti_password' => true,
            ], 403);
        }

        return $next($request);
    }
}