<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kegiatan;
use App\Models\Program;
use App\Models\Urusan;
use App\Models\TargetKinerja;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CapaianAnggaranController extends Controller
{
    /**
     * Menghitung persentase Capaian Kinerja Anggaran.
     *
     * Rumus:
     * (Realisasi Anggaran / Target Anggaran) * 100
     */
    private function hitungCapaian(
        $targetAnggaran,
        $realisasiAnggaran
    ): float {
        $target = (float) $targetAnggaran;
        $realisasi = (float) $realisasiAnggaran;

        if ($target <= 0) {
            return 0.00;
        }

        return round(($realisasi / $target) * 100, 2);
    }

    /**
     * Validasi tahun laporan.
     */
    private function validasiTahun(Request $request): int
    {
        $validated = $request->validate([
            'tahun' => [
                'required',
                'integer',
                'min:2000',
                'max:2100',
            ],
        ], [
            'tahun.required' => 'Tahun wajib dipilih.',
            'tahun.integer' => 'Tahun harus berupa angka.',
            'tahun.min' => 'Tahun minimal 2000.',
            'tahun.max' => 'Tahun maksimal 2100.',
        ]);

        return (int) $validated['tahun'];
    }

    /**
     * Validasi filter Bidang.
     */
    private function validasiBidang(Request $request): ?int
    {
        $validated = $request->validate([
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

        return isset($validated['bidang_id'])
            ? (int) $validated['bidang_id']
            : null;
    }

    public function index(Request $request)
    {
        $tahun = $this->validasiTahun($request);
        $bidangId = $this->validasiBidang($request);

        $query = TargetKinerja::with([
            'indikator.subKegiatan.kegiatan.program.urusan',
            'satuan',
            'bidang',
        ])
            ->whereHas('indikator', function ($q) {
                $q->whereNotNull('id_sub_kegiatan')
                    ->whereNull('id_program')
                    ->whereNull('id_kegiatan');
            })
            ->where('tahun', $tahun);

        if ($bidangId !== null) {
            $query->where('bidang_id', $bidangId);
        }

        $data = $query
            ->orderBy('kode_rekening')
            ->get()
            ->map(function ($target) {
                $targetAnggaran = (float) $target->target_anggaran;
                $realisasiAnggaran = (float) $target->realisasi_anggaran;

                $target->capaian_anggaran = $this->hitungCapaian(
                    $targetAnggaran,
                    $realisasiAnggaran
                );

                return $target;
            });

        return response()->json([
            'message' => 'Data Capaian Kinerja Anggaran tingkat Sub Kegiatan berhasil dihitung.',
            'tahun' => $tahun,
            'data' => $data,
        ]);
    }

    public function kegiatan(Request $request)
    {
        $tahun = $this->validasiTahun($request);
        $bidangId = $this->validasiBidang($request);

        $data = Kegiatan::query()
            ->leftJoin(
                'sub_kegiatans',
                'sub_kegiatans.id_kegiatan',
                '=',
                'kegiatans.id_kegiatan'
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
                    $join->where('target_kinerja.bidang_id', '=', $bidangId);
                }
            })
            ->select([
                'kegiatans.id_kegiatan',
                'kegiatans.id_program',
                'kegiatans.kode_kegiatan',
                'kegiatans.nama_kegiatan',
            ])
            ->selectRaw(
                'COALESCE(SUM(target_kinerja.target_anggaran), 0.00) AS target_anggaran'
            )
            ->selectRaw(
                'COALESCE(SUM(target_kinerja.realisasi_anggaran), 0.00) AS realisasi_anggaran'
            )
            ->groupBy(
                'kegiatans.id_kegiatan',
                'kegiatans.id_program',
                'kegiatans.kode_kegiatan',
                'kegiatans.nama_kegiatan'
            )
            ->orderBy('kegiatans.kode_kegiatan')
            ->get()
            ->map(function ($item) {
                $item->capaian_anggaran = $this->hitungCapaian(
                    $item->target_anggaran,
                    $item->realisasi_anggaran
                );

                return $item;
            });

        return response()->json([
            'message' => 'Data Capaian Kinerja Anggaran tingkat Kegiatan berhasil dihitung.',
            'tahun' => $tahun,
            'data' => $data,
        ]);
    }

    /**
     * Menghitung Capaian Kinerja Anggaran tingkat Program.
     *
     * Target Anggaran dan Realisasi Anggaran dijumlahkan
     * dari seluruh Sub Kegiatan dalam Program tersebut.
     */
    public function program(Request $request)
    {
        $tahun = $this->validasiTahun($request);
        $bidangId = $this->validasiBidang($request);

        $data = Program::query()
            ->leftJoin(
                'kegiatans',
                'kegiatans.id_program',
                '=',
                'programs.id_program'
            )
            ->leftJoin(
                'sub_kegiatans',
                'sub_kegiatans.id_kegiatan',
                '=',
                'kegiatans.id_kegiatan'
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
                    $join->where('target_kinerja.bidang_id', '=', $bidangId);
                }
            })
            ->select([
                'programs.id_program',
                'programs.id_urusan',
                'programs.kode_program',
                'programs.nama_program',
            ])
            ->selectRaw(
                'COALESCE(SUM(target_kinerja.target_anggaran), 0.00) AS target_anggaran'
            )
            ->selectRaw(
                'COALESCE(SUM(target_kinerja.realisasi_anggaran), 0.00) AS realisasi_anggaran'
            )
            ->groupBy(
                'programs.id_program',
                'programs.id_urusan',
                'programs.kode_program',
                'programs.nama_program'
            )
            ->orderBy('programs.kode_program')
            ->get()
            ->map(function ($item) {
                $item->capaian_anggaran = $this->hitungCapaian(
                    $item->target_anggaran,
                    $item->realisasi_anggaran
                );

                return $item;
            });

        return response()->json([
            'message' => 'Data Capaian Kinerja Anggaran tingkat Program berhasil dihitung.',
            'tahun' => $tahun,
            'data' => $data,
        ]);
    }

    public function urusan(Request $request)
    {
        $tahun = $this->validasiTahun($request);
        $bidangId = $this->validasiBidang($request);

        $data = Urusan::query()
            ->leftJoin(
                'programs',
                'programs.id_urusan',
                '=',
                'urusans.id_urusan'
            )
            ->leftJoin(
                'kegiatans',
                'kegiatans.id_program',
                '=',
                'programs.id_program'
            )
            ->leftJoin(
                'sub_kegiatans',
                'sub_kegiatans.id_kegiatan',
                '=',
                'kegiatans.id_kegiatan'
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
                    $join->where('target_kinerja.bidang_id', '=', $bidangId);
                }
            })
            ->select([
                'urusans.id_urusan',
                'urusans.kode_urusan',
                'urusans.nama_urusan',
            ])
            ->selectRaw(
                'COALESCE(SUM(target_kinerja.target_anggaran), 0.00) AS target_anggaran'
            )
            ->selectRaw(
                'COALESCE(SUM(target_kinerja.realisasi_anggaran), 0.00) AS realisasi_anggaran'
            )
            ->groupBy(
                'urusans.id_urusan',
                'urusans.kode_urusan',
                'urusans.nama_urusan'
            )
            ->orderBy('urusans.kode_urusan')
            ->get()
            ->map(function ($item) {
                $item->capaian_anggaran = $this->hitungCapaian(
                    $item->target_anggaran,
                    $item->realisasi_anggaran
                );

                return $item;
            });

        return response()->json([
            'message' => 'Data Capaian Kinerja Anggaran tingkat Urusan berhasil dihitung.',
            'tahun' => $tahun,
            'data' => $data,
        ]);
    }

    /**
     * Menghitung Capaian Kinerja Anggaran Jumlah Total.
     *
     * Target Total = penjumlahan Target Anggaran seluruh Program.
     * Realisasi Total = penjumlahan Realisasi Anggaran seluruh Program.
     *
     * Capaian Total menggunakan rumus yang sama.
     */
    public function total(Request $request)
    {
        $tahun = $this->validasiTahun($request);
        $bidangId = $this->validasiBidang($request);

        $programQuery = Program::query()
            ->leftJoin(
                'kegiatans',
                'kegiatans.id_program',
                '=',
                'programs.id_program'
            )
            ->leftJoin(
                'sub_kegiatans',
                'sub_kegiatans.id_kegiatan',
                '=',
                'kegiatans.id_kegiatan'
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
                    $join->where('target_kinerja.bidang_id', '=', $bidangId);
                }
            })
            ->select('programs.id_program')
            ->selectRaw(
                'COALESCE(SUM(target_kinerja.target_anggaran), 0.00) AS target_anggaran'
            )
            ->selectRaw(
                'COALESCE(SUM(target_kinerja.realisasi_anggaran), 0.00) AS realisasi_anggaran'
            )
            ->groupBy('programs.id_program');

        $total = DB::query()
            ->fromSub($programQuery, 'program_anggaran')
            ->selectRaw(
                'COALESCE(SUM(program_anggaran.target_anggaran), 0.00) AS jumlah_total_target_anggaran'
            )
            ->selectRaw(
                'COALESCE(SUM(program_anggaran.realisasi_anggaran), 0.00) AS jumlah_total_realisasi_anggaran'
            )
            ->first();

        $targetTotal = (float) $total->jumlah_total_target_anggaran;
        $realisasiTotal = (float) $total->jumlah_total_realisasi_anggaran;

        $capaianTotal = $this->hitungCapaian(
            $targetTotal,
            $realisasiTotal
        );

        return response()->json([
            'message' => 'Jumlah Total Capaian Kinerja Anggaran berhasil dihitung.',
            'tahun' => $tahun,
            'jumlah_total_target_anggaran' => $targetTotal,
            'jumlah_total_realisasi_anggaran' => $realisasiTotal,
            'jumlah_total_capaian_anggaran' => $capaianTotal,
        ]);
    }
}