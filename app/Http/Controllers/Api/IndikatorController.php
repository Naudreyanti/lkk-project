<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Indikator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;

class IndikatorController extends Controller
{
    /**
     * Relasi lengkap indikator dengan ketiga tingkat hierarki.
     */
    private function relasiIndikator(): array
    {
        return [
            'program.urusan',
            'kegiatan.program.urusan',
            'subKegiatan.kegiatan.program.urusan',
        ];
    }

    private function pesanValidasi(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'uuid' => ':attribute harus berupa UUID yang valid.',
            'exists' => ':attribute yang dipilih tidak ditemukan.',
            'max' => ':attribute maksimal :max karakter.',
        ];
    }

    private function namaAtribut(): array
    {
        return [
            'id_program' => 'Program',
            'id_kegiatan' => 'Kegiatan',
            'id_sub_kegiatan' => 'Sub Kegiatan',
            'nama_indikator' => 'Nama Indikator',
            'deskripsi' => 'Deskripsi',
            'output' => 'Output',
            'penanggung_jawab' => 'Penanggung Jawab',
        ];
    }

    /**
     * Memastikan tepat satu induk indikator dipilih.
     */
    private function indukValid(array $data): bool
    {
        $jumlahInduk = collect([
            $data['id_program'] ?? null,
            $data['id_kegiatan'] ?? null,
            $data['id_sub_kegiatan'] ?? null,
        ])
            ->filter(fn ($id) => !empty($id))
            ->count();

        return $jumlahInduk === 1;
    }

    /**
     * Memeriksa apakah induk sudah memiliki Indikator lain.
     */
    private function indukSudahDigunakan(
        array $data,
        ?string $idDikecualikan = null
    ): bool {
        $kolomInduk = [
            'id_program',
            'id_kegiatan',
            'id_sub_kegiatan',
        ];

        foreach ($kolomInduk as $kolom) {
            $idInduk = $data[$kolom] ?? null;

            if (empty($idInduk)) {
                continue;
            }

            $query = Indikator::where($kolom, $idInduk);

            if ($idDikecualikan !== null) {
                $query->where(
                    'id_indikator',
                    '!=',
                    $idDikecualikan
                );
            }

            if ($query->exists()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Memeriksa apakah terdapat Realisasi lebih dari 0.
     */
    private function memilikiRealisasiPositif(
        Indikator $indikator
    ): bool {
        return $indikator->targetKinerjas()
            ->whereHas('realisasi', function ($query) {
                $query->where('realisasi_volume', '>', 0);
            })
            ->exists();
    }

    /**
     * Menampilkan daftar indikator.
     * Super Admin dan Admin Bidang dapat melihat Master Data.
     */
    public function index(Request $request)
    {
        if (!in_array($request->user()->role, ['super_admin', 'admin_bidang'])) {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk mengakses fitur ini.',
            ], 403);
        }

        $indikators = Indikator::with(
            $this->relasiIndikator()
        )
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'message' => 'Data indikator berhasil diambil.',
            'data' => $indikators,
        ]);
    }

    /**
     * Menambahkan indikator baru.
     * Hanya Super Admin yang dapat menambahkan.
     */
    public function store(Request $request)
    {
        if ($request->user()->role !== 'super_admin') {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk menambahkan indikator.',
            ], 403);
        }

        $validated = $request->validate(
            [
                'id_program' => [
                    'nullable',
                    'uuid',
                    'exists:programs,id_program',
                ],
                'id_kegiatan' => [
                    'nullable',
                    'uuid',
                    'exists:kegiatans,id_kegiatan',
                ],
                'id_sub_kegiatan' => [
                    'nullable',
                    'uuid',
                    'exists:sub_kegiatans,id_sub_kegiatan',
                ],
                'nama_indikator' => [
                    'required',
                    'string',
                    'max:255',
                ],
                'deskripsi' => [
                    'nullable',
                    'string',
                ],
                'output' => [
                    'nullable',
                    'string',
                ],
                'penanggung_jawab' => [
                    'nullable',
                    'string',
                    'max:255',
                ],
            ],
            $this->pesanValidasi(),
            $this->namaAtribut()
        );

        if (!$this->indukValid($validated)) {
            return response()->json([
                'message' => 'Indikator harus terhubung ke tepat satu induk, yaitu Program, Kegiatan, atau Sub Kegiatan.',
            ], 422);
        }

        try {
            return DB::transaction(function () use (
                $request,
                $validated
            ) {
                if ($this->indukSudahDigunakan($validated)) {
                    return response()->json([
                        'message' => 'Induk yang dipilih sudah memiliki Indikator. Setiap Program, Kegiatan, dan Sub Kegiatan hanya boleh memiliki satu Indikator.',
                    ], 422);
                }

                $indikator = Indikator::create($validated);

                AuditLog::create([
                    'user_id' => $request->user()->id,
                    'aktivitas' => 'CREATE',
                    'nama_tabel' => 'indikators',
                    'id_data' => $indikator->id_indikator,
                    'data_sebelum' => null,
                    'data_sesudah' => $indikator->toArray(),
                    'waktu_aktivitas' => now(),
                    'keterangan' => 'Menambahkan data indikator Master Data.',
                ]);

                return response()->json([
                    'message' => 'Indikator berhasil ditambahkan.',
                    'data' => $indikator->load(
                        $this->relasiIndikator()
                    ),
                ], 201);
            });
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                return response()->json([
                    'message' => 'Indikator gagal disimpan karena terjadi konflik data. Silakan periksa kembali data yang dikirim.',
                ], 422);
            }

            throw $e;
        }
    }

    /**
     * Menampilkan detail indikator.
     * Hanya Super Admin yang dapat mengakses Master Data.
     */
    public function show(Request $request, string $id)
    {
        if ($request->user()->role !== 'super_admin') {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk mengakses fitur ini.',
            ], 403);
        }

        $indikator = Indikator::with(
            $this->relasiIndikator()
        )->find($id);

        if (!$indikator) {
            return response()->json([
                'message' => 'Data indikator tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'message' => 'Detail indikator berhasil diambil.',
            'data' => $indikator,
        ]);
    }

    /**
     * Memperbarui data indikator.
     * Hanya Super Admin yang dapat memperbarui.
     */
    public function update(Request $request, string $id)
    {
        if ($request->user()->role !== 'super_admin') {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk memperbarui indikator.',
            ], 403);
        }

        $validated = $request->validate(
            [
                'id_program' => [
                    'sometimes',
                    'nullable',
                    'uuid',
                    'exists:programs,id_program',
                ],
                'id_kegiatan' => [
                    'sometimes',
                    'nullable',
                    'uuid',
                    'exists:kegiatans,id_kegiatan',
                ],
                'id_sub_kegiatan' => [
                    'sometimes',
                    'nullable',
                    'uuid',
                    'exists:sub_kegiatans,id_sub_kegiatan',
                ],
                'nama_indikator' => [
                    'sometimes',
                    'required',
                    'string',
                    'max:255',
                ],
                'deskripsi' => [
                    'sometimes',
                    'nullable',
                    'string',
                ],
                'output' => [
                    'sometimes',
                    'nullable',
                    'string',
                ],
                'penanggung_jawab' => [
                    'sometimes',
                    'nullable',
                    'string',
                    'max:255',
                ],
            ],
            $this->pesanValidasi(),
            $this->namaAtribut()
        );

        return DB::transaction(function () use (
            $request,
            $id,
            $validated
        ) {
            $indikator = Indikator::where(
                'id_indikator',
                $id
            )
                ->lockForUpdate()
                ->first();

            if (!$indikator) {
                return response()->json([
                    'message' => 'Data indikator tidak ditemukan.',
                ], 404);
            }

            /*
             * Jika induk tidak dikirim, gunakan induk lama.
             * Jika induk dikirim, gunakan nilai yang baru.
             */
            $dataInduk = [
                'id_program' => $indikator->id_program,
                'id_kegiatan' => $indikator->id_kegiatan,
                'id_sub_kegiatan' => $indikator->id_sub_kegiatan,
            ];

            foreach (array_keys($dataInduk) as $kolom) {
                if (array_key_exists($kolom, $validated)) {
                    $dataInduk[$kolom] = $validated[$kolom];
                }
            }

            if (!$this->indukValid($dataInduk)) {
                return response()->json([
                    'message' => 'Indikator harus terhubung ke tepat satu induk, yaitu Program, Kegiatan, atau Sub Kegiatan.',
                ], 422);
            }

            /*
             * Periksa duplikasi jika induk berubah.
             */
            $indukBerubah =
                $dataInduk['id_program'] !== $indikator->id_program
                || $dataInduk['id_kegiatan'] !== $indikator->id_kegiatan
                || $dataInduk['id_sub_kegiatan'] !== $indikator->id_sub_kegiatan;

            if (
                $indukBerubah
                && $this->indukSudahDigunakan(
                    $dataInduk,
                    $indikator->id_indikator
                )
            ) {
                return response()->json([
                    'message' => 'Induk yang dipilih sudah memiliki Indikator lain. Setiap Program, Kegiatan, dan Sub Kegiatan hanya boleh memiliki satu Indikator.',
                ], 422);
            }

            /*
             * Indikator yang sudah memiliki Realisasi positif
             * tidak boleh diperbarui.
             */
            if ($this->memilikiRealisasiPositif($indikator)) {
                return response()->json([
                    'message' => 'Indikator tidak dapat diperbarui karena sudah memiliki Realisasi lebih dari 0.',
                ], 422);
            }

            $dataSebelum = $indikator->toArray();

            $indikator->update($validated);

            $indikatorTerbaru = $indikator->fresh();

            AuditLog::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'UPDATE',
                'nama_tabel' => 'indikators',
                'id_data' => $indikator->id_indikator,
                'data_sebelum' => $dataSebelum,
                'data_sesudah' => $indikatorTerbaru->toArray(),
                'waktu_aktivitas' => now(),
                'keterangan' => 'Memperbarui data indikator.',
            ]);

            return response()->json([
                'message' => 'Indikator berhasil diperbarui.',
                'data' => $indikatorTerbaru->load(
                    $this->relasiIndikator()
                ),
            ]);
        });
    }

    /**
     * Menghapus indikator menggunakan Soft Delete.
     */
    public function destroy(Request $request, string $id)
    {
        if ($request->user()->role !== 'super_admin') {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk menghapus indikator.',
            ], 403);
        }

        $indikator = Indikator::find($id);

        if (!$indikator) {
            return response()->json([
                'message' => 'Data indikator tidak ditemukan.',
            ], 404);
        }

        return DB::transaction(function () use (
            $indikator,
            $request
        ) {
            $indikator->load($this->relasiIndikator());

            if (
                DB::table('target_kinerja')
                    ->where('id_indikator', $indikator->id_indikator)
                    ->exists()
            ) {
                return response()->json([
                    'message' => 'Indikator tidak dapat dihapus karena sudah digunakan pada Target Kinerja.',
                ], 422);
            }

            $dataSebelum = $indikator->toArray();

            $indikator->delete();

            AuditLog::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'DELETE',
                'nama_tabel' => 'indikators',
                'id_data' => $indikator->id_indikator,
                'data_sebelum' => $dataSebelum,
                'data_sesudah' => null,
                'waktu_aktivitas' => now(),
                'keterangan' => 'Menghapus data indikator menggunakan Soft Delete.',
            ]);

            return response()->json([
                'message' => 'Indikator berhasil dihapus.',
            ]);
        });
    }
}