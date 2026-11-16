<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Program;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProgramController extends Controller
{
    private function pesanValidasi(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'integer' => ':attribute harus berupa bilangan bulat.',
            'exists' => ':attribute yang dipilih tidak ditemukan.',
            'string' => ':attribute harus berupa teks.',
            'array' => ':attribute harus berupa daftar.',
            'distinct' => ':attribute tidak boleh duplikat.',
            'max' => ':attribute maksimal :max karakter.',
            'min' => ':attribute minimal :min.',
            'uuid' => ':attribute harus berupa UUID yang valid.',
            'prohibited' => ':attribute tidak boleh dikirim karena tidak digunakan pada fitur ini.',
        ];
    }

    private function namaAtribut(): array
    {
        return [
            'id_urusan' => 'Urusan',
            'id_bidang' => 'Daftar Bidang',
            'id_bidang.*' => 'Bidang',
            'kode_program' => 'Kode Program',
            'nama_program' => 'Nama Program',
            'deskripsi' => 'Deskripsi',
            'status' => 'Status',
            'tahun' => 'Tahun',
        ];
    }

    /**
     * Memastikan Kode Program unik secara global.
     */
    private function pastikanKodeProgramUnik(
        string $kodeProgram,
        ?string $ignoreId = null
    ): void {
        $query = Program::where('kode_program', $kodeProgram);

        if ($ignoreId !== null) {
            $query->where('id_program', '!=', $ignoreId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'kode_program' => [
                    'Kode Program sudah digunakan. Setiap Program harus memiliki Kode Program yang unik.',
                ],
            ]);
        }
    }

    /**
     * Menampilkan daftar Program.
     * Admin Bidang hanya dapat melihat Program
     * yang terhubung dengan bidangnya sendiri.
     *
     * Informasi Urusan tidak ditampilkan pada endpoint bersama.
     */
    public function index(Request $request)
    {
        $query = Program::with('bidangs');

        if ($request->user()->role === 'admin_bidang') {
            $query->whereHas('bidangs', function ($q) use ($request) {
                $q->where(
                    'bidangs.id',
                    $request->user()->bidang_id
                );
            });
        }

        $programs = $query
            ->orderBy('kode_program')
            ->get();

        return response()->json([
            'message' => 'Data program berhasil diambil.',
            'data' => $programs,
        ]);
    }

    /**
     * Menambahkan Program baru.
     * Hanya Super Admin yang dapat menambahkan.
     *
     * Satu Program dapat dihubungkan dengan beberapa Bidang.
     * Program boleh memiliki Urusan atau berdiri sendiri.
     */
    public function store(Request $request)
    {
        if ($request->user()->role !== 'super_admin') {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk menambahkan data program.',
            ], 403);
        }

        $validated = $request->validate([
            'id_urusan' => [
                'nullable',
                'uuid',
                'exists:urusans,id_urusan',
            ],

            'id_bidang' => [
                'required',
                'array',
                'min:1',
            ],

            'id_bidang.*' => [
                'required',
                'integer',
                'distinct',
                'exists:bidangs,id',
            ],

            'kode_program' => [
                'required',
                'string',
                'max:255',
            ],

            'nama_program' => [
                'required',
                'string',
                'max:255',
            ],

            'deskripsi' => [
                'nullable',
                'string',
            ],

            'status' => [
                'prohibited',
            ],

            'tahun' => [
                'prohibited',
            ],
        ], $this->pesanValidasi(), $this->namaAtribut());

        $this->pastikanKodeProgramUnik(
            $validated['kode_program']
        );

        $program = DB::transaction(function () use (
            $validated,
            $request
        ) {
            $idBidang = $validated['id_bidang'];

            unset($validated['id_bidang']);

            // Simpan Program beserta id_urusan jika dipilih.
            // Jika tidak dipilih, id_urusan bernilai null.
            $program = Program::create($validated);

            // Hubungkan Program dengan seluruh Bidang pilihan.
            $program->bidangs()->sync($idBidang);

            $program->load('bidangs');

            AuditLog::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'CREATE',
                'nama_tabel' => 'programs',
                'id_data' => $program->id_program,
                'data_sebelum' => null,
                'data_sesudah' => $program->toArray(),
                'keterangan' => 'Menambahkan data Program, relasi Urusan, dan relasi Bidang pada Master Data.',
            ]);

            return $program;
        });

        return response()->json([
            'message' => 'Program berhasil ditambahkan.',
            'data' => $program,
        ], 201);
    }

    /**
     * Menampilkan detail Program.
     */
    public function show(Request $request, string $id)
    {
        $program = Program::with('bidangs')
            ->find($id);

        if (!$program) {
            return response()->json([
                'message' => 'Data program tidak ditemukan.',
            ], 404);
        }

        if ($request->user()->role === 'admin_bidang') {
            $memilikiAkses = $program->bidangs()
                ->where(
                    'bidangs.id',
                    $request->user()->bidang_id
                )
                ->exists();

            if (!$memilikiAkses) {
                return response()->json([
                    'message' => 'Kamu tidak memiliki akses ke data program ini.',
                ], 403);
            }
        }

        return response()->json([
            'message' => 'Detail program berhasil diambil.',
            'data' => $program,
        ]);
    }

    /**
     * Memperbarui Program.
     * Hanya Super Admin yang dapat memperbarui.
     *
     * Jika id_bidang dikirim, seluruh relasi Bidang
     * akan disesuaikan dengan daftar yang dikirim.
     *
     * Jika id_bidang tidak dikirim, relasi lama dipertahankan.
     *
     * Jika id_urusan tidak dikirim, Urusan lama dipertahankan.
     * Jika id_urusan dikirim null, relasi Urusan dihapus.
     */
    public function update(Request $request, string $id)
    {
        if ($request->user()->role !== 'super_admin') {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk mengubah data program.',
            ], 403);
        }

        $program = Program::with('bidangs')->find($id);

        if (!$program) {
            return response()->json([
                'message' => 'Data program tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate([
            'id_urusan' => [
                'sometimes',
                'nullable',
                'uuid',
                'exists:urusans,id_urusan',
            ],

            'id_bidang' => [
                'sometimes',
                'required',
                'array',
                'min:1',
            ],

            'id_bidang.*' => [
                'required',
                'integer',
                'distinct',
                'exists:bidangs,id',
            ],

            'kode_program' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            'nama_program' => [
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

            'status' => [
                'prohibited',
            ],

            'tahun' => [
                'prohibited',
            ],
        ], $this->pesanValidasi(), $this->namaAtribut());

        $kodeProgram = $validated['kode_program']
            ?? $program->kode_program;

        $this->pastikanKodeProgramUnik(
            $kodeProgram,
            $program->id_program
        );

        $program = DB::transaction(function () use (
            $program,
            $validated,
            $request
        ) {
            $program->load('bidangs');

            // Simpan kondisi data sebelum perubahan.
            $dataSebelum = $program->toArray();

            $idBidang = $validated['id_bidang'] ?? null;

            unset($validated['id_bidang']);

            // Perbarui atribut utama Program, termasuk id_urusan.
            $program->update($validated);

            // Perbarui relasi hanya jika id_bidang dikirim.
            if ($idBidang !== null) {
                $program->bidangs()->sync($idBidang);
            }

            $program->refresh();
            $program->load('bidangs');

            AuditLog::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'UPDATE',
                'nama_tabel' => 'programs',
                'id_data' => $program->id_program,
                'data_sebelum' => $dataSebelum,
                'data_sesudah' => $program->toArray(),
                'keterangan' => 'Memperbarui data Program, relasi Urusan, dan/atau relasi Bidang.',
            ]);

            return $program;
        });

        return response()->json([
            'message' => 'Program berhasil diperbarui.',
            'data' => $program,
        ]);
    }

    /**
     * Master Data Program tidak dapat dihapus.
     *
     * Data tetap dipertahankan agar tersedia untuk
     * penggunaan Target Kinerja lintas tahun.
     */
    public function destroy(Request $request, string $id)
    {
        if ($request->user()->role !== 'super_admin') {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk menghapus data program.',
            ], 403);
        }

        $program = Program::find($id);

        if (!$program) {
            return response()->json([
                'message' => 'Data program tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'message' => 'Master Data Program tidak dapat dihapus agar tetap tersedia untuk penggunaan lintas tahun.',
        ], 422);
    }
}