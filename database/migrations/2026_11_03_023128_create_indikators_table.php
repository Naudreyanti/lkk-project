<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('indikators', function (Blueprint $table) {
            $table->uuid('id_indikator')->primary();
            $table->uuid('id_sub_kegiatan');

            $table->string('kode_indikator');
            $table->string('nama_indikator');
            $table->text('deskripsi')->nullable();
            $table->string('satuan');

            $table->enum('jenis_indikator', [
                'Struktural',
                'Fungsional',
            ]);

            $table->text('output')->nullable();
            $table->string('penanggung_jawab')->nullable();

            $table->timestamps();

            $table->foreign('id_sub_kegiatan')
                ->references('id_sub_kegiatan')
                ->on('sub_kegiatans')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('indikators');
    }
};