<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->uuid('id_urusan')
                ->nullable()
                ->after('id_program');

            $table->foreign('id_urusan')
                ->references('id_urusan')
                ->on('urusans')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->dropForeign(['id_urusan']);
            $table->dropColumn('id_urusan');
        });
    }
};