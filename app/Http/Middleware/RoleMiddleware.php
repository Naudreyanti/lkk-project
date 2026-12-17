<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'message' => 'Kamu belum terautentikasi. Silakan login terlebih dahulu.',
            ], 401);
        }

        if ($user->status_akun !== 'Aktif') {
            return response()->json([
                'message' => 'Akun kamu sedang dinonaktifkan. Silakan hubungi Super Admin.',
            ], 403);
        }

        // Logging sementara untuk pemeriksaan role.
        Log::info('Pemeriksaan Role Middleware', [
            'user_id' => $user->id,
            'user_role' => $user->role,
            'allowed_roles' => $roles,
            'status_akun' => $user->status_akun,
            'url' => $request->path(),
        ]);

        if (!in_array($user->role, $roles, true)) {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk mengakses fitur ini.',
            ], 403);
        }

        return $next($request);
    }
}