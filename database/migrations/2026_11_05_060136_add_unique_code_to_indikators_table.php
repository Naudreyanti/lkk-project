<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('indikators', function (Blueprint $table) {
            $table->unique(
                ['id_sub_kegiatan', 'kode_indikator'],
                'indikator_sub_kegiatan_kode_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('indikators', function (Blueprint $table) {
            $table->dropUnique(
                'indikator_sub_kegiatan_kode_unique'
            );
        });
    }
};