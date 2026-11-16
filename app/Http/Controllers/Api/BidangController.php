<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Bidang;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BidangController extends Controller
{
    private function pesanValidasi(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'max' => ':attribute maksimal :max karakter.',
            'unique' => ':attribute sudah digunakan.',
        ];
    }

    private function namaAtribut(): array
    {
        return [
            'nama_bidang' => 'Nama Bidang',
        ];
    }

    public function index(): JsonResponse
    {
        $bidangs = Bidang::query()
            ->withCount(['users', 'programs'])
            ->orderBy('nama_bidang')
            ->get();

        return response()->json([
            'message' => 'Daftar bidang berhasil diambil.',
            'data' => $bidangs,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate(
            [
                'nama_bidang' => [
                    'required',
                    'string',
                    'max:255',
                    'unique:bidangs,nama_bidang',
                ],
            ],
            $this->pesanValidasi(),
            $this->namaAtribut()
        );

        $bidang = DB::transaction(function () use ($request, $validated) {
            $bidang = Bidang::create($validated);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'Tambah Bidang',
                'nama_tabel' => 'bidangs',
                'id_data' => (string) $bidang->id,
                'data_sebelum' => null,
                'data_sesudah' => $bidang->toArray(),
                'keterangan' => 'Menambahkan bidang baru.',
            ]);

            return $bidang;
        });

        return response()->json([
            'message' => 'Bidang berhasil ditambahkan.',
            'data' => $bidang,
        ], 201);
    }

    public function show(Bidang $bidang): JsonResponse
    {
        return response()->json([
            'message' => 'Detail bidang berhasil diambil.',
            'data' => $bidang->loadCount(['users', 'programs']),
        ]);
    }

    public function update(
        Request $request,
        Bidang $bidang
    ): JsonResponse {
        $validated = $request->validate(
            [
                'nama_bidang' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('bidangs', 'nama_bidang')
                        ->ignore($bidang->id),
                ],
            ],
            $this->pesanValidasi(),
            $this->namaAtribut()
        );

        DB::transaction(function () use ($request, $bidang, $validated) {
            $dataSebelum = $bidang->toArray();

            $bidang->update($validated);
            $bidang->refresh();

            AuditLog::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'Ubah Bidang',
                'nama_tabel' => 'bidangs',
                'id_data' => (string) $bidang->id,
                'data_sebelum' => $dataSebelum,
                'data_sesudah' => $bidang->toArray(),
                'keterangan' => 'Memperbarui data bidang.',
            ]);
        });

        return response()->json([
            'message' => 'Bidang berhasil diperbarui.',
            'data' => $bidang->fresh(),
        ]);
    }

    public function destroy(
        Request $request,
        Bidang $bidang
    ): JsonResponse {
        if (
            $bidang->users()->exists() ||
            $bidang->programs()->exists()
        ) {
            return response()->json([
                'message' => 'Bidang tidak dapat dihapus karena masih memiliki pengguna atau data Program.',
            ], 422);
        }

        DB::transaction(function () use ($request, $bidang) {
            $dataSebelum = $bidang->toArray();

            AuditLog::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'Hapus Bidang',
                'nama_tabel' => 'bidangs',
                'id_data' => (string) $bidang->id,
                'data_sebelum' => $dataSebelum,
                'data_sesudah' => null,
                'keterangan' => 'Menghapus data bidang.',
            ]);

            $bidang->delete();
        });

        return response()->json([
            'message' => 'Bidang berhasil dihapus.',
        ]);
    }
}