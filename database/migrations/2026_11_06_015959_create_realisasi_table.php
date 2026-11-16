<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('realisasi', function (Blueprint $table) {
            $table->uuid('id_realisasi')->primary();

            $table->foreignUuid('id_target_kinerja')
                ->constrained('target_kinerja', 'id_target_kinerja')
                ->restrictOnDelete();

            $table->foreignUuid('id_periode')
                ->constrained('periodes', 'id_periode')
                ->restrictOnDelete();

            $table->foreignId('id_penginput')
                ->constrained('users')
                ->restrictOnDelete();

            $table->decimal('realisasi_volume', 18, 2)->default(0);

            $table->timestamps();

            $table->unique(
                ['id_target_kinerja', 'id_periode'],
                'realisasi_target_periode_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('realisasi');
    }
};