<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Indikator;
use App\Models\TargetKinerja;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TargetKinerjaController extends Controller
{
    /**
     * Pesan validasi dalam Bahasa Indonesia.
     */
    private function pesanValidasi(): array
    {
        return [
            'id_indikator.required' => 'Indikator wajib dipilih.',
            'id_indikator.uuid' => 'Format ID Indikator tidak valid.',
            'id_indikator.exists' => 'Indikator yang dipilih tidak ditemukan.',
            'id_satuan.required' => 'Satuan wajib dipilih.',
            'id_satuan.uuid' => 'Format ID Satuan tidak valid.',
            'id_satuan.exists' => 'Satuan yang dipilih tidak ditemukan.',
            'tahun.required' => 'Tahun wajib diisi.',
            'tahun.integer' => 'Tahun harus berupa angka.',
            'tahun.min' => 'Tahun minimal 2000.',
            'tahun.max' => 'Tahun maksimal 2100.',
            'target_volume.required' => 'Target volume wajib diisi.',
            'target_volume.numeric' => 'Target volume harus berupa angka.',
            'target_volume.min' => 'Target volume minimal 0.',
            'target_anggaran.required' => 'Target anggaran wajib diisi.',
            'target_anggaran.numeric' => 'Target anggaran harus berupa angka.',
            'target_anggaran.min' => 'Target anggaran minimal 0.',
        ];
    }

    /**
     * Nama atribut untuk pesan validasi.
     */
    private function namaAtribut(): array
    {
        return [
            'id_indikator' => 'Indikator',
            'id_satuan' => 'Satuan',
            'tahun' => 'Tahun',
            'target_volume' => 'Target Volume',
            'target_anggaran' => 'Target Anggaran',
        ];
    }

    /**
     * Relasi yang dimuat pada Target Kinerja.
     */
    private function relasiTarget(): array
    {
        return [
            'indikator.subKegiatan.kegiatan.program.bidangs',
            'satuan',
        ];
    }

    /**
     * Mengambil kode Sub Kegiatan dari Indikator.
     *
     * Target Kinerja hanya boleh menggunakan Indikator
     * yang dimiliki oleh Sub Kegiatan.
     */
    private function ambilKodeSubKegiatan(string $idIndikator): string
    {
        $indikator = Indikator::with([
            'subKegiatan.kegiatan.program',
        ])
            ->where('id_indikator', $idIndikator)
            ->first();

        if (
            !$indikator ||
            $indikator->id_sub_kegiatan === null ||
            $indikator->id_program !== null ||
            $indikator->id_kegiatan !== null ||
            !$indikator->subKegiatan ||
            !$indikator->subKegiatan->kegiatan ||
            !$indikator->subKegiatan->kegiatan->program
        ) {
            throw ValidationException::withMessages([
                'id_indikator' => [
                    'Target Kinerja hanya dapat menggunakan Indikator tingkat Sub Kegiatan.',
                ],
            ]);
        }

        $kodeSubKegiatan = $indikator->subKegiatan->kode_sub_kegiatan;

        if (
            !is_string($kodeSubKegiatan) ||
            trim($kodeSubKegiatan) === ''
        ) {
            throw ValidationException::withMessages([
                'id_indikator' => [
                    'Kode Sub Kegiatan pada Indikator yang dipilih belum tersedia.',
                ],
            ]);
        }

        return $kodeSubKegiatan;
    }

    /**
     * Memeriksa duplikasi Target Kinerja.
     */
    private function validasiDuplikasi(
        string $idIndikator,
        string $kodeRekening,
        int $tahun,
        ?string $idTarget = null
    ): void {
        $query = TargetKinerja::where('id_indikator', $idIndikator)
            ->where('kode_rekening', $kodeRekening)
            ->where('tahun', $tahun);

        if ($idTarget !== null) {
            $query->where(
                'id_target_kinerja',
                '!=',
                $idTarget
            );
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'id_indikator' => [
                    'Target Kinerja untuk Indikator dan tahun tersebut sudah tersedia.',
                ],
            ]);
        }
    }

    /**
     * Memeriksa akses Target Kinerja berdasarkan relasi:
     * Indikator -> Sub Kegiatan -> Kegiatan -> Program -> Bidang.
     */
    private function memilikiAkses(
        TargetKinerja $target,
        Request $request
    ): bool {
        $user = $request->user();

        if (!$user) {
            return false;
        }

        if ($user->role === 'super_admin') {
            return true;
        }

        if (
            $user->role !== 'admin_bidang' ||
            !$user->bidang_id
        ) {
            return false;
        }

        $program = $target->indikator
            ?->subKegiatan
            ?->kegiatan
            ?->program;

        if (!$program) {
            return false;
        }

        return $program->bidangs()
            ->where('bidangs.id', $user->bidang_id)
            ->exists();
    }

    /**
     * Mencatat aktivitas ke Audit Log.
     */
    private function catatAudit(
        Request $request,
        string $aktivitas,
        TargetKinerja $target,
        ?array $dataSebelum,
        ?array $dataSesudah,
        string $keterangan
    ): void {
        AuditLog::create([
            'user_id' => $request->user()->id,
            'aktivitas' => $aktivitas,
            'nama_tabel' => 'target_kinerja',
            'id_data' => $target->id_target_kinerja,
            'data_sebelum' => $dataSebelum,
            'data_sesudah' => $dataSesudah,
            'keterangan' => $keterangan,
        ]);
    }

    /**
     * Menampilkan daftar Target Kinerja.
     *
     * Super Admin dapat melihat seluruh data.
     * Admin Bidang hanya dapat melihat data bidangnya.
     */
    public function index(Request $request)
    {
        $query = TargetKinerja::with($this->relasiTarget());

        if ($request->filled('tahun')) {
            $query->where('tahun', $request->tahun);
        }

        if ($request->user()->role === 'admin_bidang') {
            $idBidang = $request->user()->bidang_id;

            $query->whereHas(
                'indikator.subKegiatan.kegiatan.program.bidangs',
                function ($q) use ($idBidang) {
                    $q->where('bidangs.id', $idBidang);
                }
            );
        }

        $data = $query
            ->orderBy('tahun', 'desc')
            ->paginate(15);

        return response()->json($data);
    }

    /**
     * Menambahkan Target Kinerja.
     * Khusus Super Admin melalui middleware route.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_indikator' => [
                'required',
                'uuid',
                'exists:indikators,id_indikator',
            ],
            'id_satuan' => [
                'required',
                'uuid',
                'exists:satuans,id_satuan',
            ],
            'tahun' => [
                'required',
                'integer',
                'min:2000',
                'max:2100',
            ],
            'target_volume' => [
                'required',
                'numeric',
                'min:0',
                'regex:/^\d{1,16}(\.\d{1,2})?$/',
            ],
            'target_anggaran' => [
                'required',
                'numeric',
                'min:0',
                'regex:/^\d{1,16}(\.\d{1,2})?$/',
            ],
            'kode_rekening' => ['prohibited'],
            'status' => ['prohibited'],
        ], $this->pesanValidasi(), $this->namaAtribut());

        return DB::transaction(function () use ($request, $validated) {
            $kodeSubKegiatan = $this->ambilKodeSubKegiatan(
                $validated['id_indikator']
            );

            $this->validasiDuplikasi(
                $validated['id_indikator'],
                $kodeSubKegiatan,
                (int) $validated['tahun']
            );

            $target = TargetKinerja::create([
                'id_indikator' => $validated['id_indikator'],
                'id_satuan' => $validated['id_satuan'],
                'tahun' => $validated['tahun'],
                'kode_rekening' => $kodeSubKegiatan,
                'target_volume' => $validated['target_volume'],
                'target_anggaran' => $validated['target_anggaran'],
                'status' => 'Terbuka',
            ]);

            $target->load($this->relasiTarget());

            $this->catatAudit(
                $request,
                'Tambah Target Kinerja',
                $target,
                null,
                $target->toArray(),
                'Super Admin menambahkan Target Kinerja.'
            );

            return response()->json([
                'message' => 'Target Kinerja berhasil ditambahkan.',
                'data' => $target,
            ], 201);
        });
    }

    /**
     * Menampilkan detail Target Kinerja.
     */
    public function show(
        Request $request,
        TargetKinerja $target_kinerja
    ) {
        $target_kinerja->load($this->relasiTarget());

        if (!$this->memilikiAkses($target_kinerja, $request)) {
            return response()->json([
                'message' => 'Kamu tidak memiliki akses ke data Target Kinerja ini.',
            ], 403);
        }

        return response()->json([
            'data' => $target_kinerja,
        ]);
    }

    /**
     * Mengubah Target Kinerja.
     * Khusus Super Admin melalui middleware route.
     */
    public function update(
        Request $request,
        TargetKinerja $target_kinerja
    ) {
        $validated = $request->validate([
            'id_indikator' => [
                'required',
                'uuid',
                'exists:indikators,id_indikator',
            ],
            'id_satuan' => [
                'required',
                'uuid',
                'exists:satuans,id_satuan',
            ],
            'tahun' => [
                'required',
                'integer',
                'min:2000',
                'max:2100',
            ],
            'target_volume' => [
                'required',
                'numeric',
                'min:0',
                'regex:/^\d{1,16}(\.\d{1,2})?$/',
            ],
            'target_anggaran' => [
                'required',
                'numeric',
                'min:0',
                'regex:/^\d{1,16}(\.\d{1,2})?$/',
            ],
            'kode_rekening' => ['prohibited'],
            'status' => ['prohibited'],
        ], $this->pesanValidasi(), $this->namaAtribut());

        return DB::transaction(function () use (
            $request,
            $validated,
            $target_kinerja
        ) {
            $target = TargetKinerja::where(
                'id_target_kinerja',
                $target_kinerja->id_target_kinerja
            )
                ->lockForUpdate()
                ->firstOrFail();

            if ($target->status === 'Terkunci') {
                throw ValidationException::withMessages([
                    'status' => [
                        'Target Kinerja yang terkunci tidak dapat diubah.',
                    ],
                ]);
            }

            if ($target->realisasi()->exists()) {
                throw ValidationException::withMessages([
                    'target_kinerja' => [
                        'Target Kinerja tidak dapat diubah karena sudah memiliki data Realisasi.',
                    ],
                ]);
            }

            $dataSebelum = $target->toArray();

            $kodeSubKegiatan = $this->ambilKodeSubKegiatan(
                $validated['id_indikator']
            );

            $this->validasiDuplikasi(
                $validated['id_indikator'],
                $kodeSubKegiatan,
                (int) $validated['tahun'],
                $target->id_target_kinerja
            );

            $target->update([
                'id_indikator' => $validated['id_indikator'],
                'id_satuan' => $validated['id_satuan'],
                'tahun' => $validated['tahun'],
                'kode_rekening' => $kodeSubKegiatan,
                'target_volume' => $validated['target_volume'],
                'target_anggaran' => $validated['target_anggaran'],
            ]);

            $target->refresh()->load($this->relasiTarget());

            $this->catatAudit(
                $request,
                'Ubah Target Kinerja',
                $target,
                $dataSebelum,
                $target->toArray(),
                'Super Admin mengubah Target Kinerja.'
            );

            return response()->json([
                'message' => 'Target Kinerja berhasil diperbarui.',
                'data' => $target,
            ]);
        });
    }

    /**
     * Mengubah status Target Kinerja.
     * Khusus Super Admin melalui middleware route.
     */
    public function ubahStatus(
        Request $request,
        TargetKinerja $target_kinerja
    ) {
        $validated = $request->validate([
            'status' => [
                'required',
                'in:Terbuka,Terkunci',
            ],
        ], [
            'status.required' => 'Status wajib dipilih.',
            'status.in' => 'Status hanya boleh Terbuka atau Terkunci.',
        ]);

        return DB::transaction(function () use (
            $request,
            $validated,
            $target_kinerja
        ) {
            $target = TargetKinerja::where(
                'id_target_kinerja',
                $target_kinerja->id_target_kinerja
            )
                ->lockForUpdate()
                ->firstOrFail();

            $dataSebelum = $target->toArray();

            $target->update([
                'status' => $validated['status'],
            ]);

            $target->refresh()->load($this->relasiTarget());

            $this->catatAudit(
                $request,
                'Ubah Status Target Kinerja',
                $target,
                $dataSebelum,
                $target->toArray(),
                'Super Admin mengubah status Target Kinerja menjadi ' .
                    $validated['status'] . '.'
            );

            return response()->json([
                'message' => 'Status Target Kinerja berhasil diperbarui.',
                'data' => $target,
            ]);
        });
    }

    /**
     * Menghapus Target Kinerja.
     * Target yang sudah memiliki Realisasi tidak boleh dihapus.
     */
    public function destroy(
        Request $request,
        TargetKinerja $target_kinerja
    ) {
        return DB::transaction(function () use (
            $request,
            $target_kinerja
        ) {
            $target = TargetKinerja::where(
                'id_target_kinerja',
                $target_kinerja->id_target_kinerja
            )
                ->lockForUpdate()
                ->firstOrFail();

            if ($target->realisasi()->exists()) {
                throw ValidationException::withMessages([
                    'target_kinerja' => [
                        'Target Kinerja tidak dapat dihapus karena sudah memiliki data Realisasi.',
                    ],
                ]);
            }

            $dataSebelum = $target->toArray();

            $this->catatAudit(
                $request,
                'Hapus Target Kinerja',
                $target,
                $dataSebelum,
                null,
                'Super Admin menghapus Target Kinerja.'
            );

            $target->delete();

            return response()->json([
                'message' => 'Target Kinerja berhasil dihapus.',
            ]);
        });
    }
}