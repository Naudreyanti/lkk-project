<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Program;
use App\Models\Urusan;
use App\Models\Kegiatan;
use App\Models\SubKegiatan;
use App\Models\Indikator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProgramController extends Controller
{
    private function pesanValidasi(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'required_with' => ':attribute wajib diisi.',
            'integer' => ':attribute harus berupa bilangan bulat.',
            'exists' => ':attribute yang dipilih tidak ditemukan.',
            'string' => ':attribute harus berupa teks.',
            'array' => ':attribute harus berupa daftar.',
            'distinct' => ':attribute tidak boleh duplikat.',
            'max' => ':attribute maksimal :max karakter.',
            'min' => ':attribute minimal :min.',
            'uuid' => ':attribute harus berupa UUID yang valid.',
            'unique' => ':attribute sudah digunakan.',
            'prohibited' => ':attribute tidak boleh dikirim karena dibuat otomatis atau tidak digunakan pada fitur ini.',
        ];
    }

    private function namaAtribut(): array
    {
        return [
            'id_urusan' => 'Urusan',
            'kode_program' => 'Kode Program',
            'nama_program' => 'Nama Program',
            'deskripsi' => 'Deskripsi',
            'indikator.nama_indikator' => 'Nama Indikator Program',
            'indikator.deskripsi' => 'Deskripsi Indikator',
            'indikator.output' => 'Output Indikator',
            'indikator.penanggung_jawab' => 'Penanggung Jawab Indikator',
            'status' => 'Status',
            'tahun' => 'Tahun',
        ];
    }

    private function aturanValidasi(bool $update = false): array
    {
        $awalan = $update ? 'sometimes' : 'required';

        return [
            'id_urusan' => $update
                ? ['prohibited']
                : [
                    'required',
                    'uuid',
                    'exists:urusans,id_urusan',
                ],

            'kode_program' => $update
                ? [
                    'sometimes',
                    'required',
                    'string',
                    Rule::unique('programs', 'kode_program')
                        ->ignore(request()->route('id'), 'id_program'),
                ]
                : [
                    'required',
                    'string',
                    Rule::unique('programs', 'kode_program'),
                ],

            'nama_program' => [
                $awalan,
                'string',
                'max:255',
            ],

            'deskripsi' => [
                'nullable',
                'string',
            ],

            'indikator' => $update
                ? [
                    'sometimes',
                    'array',
                ]
                : [
                    'required',
                    'array',
                ],

            'indikator.nama_indikator' => $update
                ? [
                    'required_with:indikator',
                    'string',
                    'max:255',
                ]
                : [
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

            'status' => ['prohibited'],
            'tahun' => ['prohibited'],
            'id_bidang' => ['prohibited'],
        ];
    }

    public function index(Request $request)
    {
        $query = Program::with([
            'urusan',
            'indikator',
        ]);

        return response()->json([
            'message' => 'Data program berhasil diambil.',
            'data' => $query->orderBy('kode_program')->get(),
        ]);
    }

    public function store(Request $request)
    {
        if ($request->user()->role !== 'super_admin') {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk menambahkan data program.',
            ], 403);
        }

        $validated = $request->validate(
            $this->aturanValidasi(),
            $this->pesanValidasi(),
            $this->namaAtribut()
        );

        $program = DB::transaction(function () use (
            $validated,
            $request
        ) {
            $dataIndikator = $validated['indikator'];

            unset($validated['indikator']);

            $program = Program::create($validated);

            $program->indikator()->create($dataIndikator);

            $program->load([
                'urusan',
                'indikator',
            ]);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'CREATE',
                'nama_tabel' => 'programs',
                'id_data' => $program->id_program,
                'data_sebelum' => null,
                'data_sesudah' => $program->toArray(),
                'keterangan' => 'Menambahkan Program beserta Indikator secara global.',
            ]);

            return $program;
        });

        return response()->json([
            'message' => 'Program beserta Indikator berhasil ditambahkan.',
            'data' => $program,
        ], 201);
    }

    public function show(Request $request, string $id)
    {
        $program = Program::with([
            'urusan',
            'indikator',
        ])->find($id);

        if (!$program) {
            return response()->json([
                'message' => 'Data program tidak ditemukan.',
            ], 404);
        }

        if ($request->user()->role !== 'super_admin') {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk mengakses Master Data Program.',
            ], 403);
        }

        return response()->json([
            'message' => 'Detail program berhasil diambil.',
            'data' => $program,
        ]);
    }

    public function update(Request $request, string $id)
    {
        if ($request->user()->role !== 'super_admin') {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk mengubah data program.',
            ], 403);
        }

        $program = Program::with([
            'urusan',
            'indikator',
        ])->find($id);

        if (!$program) {
            return response()->json([
                'message' => 'Data program tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate(
            $this->aturanValidasi(true),
            $this->pesanValidasi(),
            $this->namaAtribut()
        );

        $program = DB::transaction(function () use (
            $program,
            $validated,
            $request
        ) {
            $program->load([
                'urusan',
                'indikator',
            ]);

            $dataSebelum = $program->toArray();

            $dataIndikator = $validated['indikator'] ?? null;

            unset($validated['indikator']);

            $program->update($validated);

            if ($dataIndikator !== null) {
                $indikator = $program->indikator;

                if ($indikator) {
                    $indikator->update($dataIndikator);
                } else {
                    $program->indikator()->create($dataIndikator);
                }
            }

            $program->refresh();

            $program->load([
                'urusan',
                'indikator',
            ]);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'UPDATE',
                'nama_tabel' => 'programs',
                'id_data' => $program->id_program,
                'data_sebelum' => $dataSebelum,
                'data_sesudah' => $program->toArray(),
                'keterangan' => 'Memperbarui Program dan Indikator.',
            ]);

            return $program;
        });

        return response()->json([
            'message' => 'Program beserta data terkait berhasil diperbarui.',
            'data' => $program,
        ]);
    }

    public function destroy(Request $request, string $id)
    {
        if ($request->user()->role !== 'super_admin') {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk menghapus data program.',
            ], 403);
        }

        $program = Program::find($id);

        if (!$program) {
            return response()->json([
                'message' => 'Data program tidak ditemukan.',
            ], 404);
        }

        $berhasilDihapus = DB::transaction(function () use (
            $request,
            $program
        ) {
            // Ambil seluruh Kegiatan di bawah Program.
            $kegiatanIds = Kegiatan::where(
                'id_program',
                $program->id_program
            )->pluck('id_kegiatan');

            // Ambil seluruh Sub Kegiatan di bawah Kegiatan.
            $subKegiatanIds = SubKegiatan::whereIn(
                'id_kegiatan',
                $kegiatanIds
            )->pluck('id_sub_kegiatan');

            // Ambil Indikator yang terhubung langsung ke Program,
            // Kegiatan, maupun Sub Kegiatan.
            $indikators = Indikator::where(function ($query) use (
                $program,
                $kegiatanIds,
                $subKegiatanIds
            ) {
                $query->where('id_program', $program->id_program)
                    ->orWhereIn('id_kegiatan', $kegiatanIds)
                    ->orWhereIn('id_sub_kegiatan', $subKegiatanIds);
            })->get();

            $indikatorIds = $indikators->pluck('id_indikator');

            // Lindungi seluruh Target Kinerja yang menggunakan Indikator.
            $adaTargetKinerja = DB::table('target_kinerja')
                ->whereIn('id_indikator', $indikatorIds)
                ->exists();

            if ($adaTargetKinerja) {
                return false;
            }

            // Hapus seluruh alokasi Sub Kegiatan dari Bidang terkait.
            DB::table('bidang_sub_kegiatan')
                ->whereIn('id_sub_kegiatan', $subKegiatanIds)
                ->delete();

            $dataSebelum = $program->toArray();

            // Catat penghapusan Program pada Audit Log.
            AuditLog::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'DELETE',
                'nama_tabel' => 'programs',
                'id_data' => $program->id_program,
                'data_sebelum' => $dataSebelum,
                'data_sesudah' => null,
                'keterangan' => 'Menghapus Program beserta seluruh data turunannya.',
            ]);

            // Soft Delete seluruh Indikator.
            $indikators->each(function ($indikator) {
                $indikator->delete();
            });

            // Soft Delete seluruh Sub Kegiatan.
            SubKegiatan::whereIn('id_sub_kegiatan', $subKegiatanIds)
                ->get()
                ->each(function ($subKegiatan) {
                    $subKegiatan->delete();
                });

            // Soft Delete seluruh Kegiatan.
            Kegiatan::whereIn('id_kegiatan', $kegiatanIds)
                ->get()
                ->each(function ($kegiatan) {
                    $kegiatan->delete();
                });

            // Soft Delete Program.
            $program->delete();

            return true;
        });

        if (!$berhasilDihapus) {
            return response()->json([
                'message' => 'Program tidak dapat dihapus karena terdapat Indikator yang sudah digunakan oleh Target Kinerja.',
            ], 422);
        }

        return response()->json([
            'message' => 'Master Data Program beserta seluruh data turunannya berhasil dihapus.',
        ]);
    }
}