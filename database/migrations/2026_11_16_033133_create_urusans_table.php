<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('urusans', function (Blueprint $table) {
            $table->uuid('id_urusan')->primary();
            $table->string('kode_urusan', 100)->unique();
            $table->string('nama_urusan');
            $table->text('deskripsi')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('urusans');
    }
};