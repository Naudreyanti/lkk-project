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
                'id_program',
                'indikators_id_program_unique'
            );

            $table->unique(
                'id_kegiatan',
                'indikators_id_kegiatan_unique'
            );

            $table->unique(
                'id_sub_kegiatan',
                'indikators_id_sub_kegiatan_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('indikators', function (Blueprint $table) {
            $table->dropUnique('indikators_id_program_unique');
            $table->dropUnique('indikators_id_kegiatan_unique');
            $table->dropUnique('indikators_id_sub_kegiatan_unique');
        });
    }
};