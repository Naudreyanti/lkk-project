<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("
            ALTER TABLE periodes
            MODIFY status ENUM('Terbuka', 'Terkunci')
            NOT NULL DEFAULT 'Terkunci'
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("
            ALTER TABLE periodes
            MODIFY status ENUM('Terbuka', 'Tertutup', 'Terkunci')
            NOT NULL DEFAULT 'Terbuka'
        ");
    }
};