<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('target_kinerja', function (Blueprint $table) {
            $table->unsignedBigInteger('bidang_id')
                ->after('id_target_kinerja');

            $table->foreign('bidang_id')
                ->references('id')
                ->on('bidangs')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('target_kinerja', function (Blueprint $table) {
            $table->dropForeign(['bidang_id']);
            $table->dropColumn('bidang_id');
        });
    }
};