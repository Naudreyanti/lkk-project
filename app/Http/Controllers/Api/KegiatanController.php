<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Kegiatan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KegiatanController extends Controller
{
    private function pesanValidasi(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'uuid' => ':attribute harus berupa UUID yang valid.',
            'exists' => ':attribute yang dipilih tidak ditemukan.',
            'string' => ':attribute harus berupa teks.',
            'max' => ':attribute maksimal :max karakter.',
            'prohibited' => ':attribute tidak boleh dikirim karena tidak digunakan pada fitur ini.',
        ];
    }

    private function namaAtribut(): array
    {
        return [
            'id_program' => 'Program',
            'kode_kegiatan' => 'Kode Kegiatan',
            'nama_kegiatan' => 'Nama Kegiatan',
            'deskripsi' => 'Deskripsi',
            'status' => 'Status',
        ];
    }

    /**
     * Memeriksa akses Kegiatan berdasarkan relasi
     * Program dengan Bidang melalui tabel pivot.
     */
    private function memilikiAkses(
        Kegiatan $kegiatan,
        Request $request
    ): bool {
        $user = $request->user();

        if (!$user) {
            return false;
        }

        if ($user->role === 'super_admin') {
            return true;
        }

        if ($user->role === 'admin_bidang') {
            if (!$user->bidang_id) {
                return false;
            }

            return $kegiatan->program()
                ->whereHas('bidangs', function ($q) use ($user) {
                    $q->where('bidangs.id', $user->bidang_id);
                })
                ->exists();
        }

        return false;
    }

    /**
     * Menampilkan daftar Kegiatan.
     * Admin Bidang hanya dapat melihat Kegiatan
     * dari Program yang terhubung dengan bidangnya.
     */
    public function index(Request $request)
    {
        $query = Kegiatan::with('program.bidangs');

        $user = $request->user();

        if ($user->role === 'admin_bidang') {
            $query->whereHas('program.bidangs', function ($q) use ($user) {
                $q->where('bidangs.id', $user->bidang_id);
            });
        }

        $data = $query
            ->orderBy('kode_kegiatan')
            ->get();

        return response()->json([
            'message' => 'Data kegiatan berhasil diambil.',
            'data' => $data,
        ]);
    }

    /**
     * Menambahkan Kegiatan.
     * Hanya Super Admin yang dapat menambahkan.
     *
     * Kegiatan tidak menggunakan status Aktif/Nonaktif.
     */
    public function store(Request $request)
    {
        if ($request->user()->role !== 'super_admin') {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk menambahkan data kegiatan.',
            ], 403);
        }

        $validated = $request->validate([
            'id_program' => [
                'required',
                'uuid',
                'exists:programs,id_program',
            ],

            'kode_kegiatan' => [
                'required',
                'string',
                'max:255',
            ],

            'nama_kegiatan' => [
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
        ], $this->pesanValidasi(), $this->namaAtribut());

        $sudahAda = Kegiatan::where(
            'id_program',
            $validated['id_program']
        )->where(
            'kode_kegiatan',
            $validated['kode_kegiatan']
        )->exists();

        if ($sudahAda) {
            return response()->json([
                'message' => 'Kode kegiatan sudah digunakan dalam program tersebut.',
            ], 422);
        }

        $kegiatan = DB::transaction(function () use ($validated, $request) {
            $kegiatan = Kegiatan::create($validated);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'CREATE',
                'nama_tabel' => 'kegiatans',
                'id_data' => $kegiatan->id_kegiatan,
                'data_sebelum' => null,
                'data_sesudah' => $kegiatan->toArray(),
                'waktu_aktivitas' => now(),
                'keterangan' => 'Menambahkan data Kegiatan Master Data.',
            ]);

            return $kegiatan;
        });

        return response()->json([
            'message' => 'Kegiatan berhasil ditambahkan.',
            'data' => $kegiatan->load('program.bidangs'),
        ], 201);
    }

    /**
     * Menampilkan detail Kegiatan.
     */
    public function show(Request $request, string $id)
    {
        $kegiatan = Kegiatan::with('program.bidangs')
            ->find($id);

        if (!$kegiatan) {
            return response()->json([
                'message' => 'Data kegiatan tidak ditemukan.',
            ], 404);
        }

        if (!$this->memilikiAkses($kegiatan, $request)) {
            return response()->json([
                'message' => 'Kamu tidak memiliki akses ke data kegiatan ini.',
            ], 403);
        }

        return response()->json([
            'message' => 'Detail kegiatan berhasil diambil.',
            'data' => $kegiatan,
        ]);
    }

    /**
     * Memperbarui Kegiatan.
     * Hanya Super Admin yang dapat memperbarui.
     */
    public function update(Request $request, string $id)
    {
        if ($request->user()->role !== 'super_admin') {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk memperbarui data kegiatan.',
            ], 403);
        }

        $kegiatan = Kegiatan::find($id);

        if (!$kegiatan) {
            return response()->json([
                'message' => 'Data kegiatan tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate([
            'id_program' => [
                'sometimes',
                'required',
                'uuid',
                'exists:programs,id_program',
            ],

            'kode_kegiatan' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            'nama_kegiatan' => [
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
        ], $this->pesanValidasi(), $this->namaAtribut());

        $idProgram = $validated['id_program']
            ?? $kegiatan->id_program;

        $kodeKegiatan = $validated['kode_kegiatan']
            ?? $kegiatan->kode_kegiatan;

        $sudahAda = Kegiatan::where(
            'id_program',
            $idProgram
        )->where(
            'kode_kegiatan',
            $kodeKegiatan
        )->where(
            'id_kegiatan',
            '!=',
            $id
        )->exists();

        if ($sudahAda) {
            return response()->json([
                'message' => 'Kode kegiatan sudah digunakan dalam program tersebut.',
            ], 422);
        }

        DB::transaction(function () use (
            $kegiatan,
            $validated,
            $request
        ) {
            $sebelum = $kegiatan->getOriginal();

            $kegiatan->update($validated);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'UPDATE',
                'nama_tabel' => 'kegiatans',
                'id_data' => $kegiatan->id_kegiatan,
                'data_sebelum' => $sebelum,
                'data_sesudah' => $kegiatan->fresh()->toArray(),
                'waktu_aktivitas' => now(),
                'keterangan' => 'Memperbarui data Kegiatan.',
            ]);
        });

        return response()->json([
            'message' => 'Kegiatan berhasil diperbarui.',
            'data' => $kegiatan->fresh()->load('program.bidangs'),
        ]);
    }

    /**
     * Master Data Kegiatan tidak dapat dihapus.
     *
     * Data tetap dipertahankan agar tersedia untuk
     * penggunaan Target Kinerja lintas tahun.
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