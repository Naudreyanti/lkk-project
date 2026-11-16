<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SubKegiatan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SubKegiatanController extends Controller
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
            'id_kegiatan' => 'Kegiatan',
            'kode_sub_kegiatan' => 'Kode Sub Kegiatan',
            'nama_sub_kegiatan' => 'Nama Sub Kegiatan',
            'deskripsi' => 'Deskripsi',
            'status' => 'Status',
        ];
    }

    /**
     * Memeriksa akses Sub Kegiatan melalui relasi:
     * Sub Kegiatan -> Kegiatan -> Program -> Bidang.
     */
    private function memilikiAkses(
        SubKegiatan $subKegiatan,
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

            return $subKegiatan->kegiatan()
                ->whereHas('program.bidangs', function ($q) use ($user) {
                    $q->where('bidangs.id', $user->bidang_id);
                })
                ->exists();
        }

        return false;
    }

    /**
     * Menampilkan daftar Sub Kegiatan.
     * Admin Bidang hanya dapat melihat data
     * dari Program yang terhubung dengan bidangnya.
     */
    public function index(Request $request)
    {
        $query = SubKegiatan::with('kegiatan.program.bidangs');

        $user = $request->user();

        if ($user->role === 'admin_bidang') {
            $query->whereHas(
                'kegiatan.program.bidangs',
                function ($q) use ($user) {
                    $q->where('bidangs.id', $user->bidang_id);
                }
            );
        }

        $data = $query
            ->orderBy('kode_sub_kegiatan')
            ->get();

        return response()->json([
            'message' => 'Data sub kegiatan berhasil diambil.',
            'data' => $data,
        ]);
    }

    /**
     * Menambahkan Sub Kegiatan.
     * Hanya Super Admin yang dapat menambahkan.
     *
     * Sub Kegiatan tidak menggunakan status Aktif/Nonaktif.
     */
    public function store(Request $request)
    {
        if ($request->user()->role !== 'super_admin') {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk menambahkan data sub kegiatan.',
            ], 403);
        }

        $validated = $request->validate([
            'id_kegiatan' => [
                'required',
                'uuid',
                'exists:kegiatans,id_kegiatan',
            ],

            'kode_sub_kegiatan' => [
                'required',
                'string',
                'max:255',
            ],

            'nama_sub_kegiatan' => [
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

        $sudahAda = SubKegiatan::where(
            'id_kegiatan',
            $validated['id_kegiatan']
        )->where(
            'kode_sub_kegiatan',
            $validated['kode_sub_kegiatan']
        )->exists();

        if ($sudahAda) {
            return response()->json([
                'message' => 'Kode sub kegiatan sudah digunakan dalam kegiatan tersebut.',
            ], 422);
        }

        $subKegiatan = DB::transaction(function () use ($validated, $request) {
            $subKegiatan = SubKegiatan::create($validated);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'CREATE',
                'nama_tabel' => 'sub_kegiatans',
                'id_data' => $subKegiatan->id_sub_kegiatan,
                'data_sebelum' => null,
                'data_sesudah' => $subKegiatan->toArray(),
                'waktu_aktivitas' => now(),
                'keterangan' => 'Menambahkan data Sub Kegiatan Master Data.',
            ]);

            return $subKegiatan;
        });

        return response()->json([
            'message' => 'Sub kegiatan berhasil ditambahkan.',
            'data' => $subKegiatan->load('kegiatan.program.bidangs'),
        ], 201);
    }

    /**
     * Menampilkan detail Sub Kegiatan.
     */
    public function show(Request $request, string $id)
    {
        $subKegiatan = SubKegiatan::with('kegiatan.program.bidangs')
            ->find($id);

        if (!$subKegiatan) {
            return response()->json([
                'message' => 'Data sub kegiatan tidak ditemukan.',
            ], 404);
        }

        if (!$this->memilikiAkses($subKegiatan, $request)) {
            return response()->json([
                'message' => 'Kamu tidak memiliki akses ke data sub kegiatan ini.',
            ], 403);
        }

        return response()->json([
            'message' => 'Detail sub kegiatan berhasil diambil.',
            'data' => $subKegiatan,
        ]);
    }

    /**
     * Memperbarui Sub Kegiatan.
     * Hanya Super Admin yang dapat memperbarui.
     */
    public function update(Request $request, string $id)
    {
        if ($request->user()->role !== 'super_admin') {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk memperbarui data sub kegiatan.',
            ], 403);
        }

        $subKegiatan = SubKegiatan::find($id);

        if (!$subKegiatan) {
            return response()->json([
                'message' => 'Data sub kegiatan tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate([
            'id_kegiatan' => [
                'sometimes',
                'required',
                'uuid',
                'exists:kegiatans,id_kegiatan',
            ],

            'kode_sub_kegiatan' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            'nama_sub_kegiatan' => [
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

        $idKegiatan = $validated['id_kegiatan']
            ?? $subKegiatan->id_kegiatan;

        $kodeSubKegiatan = $validated['kode_sub_kegiatan']
            ?? $subKegiatan->kode_sub_kegiatan;

        $sudahAda = SubKegiatan::where(
            'id_kegiatan',
            $idKegiatan
        )->where(
            'kode_sub_kegiatan',
            $kodeSubKegiatan
        )->where(
            'id_sub_kegiatan',
            '!=',
            $id
        )->exists();

        if ($sudahAda) {
            return response()->json([
                'message' => 'Kode sub kegiatan sudah digunakan dalam kegiatan tersebut.',
            ], 422);
        }

        DB::transaction(function () use (
            $subKegiatan,
            $validated,
            $request
        ) {
            $sebelum = $subKegiatan->getOriginal();

            $subKegiatan->update($validated);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'UPDATE',
                'nama_tabel' => 'sub_kegiatans',
                'id_data' => $subKegiatan->id_sub_kegiatan,
                'data_sebelum' => $sebelum,
                'data_sesudah' => $subKegiatan->fresh()->toArray(),
                'waktu_aktivitas' => now(),
                'keterangan' => 'Memperbarui data Sub Kegiatan.',
            ]);
        });

        return response()->json([
            'message' => 'Sub kegiatan berhasil diperbarui.',
            'data' => $subKegiatan->fresh()->load('kegiatan.program.bidangs'),
        ]);
    }

    /**
     * Master Data Sub Kegiatan tidak dapat dihapus.
     *
     * Data tetap dipertahankan agar tersedia untuk
     * penggunaan Target Kinerja lintas tahun.
     */
    public function destroy(Request $request, string $id)
    {
        if ($request->user()->role !== 'super_admin') {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk menghapus data sub kegiatan.',
            ], 403);
        }

        $subKegiatan = SubKegiatan::find($id);

        if (!$subKegiatan) {
            return response()->json([
                'message' => 'Data sub kegiatan tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'message' => 'Master Data Sub Kegiatan tidak dapat dihapus agar tetap tersedia untuk penggunaan lintas tahun.',
        ], 422);
    }
}