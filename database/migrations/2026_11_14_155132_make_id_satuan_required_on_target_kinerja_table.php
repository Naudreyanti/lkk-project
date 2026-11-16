<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('target_kinerja', function (Blueprint $table) {
            $table->uuid('id_satuan')
                ->nullable(false)
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('target_kinerja', function (Blueprint $table) {
            $table->uuid('id_satuan')
                ->nullable()
                ->change();
        });
    }
};