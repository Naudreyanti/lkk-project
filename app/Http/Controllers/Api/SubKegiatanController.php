<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Kegiatan;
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
            'array' => ':attribute harus berupa daftar.',
            'max' => ':attribute maksimal :max karakter.',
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

    private function aturanValidasi(bool $update = false): array
    {
        $awalan = $update ? 'sometimes' : 'required';

        return [
            'id_kegiatan' => $update
                ? ['prohibited']
                : [
                    'required',
                    'uuid',
                    'exists:kegiatans,id_kegiatan',
                ],

            'kode_sub_kegiatan' => [
                'prohibited',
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
        ];
    }

    /**
     * Membuat kode Sub Kegiatan secara otomatis.
     * Format: Kode Kegiatan + . + nomor urut empat digit.
     */
    private function buatKodeSubKegiatan(string $idKegiatan): string
    {
        $kegiatan = Kegiatan::where(
            'id_kegiatan',
            $idKegiatan
        )->lockForUpdate()->firstOrFail();

        $prefix = $kegiatan->kode_kegiatan . '.';

        $subKegiatan = SubKegiatan::where(
            'id_kegiatan',
            $idKegiatan
        )->get(['kode_sub_kegiatan']);

        $nomorTerbesar = 0;

        foreach ($subKegiatan as $data) {
            $kode = $data->kode_sub_kegiatan;

            if (!str_starts_with($kode, $prefix)) {
                continue;
            }

            $nomor = substr($kode, strlen($prefix));

            if (preg_match('/^\d{4}$/', $nomor)) {
                $nomorTerbesar = max(
                    $nomorTerbesar,
                    (int) $nomor
                );
            }
        }

        $nomorBerikutnya = $nomorTerbesar + 1;

        return $prefix . str_pad(
            (string) $nomorBerikutnya,
            4,
            '0',
            STR_PAD_LEFT
        );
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

            $kodeSubKegiatan = $this->buatKodeSubKegiatan(
                $validated['id_kegiatan']
            );

            $validated['kode_sub_kegiatan'] = $kodeSubKegiatan;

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
            $this->aturanValidasi(true),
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
                $validated['id_kegiatan'],
                $validated['kode_sub_kegiatan']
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
     * Master Data Sub Kegiatan tidak dapat dihapus melalui API.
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