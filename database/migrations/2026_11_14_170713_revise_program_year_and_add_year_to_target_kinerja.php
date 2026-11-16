<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tambahkan index terpisah untuk foreign key id_indikator.
        Schema::table('target_kinerja', function (Blueprint $table) {
            $table->index('id_indikator', 'target_kinerja_id_indikator_index');
        });

        // Ganti unique index lama dengan unique index yang menyertakan tahun.
        Schema::table('target_kinerja', function (Blueprint $table) {
            $table->dropUnique('target_kinerja_indikator_rekening_unique');

            $table->unique(
                ['id_indikator', 'kode_rekening', 'tahun'],
                'target_kinerja_indikator_rekening_tahun_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('target_kinerja', function (Blueprint $table) {
            $table->dropUnique(
                'target_kinerja_indikator_rekening_tahun_unique'
            );

            $table->unique(
                ['id_indikator', 'kode_rekening'],
                'target_kinerja_indikator_rekening_unique'
            );

            $table->dropIndex('target_kinerja_id_indikator_index');
        });
    }
};