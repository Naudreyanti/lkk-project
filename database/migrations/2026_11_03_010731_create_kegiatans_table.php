<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('kegiatans', function (Blueprint $table) {
            $table->uuid('id_kegiatan')->primary();

            $table->uuid('id_program');

            $table->string('kode_kegiatan');
            $table->string('nama_kegiatan');
            $table->text('deskripsi')->nullable();

            $table->enum('status', ['Aktif', 'Nonaktif'])
                ->default('Aktif');

            $table->timestamps();

            $table->foreign('id_program')
                ->references('id_program')
                ->on('programs')
                ->restrictOnDelete();

            $table->unique(
                ['kode_kegiatan', 'id_program'],
                'kegiatan_kode_program_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kegiatans');
    }
};
