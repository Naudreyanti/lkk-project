<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Periode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Validation\Rule;

class PeriodeController extends Controller
{
    private function pesanValidasi(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'integer' => ':attribute harus berupa bilangan bulat.',
            'string' => ':attribute harus berupa teks.',
            'min' => ':attribute minimal :min.',
            'max' => ':attribute maksimal :max.',
            'between' => ':attribute harus berada di antara :min sampai :max.',
            'in' => ':attribute yang dipilih tidak valid.',
        ];
    }

    private function namaAtribut(): array
    {
        return [
            'tahun' => 'Tahun',
            'bulan' => 'Bulan',
            'nama_periode' => 'Nama Periode',
            'status' => 'Status Periode',
        ];
    }

    private function isSuperAdmin(): bool
    {
        return Auth::user()?->role === 'super_admin';
    }

    private function catatAudit(
        string $aktivitas,
        string $idData,
        ?array $dataSebelum,
        ?array $dataSesudah,
        string $keterangan
    ): void {
        AuditLog::create([
            'user_id' => Auth::id(),
            'aktivitas' => $aktivitas,
            'nama_tabel' => 'periodes',
            'id_data' => $idData,
            'data_sebelum' => $dataSebelum,
            'data_sesudah' => $dataSesudah,
            'waktu_aktivitas' => now(),
            'keterangan' => $keterangan,
        ]);
    }

    private function duplikatPeriode(QueryException $exception): bool
    {
        $sqlState = $exception->errorInfo[0] ?? null;
        $kodeError = $exception->errorInfo[1] ?? null;

        return ($sqlState === '23000' && $kodeError === 1062)
            || $sqlState === '23505';
    }

    private function responsDuplikat()
    {
        return response()->json([
            'message' => 'Periode untuk tahun dan bulan tersebut sudah tersedia.',
            'errors' => [
                'bulan' => [
                    'Kombinasi tahun dan bulan tidak boleh duplikat.',
                ],
            ],
        ], 422);
    }

    // GET: Daftar periode.
    public function index(Request $request)
    {
        $query = Periode::query();

        if ($request->filled('tahun')) {
            $query->where('tahun', $request->tahun);
        }

        if ($request->filled('bulan')) {
            $query->where('bulan', $request->bulan);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $data = $query
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->paginate(20);

        return response()->json([
            'message' => 'Data periode berhasil diambil.',
            'data' => $data,
        ]);
    }

    // POST: Tambah periode.
    public function store(Request $request)
    {
        if (!$this->isSuperAdmin()) {
            return response()->json([
                'message' => 'Hanya Super Admin yang dapat menambahkan periode.',
            ], 403);
        }

        $validated = $request->validate(
            [
                'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
                'bulan' => ['required', 'integer', 'between:1,12'],
                'nama_periode' => ['required', 'string', 'max:255'],
                'status' => [
                    'sometimes',
                    Rule::in(['Terbuka', 'Tertutup', 'Terkunci']),
                ],
            ],
            $this->pesanValidasi(),
            $this->namaAtribut()
        );

        try {
            $periode = DB::transaction(function () use ($validated) {
                $status = $validated['status'] ?? 'Terbuka';

                $periode = Periode::create([
                    'tahun' => $validated['tahun'],
                    'bulan' => $validated['bulan'],
                    'nama_periode' => $validated['nama_periode'],
                    'status' => $status,
                    'opened_at' => $status === 'Terbuka' ? now() : null,
                    'locked_at' => $status === 'Terkunci' ? now() : null,
                    'locked_by' => $status === 'Terkunci' ? Auth::id() : null,
                ]);

                $this->catatAudit(
                    'CREATE',
                    $periode->id_periode,
                    null,
                    $periode->toArray(),
                    'Menambahkan periode ' . $periode->nama_periode
                );

                return $periode;
            });
        } catch (QueryException $exception) {
            if ($this->duplikatPeriode($exception)) {
                return $this->responsDuplikat();
            }

            throw $exception;
        }

        return response()->json([
            'message' => 'Periode berhasil ditambahkan.',
            'data' => $periode,
        ], 201);
    }

    // GET: Detail periode.
    public function show(string $id)
    {
        $periode = Periode::find($id);

        if (!$periode) {
            return response()->json([
                'message' => 'Data periode tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'message' => 'Detail periode berhasil diambil.',
            'data' => $periode,
        ]);
    }

    // PUT/PATCH: Ubah identitas atau status periode.
    public function update(Request $request, string $id)
    {
        if (!$this->isSuperAdmin()) {
            return response()->json([
                'message' => 'Hanya Super Admin yang dapat mengubah periode.',
            ], 403);
        }

        $validated = $request->validate(
            [
                'tahun' => [
                    'sometimes',
                    'required',
                    'integer',
                    'min:2000',
                    'max:2100',
                ],
                'bulan' => [
                    'sometimes',
                    'required',
                    'integer',
                    'between:1,12',
                ],
                'nama_periode' => [
                    'sometimes',
                    'required',
                    'string',
                    'max:255',
                ],
                'status' => [
                    'sometimes',
                    'required',
                    Rule::in(['Terbuka', 'Tertutup', 'Terkunci']),
                ],
            ],
            $this->pesanValidasi(),
            $this->namaAtribut()
        );

        if (empty($validated)) {
            return response()->json([
                'message' => 'Tidak ada data yang dikirim untuk diperbarui.',
            ], 422);
        }

        $identitasDiubah =
            array_key_exists('tahun', $validated) ||
            array_key_exists('bulan', $validated) ||
            array_key_exists('nama_periode', $validated);

        try {
            $hasil = DB::transaction(function () use (
                $id,
                $validated,
                $identitasDiubah
            ) {
                $periode = Periode::where('id_periode', $id)
                    ->lockForUpdate()
                    ->first();

                if (!$periode) {
                    return null;
                }

                if (
                    $identitasDiubah &&
                    $periode->realisasi()->exists()
                ) {
                    return response()->json([
                        'message' => 'Identitas periode tidak dapat diubah karena sudah memiliki data Realisasi.',
                    ], 422);
                }

                $tahun = $validated['tahun'] ?? $periode->tahun;
                $bulan = $validated['bulan'] ?? $periode->bulan;

                $duplikat = Periode::where('tahun', $tahun)
                    ->where('bulan', $bulan)
                    ->where('id_periode', '!=', $periode->id_periode)
                    ->exists();

                if ($duplikat) {
                    return $this->responsDuplikat();
                }

                $dataSebelum = $periode->toArray();
                $statusBaru = $validated['status'] ?? $periode->status;

                if (
                    $statusBaru === 'Terbuka' &&
                    $periode->status !== 'Terbuka'
                ) {
                    $validated['opened_at'] = now();
                    $validated['locked_at'] = null;
                    $validated['locked_by'] = null;
                } elseif (
                    $statusBaru === 'Terkunci' &&
                    $periode->status !== 'Terkunci'
                ) {
                    $validated['locked_at'] = now();
                    $validated['locked_by'] = Auth::id();
                } elseif (
                    $statusBaru === 'Tertutup' &&
                    $periode->status !== 'Tertutup'
                ) {
                    $validated['locked_at'] = null;
                    $validated['locked_by'] = null;
                }

                $periode->update($validated);
                $periode->refresh();

                $this->catatAudit(
                    'UPDATE',
                    $periode->id_periode,
                    $dataSebelum,
                    $periode->toArray(),
                    'Memperbarui periode ' . $periode->nama_periode
                );

                return $periode;
            });
        } catch (QueryException $exception) {
            if ($this->duplikatPeriode($exception)) {
                return $this->responsDuplikat();
            }

            throw $exception;
        }

        if ($hasil === null) {
            return response()->json([
                'message' => 'Data periode tidak ditemukan.',
            ], 404);
        }

        if ($hasil instanceof \Illuminate\Http\JsonResponse) {
            return $hasil;
        }

        return response()->json([
            'message' => 'Periode berhasil diperbarui.',
            'data' => $hasil,
        ]);
    }

    // DELETE: Hapus periode.
    public function destroy(string $id)
    {
        if (!$this->isSuperAdmin()) {
            return response()->json([
                'message' => 'Hanya Super Admin yang dapat menghapus periode.',
            ], 403);
        }

        $hasil = DB::transaction(function () use ($id) {
            $periode = Periode::where('id_periode', $id)
                ->lockForUpdate()
                ->first();

            if (!$periode) {
                return null;
            }

            if ($periode->realisasi()->exists()) {
                return response()->json([
                    'message' => 'Periode tidak dapat dihapus karena sudah memiliki data Realisasi.',
                ], 422);
            }

            $dataSebelum = $periode->toArray();

            $this->catatAudit(
                'DELETE',
                $periode->id_periode,
                $dataSebelum,
                null,
                'Menghapus periode ' . $periode->nama_periode
            );

            $periode->delete();

            return true;
        });

        if ($hasil === null) {
            return response()->json([
                'message' => 'Data periode tidak ditemukan.',
            ], 404);
        }

        if ($hasil instanceof \Illuminate\Http\JsonResponse) {
            return $hasil;
        }

        return response()->json([
            'message' => 'Periode berhasil dihapus.',
        ]);
    }
}