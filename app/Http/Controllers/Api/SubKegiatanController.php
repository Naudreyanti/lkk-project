<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SubKegiatan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SubKegiatanController extends Controller
{
    private function pesanValidasi(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'uuid' => ':attribute harus berupa UUID yang valid.',
            'exists' => ':attribute yang dipilih tidak ditemukan.',
            'string' => ':attribute harus berupa teks.',
            'array' => ':attribute harus berupa daftar.',
            'max' => ':attribute maksimal :max karakter.',
            'unique' => ':attribute sudah digunakan.',
            'prohibited' => ':attribute tidak boleh dikirim karena dibuat otomatis oleh sistem.',
        ];
    }

    private function namaAtribut(): array
    {
        return [
            'id_kegiatan' => 'Kegiatan',
            'kode_sub_kegiatan' => 'Kode Sub Kegiatan',
            'nama_sub_kegiatan' => 'Nama Sub Kegiatan',
            'deskripsi' => 'Deskripsi',
            'indikator.nama_indikator' => 'Nama Indikator Sub Kegiatan',
            'indikator.deskripsi' => 'Deskripsi Indikator',
            'indikator.output' => 'Output Indikator',
            'indikator.penanggung_jawab' => 'Penanggung Jawab Indikator',
        ];
    }

    private function relasiSubKegiatan(): array
    {
        return [
            'kegiatan.program.urusan',
            'kegiatan.program.indikator',
            'kegiatan.indikator',
            'indikator',
        ];
    }

    private function aturanValidasi(
        bool $update = false,
        ?string $idSubKegiatan = null
    ): array {
        $awalan = $update ? 'sometimes' : 'required';

        return [
            'id_kegiatan' => $update
                ? ['prohibited']
                : [
                    'required',
                    'uuid',
                    'exists:kegiatans,id_kegiatan',
                ],

            'kode_sub_kegiatan' => $update
                ? [
                    'sometimes',
                    'required',
                    'string',
                    Rule::unique('sub_kegiatans', 'kode_sub_kegiatan')
                        ->ignore($idSubKegiatan, 'id_sub_kegiatan'),
                ]
                : [
                    'required',
                    'string',
                    Rule::unique('sub_kegiatans', 'kode_sub_kegiatan'),
                ],

            'nama_sub_kegiatan' => [
                $awalan,
                'string',
                'max:255',
            ],

            'deskripsi' => [
                'nullable',
                'string',
            ],

            'indikator' => [
                $awalan,
                'array',
            ],

            'indikator.nama_indikator' => $update
                ? [
                    Rule::requiredIf(
                        fn () => request()->exists('indikator')
                    ),
                    'string',
                    'max:255',
                ]
                : [
                    'required',
                    'string',
                    'max:255',
                ],

            'indikator.deskripsi' => [
                'nullable',
                'string',
            ],

            'indikator.output' => [
                'nullable',
                'string',
            ],

            'indikator.penanggung_jawab' => [
                'nullable',
                'string',
                'max:255',
            ],
        ];
    }

    /**
     * Menampilkan daftar Sub Kegiatan.
     * Super Admin dan Admin Bidang dapat melihat Master Data.
     */
    public function index(Request $request)
    {
        if (!in_array($request->user()->role, ['super_admin', 'admin_bidang'])) {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk mengakses fitur ini.',
            ], 403);
        }

        $data = SubKegiatan::with($this->relasiSubKegiatan())
            ->orderBy('kode_sub_kegiatan')
            ->get();

        return response()->json([
            'message' => 'Data sub kegiatan berhasil diambil.',
            'data' => $data,
        ]);
    }

    /**
     * Menambahkan Sub Kegiatan beserta Indikator.
     */
    public function store(Request $request)
    {
        if ($request->user()->role !== 'super_admin') {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk menambahkan data sub kegiatan.',
            ], 403);
        }

        $validated = $request->validate(
            $this->aturanValidasi(),
            $this->pesanValidasi(),
            $this->namaAtribut()
        );

        $subKegiatan = DB::transaction(function () use (
            $validated,
            $request
        ) {
            $dataIndikator = $validated['indikator'];

            unset($validated['indikator']);

            $subKegiatan = SubKegiatan::create($validated);

            $subKegiatan->indikator()->create($dataIndikator);

            $subKegiatan->load($this->relasiSubKegiatan());

            AuditLog::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'CREATE',
                'nama_tabel' => 'sub_kegiatans',
                'id_data' => $subKegiatan->id_sub_kegiatan,
                'data_sebelum' => null,
                'data_sesudah' => $subKegiatan->toArray(),
                'waktu_aktivitas' => now(),
                'keterangan' => 'Menambahkan Sub Kegiatan beserta Indikator.',
            ]);

            return $subKegiatan;
        });

        return response()->json([
            'message' => 'Sub Kegiatan beserta Indikator berhasil ditambahkan.',
            'data' => $subKegiatan,
        ], 201);
    }

    /**
     * Menampilkan detail Sub Kegiatan.
     * Hanya Super Admin yang dapat mengakses Master Data.
     */
    public function show(Request $request, string $id)
    {
        if ($request->user()->role !== 'super_admin') {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk mengakses fitur ini.',
            ], 403);
        }

        $subKegiatan = SubKegiatan::with(
            $this->relasiSubKegiatan()
        )->find($id);

        if (!$subKegiatan) {
            return response()->json([
                'message' => 'Data sub kegiatan tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'message' => 'Detail sub kegiatan berhasil diambil.',
            'data' => $subKegiatan,
        ]);
    }

    /**
     * Memperbarui Sub Kegiatan dan/atau Indikator.
     */
    public function update(Request $request, string $id)
    {
        if ($request->user()->role !== 'super_admin') {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk memperbarui data sub kegiatan.',
            ], 403);
        }

        $subKegiatan = SubKegiatan::with('indikator')->find($id);

        if (!$subKegiatan) {
            return response()->json([
                'message' => 'Data sub kegiatan tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate(
            $this->aturanValidasi(true, $subKegiatan->id_sub_kegiatan),
            $this->pesanValidasi(),
            $this->namaAtribut()
        );

        $subKegiatan = DB::transaction(function () use (
            $subKegiatan,
            $validated,
            $request
        ) {
            $subKegiatan->load($this->relasiSubKegiatan());

            $sebelum = $subKegiatan->toArray();

            $dataIndikator = $validated['indikator'] ?? null;

            unset(
                $validated['indikator'],
                $validated['id_kegiatan']
            );

            $subKegiatan->update($validated);

            if ($dataIndikator !== null) {
                if ($subKegiatan->indikator) {
                    $subKegiatan->indikator->update($dataIndikator);
                } else {
                    $subKegiatan->indikator()->create($dataIndikator);
                }
            }

            $subKegiatan->refresh();
            $subKegiatan->load($this->relasiSubKegiatan());

            AuditLog::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'UPDATE',
                'nama_tabel' => 'sub_kegiatans',
                'id_data' => $subKegiatan->id_sub_kegiatan,
                'data_sebelum' => $sebelum,
                'data_sesudah' => $subKegiatan->toArray(),
                'waktu_aktivitas' => now(),
                'keterangan' => 'Memperbarui Sub Kegiatan dan/atau Indikator.',
            ]);

            return $subKegiatan;
        });

        return response()->json([
            'message' => 'Sub Kegiatan beserta data terkait berhasil diperbarui.',
            'data' => $subKegiatan,
        ]);
    }

    /**
     * Menghapus Sub Kegiatan beserta Indikator menggunakan Soft Delete.
     */
    public function destroy(Request $request, string $id)
    {
        if ($request->user()->role !== 'super_admin') {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk menghapus data sub kegiatan.',
            ], 403);
        }

        $subKegiatan = SubKegiatan::with('indikator')->find($id);

        if (!$subKegiatan) {
            return response()->json([
                'message' => 'Data sub kegiatan tidak ditemukan.',
            ], 404);
        }

        $berhasilDihapus = DB::transaction(function () use (
            $subKegiatan,
            $request
        ) {
            $subKegiatan->load($this->relasiSubKegiatan());

            $sebelum = $subKegiatan->toArray();

            $indikator = $subKegiatan->indikator;

            if (
                $indikator &&
                DB::table('target_kinerja')
                    ->where('id_indikator', $indikator->id_indikator)
                    ->exists()
            ) {
                return false;
            }

            // Hapus alokasi Sub Kegiatan dari Bidang terkait.
            DB::table('bidang_sub_kegiatan')
                ->where('id_sub_kegiatan', $subKegiatan->id_sub_kegiatan)
                ->delete();

            AuditLog::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'DELETE',
                'nama_tabel' => 'sub_kegiatans',
                'id_data' => $subKegiatan->id_sub_kegiatan,
                'data_sebelum' => $sebelum,
                'data_sesudah' => null,
                'waktu_aktivitas' => now(),
                'keterangan' => 'Menghapus Sub Kegiatan beserta Indikator menggunakan Soft Delete.',
            ]);

            if ($indikator) {
                $indikator->delete();
            }

            $subKegiatan->delete();

            return true;
        });

        if (!$berhasilDihapus) {
            return response()->json([
                'message' => 'Sub Kegiatan tidak dapat dihapus karena Indikator sudah digunakan pada Target Kinerja.',
            ], 422);
        }

        return response()->json([
            'message' => 'Sub Kegiatan beserta Indikator berhasil dihapus.',
        ]);
    }
}