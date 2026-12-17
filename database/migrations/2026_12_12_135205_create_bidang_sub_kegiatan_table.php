<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bidang_sub_kegiatan', function (Blueprint $table) {
            $table->unsignedBigInteger('id_bidang');
            $table->char('id_sub_kegiatan', 36);

            $table->timestamps();

            $table->primary([
                'id_bidang',
                'id_sub_kegiatan',
            ]);

            $table->foreign('id_bidang')
                ->references('id')
                ->on('bidangs')
                ->restrictOnDelete();

            $table->foreign('id_sub_kegiatan')
                ->references('id_sub_kegiatan')
                ->on('sub_kegiatans')
                ->restrictOnDelete();
        });

        // Pertahankan alokasi yang sudah dapat diketahui
        // melalui Target Kinerja yang ada.
        $relasiLama = DB::table('target_kinerja as tk')
            ->join(
                'indikators as i',
                'tk.id_indikator',
                '=',
                'i.id_indikator'
            )
            ->whereNotNull('i.id_sub_kegiatan')
            ->select(
                'tk.bidang_id',
                'i.id_sub_kegiatan'
            )
            ->distinct()
            ->get();

        $sekarang = now();

        foreach ($relasiLama as $relasi) {
            DB::table('bidang_sub_kegiatan')->insertOrIgnore([
                'id_bidang' => $relasi->bidang_id,
                'id_sub_kegiatan' => $relasi->id_sub_kegiatan,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bidang_sub_kegiatan');
    }
};