<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Satuan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Database\QueryException;

class SatuanController extends Controller
{
    private function pesanValidasi(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'max' => ':attribute maksimal :max karakter.',
            'unique' => ':attribute sudah tersedia.',
        ];
    }

    private function namaAtribut(): array
    {
        return [
            'nama_satuan' => 'Nama Satuan',
        ];
    }

    /**
     * Memastikan hanya Super Admin yang dapat mengelola Satuan.
     */
    private function hanyaSuperAdmin(Request $request): bool
    {
        return $request->user()?->role === 'super_admin';
    }

    /**
     * Mencatat aktivitas ke Audit Log.
     */
    private function catatAudit(
        string $aktivitas,
        string $idData,
        ?array $dataSebelum,
        ?array $dataSesudah,
        string $keterangan
    ): void {
        AuditLog::create([
            'user_id' => auth()->id(),
            'aktivitas' => $aktivitas,
            'nama_tabel' => 'satuans',
            'id_data' => $idData,
            'data_sebelum' => $dataSebelum,
            'data_sesudah' => $dataSesudah,
            'waktu_aktivitas' => now(),
            'keterangan' => $keterangan,
        ]);
    }

    /**
     * Menampilkan seluruh Master Satuan.
     * Super Admin dan Admin Bidang dapat melihat.
     */
    public function index()
    {
        $data = Satuan::orderBy('nama_satuan')->get();

        return response()->json([
            'message' => 'Data Satuan berhasil diambil.',
            'data' => $data,
        ]);
    }

    /**
     * Menampilkan detail Satuan.
     * Super Admin dan Admin Bidang dapat melihat.
     */
    public function show(Satuan $satuan)
    {
        return response()->json([
            'message' => 'Detail Satuan berhasil diambil.',
            'data' => $satuan,
        ]);
    }

    /**
     * Menambahkan Satuan baru.
     * Hanya Super Admin yang dapat menambahkan.
     */
    public function store(Request $request)
    {
        if (!$this->hanyaSuperAdmin($request)) {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk menambahkan Satuan.',
            ], 403);
        }

        $request->merge([
            'nama_satuan' => trim(
                (string) $request->input('nama_satuan', '')
            ),
        ]);

        $validated = $request->validate(
            [
                'nama_satuan' => [
                    'required',
                    'string',
                    'max:100',
                    Rule::unique('satuans', 'nama_satuan'),
                ],
            ],
            $this->pesanValidasi(),
            $this->namaAtribut()
        );

        $satuan = DB::transaction(function () use ($validated) {
            $satuan = Satuan::create($validated);

            $this->catatAudit(
                'CREATE',
                $satuan->id_satuan,
                null,
                $satuan->toArray(),
                'Menambahkan Master Satuan ' . $satuan->nama_satuan
            );

            return $satuan;
        });

        return response()->json([
            'message' => 'Satuan berhasil ditambahkan.',
            'data' => $satuan,
        ], 201);
    }

    /**
     * Mengubah nama Satuan.
     * Hanya Super Admin yang dapat memperbarui.
     */
    public function update(Request $request, Satuan $satuan)
    {
        if (!$this->hanyaSuperAdmin($request)) {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk memperbarui Satuan.',
            ], 403);
        }

        $request->merge([
            'nama_satuan' => trim(
                (string) $request->input('nama_satuan', '')
            ),
        ]);

        $validated = $request->validate(
            [
                'nama_satuan' => [
                    'required',
                    'string',
                    'max:100',
                    Rule::unique('satuans', 'nama_satuan')
                        ->ignore($satuan->id_satuan, 'id_satuan'),
                ],
            ],
            $this->pesanValidasi(),
            $this->namaAtribut()
        );

        $satuan = DB::transaction(function () use (
            $validated,
            $satuan
        ) {
            $satuan = Satuan::where(
                'id_satuan',
                $satuan->id_satuan
            )
                ->lockForUpdate()
                ->firstOrFail();

            $dataSebelum = $satuan->toArray();

            $satuan->update($validated);

            $satuan->refresh();

            $this->catatAudit(
                'UPDATE',
                $satuan->id_satuan,
                $dataSebelum,
                $satuan->toArray(),
                'Memperbarui Master Satuan ' . $satuan->nama_satuan
            );

            return $satuan;
        });

        return response()->json([
            'message' => 'Satuan berhasil diperbarui.',
            'data' => $satuan,
        ]);
    }

    /**
     * Menghapus Satuan jika belum digunakan Target Kinerja.
     * Hanya Super Admin yang dapat menghapus.
     */
    public function destroy(Request $request, Satuan $satuan)
    {
        if (!$this->hanyaSuperAdmin($request)) {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk menghapus Satuan.',
            ], 403);
        }

        try {
            $hasil = DB::transaction(function () use ($satuan) {
                $satuan = Satuan::where(
                    'id_satuan',
                    $satuan->id_satuan
                )
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($satuan->targetKinerjas()->exists()) {
                    return false;
                }

                $dataSebelum = $satuan->toArray();

                $this->catatAudit(
                    'DELETE',
                    $satuan->id_satuan,
                    $dataSebelum,
                    null,
                    'Menghapus Master Satuan ' . $satuan->nama_satuan
                );

                $satuan->delete();

                return true;
            });
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                return response()->json([
                    'message' => 'Satuan tidak dapat dihapus karena sudah digunakan oleh Target Kinerja.',
                ], 422);
            }

            throw $e;
        }

        if (!$hasil) {
            return response()->json([
                'message' => 'Satuan tidak dapat dihapus karena sudah digunakan oleh Target Kinerja.',
            ], 422);
        }

        return response()->json([
            'message' => 'Satuan berhasil dihapus.',
        ]);
    }
}