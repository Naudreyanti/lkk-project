<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Models\AuditLog;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// MENGHAPUS AUDIT LOG YANG BERUSIA LEBIH DARI 1 TAHUN

Artisan::command('audit-log:bersihkan', function () {
    $batasWaktu = now()->subYear();

    $jumlahDihapus = AuditLog::query()
        ->where('waktu_aktivitas', '<', $batasWaktu)
        ->delete();

    $this->info("Berhasil menghapus {$jumlahDihapus} data Audit Log yang berusia lebih dari 1 tahun.");
})->purpose('Menghapus Audit Log yang berusia lebih dari 1 tahun');

// MENJALANKAN PEMBERSIHAN OTOMATIS SETIAP HARI

Schedule::command('audit-log:bersihkan')->daily();