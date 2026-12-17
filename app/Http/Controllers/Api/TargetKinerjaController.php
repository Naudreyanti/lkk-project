<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Program;
use App\Models\Kegiatan;
use App\Models\SubKegiatan;
use App\Models\TargetKinerja;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TargetKinerjaController extends Controller
{
    private function pesanValidasi(): array
    {
        return [
            'tingkat.required' => 'Tingkat Target Kinerja wajib dipilih.',
            'tingkat.in' => 'Tingkat hanya boleh Program, Kegiatan, atau Sub Kegiatan.',

            'id_data.required' => 'Data yang dipilih wajib diisi.',
            'id_data.uuid' => 'Format ID data tidak valid.',

            'bidang_id.required' => 'Bidang penanggung jawab wajib dipilih.',
            'bidang_id.integer' => 'Format ID Bidang tidak valid.',
            'bidang_id.exists' => 'Bidang yang dipilih tidak ditemukan.',

            'id_satuan.required' => 'Satuan wajib dipilih.',
            'id_satuan.uuid' => 'Format ID Satuan tidak valid.',
            'id_satuan.exists' => 'Satuan yang dipilih tidak ditemukan.',

            'tahun.prohibited' => 'Tahun ditentukan otomatis oleh sistem dan tidak boleh dikirim.',

            'target_volume.required' => 'Koefisien/Volume wajib diisi.',
            'target_volume.numeric' => 'Koefisien/Volume harus berupa angka.',
            'target_volume.min' => 'Koefisien/Volume minimal 0.',
            'target_volume.regex' => 'Koefisien/Volume maksimal memiliki 16 angka sebelum koma dan 2 angka di belakang koma.',

            'target_anggaran.required' => 'Target Anggaran wajib diisi untuk Sub Kegiatan.',
            'target_anggaran.numeric' => 'Target Anggaran harus berupa angka.',
            'target_anggaran.min' => 'Target Anggaran minimal 0.',
            'target_anggaran.regex' => 'Target Anggaran maksimal memiliki 16 angka sebelum koma dan 2 angka di belakang koma.',
            'target_anggaran.prohibited' => 'Target Anggaran hanya diinput pada tingkat Sub Kegiatan.',

            'id_indikator.prohibited' => 'Indikator diambil otomatis dari data yang dipilih.',
            'kode_rekening.prohibited' => 'Kode diisi otomatis oleh sistem.',
            'status.prohibited' => 'Status Target Kinerja tidak boleh dikirim melalui formulir tambah atau ubah.',
        ];
    }

    private function namaAtribut(): array
    {
        return [
            'tingkat' => 'Tingkat',
            'id_data' => 'Data Target Kinerja',
            'bidang_id' => 'Bidang Penanggung Jawab',
            'id_satuan' => 'Satuan',
            'tahun' => 'Tahun',
            'target_volume' => 'Koefisien/Volume',
            'target_anggaran' => 'Target Anggaran',
            'id_indikator' => 'Indikator',
            'kode_rekening' => 'Kode',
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
            'indikator.program.urusan',
            'indikator.kegiatan.program.urusan',
            'indikator.subKegiatan.kegiatan.program.urusan',
            'satuan',
            'bidang',
        ];
    }

    private function ambilDataTarget(
        string $tingkat,
        string $idData
    ): array {
        if ($tingkat === 'program') {
            $data = Program::with('indikator')
                ->where('id_program', $idData)
                ->first();

            $indikator = $data?->indikator;
            $kode = $data?->kode_program;

            $sesuai = $indikator
                && $indikator->id_program === $data->id_program
                && $indikator->id_kegiatan === null
                && $indikator->id_sub_kegiatan === null;
        } elseif ($tingkat === 'kegiatan') {
            $data = Kegiatan::with('indikator')
                ->where('id_kegiatan', $idData)
                ->first();

            $indikator = $data?->indikator;
            $kode = $data?->kode_kegiatan;

            $sesuai = $indikator
                && $indikator->id_kegiatan === $data->id_kegiatan
                && $indikator->id_program === null
                && $indikator->id_sub_kegiatan === null;
        } else {
            $data = SubKegiatan::with('indikator')
                ->where('id_sub_kegiatan', $idData)
                ->first();

            $indikator = $data?->indikator;
            $kode = $data?->kode_sub_kegiatan;

            $sesuai = $indikator
                && $indikator->id_sub_kegiatan === $data->id_sub_kegiatan
                && $indikator->id_program === null
                && $indikator->id_kegiatan === null;
        }

        if (!$data) {
            throw ValidationException::withMessages([
                'id_data' => [
                    'Data yang dipilih tidak ditemukan.',
                ],
            ]);
        }

        if (!$sesuai) {
            throw ValidationException::withMessages([
                'id_data' => [
                    'Data yang dipilih belum memiliki Indikator yang sesuai.',
                ],
            ]);
        }

        if (!is_string($kode) || trim($kode) === '') {
            throw ValidationException::withMessages([
                'id_data' => [
                    'Kode data yang dipilih belum tersedia.',
                ],
            ]);
        }

        return [
            'id_indikator' => $indikator->id_indikator,
            'kode_rekening' => trim($kode),
        ];
    }

    private function validasiAlokasiBidang(
        string $tingkat,
        string $idData,
        int $bidangId
    ): void {
        if ($tingkat === 'program') {
            $sesuai = Program::where('id_program', $idData)
                ->whereHas(
                    'kegiatans.subKegiatans.bidangs',
                    function ($query) use ($bidangId) {
                        $query->where('bidangs.id', $bidangId);
                    }
                )
                ->exists();
        } elseif ($tingkat === 'kegiatan') {
            $sesuai = Kegiatan::where('id_kegiatan', $idData)
                ->whereHas(
                    'subKegiatans.bidangs',
                    function ($query) use ($bidangId) {
                        $query->where('bidangs.id', $bidangId);
                    }
                )
                ->exists();
        } else {
            $sesuai = SubKegiatan::where('id_sub_kegiatan', $idData)
                ->whereHas(
                    'bidangs',
                    function ($query) use ($bidangId) {
                        $query->where('bidangs.id', $bidangId);
                    }
                )
                ->exists();
        }

        if (!$sesuai) {
            throw ValidationException::withMessages([
                'bidang_id' => [
                    'Data yang dipilih belum dialokasikan ke Bidang tersebut.',
                ],
            ]);
        }
    }

    /**
     * Validasi input berdasarkan tingkat.
     * Tahun tidak diterima dari request karena ditentukan otomatis.
     */
    private function validasiInput(Request $request): array
    {
        $request->validate([
            'tingkat' => [
                'required',
                'in:program,kegiatan,sub_kegiatan',
            ],
        ], $this->pesanValidasi(), $this->namaAtribut());

        $aturanAnggaran = $request->input('tingkat') === 'sub_kegiatan'
            ? [
                'required',
                'numeric',
                'min:0',
                'regex:/^\d{1,16}(\.\d{1,2})?$/',
            ]
            : [
                'prohibited',
            ];

        return $request->validate([
            'tingkat' => [
                'required',
                'in:program,kegiatan,sub_kegiatan',
            ],

            'id_data' => [
                'required',
                'uuid',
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
                'prohibited',
            ],

            'target_volume' => [
                'required',
                'numeric',
                'min:0',
                'regex:/^\d{1,16}(\.\d{1,2})?$/',
            ],

            'target_anggaran' => $aturanAnggaran,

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
    }

    /**
     * Memeriksa duplikasi Target Kinerja berdasarkan
     * indikator, kode rekening, tahun, dan Bidang.
     */
    private function validasiDuplikasi(
        string $idIndikator,
        string $kodeRekening,
        int $tahun,
        int $bidangId,
        ?string $idTarget = null
    ): void {
        $query = TargetKinerja::where('id_indikator', $idIndikator)
            ->where('kode_rekening', $kodeRekening)
            ->where('tahun', $tahun)
            ->where('bidang_id', $bidangId);

        if ($idTarget !== null) {
            $query->where(
                'id_target_kinerja',
                '!=',
                $idTarget
            );
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'id_data' => [
                    'Target Kinerja untuk data, Bidang, dan tahun tersebut sudah tersedia.',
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
     * Tahun otomatis mengikuti tahun kalender berjalan.
     * Hanya Super Admin yang dapat menambahkan.
     */
    public function store(Request $request)
    {
        if (!$this->hanyaSuperAdmin($request)) {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk menambahkan Target Kinerja.',
            ], 403);
        }

        $validated = $this->validasiInput($request);

        return DB::transaction(function () use ($request, $validated) {
            $tahunSekarang = now()->year;

            $dataTarget = $this->ambilDataTarget(
                $validated['tingkat'],
                $validated['id_data']
            );

            $this->validasiAlokasiBidang(
                $validated['tingkat'],
                $validated['id_data'],
                (int) $validated['bidang_id']
            );

            $this->validasiDuplikasi(
                $dataTarget['id_indikator'],
                $dataTarget['kode_rekening'],
                $tahunSekarang,
                (int) $validated['bidang_id']
            );

            $target = TargetKinerja::create([
                'id_indikator' => $dataTarget['id_indikator'],
                'id_satuan' => $validated['id_satuan'],
                'bidang_id' => $validated['bidang_id'],
                'tahun' => $tahunSekarang,
                'kode_rekening' => $dataTarget['kode_rekening'],
                'target_volume' => $validated['target_volume'],

                // Target Anggaran hanya diinput pada Sub Kegiatan.
                'target_anggaran' =>
                    $validated['target_anggaran'] ?? 0,

                'status' => 'Terbuka',
            ]);

            $target->load($this->relasiTarget());

            $this->catatAudit(
                $request,
                'Tambah Target Kinerja',
                $target,
                null,
                $target->toArray(),
                'Super Admin menambahkan Target Kinerja tingkat ' .
                    $validated['tingkat'] . '.'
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
     * Tahun asli tetap dipertahankan dan tidak dapat diubah.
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

        $validated = $this->validasiInput($request);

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

            $dataTarget = $this->ambilDataTarget(
                $validated['tingkat'],
                $validated['id_data']
            );

            $this->validasiAlokasiBidang(
                $validated['tingkat'],
                $validated['id_data'],
                (int) $validated['bidang_id']
            );

            // Gunakan tahun asli Target Kinerja.
            $this->validasiDuplikasi(
                $dataTarget['id_indikator'],
                $dataTarget['kode_rekening'],
                (int) $target->tahun,
                (int) $validated['bidang_id'],
                $target->id_target_kinerja
            );

            $target->update([
                'id_indikator' => $dataTarget['id_indikator'],
                'id_satuan' => $validated['id_satuan'],
                'bidang_id' => $validated['bidang_id'],
                'kode_rekening' => $dataTarget['kode_rekening'],
                'target_volume' => $validated['target_volume'],
                'target_anggaran' =>
                    $validated['target_anggaran'] ?? 0,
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