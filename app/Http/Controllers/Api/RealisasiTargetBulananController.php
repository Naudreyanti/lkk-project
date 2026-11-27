<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TargetKinerja;
use Illuminate\Http\Request;

class RealisasiTargetBulananController extends Controller
{

    private const BULAN = [
        1 => 'januari',
        2 => 'februari',
        3 => 'maret',
        4 => 'april',
        5 => 'mei',
        6 => 'juni',
        7 => 'juli',
        8 => 'agustus',
        9 => 'september',
        10 => 'oktober',
        11 => 'november',
        12 => 'desember',
    ];

    public function index(Request $request)
    {
        $user = $request->user();

        if (
            !$user ||
            !in_array($user->role, ['super_admin', 'admin_bidang'], true)
        ) {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk mengakses Realisasi Target Bulanan.',
            ], 403);
        }

        $validated = $request->validate([
            'tahun' => [
                'required',
                'integer',
                'min:2000',
                'max:2100',
            ],

            'bidang_id' => [
                'sometimes',
                'nullable',
                'integer',
                'exists:bidangs,id',
            ],
        ], [
            'tahun.required' => 'Tahun wajib dipilih.',
            'tahun.integer' => 'Tahun harus berupa angka.',
            'tahun.min' => 'Tahun minimal 2000.',
            'tahun.max' => 'Tahun maksimal 2100.',
            'bidang_id.integer' => 'Format ID Bidang tidak valid.',
            'bidang_id.exists' => 'Bidang yang dipilih tidak ditemukan.',
        ]);

        $tahun = (int) $validated['tahun'];

        $query = TargetKinerja::query()
            ->with([
                'indikator.subKegiatan.kegiatan.program.urusan',
                'satuan',
                'bidang',
                'realisasi' => function ($query) use ($tahun) {
                    $query
                        ->whereHas('periode', function ($periode) use ($tahun) {
                            $periode->where('tahun', $tahun);
                        })
                        ->with('periode');
                },
            ])
            ->where('tahun', $tahun)

            // Hanya mengambil Target Kinerja tingkat Sub Kegiatan.
            ->whereHas('indikator.subKegiatan');

        /*
         * Admin Bidang hanya dapat melihat data
         * milik Bidangnya sendiri.
         *
         * Data Realisasi tetap diambil dari seluruh
         * penginput dalam Bidang tersebut.
         */
        if ($user->role === 'admin_bidang') {
            if (!$user->bidang_id) {
                return response()->json([
                    'message' => 'Akun Admin Bidang belum memiliki bidang.',
                    'tahun' => $tahun,
                    'data' => [],
                ]);
            }

            $query->where('bidang_id', $user->bidang_id);
        }

        /*
         * Super Admin dapat memilih satu Bidang.
         * Jika tidak memilih, semua Bidang ditampilkan.
         */
        if (
            $user->role === 'super_admin' &&
            !empty($validated['bidang_id'])
        ) {
            $query->where('bidang_id', $validated['bidang_id']);
        }

        $targets = $query
            ->orderBy('bidang_id')
            ->orderBy('kode_rekening')
            ->get();

        /*
         * Mengelompokkan Target Kinerja berdasarkan Bidang.
         */
        $dataPerBidang = $targets
            ->groupBy('bidang_id')
            ->map(function ($targetsBidang) {
                $bidang = $targetsBidang->first()->bidang;

                $jumlahPersentaseFisik = 0;
                $jumlahSubKegiatan = 0;

                $dataSubKegiatan = $targetsBidang
                    ->map(function ($target) use (
                        &$jumlahPersentaseFisik,
                        &$jumlahSubKegiatan
                    ) {
                        /*
                         * Nilai awal setiap bulan adalah null.
                         * Artinya belum ada Realisasi yang diinput.
                         */
                        $realisasiBulanan = array_fill_keys(
                            array_values(self::BULAN),
                            null
                        );

                        /*
                         * Total Realisasi dimulai dari 0.
                         * Nilai null dan 0 sama-sama menyumbang 0
                         * dalam perhitungan Total.
                         */
                        $totalRealisasi = 0;

                        foreach ($target->realisasi as $realisasi) {
                            $bulan = (int) $realisasi->periode->bulan;

                            if (!array_key_exists($bulan, self::BULAN)) {
                                continue;
                            }

                            $namaBulan = self::BULAN[$bulan];

                            $nilaiRealisasi = (float) $realisasi->realisasi_volume;

                            if ($realisasiBulanan[$namaBulan] === null) {
                                $realisasiBulanan[$namaBulan] = 0;
                            }

                            $realisasiBulanan[$namaBulan] += $nilaiRealisasi;

                            $totalRealisasi += $nilaiRealisasi;
                        }

                        /*
                         * Format nilai bulanan:
                         * - null tetap null jika belum diinput.
                         * - 0 tetap 0.00 jika memang diinput 0.
                         * - Nilai lainnya ditampilkan dengan 2 desimal.
                         */
                        foreach ($realisasiBulanan as $bulan => $nilai) {
                            if ($nilai !== null) {
                                $realisasiBulanan[$bulan] = number_format(
                                    $nilai,
                                    2,
                                    '.',
                                    ''
                                );
                            }
                        }

                        /*
                         * Menghitung % Fisik.
                         *
                         * Jika Target Volume 0, persentase
                         * ditetapkan 0 agar tidak terjadi pembagian nol.
                         */
                        $targetVolume = (float) $target->target_volume;

                        if ($targetVolume > 0) {
                            $persentaseFisik = (
                                $totalRealisasi / $targetVolume
                            ) * 100;
                        } else {
                            $persentaseFisik = 0;
                        }

                        $persentaseFisik = round($persentaseFisik, 2);

                        /*
                         * Semua Sub Kegiatan masuk perhitungan rata-rata,
                         * termasuk yang belum memiliki Realisasi.
                         */
                        $jumlahPersentaseFisik += $persentaseFisik;
                        $jumlahSubKegiatan++;

                        return [
                            'id_target_kinerja' => $target->id_target_kinerja,
                            'kode_rekening' => $target->kode_rekening,

                            'sub_kegiatan' => $target->indikator?->subKegiatan,

                            'indikator' => $target->indikator,

                            'target' => $target->target_volume,

                            'satuan' => $target->satuan,

                            'realisasi_bulanan' => $realisasiBulanan,

                            'total_realisasi' => number_format(
                                $totalRealisasi,
                                2,
                                '.',
                                ''
                            ),

                            'persentase_fisik' => number_format(
                                $persentaseFisik,
                                2,
                                '.',
                                ''
                            ),
                        ];
                    })
                    ->values();

                /*
                 * Jumlah Total Bidang =
                 * rata-rata seluruh % Fisik Sub Kegiatan.
                 */
                $jumlahTotalBidang = $jumlahSubKegiatan > 0
                    ? $jumlahPersentaseFisik / $jumlahSubKegiatan
                    : 0;

                return [
                    'bidang' => $bidang,

                    'jumlah_sub_kegiatan' => $jumlahSubKegiatan,

                    'jumlah_total_bidang' => number_format(
                        $jumlahTotalBidang,
                        2,
                        '.',
                        ''
                    ),

                    'data' => $dataSubKegiatan,
                ];
            })
            ->values();

        return response()->json([
            'message' => 'Data Realisasi Target Bulanan berhasil ditampilkan.',
            'tahun' => $tahun,
            'data' => $dataPerBidang,
        ]);
    }
}