<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CapaianOutcomeController extends Controller
{
    private function validasiFilter(Request $request): array
    {
        return $request->validate([
            'tahun' => [
                'required',
                'integer',
                'min:2000',
                'max:2100',
            ],
            'bulan' => [
                'required',
                'integer',
                'between:1,12',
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
            'bulan.required' => 'Bulan laporan wajib dipilih.',
            'bulan.integer' => 'Bulan harus berupa angka.',
            'bulan.between' => 'Bulan harus antara 1 sampai 12.',
            'bidang_id.integer' => 'Format ID Bidang tidak valid.',
            'bidang_id.exists' => 'Bidang yang dipilih tidak ditemukan.',
        ]);
    }

    /**
     * Mengambil akumulasi Realisasi Volume per Target Kinerja.
     * Akumulasi dimulai Januari sampai bulan laporan.
     */
    private function queryRealisasiPerTarget(
        int $tahun,
        int $bulan
    ) {
        return DB::table('realisasi')
            ->join(
                'periodes',
                'periodes.id_periode',
                '=',
                'realisasi.id_periode'
            )
            ->where('periodes.tahun', $tahun)
            ->where('periodes.bulan', '<=', $bulan)
            ->select('realisasi.id_target_kinerja')
            ->selectRaw(
                'SUM(realisasi.realisasi_volume) AS total_realisasi_volume'
            )
            ->groupBy('realisasi.id_target_kinerja');
    }

    /**
     * Capaian Outcome/Output tingkat Sub Kegiatan.
     *
     * Hanya Sub Kegiatan yang sudah dialokasikan
     * melalui tabel bidang_sub_kegiatan yang dihitung.
     *
     * Rumus:
     * Realisasi Koefisien/Volume
     * / Target Koefisien/Volume * 100
     */
    private function querySubKegiatan(
        int $tahun,
        int $bulan,
        ?int $bidangId = null
    ) {
        $realisasiPerTarget = $this->queryRealisasiPerTarget(
            $tahun,
            $bulan
        );

        return DB::table('sub_kegiatans')
            ->whereNull('sub_kegiatans.deleted_at')
            ->whereExists(function ($query) use ($bidangId) {
                $query->select(DB::raw(1))
                    ->from('bidang_sub_kegiatan')
                    ->whereColumn(
                        'bidang_sub_kegiatan.id_sub_kegiatan',
                        'sub_kegiatans.id_sub_kegiatan'
                    );

                if ($bidangId !== null) {
                    $query->where(
                        'bidang_sub_kegiatan.id_bidang',
                        $bidangId
                    );
                }
            })
            ->leftJoin(
                'kegiatans',
                'kegiatans.id_kegiatan',
                '=',
                'sub_kegiatans.id_kegiatan'
            )
            ->leftJoin('indikators', function ($join) {
                $join->on(
                    'indikators.id_sub_kegiatan',
                    '=',
                    'sub_kegiatans.id_sub_kegiatan'
                )
                    ->whereNull('indikators.id_program')
                    ->whereNull('indikators.id_kegiatan');
            })
            ->leftJoin('target_kinerja', function ($join) use ($tahun, $bidangId) {
                $join->on(
                    'target_kinerja.id_indikator',
                    '=',
                    'indikators.id_indikator'
                )
                    ->where('target_kinerja.tahun', '=', $tahun);

                if ($bidangId !== null) {
                    $join->where(
                        'target_kinerja.bidang_id',
                        '=',
                        $bidangId
                    );
                }
            })
            ->leftJoinSub(
                $realisasiPerTarget,
                'realisasi_per_target',
                function ($join) {
                    $join->on(
                        'realisasi_per_target.id_target_kinerja',
                        '=',
                        'target_kinerja.id_target_kinerja'
                    );
                }
            )
            ->select([
                'sub_kegiatans.id_sub_kegiatan',
                'sub_kegiatans.id_kegiatan',
                'sub_kegiatans.kode_sub_kegiatan',
                'sub_kegiatans.nama_sub_kegiatan',
            ])
            ->selectRaw(
                'COALESCE(SUM(target_kinerja.target_volume), 0) AS target_volume'
            )
            ->selectRaw(
                'COALESCE(SUM(realisasi_per_target.total_realisasi_volume), 0) AS realisasi_koefisien'
            )
            ->selectRaw("
                CASE
                    WHEN COALESCE(SUM(target_kinerja.target_volume), 0) > 0
                    THEN ROUND(
                        (
                            COALESCE(
                                SUM(realisasi_per_target.total_realisasi_volume),
                                0
                            )
                            / SUM(target_kinerja.target_volume)
                        ) * 100,
                        2
                    )
                    ELSE 0
                END AS capaian_outcome
            ")
            ->groupBy(
                'sub_kegiatans.id_sub_kegiatan',
                'sub_kegiatans.id_kegiatan',
                'sub_kegiatans.kode_sub_kegiatan',
                'sub_kegiatans.nama_sub_kegiatan'
            );
    }

    /**
     * Menghitung rata-rata Outcome/Output tingkat Kegiatan.
     *
     * Rata-rata seluruh Sub Kegiatan yang dialokasikan.
     */
    public function queryKegiatan(
        int $tahun,
        int $bulan,
        ?int $bidangId = null
    ) {
        $subKegiatan = $this->querySubKegiatan(
            $tahun,
            $bulan,
            $bidangId
        );

        return DB::table('kegiatans')
            ->joinSub(
                $subKegiatan,
                'capaian_sub_kegiatan',
                function ($join) {
                    $join->on(
                        'capaian_sub_kegiatan.id_kegiatan',
                        '=',
                        'kegiatans.id_kegiatan'
                    );
                }
            )
            ->select([
                'kegiatans.id_kegiatan',
                'kegiatans.id_program',
                'kegiatans.kode_kegiatan',
                'kegiatans.nama_kegiatan',
            ])
            ->selectRaw(
                'ROUND(AVG(COALESCE(capaian_sub_kegiatan.capaian_outcome, 0)), 2) AS capaian_outcome'
            )
            ->groupBy(
                'kegiatans.id_kegiatan',
                'kegiatans.id_program',
                'kegiatans.kode_kegiatan',
                'kegiatans.nama_kegiatan'
            );
    }

    /**
     * Menghitung rata-rata Outcome/Output tingkat Program.
     *
     * Rata-rata seluruh Kegiatan yang memiliki alokasi.
     */
    public function queryProgram(
        int $tahun,
        int $bulan,
        ?int $bidangId = null
    ) {
        $kegiatan = $this->queryKegiatan(
            $tahun,
            $bulan,
            $bidangId
        );

        return DB::table('programs')
            ->joinSub(
                $kegiatan,
                'capaian_kegiatan',
                function ($join) {
                    $join->on(
                        'capaian_kegiatan.id_program',
                        '=',
                        'programs.id_program'
                    );
                }
            )
            ->select([
                'programs.id_program',
                'programs.id_urusan',
                'programs.kode_program',
                'programs.nama_program',
            ])
            ->selectRaw(
                'ROUND(AVG(COALESCE(capaian_kegiatan.capaian_outcome, 0)), 2) AS capaian_outcome'
            )
            ->groupBy(
                'programs.id_program',
                'programs.id_urusan',
                'programs.kode_program',
                'programs.nama_program'
            );
    }

    /**
     * Menghitung rata-rata Outcome/Output tingkat Urusan.
     *
     * Rata-rata seluruh Program yang memiliki alokasi.
     */
    private function queryUrusan(
        int $tahun,
        int $bulan,
        ?int $bidangId = null
    ) {
        $program = $this->queryProgram(
            $tahun,
            $bulan,
            $bidangId
        );

        return DB::table('urusans')
            ->joinSub(
                $program,
                'capaian_program',
                function ($join) {
                    $join->on(
                        'capaian_program.id_urusan',
                        '=',
                        'urusans.id_urusan'
                    );
                }
            )
            ->select([
                'urusans.id_urusan',
                'urusans.kode_urusan',
                'urusans.nama_urusan',
            ])
            ->selectRaw(
                'ROUND(AVG(COALESCE(capaian_program.capaian_outcome, 0)), 2) AS capaian_outcome'
            )
            ->groupBy(
                'urusans.id_urusan',
                'urusans.kode_urusan',
                'urusans.nama_urusan'
            );
    }

    /**
     * Mengambil Capaian Outcome/Output Sub Kegiatan.
     */
    public function index(Request $request)
    {
        $validated = $this->validasiFilter($request);

        $tahun = (int) $validated['tahun'];
        $bulan = (int) $validated['bulan'];
        $bidangId = isset($validated['bidang_id'])
            ? (int) $validated['bidang_id']
            : null;

        $data = $this->querySubKegiatan(
            $tahun,
            $bulan,
            $bidangId
        )
            ->orderBy('kode_sub_kegiatan')
            ->get();

        return response()->json([
            'message' => 'Data Capaian Outcome/Output Sub Kegiatan berhasil dihitung.',
            'tahun' => $tahun,
            'bulan_laporan' => $bulan,
            'data' => $data,
        ]);
    }

    /**
     * Mengambil Capaian Outcome/Output tingkat Kegiatan.
     */
    public function kegiatan(Request $request)
    {
        $validated = $this->validasiFilter($request);

        $tahun = (int) $validated['tahun'];
        $bulan = (int) $validated['bulan'];
        $bidangId = isset($validated['bidang_id'])
            ? (int) $validated['bidang_id']
            : null;

        $data = $this->queryKegiatan(
            $tahun,
            $bulan,
            $bidangId
        )
            ->orderBy('kode_kegiatan')
            ->get();

        return response()->json([
            'message' => 'Data Capaian Outcome/Output Kegiatan berhasil dihitung.',
            'tahun' => $tahun,
            'bulan_laporan' => $bulan,
            'data' => $data,
        ]);
    }

    /**
     * Mengambil Capaian Outcome/Output tingkat Program.
     */
    public function program(Request $request)
    {
        $validated = $this->validasiFilter($request);

        $tahun = (int) $validated['tahun'];
        $bulan = (int) $validated['bulan'];
        $bidangId = isset($validated['bidang_id'])
            ? (int) $validated['bidang_id']
            : null;

        $data = $this->queryProgram(
            $tahun,
            $bulan,
            $bidangId
        )
            ->orderBy('kode_program')
            ->get();

        return response()->json([
            'message' => 'Data Capaian Outcome/Output Program berhasil dihitung.',
            'tahun' => $tahun,
            'bulan_laporan' => $bulan,
            'data' => $data,
        ]);
    }

    /**
     * Mengambil Capaian Outcome/Output tingkat Urusan.
     */
    public function urusan(Request $request)
    {
        $validated = $this->validasiFilter($request);

        $tahun = (int) $validated['tahun'];
        $bulan = (int) $validated['bulan'];
        $bidangId = isset($validated['bidang_id'])
            ? (int) $validated['bidang_id']
            : null;

        $data = $this->queryUrusan(
            $tahun,
            $bulan,
            $bidangId
        )
            ->orderBy('kode_urusan')
            ->get();

        return response()->json([
            'message' => 'Data Capaian Outcome/Output Urusan berhasil dihitung.',
            'tahun' => $tahun,
            'bulan_laporan' => $bulan,
            'data' => $data,
        ]);
    }

    /**
     * Menghitung Jumlah Total Outcome/Output.
     *
     * Rata-rata seluruh Program yang memiliki alokasi.
     */
    public function total(Request $request)
    {
        $validated = $this->validasiFilter($request);

        $tahun = (int) $validated['tahun'];
        $bulan = (int) $validated['bulan'];
        $bidangId = isset($validated['bidang_id'])
            ? (int) $validated['bidang_id']
            : null;

        $program = $this->queryProgram(
            $tahun,
            $bulan,
            $bidangId
        );

        $jumlahTotal = DB::query()
            ->fromSub($program, 'capaian_program')
            ->avg('capaian_outcome');

        return response()->json([
            'message' => 'Jumlah Total Capaian Outcome/Output berhasil dihitung.',
            'tahun' => $tahun,
            'bulan_laporan' => $bulan,
            'jumlah_total' => round((float) ($jumlahTotal ?? 0), 2),
        ]);
    }
}