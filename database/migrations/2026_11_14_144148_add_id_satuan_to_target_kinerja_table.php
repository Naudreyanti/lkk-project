<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // Tambahkan relasi Satuan ke Target Kinerja.
        Schema::table('target_kinerja', function (Blueprint $table) {
            $table->foreignUuid('id_satuan')
                ->nullable()
                ->after('id_indikator')
                ->constrained('satuans', 'id_satuan')
                ->restrictOnDelete();
        });

        // Ambil satuan lama dari tabel Indikator.
        $satuanLama = DB::table('indikators')
            ->whereNotNull('satuan')
            ->whereRaw("TRIM(satuan) != ''")
            ->selectRaw('DISTINCT TRIM(satuan) as nama_satuan')
            ->get();

        // Masukkan satuan lama ke Master Satuan tanpa duplikasi.
        foreach ($satuanLama as $item) {
            DB::table('satuans')->insertOrIgnore([
                'id_satuan' => (string) Str::uuid(),
                'nama_satuan' => $item->nama_satuan,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Hubungkan Target Kinerja lama dengan Master Satuan.
        DB::statement("
            UPDATE target_kinerja tk
            INNER JOIN indikators i
                ON i.id_indikator = tk.id_indikator
            INNER JOIN satuans s
                ON s.nama_satuan = TRIM(i.satuan)
            SET tk.id_satuan = s.id_satuan
        ");
    }

    public function down(): void
    {
        Schema::table('target_kinerja', function (Blueprint $table) {
            $table->dropForeign(['id_satuan']);
            $table->dropColumn('id_satuan');
        });
    }
};