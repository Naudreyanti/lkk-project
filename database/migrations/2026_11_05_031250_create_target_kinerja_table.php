<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('target_kinerja', function (Blueprint $table) {
            $table->uuid('id_target_kinerja')->primary();

            $table->foreignUuid('id_indikator')
                ->constrained('indikators', 'id_indikator')
                ->restrictOnDelete();

            $table->string('kode_rekening', 100);
            $table->decimal('target_volume', 18, 2);
            $table->decimal('target_anggaran', 18, 2);

            $table->enum('status', ['Terbuka', 'Terkunci'])
                ->default('Terbuka');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('target_kinerja');
    }
};