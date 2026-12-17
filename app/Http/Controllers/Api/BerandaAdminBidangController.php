<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Periode;
use App\Models\Realisasi;
use App\Models\TargetKinerja;
use Illuminate\Http\Request;

class BerandaAdminBidangController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $bidangId = $user?->bidang_id;

        if (!$bidangId) {
            return response()->json([
                'message' => 'Akun Admin Bidang belum terhubung dengan Bidang.',
            ], 403);
        }

        /*
         * Mengambil bulan dan tahun berjalan secara otomatis
         * berdasarkan zona waktu WITA.
         */
        $sekarang = now('Asia/Makassar');

        $tahun = (int) $sekarang->year;
        $bulan = (int) $sekarang->month;

        /*
         * Mencari Periode sesuai bulan dan tahun berjalan.
         */
        $periode = Periode::where('tahun', $tahun)
            ->where('bulan', $bulan)
            ->first();

        if (!$periode) {
            return response()->json([
                'message' => 'Periode bulan berjalan belum tersedia.',
            ], 404);
        }

        $targetKinerjas = TargetKinerja::with([
            'indikator.subKegiatan.kegiatan.program',
            'satuan',
            'realisasi' => function ($query) use ($tahun, $bulan) {
                $query->whereHas('periode', function ($periodeQuery) use ($tahun, $bulan) {
                    $periodeQuery
                        ->where('tahun', $tahun)
                        ->where('bulan', '<=', $bulan);
                });
            },
        ])
            ->where('bidang_id', $bidangId)
            ->where('tahun', $tahun)
            ->whereHas('indikator.subKegiatan')
            ->get();

        $totalTargetVolume = 0;
        $totalRealisasiVolume = 0;

        $rekapitulasi = [];

        foreach ($targetKinerjas as $target) {
            $subKegiatan = $target->indikator?->subKegiatan;

            if (!$subKegiatan) {
                continue;
            }

            $realisasiVolume = (float) $target->realisasi
                ->sum('realisasi_volume');

            $targetVolume = (float) $target->target_volume;

            $totalTargetVolume += $targetVolume;
            $totalRealisasiVolume += $realisasiVolume;

            $rekapitulasi[] = [
                'id_target_kinerja' => $target->id_target_kinerja,
                'kode_rekening' => $target->kode_rekening,
                'id_sub_kegiatan' => $subKegiatan->id_sub_kegiatan,
                'kode_sub_kegiatan' => $subKegiatan->kode_sub_kegiatan,
                'nama_sub_kegiatan' => $subKegiatan->nama_sub_kegiatan,
                'nama_indikator' => $target->indikator?->nama_indikator,
                'target_volume' => $targetVolume,
                'id_satuan' => $target->id_satuan,
                'nama_satuan' => $target->satuan?->nama_satuan,
                'realisasi_volume' => round($realisasiVolume, 2),
            ];
        }

        $totalTargetVolume = round($totalTargetVolume, 2);
        $totalRealisasiVolume = round($totalRealisasiVolume, 2);

        $persentaseCapaian = $totalTargetVolume > 0
            ? round(
                ($totalRealisasiVolume / $totalTargetVolume) * 100,
                2
            )
            : 0;

        $idTargetKinerjas = $targetKinerjas
            ->pluck('id_target_kinerja')
            ->all();

        $realisasiPeriode = empty($idTargetKinerjas)
            ? collect()
            : Realisasi::whereIn(
                'id_target_kinerja',
                $idTargetKinerjas
            )
                ->whereHas('periode', function ($query) use ($tahun, $bulan) {
                    $query
                        ->where('tahun', $tahun)
                        ->where('bulan', $bulan);
                })
                ->get();

        $permasalahan = $realisasiPeriode
            ->pluck('permasalahan')
            ->filter(fn ($value) => filled($value))
            ->unique()
            ->values();

        $upayaTindakLanjut = $realisasiPeriode
            ->pluck('upaya_tindak_lanjut')
            ->filter(fn ($value) => filled($value))
            ->unique()
            ->values();

        $requestLaporan = Request::create(
            '/api/super-admin/laporan-lkk',
            'GET',
            [
                'tahun' => $tahun,
                'bulan' => $bulan,
                'bidang_id' => $bidangId,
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

        $urusanIndex = null;
        $programIndex = null;
        $kegiatanIndex = null;

        foreach ($barisLaporan as $baris) {
            $tingkat = $baris['tingkat'] ?? null;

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

        $barisTotal = collect($barisLaporan)->firstWhere(
            'tingkat',
            'total'
        );

        $grandTotal = (float) (
            $barisTotal['target_anggaran'] ?? 0
        );

        return response()->json([
            'message' => 'Data Beranda Admin Bidang berhasil ditampilkan.',

            'periode' => [
                'id_periode' => $periode->id_periode,
                'nama_periode' => $periode->nama_periode,
                'bulan' => $periode->bulan,
                'tahun' => $periode->tahun,
            ],

            'ringkasan' => [
                'total_target_volume' => $totalTargetVolume,
                'total_realisasi_volume' => $totalRealisasiVolume,
                'persentase_capaian' => $persentaseCapaian,
            ],

            'rekapitulasi_realisasi' => $rekapitulasi,

            'catatan_evaluasi_kinerja' => [
                'permasalahan' => $permasalahan,
                'upaya_tindak_lanjut' => $upayaTindakLanjut,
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