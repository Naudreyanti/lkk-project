<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Periode;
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

        $requestLaporan = Request::create(
            '/api/super-admin/laporan-lkk',
            'GET',
            [
                'tahun' => $periode->tahun,
                'bulan' => $periode->bulan,
            ]
        );

        $responseLaporan = app(LaporanLkkController::class)
            ->index($requestLaporan);

        $hasilLaporan = $responseLaporan->getData(true);

        $laporan = $hasilLaporan['data'] ?? [];

        $barisLaporan = $laporan['baris'] ?? [];

        $data = [];

        $urusanAktif = null;
        $programAktif = null;
        $kegiatanAktif = null;

        foreach ($barisLaporan as $baris) {
            $tingkat = $baris['tingkat'] ?? null;

            /*
             * Baris Urusan.
             */
            if ($tingkat === 'urusan') {
                $urusanAktif = [
                    'id_urusan' => $baris['id'],
                    'kode_urusan' => $baris['kode'],
                    'nama_urusan' => $baris['nama'],
                    'target_anggaran' => (float) (
                        $baris['target_anggaran'] ?? 0
                    ),
                    'programs' => [],
                ];

                $data[] = $urusanAktif;

                $urusanIndex = count($data) - 1;

                $programAktif = null;
                $kegiatanAktif = null;

                continue;
            }

            /*
             * Baris Program.
             */
            if ($tingkat === 'program') {
                if ($urusanAktif === null) {
                    continue;
                }

                $programAktif = [
                    'id_program' => $baris['id'],
                    'kode_program' => $baris['kode'],
                    'nama_program' => $baris['nama'],
                    'nama_indikator' => $baris['indikator'] ?? null,
                    'target_volume' => is_numeric(
                        $baris['target_volume'] ?? null
                    )
                        ? (float) $baris['target_volume']
                        : null,
                    'id_satuan' => null,
                    'nama_satuan' => $baris['satuan'] ?? null,
                    'target_anggaran' => round(
                        (float) ($baris['target_anggaran'] ?? 0),
                        2
                    ),
                    'kegiatans' => [],
                ];

                $data[$urusanIndex]['programs'][] = $programAktif;

                $programIndex = count(
                    $data[$urusanIndex]['programs']
                ) - 1;

                $kegiatanAktif = null;

                continue;
            }

            /*
             * Baris Kegiatan.
             */
            if ($tingkat === 'kegiatan') {
                if (
                    $urusanAktif === null ||
                    $programAktif === null
                ) {
                    continue;
                }

                $kegiatanAktif = [
                    'id_kegiatan' => $baris['id'],
                    'kode_kegiatan' => $baris['kode'],
                    'nama_kegiatan' => $baris['nama'],
                    'nama_indikator' => $baris['indikator'] ?? null,
                    'target_volume' => is_numeric(
                        $baris['target_volume'] ?? null
                    )
                        ? (float) $baris['target_volume']
                        : null,
                    'id_satuan' => null,
                    'nama_satuan' => $baris['satuan'] ?? null,
                    'target_anggaran' => round(
                        (float) ($baris['target_anggaran'] ?? 0),
                        2
                    ),
                    'sub_kegiatans' => [],
                ];

                $data[$urusanIndex]['programs'][$programIndex]
                    ['kegiatans'][] = $kegiatanAktif;

                $kegiatanIndex = count(
                    $data[$urusanIndex]['programs'][$programIndex]
                        ['kegiatans']
                ) - 1;

                continue;
            }

            /*
             * Baris Sub Kegiatan.
             */
            if ($tingkat === 'sub_kegiatan') {
                if (
                    $urusanAktif === null ||
                    $programAktif === null ||
                    $kegiatanAktif === null
                ) {
                    continue;
                }

                $subKegiatan = [
                    'id_sub_kegiatan' => $baris['id'],
                    'kode_sub_kegiatan' => $baris['kode'],
                    'nama_sub_kegiatan' => $baris['nama'],
                    'nama_indikator' => $baris['indikator'] ?? null,
                    'target_volume' => is_numeric(
                        $baris['target_volume'] ?? null
                    )
                        ? (float) $baris['target_volume']
                        : null,
                    'id_satuan' => null,
                    'nama_satuan' => $baris['satuan'] ?? null,
                    'target_anggaran' => round(
                        (float) ($baris['target_anggaran'] ?? 0),
                        2
                    ),
                ];

                $data[$urusanIndex]['programs'][$programIndex]
                    ['kegiatans'][$kegiatanIndex]
                    ['sub_kegiatans'][] = $subKegiatan;
            }
        }

        /*
         * Mengambil total anggaran dari baris total Preview LKK.
         */
        $barisTotal = collect($barisLaporan)->firstWhere(
            'tingkat',
            'total'
        );

        $grandTotal = (float) (
            $barisTotal['target_anggaran'] ?? 0
        );

        return response()->json([
            'message' => 'Data kinerja dan anggaran Beranda berhasil ditampilkan.',

            'periode' => [
                'id_periode' => $periode->id_periode,
                'nama_periode' => $periode->nama_periode,
                'bulan' => $periode->bulan,
                'tahun' => $periode->tahun,
            ],

            'jumlah_program' => (int) (
                $laporan['jumlah_program'] ?? 0
            ),

            'jumlah_sub_kegiatan' => (int) (
                $laporan['jumlah_sub_kegiatan'] ?? 0
            ),

            'data' => $data,

            'grand_total_target_anggaran' => round(
                $grandTotal,
                2
            ),
        ]);
    }
}