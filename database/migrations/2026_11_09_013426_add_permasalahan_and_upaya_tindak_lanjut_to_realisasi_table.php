<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('realisasi', function (Blueprint $table) {
            $table->text('permasalahan')->nullable();
            $table->text('upaya_tindak_lanjut')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('realisasi', function (Blueprint $table) {
            $table->dropColumn([
                'permasalahan',
                'upaya_tindak_lanjut',
            ]);
        });
    }
};