<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Kegiatan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class KegiatanController extends Controller
{
    private function pesanValidasi(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'required_with' => ':attribute wajib diisi.',
            'uuid' => ':attribute harus berupa UUID yang valid.',
            'exists' => ':attribute yang dipilih tidak ditemukan.',
            'string' => ':attribute harus berupa teks.',
            'array' => ':attribute harus berupa daftar.',
            'max' => ':attribute maksimal :max karakter.',
            'unique' => ':attribute sudah digunakan.',
            'prohibited' => ':attribute tidak boleh dikirim karena dibuat otomatis atau tidak digunakan pada fitur ini.',
        ];
    }

    private function namaAtribut(): array
    {
        return [
            'id_program' => 'Program',
            'kode_kegiatan' => 'Kode Kegiatan',
            'nama_kegiatan' => 'Nama Kegiatan',
            'deskripsi' => 'Deskripsi',
            'indikator.nama_indikator' => 'Nama Indikator Kegiatan',
            'indikator.deskripsi' => 'Deskripsi Indikator',
            'indikator.output' => 'Output Indikator',
            'indikator.penanggung_jawab' => 'Penanggung Jawab Indikator',
            'status' => 'Status',
        ];
    }

    private function relasiKegiatan(): array
    {
        return [
            'program.urusan',
            'program.indikator',
            'indikator',
        ];
    }

    private function aturanValidasi(bool $update = false, ?string $idKegiatan = null): array
    {
        $awalan = $update ? 'sometimes' : 'required';

        return [
            'id_program' => $update
                ? ['prohibited']
                : [
                    'required',
                    'uuid',
                    'exists:programs,id_program',
                ],

            'kode_kegiatan' => $update
                ? [
                    'sometimes',
                    'required',
                    'string',
                    Rule::unique('kegiatans', 'kode_kegiatan')
                        ->ignore($idKegiatan, 'id_kegiatan'),
                ]
                : [
                    'required',
                    'string',
                    Rule::unique('kegiatans', 'kode_kegiatan'),
                ],

            'nama_kegiatan' => [
                $awalan,
                'string',
                'max:255',
            ],

            'deskripsi' => [
                'nullable',
                'string',
            ],

            'indikator' => $update
                ? [
                    'sometimes',
                    'array',
                ]
                : [
                    'required',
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

            'status' => ['prohibited'],
        ];
    }

    /**
     * Menampilkan daftar kegiatan.
     * Super Admin dan Admin Bidang dapat melihat Master Data.
     */
    public function index(Request $request)
    {
        if (!in_array($request->user()->role, ['super_admin', 'admin_bidang'])) {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk mengakses fitur ini.',
            ], 403);
        }

        $data = Kegiatan::with($this->relasiKegiatan())
            ->orderBy('kode_kegiatan')
            ->get();

        return response()->json([
            'message' => 'Data kegiatan berhasil diambil.',
            'data' => $data,
        ]);
    }

    /**
     * Menambahkan kegiatan beserta indikator.
     */
    public function store(Request $request)
    {
        if ($request->user()->role !== 'super_admin') {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk menambahkan data kegiatan.',
            ], 403);
        }

        $validated = $request->validate(
            $this->aturanValidasi(),
            $this->pesanValidasi(),
            $this->namaAtribut()
        );

        $kegiatan = DB::transaction(function () use (
            $validated,
            $request
        ) {
            $dataIndikator = $validated['indikator'];

            unset($validated['indikator']);

            $kegiatan = Kegiatan::create($validated);

            $kegiatan->indikator()->create($dataIndikator);

            $kegiatan->load($this->relasiKegiatan());

            AuditLog::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'CREATE',
                'nama_tabel' => 'kegiatans',
                'id_data' => $kegiatan->id_kegiatan,
                'data_sebelum' => null,
                'data_sesudah' => $kegiatan->toArray(),
                'waktu_aktivitas' => now(),
                'keterangan' => 'Menambahkan Kegiatan beserta Indikator.',
            ]);

            return $kegiatan;
        });

        return response()->json([
            'message' => 'Kegiatan beserta Indikator berhasil ditambahkan.',
            'data' => $kegiatan,
        ], 201);
    }

    /**
     * Menampilkan detail kegiatan.
     * Hanya Super Admin yang dapat mengakses Master Data.
     */
    public function show(Request $request, string $id)
    {
        if ($request->user()->role !== 'super_admin') {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk mengakses fitur ini.',
            ], 403);
        }

        $kegiatan = Kegiatan::with($this->relasiKegiatan())
            ->find($id);

        if (!$kegiatan) {
            return response()->json([
                'message' => 'Data kegiatan tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'message' => 'Detail kegiatan berhasil diambil.',
            'data' => $kegiatan,
        ]);
    }

    /**
     * Memperbarui kegiatan dan/atau indikatornya.
     */
    public function update(Request $request, string $id)
    {
        if ($request->user()->role !== 'super_admin') {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk memperbarui data kegiatan.',
            ], 403);
        }

        $kegiatan = Kegiatan::with('indikator')->find($id);

        if (!$kegiatan) {
            return response()->json([
                'message' => 'Data kegiatan tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate(
            $this->aturanValidasi(true, $kegiatan->id_kegiatan),
            $this->pesanValidasi(),
            $this->namaAtribut()
        );

        $kegiatan = DB::transaction(function () use (
            $kegiatan,
            $validated,
            $request
        ) {
            $kegiatan->load($this->relasiKegiatan());

            $sebelum = $kegiatan->toArray();

            $dataIndikator = $validated['indikator'] ?? null;

            unset($validated['indikator']);

            $kegiatan->update($validated);

            if ($dataIndikator !== null) {
                if ($kegiatan->indikator) {
                    $kegiatan->indikator->update($dataIndikator);
                } else {
                    $kegiatan->indikator()->create($dataIndikator);
                }
            }

            $kegiatan->refresh();
            $kegiatan->load($this->relasiKegiatan());

            AuditLog::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'UPDATE',
                'nama_tabel' => 'kegiatans',
                'id_data' => $kegiatan->id_kegiatan,
                'data_sebelum' => $sebelum,
                'data_sesudah' => $kegiatan->toArray(),
                'waktu_aktivitas' => now(),
                'keterangan' => 'Memperbarui Kegiatan dan/atau Indikator.',
            ]);

            return $kegiatan;
        });

        return response()->json([
            'message' => 'Kegiatan beserta data terkait berhasil diperbarui.',
            'data' => $kegiatan,
        ]);
    }

    /**
     * Master Data Kegiatan tidak dapat dihapus melalui API.
     */
    public function destroy(Request $request, string $id)
    {
        if ($request->user()->role !== 'super_admin') {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk menghapus data kegiatan.',
            ], 403);
        }

        $kegiatan = Kegiatan::find($id);

        if (!$kegiatan) {
            return response()->json([
                'message' => 'Data kegiatan tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'message' => 'Master Data Kegiatan tidak dapat dihapus agar tetap tersedia untuk penggunaan lintas tahun.',
        ], 422);
    }
}