<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\BidangController;
use App\Http\Controllers\Api\AdminBidangController;
use App\Http\Controllers\Api\SuperAdminController;
use App\Http\Controllers\Api\UrusanController;
use App\Http\Controllers\Api\ProgramController;
use App\Http\Controllers\Api\KegiatanController;
use App\Http\Controllers\Api\SubKegiatanController;
use App\Http\Controllers\Api\IndikatorController;
use App\Http\Controllers\Api\PeriodeController;
use App\Http\Controllers\Api\TargetKinerjaController;
use App\Http\Controllers\Api\RealisasiController;
use App\Http\Controllers\Api\SatuanController;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// AUTENTIKASI

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {

    // LOGOUT

    Route::post('/logout', [AuthController::class, 'logout']);

    // SELURUH ENDPOINT YANG MEMERLUKAN AKUN AKTIF

    Route::middleware('akun.aktif')->group(function () {

        // INFORMASI PENGGUNA

        Route::get('/user', function (Request $request) {
            return response()->json([
                'user' => $request->user()->load('bidang'),
            ]);
        });

        // GANTI PASSWORD

        Route::post('/ganti-password', [AuthController::class, 'gantiPassword']);

        // SELURUH FITUR LKK

        Route::middleware('wajib.ganti.password')->group(function () {

            // PERIODE

            Route::get('/periode', [PeriodeController::class, 'index']);
            Route::get('/periode/{id}', [PeriodeController::class, 'show']);

            // MASTER DATA DAN MASTER SATUAN
            // HANYA DAPAT DIAKSES SUPER ADMIN

            Route::middleware('role:super_admin')->group(function () {

                // URUSAN

                Route::get('/urusan', [UrusanController::class, 'index']);
                Route::get('/urusan/{urusan}', [UrusanController::class, 'show']);

                // PROGRAM

                Route::get('/program', [ProgramController::class, 'index']);
                Route::get('/program/{program}', [ProgramController::class, 'show']);

                // KEGIATAN

                Route::get('/kegiatan', [KegiatanController::class, 'index']);
                Route::get('/kegiatan/{kegiatan}', [KegiatanController::class, 'show']);

                // SUB KEGIATAN

                Route::get('/sub-kegiatan', [SubKegiatanController::class, 'index']);
                Route::get('/sub-kegiatan/{sub_kegiatan}', [SubKegiatanController::class, 'show']);

                // INDIKATOR

                Route::get('/indikator', [IndikatorController::class, 'index']);
                Route::get('/indikator/{indikator}', [IndikatorController::class, 'show']);

                // MASTER SATUAN

                Route::get('/satuan', [SatuanController::class, 'index']);
                Route::get('/satuan/{satuan}', [SatuanController::class, 'show']);
            });

            // PENGELOLAAN KHUSUS SUPER ADMIN

            Route::middleware('role:super_admin')
                ->prefix('super-admin')
                ->group(function () {

                    // BIDANG

                    Route::apiResource('bidang', BidangController::class);

                    // AUDIT LOG

                    Route::get('/audit-logs', [AuditLogController::class, 'index']);

                    // PENGELOLAAN AKUN SUPER ADMIN

                    Route::apiResource('super-admins', SuperAdminController::class)
                        ->only(['index', 'store', 'show', 'update']);

                    Route::post(
                        '/super-admins/{id}/nonaktifkan',
                        [SuperAdminController::class, 'nonaktifkan']
                    );

                    Route::post(
                        '/super-admins/{id}/aktifkan',
                        [SuperAdminController::class, 'aktifkan']
                    );

                    // ADMIN BIDANG

                    Route::apiResource('admin-bidang', AdminBidangController::class)
                        ->only(['index', 'store', 'show', 'update']);

                    // RESET PASSWORD ADMIN BIDANG

                    Route::post(
                        '/admin-bidang/{id}/reset-password',
                        [AdminBidangController::class, 'resetPassword']
                    );

                    // NONAKTIFKAN ADMIN BIDANG

                    Route::post(
                        '/admin-bidang/{id}/nonaktifkan',
                        [AdminBidangController::class, 'nonaktifkan']
                    );

                    // AKTIFKAN KEMBALI ADMIN BIDANG

                    Route::post(
                        '/admin-bidang/{id}/aktifkan',
                        [AdminBidangController::class, 'aktifkan']
                    );

                    // MASTER URUSAN

                    Route::apiResource('urusan', UrusanController::class);

                    // PROGRAM

                    Route::post('/program', [ProgramController::class, 'store']);
                    Route::put('/program/{program}', [ProgramController::class, 'update']);
                    Route::patch('/program/{program}', [ProgramController::class, 'update']);
                    Route::delete('/program/{program}', [ProgramController::class, 'destroy']);

                    // KEGIATAN

                    Route::post('/kegiatan', [KegiatanController::class, 'store']);
                    Route::put('/kegiatan/{kegiatan}', [KegiatanController::class, 'update']);
                    Route::patch('/kegiatan/{kegiatan}', [KegiatanController::class, 'update']);
                    Route::delete('/kegiatan/{kegiatan}', [KegiatanController::class, 'destroy']);

                    // SUB KEGIATAN

                    Route::post('/sub-kegiatan', [SubKegiatanController::class, 'store']);
                    Route::put('/sub-kegiatan/{sub_kegiatan}', [SubKegiatanController::class, 'update']);
                    Route::patch('/sub-kegiatan/{sub_kegiatan}', [SubKegiatanController::class, 'update']);
                    Route::delete('/sub-kegiatan/{sub_kegiatan}', [SubKegiatanController::class, 'destroy']);

                    // INDIKATOR

                    Route::post('/indikator', [IndikatorController::class, 'store']);
                    Route::put('/indikator/{indikator}', [IndikatorController::class, 'update']);
                    Route::patch('/indikator/{indikator}', [IndikatorController::class, 'update']);
                    Route::delete('/indikator/{indikator}', [IndikatorController::class, 'destroy']);

                    // PERIODE

                    Route::post('/periode', [PeriodeController::class, 'store']);
                    Route::put('/periode/{id}', [PeriodeController::class, 'update']);
                    Route::delete('/periode/{id}', [PeriodeController::class, 'destroy']);

                    // MASTER SATUAN

                    Route::post('/satuan', [SatuanController::class, 'store']);
                    Route::put('/satuan/{satuan}', [SatuanController::class, 'update']);
                    Route::patch('/satuan/{satuan}', [SatuanController::class, 'update']);
                    Route::delete('/satuan/{satuan}', [SatuanController::class, 'destroy']);
                });

            // ADMIN BIDANG

            Route::middleware('role:admin_bidang')
                ->prefix('admin-bidang')
                ->group(function () {

                    Route::post('/realisasi', [RealisasiController::class, 'store']);
                    Route::put('/realisasi/{realisasi}', [RealisasiController::class, 'update']);
                });

            // TARGET KINERJA

            Route::middleware('role:super_admin,admin_bidang')->group(function () {

                Route::get('/target-kinerja', [TargetKinerjaController::class, 'index']);
                Route::get('/target-kinerja/{target_kinerja}', [TargetKinerjaController::class, 'show']);
            });

            // PENGELOLAAN TARGET KINERJA KHUSUS SUPER ADMIN

            Route::middleware('role:super_admin')->group(function () {

                Route::post('/target-kinerja', [TargetKinerjaController::class, 'store']);

                Route::put('/target-kinerja/{target_kinerja}', [TargetKinerjaController::class, 'update']);

                Route::patch('/target-kinerja/{target_kinerja}/status', [TargetKinerjaController::class, 'ubahStatus']);

                Route::delete('/target-kinerja/{target_kinerja}', [TargetKinerjaController::class, 'destroy']);
            });

            // REALISASI

            Route::middleware('role:super_admin,admin_bidang')->group(function () {

                Route::get('/realisasi', [RealisasiController::class, 'index']);
                Route::get('/realisasi/{realisasi}', [RealisasiController::class, 'show']);
            });
        });
    });
});