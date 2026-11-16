<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sub_kegiatans', function (Blueprint $table) {
            $table->uuid('id_sub_kegiatan')->primary();
            $table->uuid('id_kegiatan');

            $table->string('kode_sub_kegiatan');
            $table->string('nama_sub_kegiatan');
            $table->text('deskripsi')->nullable();

            $table->enum('status', ['Aktif', 'Nonaktif'])
                ->default('Aktif');

            $table->timestamps();

            $table->foreign('id_kegiatan')
                ->references('id_kegiatan')
                ->on('kegiatans')
                ->restrictOnDelete();

            $table->unique(
                ['kode_sub_kegiatan', 'id_kegiatan'],
                'sub_kegiatan_kode_kegiatan_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sub_kegiatans');
    }
};