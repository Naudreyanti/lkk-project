<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Buat tabel pivot Bidang-Program.
        Schema::create('bidang_program', function (Blueprint $table) {
            $table->unsignedBigInteger('id_bidang');
            $table->char('id_program', 36);

            $table->timestamps();

            $table->primary(['id_bidang', 'id_program']);

            $table->foreign('id_bidang')
                ->references('id')
                ->on('bidangs')
                ->restrictOnDelete();

            $table->foreign('id_program')
                ->references('id_program')
                ->on('programs')
                ->restrictOnDelete();
        });

        // 2. Salin seluruh relasi lama ke tabel pivot.
        $programs = DB::table('programs')
            ->select('id_bidang', 'id_program')
            ->get();

        $now = now();

        foreach ($programs as $program) {
            DB::table('bidang_program')->insert([
                'id_bidang' => $program->id_bidang,
                'id_program' => $program->id_program,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // 3. Tambahkan unique kode_program secara global.
        Schema::table('programs', function (Blueprint $table) {
            $table->unique(
                'kode_program',
                'programs_kode_program_unique'
            );
        });

        // 4. Hapus foreign key dan unique index lama.
        Schema::table('programs', function (Blueprint $table) {
            $table->dropForeign('programs_id_bidang_foreign');
            $table->dropUnique('program_kode_bidang_unique');
        });

        // 5. Hapus kolom id_bidang dari programs.
        Schema::table('programs', function (Blueprint $table) {
            $table->dropColumn('id_bidang');
        });
    }

    public function down(): void
    {
        // Rollback hanya aman jika setiap Program memiliki
        // tepat satu Bidang.
        $invalidPrograms = DB::table('programs as p')
            ->leftJoin(
                'bidang_program as bp',
                'p.id_program',
                '=',
                'bp.id_program'
            )
            ->select('p.id_program')
            ->groupBy('p.id_program')
            ->havingRaw('COUNT(bp.id_bidang) != 1')
            ->exists();

        if ($invalidPrograms) {
            throw new \RuntimeException(
                'Rollback dibatalkan: terdapat Program yang tidak memiliki tepat satu Bidang. '
                . 'Relasi many-to-many tidak dapat dikembalikan ke struktur lama dengan aman.'
            );
        }

        // 1. Hapus unique kode_program global.
        Schema::table('programs', function (Blueprint $table) {
            $table->dropUnique('programs_kode_program_unique');
        });

        // 2. Kembalikan kolom id_bidang.
        Schema::table('programs', function (Blueprint $table) {
            $table->unsignedBigInteger('id_bidang')->nullable();
        });

        // 3. Salin relasi pivot kembali ke programs.
        $relations = DB::table('bidang_program')->get();

        foreach ($relations as $relation) {
            DB::table('programs')
                ->where('id_program', $relation->id_program)
                ->update([
                    'id_bidang' => $relation->id_bidang,
                ]);
        }

        // 4. Pastikan tidak ada Program tanpa Bidang.
        $missingBidang = DB::table('programs')
            ->whereNull('id_bidang')
            ->exists();

        if ($missingBidang) {
            throw new \RuntimeException(
                'Rollback dibatalkan: terdapat Program tanpa relasi Bidang.'
            );
        }

        // 5. Kembalikan constraint lama.
        Schema::table('programs', function (Blueprint $table) {
            $table->unsignedBigInteger('id_bidang')
                ->nullable(false)
                ->change();

            $table->foreign('id_bidang')
                ->references('id')
                ->on('bidangs')
                ->restrictOnDelete();

            $table->unique(
                ['kode_program', 'id_bidang'],
                'program_kode_bidang_unique'
            );
        });

        // 6. Hapus pivot setelah relasi dikembalikan.
        Schema::dropIfExists('bidang_program');
    }
};