<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Periode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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
            'status' => 'Status Periode',
        ];
    }

    private function isSuperAdmin(): bool
    {
        return Auth::user()?->role === 'super_admin';
    }

    private function tahunYangDiizinkan(): array
    {
        $tahunSekarang = now()->year;

        return [
            $tahunSekarang,
            $tahunSekarang - 1,
        ];
    }

    private function namaBulan(int $bulan): string
    {
        $namaBulan = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        return $namaBulan[$bulan];
    }

    private function formatNamaPeriode(int $bulan, int $tahun): string
    {
        return $this->namaBulan($bulan) . ' ' . $tahun;
    }

    /**
     * Memastikan 12 periode untuk tahun berjalan tersedia.
     *
     * Periode baru otomatis berstatus Terkunci.
     * Nama periode selalu mengikuti bulan dan tahun.
     * Data status dan waktu periode yang sudah ada dipertahankan.
     */
    private function pastikanPeriodeTahunBerjalan(): void
    {
        $tahunSekarang = now()->year;

        DB::transaction(function () use ($tahunSekarang) {
            for ($bulan = 1; $bulan <= 12; $bulan++) {
                $namaPeriode = $this->formatNamaPeriode(
                    $bulan,
                    $tahunSekarang
                );

                $periode = Periode::firstOrCreate(
                    [
                        'tahun' => $tahunSekarang,
                        'bulan' => $bulan,
                    ],
                    [
                        'nama_periode' => $namaPeriode,
                        'status' => 'Terkunci',
                        'opened_at' => null,
                        'locked_at' => now(),
                        'locked_by' => null,
                    ]
                );

                // Perbaiki nama lama yang tidak sesuai.
                // Tidak mengubah status maupun waktu periode.
                if ($periode->nama_periode !== $namaPeriode) {
                    $dataSebelum = $periode->toArray();

                    $periode->nama_periode = $namaPeriode;
                    $periode->save();
                    $periode->refresh();

                    $this->catatAudit(
                        'UPDATE',
                        $periode->id_periode,
                        $dataSebelum,
                        $periode->toArray(),
                        'Memperbaiki nama periode menjadi '
                            . $namaPeriode
                    );
                }
            }
        });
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

    // GET: Daftar periode.
    public function index(Request $request)
    {
        $this->pastikanPeriodeTahunBerjalan();

        $validated = $request->validate(
            [
                'tahun' => [
                    'sometimes',
                    'integer',
                    Rule::in($this->tahunYangDiizinkan()),
                ],
                'bulan' => [
                    'sometimes',
                    'integer',
                    'between:1,12',
                ],
                'status' => [
                    'sometimes',
                    Rule::in(['Terbuka', 'Terkunci']),
                ],
            ],
            $this->pesanValidasi(),
            $this->namaAtribut()
        );

        $query = Periode::query()
            ->whereIn('tahun', $this->tahunYangDiizinkan());

        if (isset($validated['tahun'])) {
            $query->where('tahun', $validated['tahun']);
        }

        if (isset($validated['bulan'])) {
            $query->where('bulan', $validated['bulan']);
        }

        if (isset($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        $data = $query
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->paginate(24);

        return response()->json([
            'message' => 'Data periode berhasil diambil.',
            'data' => $data,
        ]);
    }

    // GET: Detail periode.
    public function show(string $id)
    {
        $this->pastikanPeriodeTahunBerjalan();

        $periode = Periode::whereIn(
            'tahun',
            $this->tahunYangDiizinkan()
        )->find($id);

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

    // PUT/PATCH: Ubah status periode.
    public function update(Request $request, string $id)
    {
        if (!$this->isSuperAdmin()) {
            return response()->json([
                'message' => 'Hanya Super Admin yang dapat mengubah status periode.',
            ], 403);
        }

        $validated = $request->validate(
            [
                'status' => [
                    'required',
                    Rule::in(['Terbuka', 'Terkunci']),
                ],
            ],
            $this->pesanValidasi(),
            $this->namaAtribut()
        );

        $hasil = DB::transaction(function () use ($id, $validated) {
            $periode = Periode::whereIn(
                'tahun',
                $this->tahunYangDiizinkan()
            )
                ->where('id_periode', $id)
                ->lockForUpdate()
                ->first();

            if (!$periode) {
                return null;
            }

            $statusBaru = $validated['status'];

            if ($periode->status === $statusBaru) {
                return [
                    'periode' => $periode,
                    'berubah' => false,
                ];
            }

            $dataSebelum = $periode->toArray();

            if ($statusBaru === 'Terbuka') {
                $periode->opened_at = now();
                $periode->locked_at = null;
                $periode->locked_by = null;
            } elseif ($statusBaru === 'Terkunci') {
                $periode->locked_at = now();
                $periode->locked_by = Auth::id();
            }

            $periode->status = $statusBaru;
            $periode->save();
            $periode->refresh();

            $this->catatAudit(
                'UPDATE',
                $periode->id_periode,
                $dataSebelum,
                $periode->toArray(),
                'Mengubah status periode '
                    . $periode->nama_periode
                    . ' menjadi '
                    . $statusBaru
            );

            return [
                'periode' => $periode,
                'berubah' => true,
            ];
        });

        if ($hasil === null) {
            return response()->json([
                'message' => 'Data periode tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'message' => $hasil['berubah']
                ? 'Status periode berhasil diperbarui.'
                : 'Status periode sudah sesuai.',
            'data' => $hasil['periode'],
        ]);
    }
}