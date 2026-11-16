<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programs', function (Blueprint $table) {
            $table->uuid('id_program')->primary();

            $table->foreignId('id_bidang')
                ->constrained('bidangs')
                ->restrictOnDelete();

            $table->string('kode_program');
            $table->string('nama_program');
            $table->text('deskripsi')->nullable();
            $table->unsignedInteger('tahun');
            $table->enum('status', ['Aktif', 'Nonaktif'])
                ->default('Aktif');

            $table->timestamps();

            $table->unique(
                ['kode_program', 'tahun', 'id_bidang'],
                'program_kode_tahun_bidang_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('programs');
    }
};
