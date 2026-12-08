<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Periode;
use App\Models\Urusan;
use Illuminate\Http\Request;

class BerandaController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'id_periode' => [
                'required',
                'uuid',
                'exists:periodes,id_periode',
            ],
        ], [
            'id_periode.required' => 'Periode wajib dipilih.',
            'id_periode.uuid' => 'ID Periode tidak valid.',
            'id_periode.exists' => 'Periode tidak ditemukan.',
        ]);

        $periode = Periode::findOrFail(
            $request->query('id_periode')
        );

        $urutkanTarget = function ($query) use ($periode) {
            $query->where('tahun', $periode->tahun)
                ->orderBy('kode_rekening');
        };

        $urusans = Urusan::with([
            'programs' => function ($query) {
                $query->orderBy('kode_program');
            },

            'programs.indikator.targetKinerjas' => $urutkanTarget,

            'programs.kegiatans' => function ($query) {
                $query->orderBy('kode_kegiatan');
            },

            'programs.kegiatans.indikator.targetKinerjas'
                => $urutkanTarget,

            'programs.kegiatans.subKegiatans' => function ($query) {
                $query->orderBy('kode_sub_kegiatan');
            },

            'programs.kegiatans.subKegiatans.indikator.targetKinerjas'
                => $urutkanTarget,

            'programs.indikator.targetKinerjas.satuan',
            'programs.kegiatans.indikator.targetKinerjas.satuan',
            'programs.kegiatans.subKegiatans.indikator.targetKinerjas.satuan',
        ])
        ->orderBy('kode_urusan')
        ->get();

        // Menghitung jumlah Program berdasarkan master data.
        // Tidak bergantung pada Target Kinerja atau Realisasi.
        $jumlahProgram = $urusans->sum(function ($urusan) {
            return $urusan->programs->count();
        });

        // Menghitung jumlah Sub Kegiatan berdasarkan master data.
        // Tidak bergantung pada Target Kinerja atau Realisasi.
        $jumlahSubKegiatan = $urusans->sum(function ($urusan) {
            return $urusan->programs->sum(function ($program) {
                return $program->kegiatans->sum(function ($kegiatan) {
                    return $kegiatan->subKegiatans->count();
                });
            });
        });

        $data = $urusans->map(function ($urusan) {
            $totalUrusan = 0;

            $programs = $urusan->programs->map(
                function ($program) use (&$totalUrusan) {
                    $totalProgram = 0;

                    $targetProgram = $program->indikator
                        ? $program->indikator->targetKinerjas->first()
                        : null;

                    $kegiatans = $program->kegiatans->map(
                        function ($kegiatan) use (&$totalProgram) {
                            $totalKegiatan = 0;

                            $targetKegiatan = $kegiatan->indikator
                                ? $kegiatan->indikator->targetKinerjas->first()
                                : null;

                            $subKegiatans = $kegiatan->subKegiatans->map(
                                function ($subKegiatan) use (&$totalKegiatan) {
                                    $targets = $subKegiatan->indikator
                                        ? $subKegiatan->indikator->targetKinerjas
                                        : collect();

                                    $targetAnggaran = (float) $targets
                                        ->sum('target_anggaran');

                                    $targetKinerja = $targets->first();

                                    $totalKegiatan += $targetAnggaran;

                                    return [
                                        'id_sub_kegiatan' =>
                                            $subKegiatan->id_sub_kegiatan,

                                        'kode_sub_kegiatan' =>
                                            $subKegiatan->kode_sub_kegiatan,

                                        'nama_sub_kegiatan' =>
                                            $subKegiatan->nama_sub_kegiatan,

                                        'nama_indikator' =>
                                            $subKegiatan->indikator?->nama_indikator,

                                        'target_volume' =>
                                            $targetKinerja
                                                ? (float) $targetKinerja->target_volume
                                                : null,

                                        'id_satuan' =>
                                            $targetKinerja?->id_satuan,

                                        'nama_satuan' =>
                                            $targetKinerja?->satuan?->nama_satuan,

                                        'target_anggaran' =>
                                            round($targetAnggaran, 2),
                                    ];
                                }
                            );

                            $totalProgram += $totalKegiatan;

                            return [
                                'id_kegiatan' =>
                                    $kegiatan->id_kegiatan,

                                'kode_kegiatan' =>
                                    $kegiatan->kode_kegiatan,

                                'nama_kegiatan' =>
                                    $kegiatan->nama_kegiatan,

                                'nama_indikator' =>
                                    $kegiatan->indikator?->nama_indikator,

                                'target_volume' =>
                                    $targetKegiatan
                                        ? (float) $targetKegiatan->target_volume
                                        : null,

                                'id_satuan' =>
                                    $targetKegiatan?->id_satuan,

                                'nama_satuan' =>
                                    $targetKegiatan?->satuan?->nama_satuan,

                                'target_anggaran' =>
                                    round($totalKegiatan, 2),

                                'sub_kegiatans' => $subKegiatans,
                            ];
                        }
                    );

                    $totalUrusan += $totalProgram;

                    return [
                        'id_program' =>
                            $program->id_program,

                        'kode_program' =>
                            $program->kode_program,

                        'nama_program' =>
                            $program->nama_program,

                        'nama_indikator' =>
                            $program->indikator?->nama_indikator,

                        'target_volume' =>
                            $targetProgram
                                ? (float) $targetProgram->target_volume
                                : null,

                        'id_satuan' =>
                            $targetProgram?->id_satuan,

                        'nama_satuan' =>
                            $targetProgram?->satuan?->nama_satuan,

                        'target_anggaran' =>
                            round($totalProgram, 2),

                        'kegiatans' => $kegiatans,
                    ];
                }
            );

            return [
                'id_urusan' =>
                    $urusan->id_urusan,

                'kode_urusan' =>
                    $urusan->kode_urusan,

                'nama_urusan' =>
                    $urusan->nama_urusan,

                'target_anggaran' =>
                    round($totalUrusan, 2),

                'programs' => $programs,
            ];
        });

        // Grand Total = jumlah seluruh Anggaran Program.
        $grandTotal = (float) $data->sum(function ($urusan) {
            return collect($urusan['programs'])
                ->sum('target_anggaran');
        });

        return response()->json([
            'message' => 'Data kinerja dan anggaran Beranda berhasil ditampilkan.',

            'periode' => [
                'id_periode' => $periode->id_periode,
                'nama_periode' => $periode->nama_periode,
                'bulan' => $periode->bulan,
                'tahun' => $periode->tahun,
            ],

            // Jumlah master data Program dan Sub Kegiatan.
            'jumlah_program' => $jumlahProgram,
            'jumlah_sub_kegiatan' => $jumlahSubKegiatan,

            'data' => $data,

            'grand_total_target_anggaran' => round($grandTotal, 2),
        ]);
    }
}