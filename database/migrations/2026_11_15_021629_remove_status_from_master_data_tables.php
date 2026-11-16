<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menghapus kolom status dari seluruh tabel Master Data.
     */
    public function up(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        Schema::table('kegiatans', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        Schema::table('sub_kegiatans', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        Schema::table('indikators', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }

    /**
     * Mengembalikan kolom status jika migration di-rollback.
     */
    public function down(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->enum('status', ['Aktif', 'Nonaktif'])
                ->default('Aktif');
        });

        Schema::table('kegiatans', function (Blueprint $table) {
            $table->enum('status', ['Aktif', 'Nonaktif'])
                ->default('Aktif');
        });

        Schema::table('sub_kegiatans', function (Blueprint $table) {
            $table->enum('status', ['Aktif', 'Nonaktif'])
                ->default('Aktif');
        });

        Schema::table('indikators', function (Blueprint $table) {
            $table->enum('status', ['Aktif', 'Nonaktif'])
                ->default('Aktif');
        });
    }
};