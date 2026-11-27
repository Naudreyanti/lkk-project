<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Urusan;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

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
            'kode_urusan' => ['prohibited'],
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
            $kodeUrusan = $this->buatKodeUrusan();

            $urusan = Urusan::create([
                'kode_urusan' => $kodeUrusan,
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

    private function buatKodeUrusan(): string
    {
        $urusanTerakhir = Urusan::query()
            ->orderByDesc('kode_urusan')
            ->lockForUpdate()
            ->first();

        if (!$urusanTerakhir) {
            throw new RuntimeException(
                'Kode Urusan awal belum tersedia. Generator perlu dikonfigurasi.'
            );
        }

        $bagianKode = explode('.', $urusanTerakhir->kode_urusan);
        $nomorTerakhir = array_pop($bagianKode);

        if (!ctype_digit($nomorTerakhir)) {
            throw new RuntimeException(
                'Format kode Urusan terakhir tidak valid.'
            );
        }

        $nomorBerikutnya = str_pad(
            (string) ((int) $nomorTerakhir + 1),
            strlen($nomorTerakhir),
            '0',
            STR_PAD_LEFT
        );

        $bagianKode[] = $nomorBerikutnya;

        return implode('.', $bagianKode);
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
            'kode_urusan' => ['prohibited'],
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
        $dataUrusan = Urusan::withCount('programs')->find($urusan);

        if (!$dataUrusan) {
            return response()->json([
                'message' => 'Data Urusan tidak ditemukan.',
            ], 404);
        }

        if ($dataUrusan->programs_count > 0) {
            return response()->json([
                'message' => 'Urusan tidak dapat dihapus karena masih digunakan oleh Program.',
            ], 422);
        }

        DB::transaction(function () use ($request, $dataUrusan) {
            $dataSebelum = $dataUrusan->toArray();

            AuditLog::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'Menghapus Master Urusan',
                'nama_tabel' => 'urusans',
                'id_data' => $dataUrusan->id_urusan,
                'data_sebelum' => $dataSebelum,
                'data_sesudah' => null,
                'keterangan' => 'Menghapus Urusan ' . $dataUrusan->nama_urusan,
            ]);

            $dataUrusan->delete();
        });

        return response()->json([
            'message' => 'Master Urusan berhasil dihapus.',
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