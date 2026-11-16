<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('indikators', function (Blueprint $table) {
            $table->uuid('id_program')->nullable()->after('id_indikator');
            $table->uuid('id_kegiatan')->nullable()->after('id_program');

            $table->uuid('id_sub_kegiatan')->nullable()->change();
        });

        Schema::table('indikators', function (Blueprint $table) {
            $table->foreign('id_program', 'indikators_program_foreign')
                ->references('id_program')
                ->on('programs')
                ->restrictOnDelete();

            $table->foreign('id_kegiatan', 'indikators_kegiatan_foreign')
                ->references('id_kegiatan')
                ->on('kegiatans')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('indikators', function (Blueprint $table) {
            $table->dropForeign('indikators_program_foreign');
            $table->dropForeign('indikators_kegiatan_foreign');

            $table->dropColumn(['id_program', 'id_kegiatan']);
        });

        Schema::table('indikators', function (Blueprint $table) {
            $table->uuid('id_sub_kegiatan')->nullable(false)->change();
        });
    }
};