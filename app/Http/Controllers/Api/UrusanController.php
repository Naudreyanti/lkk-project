<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Urusan;
use App\Models\Program;
use App\Models\Kegiatan;
use App\Models\SubKegiatan;
use App\Models\Indikator;
use App\Models\TargetKinerja;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;

class UrusanController extends Controller
{
    public function index(Request $request)
    {
        $urusans = Urusan::withCount('programs')
            ->orderBy('kode_urusan')
            ->get();

        return response()->json([
            'message' => 'Data Urusan berhasil ditampilkan.',
            'data' => $urusans,
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'kode_urusan' => [
                'required',
                'string',
                Rule::unique('urusans', 'kode_urusan'),
            ],
            'nama_urusan' => [
                'required',
                'string',
                'max:255',
            ],
            'deskripsi' => [
                'nullable',
                'string',
            ],
        ], $this->pesanValidasi(), $this->namaAtribut());

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $urusan = DB::transaction(function () use ($request) {
            $urusan = Urusan::create([
                'kode_urusan' => $request->kode_urusan,
                'nama_urusan' => $request->nama_urusan,
                'deskripsi' => $request->deskripsi,
            ]);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'Menambahkan Master Urusan',
                'nama_tabel' => 'urusans',
                'id_data' => $urusan->id_urusan,
                'data_sebelum' => null,
                'data_sesudah' => $urusan->toArray(),
                'keterangan' => 'Menambahkan Urusan ' . $urusan->nama_urusan,
            ]);

            return $urusan;
        });

        return response()->json([
            'message' => 'Master Urusan berhasil ditambahkan.',
            'data' => $urusan,
        ], 201);
    }

    public function show(Request $request, string $urusan)
    {
        $dataUrusan = Urusan::with('programs')
            ->withCount('programs')
            ->find($urusan);

        if (!$dataUrusan) {
            return response()->json([
                'message' => 'Data Urusan tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'message' => 'Detail Urusan berhasil ditampilkan.',
            'data' => $dataUrusan,
        ]);
    }

    public function update(Request $request, string $urusan)
    {
        $dataUrusan = Urusan::find($urusan);

        if (!$dataUrusan) {
            return response()->json([
                'message' => 'Data Urusan tidak ditemukan.',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'kode_urusan' => [
                'sometimes',
                'required',
                'string',
                Rule::unique('urusans', 'kode_urusan')
                    ->ignore($dataUrusan->id_urusan, 'id_urusan'),
            ],
            'nama_urusan' => [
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
        ], $this->pesanValidasi(), $this->namaAtribut());

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal.',
                'errors' => $validator->errors(),
            ], 422);
        }

        DB::transaction(function () use ($request, $dataUrusan) {
            $dataSebelum = $dataUrusan->toArray();

            $dataUrusan->update(
                $request->only([
                    'kode_urusan',
                    'nama_urusan',
                    'deskripsi',
                ])
            );

            AuditLog::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'Memperbarui Master Urusan',
                'nama_tabel' => 'urusans',
                'id_data' => $dataUrusan->id_urusan,
                'data_sebelum' => $dataSebelum,
                'data_sesudah' => $dataUrusan->fresh()->toArray(),
                'keterangan' => 'Memperbarui Urusan ' . $dataUrusan->nama_urusan,
            ]);
        });

        return response()->json([
            'message' => 'Master Urusan berhasil diperbarui.',
            'data' => $dataUrusan->fresh(),
        ]);
    }

    public function destroy(Request $request, string $urusan)
    {
        $dataUrusan = Urusan::find($urusan);

        if (!$dataUrusan) {
            return response()->json([
                'message' => 'Data Urusan tidak ditemukan.',
            ], 404);
        }

        $berhasilDihapus = DB::transaction(function () use ($request, $dataUrusan) {

            // Ambil seluruh Program di bawah Urusan.
            $programIds = Program::where('id_urusan', $dataUrusan->id_urusan)
                ->pluck('id_program');

            // Ambil seluruh Kegiatan di bawah Program.
            $kegiatanIds = Kegiatan::whereIn('id_program', $programIds)
                ->pluck('id_kegiatan');

            // Ambil seluruh Sub Kegiatan di bawah Kegiatan.
            $subKegiatanIds = SubKegiatan::whereIn('id_kegiatan', $kegiatanIds)
                ->pluck('id_sub_kegiatan');

            // Ambil Indikator yang terhubung langsung ke Program,
            // Kegiatan, maupun Sub Kegiatan.
            $indikators = Indikator::where(function ($query) use (
                $programIds,
                $kegiatanIds,
                $subKegiatanIds
            ) {
                $query->whereIn('id_program', $programIds)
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

            $dataSebelum = $dataUrusan->toArray();

            // Catat penghapusan Urusan pada Audit Log.
            AuditLog::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'Menghapus Master Urusan',
                'nama_tabel' => 'urusans',
                'id_data' => $dataUrusan->id_urusan,
                'data_sebelum' => $dataSebelum,
                'data_sesudah' => null,
                'keterangan' => 'Menghapus Urusan ' . $dataUrusan->nama_urusan,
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

            // Soft Delete seluruh Program.
            Program::whereIn('id_program', $programIds)
                ->get()
                ->each(function ($program) {
                    $program->delete();
                });

            // Soft Delete Urusan.
            $dataUrusan->delete();

            return true;
        });

        if (!$berhasilDihapus) {
            return response()->json([
                'message' => 'Urusan tidak dapat dihapus karena terdapat Indikator yang sudah digunakan oleh Target Kinerja.',
            ], 422);
        }

        return response()->json([
            'message' => 'Master Urusan beserta seluruh data turunannya berhasil dihapus.',
        ]);
    }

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
            'kode_urusan' => 'Kode Urusan',
            'nama_urusan' => 'Nama Urusan',
            'deskripsi' => 'Deskripsi',
        ];
    }
}