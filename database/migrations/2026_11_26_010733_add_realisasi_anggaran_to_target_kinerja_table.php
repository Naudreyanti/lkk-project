<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('target_kinerja', function (Blueprint $table) {
            $table->decimal('realisasi_anggaran', 18, 2)
                ->default(0)
                ->after('target_anggaran');
        });
    }

    public function down(): void
    {
        Schema::table('target_kinerja', function (Blueprint $table) {
            $table->dropColumn('realisasi_anggaran');
        });
    }
};