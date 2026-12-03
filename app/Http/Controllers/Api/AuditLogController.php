<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $logs = AuditLog::query()
            ->with('user:id,name,email,role')
            ->where('waktu_aktivitas', '>=', now()->subDays(90))
            ->orderByDesc('waktu_aktivitas')
            ->paginate(20);

        return response()->json([
            'message' => 'Audit log berhasil diambil.',
            'data' => $logs,
        ]);
    }
}