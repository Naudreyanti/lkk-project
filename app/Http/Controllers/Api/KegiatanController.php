<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Kegiatan;
use App\Models\Program;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class KegiatanController extends Controller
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

    private function aturanValidasi(bool $update = false): array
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

            'kode_kegiatan' => ['prohibited'],

            'nama_kegiatan' => [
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

            'indikator.nama_indikator' => [
                $awalan,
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

    private function buatKodeKegiatan(string $idProgram): string
    {
        // Mengunci Program agar pembuatan Kegiatan
        // pada Program yang sama tidak menghasilkan kode duplikat.
        $program = Program::where('id_program', $idProgram)
            ->lockForUpdate()
            ->first();

        if (!$program) {
            throw new RuntimeException(
                'Program yang dipilih tidak ditemukan.'
            );
        }

        $prefix = $program->kode_program . '.2.';

        $kodeKegiatanTerakhir = Kegiatan::where(
            'id_program',
            $idProgram
        )->pluck('kode_kegiatan');

        $nomorTerbesar = 0;

        foreach ($kodeKegiatanTerakhir as $kode) {
            if (str_starts_with($kode, $prefix)) {
                $suffix = substr($kode, strlen($prefix));

                if (ctype_digit($suffix)) {
                    $nomorTerbesar = max(
                        $nomorTerbesar,
                        (int) $suffix
                    );
                }
            }
        }

        $nomorBerikutnya = $nomorTerbesar + 1;

        return $prefix . str_pad(
            (string) $nomorBerikutnya,
            2,
            '0',
            STR_PAD_LEFT
        );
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

            $kodeKegiatan = $this->buatKodeKegiatan(
                $validated['id_program']
            );

            unset($validated['indikator']);

            $validated['kode_kegiatan'] = $kodeKegiatan;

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
            $this->aturanValidasi(true),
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