<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('target_kinerja', function (Blueprint $table) {
            $table->dropUnique(
                'target_kinerja_indikator_rekening_tahun_unique'
            );

            $table->unique(
                ['id_indikator', 'kode_rekening', 'tahun', 'bidang_id'],
                'target_kinerja_indikator_rekening_tahun_bidang_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('target_kinerja', function (Blueprint $table) {
            $table->dropUnique(
                'target_kinerja_indikator_rekening_tahun_bidang_unique'
            );

            $table->unique(
                ['id_indikator', 'kode_rekening', 'tahun'],
                'target_kinerja_indikator_rekening_tahun_unique'
            );
        });
    }
};