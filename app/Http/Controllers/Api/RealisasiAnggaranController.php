<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Kegiatan;
use App\Models\Program;
use App\Models\Urusan;
use App\Models\TargetKinerja;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RealisasiAnggaranController extends Controller
{
    private function relasiTarget(): array
    {
        return [
            'indikator.subKegiatan.kegiatan.program.urusan',
            'satuan',
            'bidang',
        ];
    }

    private function adalahSubKegiatan(TargetKinerja $target): bool
    {
        $indikator = $target->indikator;

        return $indikator !== null
            && $indikator->id_sub_kegiatan !== null
            && $indikator->id_program === null
            && $indikator->id_kegiatan === null;
    }

    private function catatAudit(
        Request $request,
        TargetKinerja $target,
        string $aktivitas,
        array $dataSebelum,
        array $dataSesudah
    ): void {
        AuditLog::create([
            'user_id' => $request->user()->id,
            'aktivitas' => $aktivitas,
            'nama_tabel' => 'target_kinerja',
            'id_data' => $target->id_target_kinerja,
            'data_sebelum' => $dataSebelum,
            'data_sesudah' => $dataSesudah,
            'waktu_aktivitas' => now(),
            'keterangan' => 'Super Admin mengubah Realisasi Anggaran tingkat Sub Kegiatan.',
        ]);
    }

    /**
     * Mengambil Realisasi Anggaran tingkat Sub Kegiatan.
     */
    public function index(Request $request)
    {
        $query = TargetKinerja::with($this->relasiTarget())
            ->whereHas('indikator', function ($q) {
                $q->whereNotNull('id_sub_kegiatan')
                    ->whereNull('id_program')
                    ->whereNull('id_kegiatan');
            });

        if ($request->filled('tahun')) {
            $request->validate([
                'tahun' => [
                    'integer',
                    'min:2000',
                    'max:2100',
                ],
            ], [
                'tahun.integer' => 'Tahun harus berupa angka.',
                'tahun.min' => 'Tahun minimal 2000.',
                'tahun.max' => 'Tahun maksimal 2100.',
            ]);

            $query->where('tahun', $request->tahun);
        }

        if ($request->filled('bidang_id')) {
            $request->validate([
                'bidang_id' => [
                    'integer',
                    'exists:bidangs,id',
                ],
            ], [
                'bidang_id.integer' => 'Format ID Bidang tidak valid.',
                'bidang_id.exists' => 'Bidang yang dipilih tidak ditemukan.',
            ]);

            $query->where('bidang_id', $request->bidang_id);
        }

        $data = $query
            ->orderBy('tahun', 'desc')
            ->orderBy('kode_rekening')
            ->paginate(15);

        return response()->json($data);
    }

    /**
     * Menghitung Realisasi Anggaran otomatis tingkat Kegiatan.
     */
    public function kegiatan(Request $request)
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

        $tahun = $validated['tahun'];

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
            ->leftJoin('target_kinerja', function ($join) use ($tahun) {
                $join->on(
                    'target_kinerja.id_indikator',
                    '=',
                    'indikators.id_indikator'
                )
                    ->where('target_kinerja.tahun', '=', $tahun);
            })
            ->select([
                'kegiatans.id_kegiatan',
                'kegiatans.id_program',
                'kegiatans.kode_kegiatan',
                'kegiatans.nama_kegiatan',
            ])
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
            ->get();

        return response()->json([
            'message' => 'Data Realisasi Anggaran tingkat Kegiatan berhasil dihitung.',
            'tahun' => $tahun,
            'data' => $data,
        ]);
    }

    /**
     * Menghitung Realisasi Anggaran otomatis tingkat Program.
     */
    public function program(Request $request)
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

        $tahun = $validated['tahun'];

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
            ->leftJoin('target_kinerja', function ($join) use ($tahun) {
                $join->on(
                    'target_kinerja.id_indikator',
                    '=',
                    'indikators.id_indikator'
                )
                    ->where('target_kinerja.tahun', '=', $tahun);
            })
            ->select([
                'programs.id_program',
                'programs.id_urusan',
                'programs.kode_program',
                'programs.nama_program',
            ])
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
            ->get();

        return response()->json([
            'message' => 'Data Realisasi Anggaran tingkat Program berhasil dihitung.',
            'tahun' => $tahun,
            'data' => $data,
        ]);
    }

    /**
     * Menghitung Realisasi Anggaran otomatis tingkat Urusan.
     */
    public function urusan(Request $request)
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

        $tahun = $validated['tahun'];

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
            ->leftJoin('target_kinerja', function ($join) use ($tahun) {
                $join->on(
                    'target_kinerja.id_indikator',
                    '=',
                    'indikators.id_indikator'
                )
                    ->where('target_kinerja.tahun', '=', $tahun);
            })
            ->select([
                'urusans.id_urusan',
                'urusans.kode_urusan',
                'urusans.nama_urusan',
            ])
            ->selectRaw(
                'COALESCE(SUM(target_kinerja.realisasi_anggaran), 0.00) AS realisasi_anggaran'
            )
            ->groupBy(
                'urusans.id_urusan',
                'urusans.kode_urusan',
                'urusans.nama_urusan'
            )
            ->orderBy('urusans.kode_urusan')
            ->get();

        return response()->json([
            'message' => 'Data Realisasi Anggaran tingkat Urusan berhasil dihitung.',
            'tahun' => $tahun,
            'data' => $data,
        ]);
    }

    /**
     * Menghitung Jumlah Total Realisasi Kinerja Anggaran.
     *
     * Jumlah Total dihitung dari penjumlahan seluruh
     * Realisasi Anggaran tingkat Program.
     */
    public function total(Request $request)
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

        $tahun = $validated['tahun'];

        // Menghitung Realisasi Anggaran masing-masing Program.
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
            ->leftJoin('target_kinerja', function ($join) use ($tahun) {
                $join->on(
                    'target_kinerja.id_indikator',
                    '=',
                    'indikators.id_indikator'
                )
                    ->where('target_kinerja.tahun', '=', $tahun);
            })
            ->select('programs.id_program')
            ->selectRaw(
                'COALESCE(SUM(target_kinerja.realisasi_anggaran), 0.00) AS realisasi_anggaran'
            )
            ->groupBy('programs.id_program');

        // Menjumlahkan seluruh Realisasi Anggaran tingkat Program.
        $jumlahTotal = DB::query()
            ->fromSub($programQuery, 'program_realisasi')
            ->selectRaw(
                'COALESCE(SUM(program_realisasi.realisasi_anggaran), 0.00) AS jumlah_total_realisasi_anggaran'
            )
            ->value('jumlah_total_realisasi_anggaran');

        return response()->json([
            'message' => 'Jumlah Total Realisasi Kinerja Anggaran berhasil dihitung.',
            'tahun' => $tahun,
            'jumlah_total_realisasi_anggaran' => $jumlahTotal,
        ]);
    }

    /**
     * Mengubah Realisasi Anggaran tingkat Sub Kegiatan.
     */
    public function update(
        Request $request,
        TargetKinerja $target_kinerja
    ) {
        $validated = $request->validate([
            'realisasi_anggaran' => [
                'required',
                'numeric',
                'min:0',
                'regex:/^\d{1,16}(\.\d{1,2})?$/',
            ],
        ], [
            'realisasi_anggaran.required' => 'Realisasi Anggaran wajib diisi.',
            'realisasi_anggaran.numeric' => 'Realisasi Anggaran harus berupa angka.',
            'realisasi_anggaran.min' => 'Realisasi Anggaran minimal 0.',
            'realisasi_anggaran.regex' => 'Realisasi Anggaran maksimal memiliki 16 angka sebelum koma dan 2 angka di belakang koma.',
        ], [
            'realisasi_anggaran' => 'Realisasi Anggaran',
        ]);

        return DB::transaction(function () use (
            $request,
            $validated,
            $target_kinerja
        ) {
            $target = TargetKinerja::where(
                'id_target_kinerja',
                $target_kinerja->id_target_kinerja
            )
                ->lockForUpdate()
                ->firstOrFail();

            $target->load('indikator');

            if (!$this->adalahSubKegiatan($target)) {
                throw ValidationException::withMessages([
                    'target_kinerja' => [
                        'Realisasi Anggaran hanya dapat diinput pada tingkat Sub Kegiatan.',
                    ],
                ]);
            }

            if ($target->status === 'Terkunci') {
                throw ValidationException::withMessages([
                    'status' => [
                        'Realisasi Anggaran tidak dapat diubah karena Target Kinerja terkunci.',
                    ],
                ]);
            }

            $dataSebelum = [
                'realisasi_anggaran' => $target->realisasi_anggaran,
            ];

            $target->update([
                'realisasi_anggaran' => $validated['realisasi_anggaran'],
            ]);

            $dataSesudah = [
                'realisasi_anggaran' => $target->realisasi_anggaran,
            ];

            $this->catatAudit(
                $request,
                $target,
                'Ubah Realisasi Anggaran',
                $dataSebelum,
                $dataSesudah
            );

            $target->refresh()->load($this->relasiTarget());

            return response()->json([
                'message' => 'Realisasi Anggaran berhasil diperbarui.',
                'data' => $target,
            ]);
        });
    }
}