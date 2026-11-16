<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menghapus kode_indikator dan unique index-nya.
     */
    public function up(): void
    {
        // Membuat index pengganti untuk Foreign Key.
        Schema::table('indikators', function (Blueprint $table) {
            $table->index(
                'id_sub_kegiatan',
                'indikators_id_sub_kegiatan_index'
            );
        });

        // Menghapus unique index lama dan kolom kode_indikator.
        Schema::table('indikators', function (Blueprint $table) {
            $table->dropUnique(
                'indikator_sub_kegiatan_kode_unique'
            );

            $table->dropColumn('kode_indikator');
        });
    }

    /**
     * Mengembalikan kolom dan index jika rollback.
     */
    public function down(): void
    {
        Schema::table('indikators', function (Blueprint $table) {
            $table->string('kode_indikator')->nullable();
        });

        Schema::table('indikators', function (Blueprint $table) {
            $table->unique(
                ['id_sub_kegiatan', 'kode_indikator'],
                'indikator_sub_kegiatan_kode_unique'
            );

            $table->dropIndex(
                'indikators_id_sub_kegiatan_index'
            );
        });
    }
};