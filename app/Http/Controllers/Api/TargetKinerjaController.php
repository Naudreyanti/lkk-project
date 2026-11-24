<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SubKegiatan;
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
            'id_sub_kegiatan.required' => 'Sub Kegiatan wajib dipilih.',
            'id_sub_kegiatan.uuid' => 'Format ID Sub Kegiatan tidak valid.',
            'id_sub_kegiatan.exists' => 'Sub Kegiatan yang dipilih tidak ditemukan.',

            'bidang_id.required' => 'Bidang penanggung jawab wajib dipilih.',
            'bidang_id.integer' => 'Format ID Bidang tidak valid.',
            'bidang_id.exists' => 'Bidang yang dipilih tidak ditemukan.',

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
            'target_volume.regex' => 'Target volume maksimal memiliki 16 angka sebelum koma dan 2 angka di belakang koma.',

            'target_anggaran.required' => 'Target anggaran wajib diisi.',
            'target_anggaran.numeric' => 'Target anggaran harus berupa angka.',
            'target_anggaran.min' => 'Target anggaran minimal 0.',
            'target_anggaran.regex' => 'Target anggaran maksimal memiliki 16 angka sebelum koma dan 2 angka di belakang koma.',

            'id_indikator.prohibited' => 'Indikator diambil otomatis dari Sub Kegiatan.',
            'kode_rekening.prohibited' => 'Kode Sub Kegiatan diisi otomatis oleh sistem.',
            'status.prohibited' => 'Status Target Kinerja tidak boleh dikirim melalui formulir tambah atau ubah.',
        ];
    }

    private function namaAtribut(): array
    {
        return [
            'id_sub_kegiatan' => 'Sub Kegiatan',
            'bidang_id' => 'Bidang Penanggung Jawab',
            'id_satuan' => 'Satuan',
            'tahun' => 'Tahun',
            'target_volume' => 'Target Volume',
            'target_anggaran' => 'Target Anggaran',
            'id_indikator' => 'Indikator',
            'kode_rekening' => 'Kode Sub Kegiatan',
            'status' => 'Status',
        ];
    }

    private function hanyaSuperAdmin(Request $request): bool
    {
        return $request->user()?->role === 'super_admin';
    }

    private function relasiTarget(): array
    {
        return [
            'indikator.subKegiatan.kegiatan.program.urusan',
            'satuan',
            'bidang',
        ];
    }

    /**
     * Mengambil Indikator dan kode Sub Kegiatan secara otomatis.
     *
     * Setiap Sub Kegiatan harus memiliki satu Indikator.
     * Target Kinerja hanya menggunakan Indikator tingkat Sub Kegiatan.
     */
    private function ambilDataSubKegiatan(string $idSubKegiatan): array
    {
        $subKegiatan = SubKegiatan::with('indikator')
            ->where('id_sub_kegiatan', $idSubKegiatan)
            ->first();

        if (!$subKegiatan) {
            throw ValidationException::withMessages([
                'id_sub_kegiatan' => [
                    'Sub Kegiatan yang dipilih tidak ditemukan.',
                ],
            ]);
        }

        $indikator = $subKegiatan->indikator;

        if (
            !$indikator ||
            $indikator->id_sub_kegiatan !== $subKegiatan->id_sub_kegiatan ||
            $indikator->id_program !== null ||
            $indikator->id_kegiatan !== null
        ) {
            throw ValidationException::withMessages([
                'id_sub_kegiatan' => [
                    'Sub Kegiatan belum memiliki Indikator yang sesuai.',
                ],
            ]);
        }

        $kodeSubKegiatan = $subKegiatan->kode_sub_kegiatan;

        if (
            !is_string($kodeSubKegiatan) ||
            trim($kodeSubKegiatan) === ''
        ) {
            throw ValidationException::withMessages([
                'id_sub_kegiatan' => [
                    'Kode Sub Kegiatan belum tersedia.',
                ],
            ]);
        }

        return [
            'id_indikator' => $indikator->id_indikator,
            'kode_rekening' => trim($kodeSubKegiatan),
        ];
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
                'id_sub_kegiatan' => [
                    'Target Kinerja untuk Sub Kegiatan dan tahun tersebut sudah tersedia.',
                ],
            ]);
        }
    }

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

        return (int) $target->bidang_id === (int) $user->bidang_id;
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
            'waktu_aktivitas' => now(),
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
        $user = $request->user();

        if (
            !$user ||
            !in_array($user->role, ['super_admin', 'admin_bidang'], true)
        ) {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk mengakses Target Kinerja.',
            ], 403);
        }

        $query = TargetKinerja::with($this->relasiTarget());

        if ($request->filled('tahun')) {
            $query->where('tahun', $request->tahun);
        }

        if ($user->role === 'admin_bidang') {
            if (!$user->bidang_id) {
                return response()->json([
                    'message' => 'Akun Admin Bidang belum memiliki bidang.',
                    'data' => [],
                ]);
            }

            $query->where('bidang_id', $user->bidang_id);
        }

        $data = $query
            ->orderBy('tahun', 'desc')
            ->paginate(15);

        return response()->json($data);
    }

    /**
     * Menambahkan Target Kinerja.
     * Hanya Super Admin yang dapat menambahkan.
     */
    public function store(Request $request)
    {
        if (!$this->hanyaSuperAdmin($request)) {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk menambahkan Target Kinerja.',
            ], 403);
        }

        $validated = $request->validate([
            'id_sub_kegiatan' => [
                'required',
                'uuid',
                'exists:sub_kegiatans,id_sub_kegiatan',
            ],

            'bidang_id' => [
                'required',
                'integer',
                'exists:bidangs,id',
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

            'id_indikator' => [
                'prohibited',
            ],

            'kode_rekening' => [
                'prohibited',
            ],

            'status' => [
                'prohibited',
            ],
        ], $this->pesanValidasi(), $this->namaAtribut());

        return DB::transaction(function () use ($request, $validated) {
            $dataSubKegiatan = $this->ambilDataSubKegiatan(
                $validated['id_sub_kegiatan']
            );

            $this->validasiDuplikasi(
                $dataSubKegiatan['id_indikator'],
                $dataSubKegiatan['kode_rekening'],
                (int) $validated['tahun']
            );

            $target = TargetKinerja::create([
                'id_indikator' => $dataSubKegiatan['id_indikator'],
                'id_satuan' => $validated['id_satuan'],
                'bidang_id' => $validated['bidang_id'],
                'tahun' => $validated['tahun'],
                'kode_rekening' => $dataSubKegiatan['kode_rekening'],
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
     * Hanya Super Admin yang dapat memperbarui.
     */
    public function update(
        Request $request,
        TargetKinerja $target_kinerja
    ) {
        if (!$this->hanyaSuperAdmin($request)) {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk memperbarui Target Kinerja.',
            ], 403);
        }

        $validated = $request->validate([
            'id_sub_kegiatan' => [
                'required',
                'uuid',
                'exists:sub_kegiatans,id_sub_kegiatan',
            ],

            'bidang_id' => [
                'required',
                'integer',
                'exists:bidangs,id',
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

            'id_indikator' => [
                'prohibited',
            ],

            'kode_rekening' => [
                'prohibited',
            ],

            'status' => [
                'prohibited',
            ],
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

            $dataSubKegiatan = $this->ambilDataSubKegiatan(
                $validated['id_sub_kegiatan']
            );

            $this->validasiDuplikasi(
                $dataSubKegiatan['id_indikator'],
                $dataSubKegiatan['kode_rekening'],
                (int) $validated['tahun'],
                $target->id_target_kinerja
            );

            $target->update([
                'id_indikator' => $dataSubKegiatan['id_indikator'],
                'id_satuan' => $validated['id_satuan'],
                'bidang_id' => $validated['bidang_id'],
                'tahun' => $validated['tahun'],
                'kode_rekening' => $dataSubKegiatan['kode_rekening'],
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
     * Hanya Super Admin yang dapat mengubah status.
     */
    public function ubahStatus(
        Request $request,
        TargetKinerja $target_kinerja
    ) {
        if (!$this->hanyaSuperAdmin($request)) {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk mengubah status Target Kinerja.',
            ], 403);
        }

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
        if (!$this->hanyaSuperAdmin($request)) {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk menghapus Target Kinerja.',
            ], 403);
        }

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