<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TargetKinerja;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RealisasiKoefisienController extends Controller
{
    /**
     * Validasi tahun dan bulan laporan.
     */
    private function validasiFilter(Request $request): array
    {
        return $request->validate([
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'bulan' => ['required', 'integer', 'between:1,12'],
            'id_sub_kegiatan' => ['sometimes', 'uuid'],
            'bidang_id' => [
                'sometimes',
                'nullable',
                'integer',
                'exists:bidangs,id',
            ],
        ], [
            'bidang_id.integer' => 'Format ID Bidang tidak valid.',
            'bidang_id.exists' => 'Bidang yang dipilih tidak ditemukan.',
        ]);
    }

    /**
     * Mengambil Realisasi Koefisien tingkat Sub Kegiatan.
     *
     * Sumber:
     * Akumulasi Realisasi Volume Admin Bidang
     * dari Januari sampai bulan laporan.
     *
     * Setiap Sub Kegiatan menggunakan indikatornya sendiri.
     */
    public function index(Request $request)
    {
        $validated = $this->validasiFilter($request);

        $tahun = (int) $validated['tahun'];
        $bulan = (int) $validated['bulan'];

        $targets = TargetKinerja::with([
            'indikator.subKegiatan.kegiatan.program',

            'realisasi' => function ($query) use ($tahun, $bulan) {
                $query->whereHas('periode', function ($periodeQuery) use ($tahun, $bulan) {
                    $periodeQuery
                        ->where('tahun', $tahun)
                        ->where('bulan', '<=', $bulan);
                });
            },
        ])
            ->where('tahun', $tahun)
            ->when(
                isset($validated['bidang_id']),
                function ($query) use ($validated) {
                    $query->where('bidang_id', $validated['bidang_id']);
                }
            )
            ->whereHas('indikator.subKegiatan', function ($query) use ($validated) {
                if (!empty($validated['id_sub_kegiatan'])) {
                    $query->where(
                        'id_sub_kegiatan',
                        $validated['id_sub_kegiatan']
                    );
                }
            })
            ->get();

        // Kelompokkan berdasarkan Sub Kegiatan.
        // Setiap Sub Kegiatan terhubung dengan indikatornya sendiri.
        $data = $targets
            ->filter(fn ($target) => $target->indikator?->subKegiatan)
            ->groupBy(
                fn ($target) => $target->indikator->id_sub_kegiatan
            )
            ->map(function ($group) use ($tahun, $bulan) {
                $targetPertama = $group->first();
                $indikator = $targetPertama->indikator;
                $subKegiatan = $indikator->subKegiatan;
                $kegiatan = $subKegiatan->kegiatan;
                $program = $kegiatan?->program;

                // Jumlahkan seluruh realisasi bulanan dari Januari
                // sampai bulan laporan yang dipilih.
                $totalRealisasi = $group->sum(function ($target) {
                    return $target->realisasi->sum(
                        fn ($realisasi) => (float) $realisasi->realisasi_volume
                    );
                });

                return [
                    'id_sub_kegiatan' => $subKegiatan->id_sub_kegiatan,
                    'kode_sub_kegiatan' => $subKegiatan->kode_sub_kegiatan,
                    'nama_sub_kegiatan' => $subKegiatan->nama_sub_kegiatan,

                    'id_indikator' => $indikator->id_indikator,
                    'nama_indikator' => $indikator->nama_indikator,

                    'id_kegiatan' => $kegiatan?->id_kegiatan,
                    'kode_kegiatan' => $kegiatan?->kode_kegiatan,
                    'nama_kegiatan' => $kegiatan?->nama_kegiatan,

                    'id_program' => $program?->id_program,
                    'kode_program' => $program?->kode_program,
                    'nama_program' => $program?->nama_program,

                    'tahun' => $tahun,
                    'bulan_laporan' => $bulan,

                    'realisasi_koefisien' => round($totalRealisasi, 2),
                ];
            })
            ->values();

        return response()->json([
            'message' => 'Data realisasi koefisien/volume Sub Kegiatan berhasil diambil.',
            'tahun' => $tahun,
            'bulan_laporan' => $bulan,
            'data' => $data,
        ]);
    }

    /**
     * Mengambil Realisasi Koefisien tingkat Kegiatan.
     *
     * Sumber:
     * Capaian Outcome/Output tingkat Kegiatan.
     */
    public function kegiatan(Request $request)
    {
        $validated = $this->validasiFilter($request);

        $tahun = (int) $validated['tahun'];
        $bulan = (int) $validated['bulan'];
        $bidangId = isset($validated['bidang_id'])
            ? (int) $validated['bidang_id']
            : null;

        $capaianOutcome = app(CapaianOutcomeController::class);

        $data = $capaianOutcome
            ->queryKegiatan($tahun, $bulan, $bidangId)
            ->orderBy('kode_kegiatan')
            ->get()
            ->map(function ($kegiatan) use ($tahun, $bulan) {
                return [
                    'id_kegiatan' => $kegiatan->id_kegiatan,
                    'id_program' => $kegiatan->id_program,
                    'kode_kegiatan' => $kegiatan->kode_kegiatan,
                    'nama_kegiatan' => $kegiatan->nama_kegiatan,

                    'tahun' => $tahun,
                    'bulan_laporan' => $bulan,

                    'realisasi_koefisien' => (float) $kegiatan->capaian_outcome,
                ];
            })
            ->values();

        return response()->json([
            'message' => 'Data realisasi koefisien/volume Kegiatan berhasil diambil.',
            'tahun' => $tahun,
            'bulan_laporan' => $bulan,
            'data' => $data,
        ]);
    }

    /**
     * Mengambil Realisasi Koefisien tingkat Program.
     *
     * Sumber:
     * Capaian Outcome/Output tingkat Program.
     */
    public function program(Request $request)
    {
        $validated = $this->validasiFilter($request);

        $tahun = (int) $validated['tahun'];
        $bulan = (int) $validated['bulan'];
        $bidangId = isset($validated['bidang_id'])
            ? (int) $validated['bidang_id']
            : null;

        $capaianOutcome = app(CapaianOutcomeController::class);

        $data = $capaianOutcome
            ->queryProgram($tahun, $bulan, $bidangId)
            ->orderBy('kode_program')
            ->get()
            ->map(function ($program) use ($tahun, $bulan) {
                return [
                    'id_program' => $program->id_program,
                    'id_urusan' => $program->id_urusan,
                    'kode_program' => $program->kode_program,
                    'nama_program' => $program->nama_program,

                    'tahun' => $tahun,
                    'bulan_laporan' => $bulan,

                    'realisasi_koefisien' => (float) $program->capaian_outcome,
                ];
            })
            ->values();

        return response()->json([
            'message' => 'Data realisasi koefisien/volume Program berhasil diambil.',
            'tahun' => $tahun,
            'bulan_laporan' => $bulan,
            'data' => $data,
        ]);
    }

    /**
     * Menghitung Jumlah Total Realisasi Koefisien.
     *
     * Rumus:
     * Rata-rata seluruh nilai Program.
     */
    public function total(Request $request)
    {
        $validated = $this->validasiFilter($request);

        $tahun = (int) $validated['tahun'];
        $bulan = (int) $validated['bulan'];
        $bidangId = isset($validated['bidang_id'])
            ? (int) $validated['bidang_id']
            : null;

        $capaianOutcome = app(CapaianOutcomeController::class);

        $program = $capaianOutcome->queryProgram(
            $tahun,
            $bulan,
            $bidangId
        );

        $jumlahTotal = DB::query()
            ->fromSub($program, 'data_program')
            ->avg('capaian_outcome');

        return response()->json([
            'message' => 'Jumlah Total Realisasi Koefisien/Volume berhasil dihitung.',
            'tahun' => $tahun,
            'bulan_laporan' => $bulan,
            'realisasi_koefisien' => round((float) ($jumlahTotal ?? 0), 2),
        ]);
    }
}