<?php

use Illuminate\Support\Facades\Route;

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
use App\Http\Controllers\Api\SatuanController;
use App\Http\Controllers\Api\TargetKinerjaController;
use App\Http\Controllers\Api\RealisasiController;
use App\Http\Controllers\Api\PeriodeController;
use App\Http\Controllers\Api\RealisasiTargetBulananController;
use App\Http\Controllers\Api\RealisasiAnggaranController;
use App\Http\Controllers\Api\CapaianAnggaranController;
use App\Http\Controllers\Api\CapaianOutcomeController;
use App\Http\Controllers\Api\RealisasiKoefisienController;
use App\Http\Controllers\Api\RataRataCapaianController;
use App\Http\Controllers\Api\LaporanLkkController;
use App\Http\Controllers\Api\MasterDataPreviewController;
use App\Http\Controllers\Api\BerandaController;
use App\Http\Controllers\Api\BidangSubKegiatanController;
use App\Http\Controllers\Api\BerandaAdminBidangController;

// AUTH
Route::post('/login', [AuthController::class, 'login']);
Route::post('/ganti-password', [AuthController::class, 'gantiPassword'])
    ->middleware('auth:sanctum');

Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);

// AUTHENTICATED
Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // EDIT PROFIL
    Route::put('/me', [AuthController::class, 'updateProfile']);

    // REALISASI TARGET BULANAN
    Route::get('/admin-bidang/realisasi-target-bulanan', [
        RealisasiTargetBulananController::class,
        'index'
    ]);

    // MASTER DATA
    Route::get('/bidang', [BidangController::class, 'index']);

    Route::get('/urusan', [UrusanController::class, 'index']);
    Route::get('/program', [ProgramController::class, 'index']);
    Route::get('/kegiatan', [KegiatanController::class, 'index']);
    Route::get('/sub-kegiatan', [SubKegiatanController::class, 'index']);
    Route::get('/indikator', [IndikatorController::class, 'index']);
    Route::get('/satuan', [SatuanController::class, 'index']);

    // SUPER ADMIN
    Route::middleware('role:super_admin')->prefix('super-admin')->group(function () {

        // BERANDA SUPER ADMIN
        Route::get('/beranda', [BerandaController::class, 'index']);

        // ADMIN BIDANG
        Route::get('/admin-bidang', [AdminBidangController::class, 'index']);
        Route::post('/admin-bidang', [AdminBidangController::class, 'store']);
        Route::put('/admin-bidang/{id}', [AdminBidangController::class, 'update']);
        Route::post('/admin-bidang/{id}/reset-password', [AdminBidangController::class, 'resetPassword']);
        Route::post('/admin-bidang/{id}/aktifkan', [AdminBidangController::class, 'aktifkan']);
        Route::post('/admin-bidang/{id}/nonaktifkan', [AdminBidangController::class, 'nonaktifkan']);
        Route::delete('/admin-bidang/{id}', [AdminBidangController::class, 'destroy']);

        // MASTER DATA
        Route::post('/urusan', [UrusanController::class, 'store']);
        Route::put('/urusan/{id}', [UrusanController::class, 'update']);
        Route::delete('/urusan/{id}', [UrusanController::class, 'destroy']);

        Route::post('/program', [ProgramController::class, 'store']);
        Route::put('/program/{id}', [ProgramController::class, 'update']);
        Route::delete('/program/{id}', [ProgramController::class, 'destroy']);

        Route::post('/kegiatan', [KegiatanController::class, 'store']);
        Route::put('/kegiatan/{id}', [KegiatanController::class, 'update']);
        Route::delete('/kegiatan/{id}', [KegiatanController::class, 'destroy']);

        Route::post('/sub-kegiatan', [SubKegiatanController::class, 'store']);
        Route::put('/sub-kegiatan/{id}', [SubKegiatanController::class, 'update']);
        Route::delete('/sub-kegiatan/{id}', [SubKegiatanController::class, 'destroy']);

        Route::post('/indikator', [IndikatorController::class, 'store']);
        Route::put('/indikator/{id}', [IndikatorController::class, 'update']);
        Route::delete('/indikator/{id}', [IndikatorController::class, 'destroy']);

        Route::post('/satuan', [SatuanController::class, 'store']);
        Route::put('/satuan/{satuan}', [SatuanController::class, 'update']);
        Route::delete('/satuan/{satuan}', [SatuanController::class, 'destroy']);

        // ALOKASI SUB KEGIATAN PER BIDANG
        Route::get('/bidang/{id}/sub-kegiatan', [
            BidangSubKegiatanController::class,
            'index'
        ]);

        Route::put('/bidang/{id}/sub-kegiatan', [
            BidangSubKegiatanController::class,
            'update'
        ]);

        // PREVIEW LKK MASTER DATA
        Route::get('/master-data/preview-lkk', [
            MasterDataPreviewController::class,
            'index'
        ]);

        // TARGET KINERJA
        Route::get('/target-kinerja', [TargetKinerjaController::class, 'index']);
        Route::get('/target-kinerja/{target_kinerja}', [TargetKinerjaController::class, 'show']);
        Route::post('/target-kinerja', [TargetKinerjaController::class, 'store']);
        Route::put('/target-kinerja/{target_kinerja}', [TargetKinerjaController::class, 'update']);
        Route::patch('/target-kinerja/{target_kinerja}/status', [TargetKinerjaController::class, 'ubahStatus']);
        Route::delete('/target-kinerja/{target_kinerja}', [TargetKinerjaController::class, 'destroy']);

        // REALISASI KINERJA
        Route::get('/realisasi', [RealisasiController::class, 'index']);

        // REALISASI ANGGARAN
        Route::get('/realisasi-anggaran', [RealisasiAnggaranController::class, 'index']);
        Route::get('/realisasi-anggaran/kegiatan', [RealisasiAnggaranController::class, 'kegiatan']);
        Route::get('/realisasi-anggaran/program', [RealisasiAnggaranController::class, 'program']);
        Route::get('/realisasi-anggaran/urusan', [RealisasiAnggaranController::class, 'urusan']);
        Route::get('/realisasi-anggaran/total', [RealisasiAnggaranController::class, 'total']);
        Route::put('/realisasi-anggaran/{target_kinerja}', [RealisasiAnggaranController::class, 'update']);

        // CAPAIAN KINERJA ANGGARAN/KEUANGAN
        Route::get('/capaian-anggaran', [CapaianAnggaranController::class, 'index']);
        Route::get('/capaian-anggaran/kegiatan', [CapaianAnggaranController::class, 'kegiatan']);
        Route::get('/capaian-anggaran/program', [CapaianAnggaranController::class, 'program']);
        Route::get('/capaian-anggaran/urusan', [CapaianAnggaranController::class, 'urusan']);
        Route::get('/capaian-anggaran/total', [CapaianAnggaranController::class, 'total']);

        // CAPAIAN KINERJA OUTCOME/OUTPUT
        Route::get('/capaian-outcome', [CapaianOutcomeController::class, 'index']);
        Route::get('/capaian-outcome/kegiatan', [CapaianOutcomeController::class, 'kegiatan']);
        Route::get('/capaian-outcome/program', [CapaianOutcomeController::class, 'program']);
        Route::get('/capaian-outcome/urusan', [CapaianOutcomeController::class, 'urusan']);
        Route::get('/capaian-outcome/total', [CapaianOutcomeController::class, 'total']);

        // REALISASI KOEFISIEN/VOLUME
        Route::get('/realisasi-koefisien', [RealisasiKoefisienController::class, 'index']);
        Route::get('/realisasi-koefisien/kegiatan', [RealisasiKoefisienController::class, 'kegiatan']);
        Route::get('/realisasi-koefisien/program', [RealisasiKoefisienController::class, 'program']);
        Route::get('/realisasi-koefisien/total', [RealisasiKoefisienController::class, 'total']);

        // RATA-RATA CAPAIAN KINERJA
        Route::get('/rata-rata-capaian', [RataRataCapaianController::class, 'index']);

        // REKAPITULASI LAPORAN LKK
        Route::get('/laporan-lkk', [LaporanLkkController::class, 'index']);
        Route::get('/laporan-lkk/pdf', [LaporanLkkController::class, 'pdf']);
        Route::get('/laporan-lkk/excel', [LaporanLkkController::class, 'excel']);

        // PERIODE
        Route::get('/periode', [PeriodeController::class, 'index']);
        Route::get('/periode/{id}', [PeriodeController::class, 'show']);
        Route::put('/periode/{id}', [PeriodeController::class, 'update']);
        Route::patch('/periode/{id}', [PeriodeController::class, 'update']);
    });

    // ADMIN BIDANG
    Route::middleware(['role:admin_bidang', 'akun.aktif'])
        ->prefix('admin-bidang')
        ->group(function () {

            // BERANDA ADMIN BIDANG
            Route::get('/beranda', [BerandaAdminBidangController::class, 'index']);

            // TARGET KINERJA
            Route::get('/target-kinerja', [TargetKinerjaController::class, 'index']);
            Route::get('/target-kinerja/{target_kinerja}', [TargetKinerjaController::class, 'show']);

            // REALISASI KINERJA
            Route::get('/realisasi', [RealisasiController::class, 'index']);
            Route::post('/realisasi', [RealisasiController::class, 'store']);
            Route::put('/realisasi/{realisasi}', [RealisasiController::class, 'update']);

            // PERIODE
            Route::get('/periode', [PeriodeController::class, 'index']);
        });

    // AUDIT LOG - KHUSUS SUPER ADMIN
    Route::get('/audit-log', [AuditLogController::class, 'index'])
        ->middleware('role:super_admin');
});