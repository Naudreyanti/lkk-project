<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminBidangController extends Controller
{
    private function pesanValidasi(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'max' => ':attribute maksimal :max karakter.',
            'email' => ':attribute harus menggunakan format email yang valid.',
            'unique' => ':attribute sudah digunakan.',
            'min' => ':attribute minimal :min karakter.',
            'integer' => ':attribute harus berupa bilangan bulat.',
            'exists' => ':attribute yang dipilih tidak ditemukan.',
            'in' => ':attribute yang dipilih tidak valid.',
            'regex' => ':attribute harus terdiri dari tepat 18 digit angka.',
        ];
    }

    private function namaAtribut(): array
    {
        return [
            'name' => 'Nama Admin Bidang',
            'nip' => 'NIP',
            'email' => 'Email',
            'password' => 'Kata Sandi',
            'bidang_id' => 'Bidang',
        ];
    }

    private function namaBidang(User $admin): string
    {
        return $admin->bidang()->value('nama_bidang') ?? 'Tidak diketahui';
    }

    // MENAMPILKAN DAFTAR ADMIN BIDANG

    public function index(): JsonResponse
    {
        $admins = User::query()
            ->where('role', 'admin_bidang')
            ->with('bidang:id,nama_bidang')
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'nip',
                'email',
                'role',
                'bidang_id',
                'status_akun',
                'wajib_ganti_password',
                'created_at',
            ]);

        return response()->json([
            'message' => 'Daftar Admin Bidang berhasil diambil.',
            'data' => $admins,
        ]);
    }

    // MENAMBAHKAN ADMIN BIDANG

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nip' => [
                'required',
                'regex:/^[0-9]{18}$/',
                'unique:users,nip',
            ],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'bidang_id' => ['required', 'integer', 'exists:bidangs,id'],
        ], $this->pesanValidasi(), $this->namaAtribut());

        $passwordSementara = Str::random(20);

        $user = DB::transaction(function () use (
            $validated,
            $request,
            $passwordSementara
        ) {
            $user = User::create([
                'name' => $validated['name'],
                'nip' => $validated['nip'],
                'email' => $validated['email'],
                'password' => $passwordSementara,
                'role' => 'admin_bidang',
                'bidang_id' => $validated['bidang_id'],
                'status_akun' => 'Aktif',
            ]);

            $user->wajib_ganti_password = true;
            $user->save();

            $namaBidang = $this->namaBidang($user);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'Tambah Admin Bidang',
                'nama_tabel' => 'users',
                'id_data' => (string) $user->id,
                'data_sebelum' => null,
                'data_sesudah' => $user->only([
                    'id',
                    'name',
                    'nip',
                    'email',
                    'role',
                    'bidang_id',
                    'status_akun',
                    'wajib_ganti_password',
                ]),
                'keterangan' => "Menambahkan akun Admin Bidang {$namaBidang}.",
            ]);

            return $user;
        });

        return response()->json([
            'message' => 'Akun Admin Bidang berhasil dibuat. Berikan password sementara kepada pengguna.',
            'data' => $user->load('bidang:id,nama_bidang'),
            'password_sementara' => $passwordSementara,
        ], 201);
    }

    // MENAMPILKAN DETAIL ADMIN BIDANG

    public function show(string $id): JsonResponse
    {
        $admin = User::query()
            ->where('role', 'admin_bidang')
            ->with('bidang:id,nama_bidang')
            ->findOrFail($id);

        return response()->json([
            'message' => 'Detail Admin Bidang berhasil diambil.',
            'data' => $admin,
        ]);
    }

    // MEMPERBARUI DATA ADMIN BIDANG

    public function update(Request $request, string $id): JsonResponse
    {
        $admin = User::query()
            ->where('role', 'admin_bidang')
            ->with('bidang:id,nama_bidang')
            ->findOrFail($id);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'nip' => [
                'sometimes',
                'required',
                'regex:/^[0-9]{18}$/',
                Rule::unique('users', 'nip')->ignore($admin->id),
            ],
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($admin->id),
            ],
            'password' => ['sometimes', 'required', 'string', 'min:8'],
            'bidang_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:bidangs,id',
            ],
        ], $this->pesanValidasi(), $this->namaAtribut());

        if (empty($validated)) {
            return response()->json([
                'message' => 'Tidak ada data yang dikirim untuk diperbarui.',
            ], 422);
        }

        DB::transaction(function () use ($admin, $validated, $request) {
            $namaBidangSebelum = $this->namaBidang($admin);

            $sebelum = $admin->only([
                'id',
                'name',
                'nip',
                'email',
                'role',
                'bidang_id',
                'status_akun',
                'wajib_ganti_password',
            ]);

            $admin->fill($validated);

            if (array_key_exists('password', $validated)) {
                $admin->wajib_ganti_password = true;
                $admin->tokens()->delete();
            }

            $admin->save();
            $admin->load('bidang:id,nama_bidang');

            $namaBidangSesudah = $this->namaBidang($admin);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'Ubah Admin Bidang',
                'nama_tabel' => 'users',
                'id_data' => (string) $admin->id,
                'data_sebelum' => $sebelum,
                'data_sesudah' => $admin->only([
                    'id',
                    'name',
                    'nip',
                    'email',
                    'role',
                    'bidang_id',
                    'status_akun',
                    'wajib_ganti_password',
                ]),
                'keterangan' => "Memperbarui akun Admin Bidang {$namaBidangSebelum} menjadi {$namaBidangSesudah}.",
            ]);
        });

        return response()->json([
            'message' => 'Akun Admin Bidang berhasil diperbarui.',
            'data' => $admin->fresh()->load('bidang:id,nama_bidang'),
        ]);
    }

    // RESET PASSWORD ADMIN BIDANG

    public function resetPassword(Request $request, string $id): JsonResponse
    {
        $passwordSementara = Str::random(20);

        $admin = DB::transaction(function () use (
            $id,
            $request,
            $passwordSementara
        ) {
            $admin = User::query()
                ->where('role', 'admin_bidang')
                ->with('bidang:id,nama_bidang')
                ->lockForUpdate()
                ->findOrFail($id);

            $namaBidang = $this->namaBidang($admin);

            $sebelum = $admin->only([
                'id',
                'name',
                'nip',
                'email',
                'role',
                'bidang_id',
                'status_akun',
                'wajib_ganti_password',
            ]);

            $admin->password = $passwordSementara;
            $admin->wajib_ganti_password = true;
            $admin->save();

            $admin->tokens()->delete();

            AuditLog::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'Reset Password Admin Bidang',
                'nama_tabel' => 'users',
                'id_data' => (string) $admin->id,
                'data_sebelum' => $sebelum,
                'data_sesudah' => $admin->only([
                    'id',
                    'name',
                    'nip',
                    'email',
                    'role',
                    'bidang_id',
                    'status_akun',
                    'wajib_ganti_password',
                ]),
                'keterangan' => "Mereset password Admin Bidang {$namaBidang} dan mewajibkan penggantian password saat login berikutnya.",
            ]);

            return $admin;
        });

        return response()->json([
            'message' => 'Password Admin Bidang berhasil direset. Berikan password sementara kepada pengguna.',
            'data' => $admin->load('bidang:id,nama_bidang'),
            'password_sementara' => $passwordSementara,
        ]);
    }

    // MENONAKTIFKAN ADMIN BIDANG

    public function nonaktifkan(Request $request, string $id): JsonResponse
    {
        $admin = DB::transaction(function () use ($id, $request) {
            $admin = User::query()
                ->where('role', 'admin_bidang')
                ->with('bidang:id,nama_bidang')
                ->lockForUpdate()
                ->findOrFail($id);

            if ($admin->status_akun === 'Nonaktif') {
                abort(422, 'Akun Admin Bidang sudah berstatus Nonaktif.');
            }

            $namaBidang = $this->namaBidang($admin);

            $sebelum = $admin->only([
                'id',
                'name',
                'nip',
                'email',
                'role',
                'bidang_id',
                'status_akun',
            ]);

            $admin->status_akun = 'Nonaktif';
            $admin->save();

            $admin->tokens()->delete();

            AuditLog::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'Nonaktifkan Admin Bidang',
                'nama_tabel' => 'users',
                'id_data' => (string) $admin->id,
                'data_sebelum' => $sebelum,
                'data_sesudah' => $admin->only([
                    'id',
                    'name',
                    'nip',
                    'email',
                    'role',
                    'bidang_id',
                    'status_akun',
                ]),
                'keterangan' => "Menonaktifkan akun Admin Bidang {$namaBidang} dan mencabut seluruh token login.",
            ]);

            return $admin;
        });

        return response()->json([
            'message' => 'Akun Admin Bidang berhasil dinonaktifkan.',
            'data' => $admin->load('bidang:id,nama_bidang'),
        ]);
    }

    // MENGAKTIFKAN KEMBALI ADMIN BIDANG

    public function aktifkan(Request $request, string $id): JsonResponse
    {
        $admin = DB::transaction(function () use ($id, $request) {
            $admin = User::query()
                ->where('role', 'admin_bidang')
                ->with('bidang:id,nama_bidang')
                ->lockForUpdate()
                ->findOrFail($id);

            if ($admin->status_akun === 'Aktif') {
                abort(422, 'Akun Admin Bidang sudah berstatus Aktif.');
            }

            $namaBidang = $this->namaBidang($admin);

            $sebelum = $admin->only([
                'id',
                'name',
                'nip',
                'email',
                'role',
                'bidang_id',
                'status_akun',
            ]);

            $admin->status_akun = 'Aktif';
            $admin->save();

            AuditLog::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'Aktifkan Admin Bidang',
                'nama_tabel' => 'users',
                'id_data' => (string) $admin->id,
                'data_sebelum' => $sebelum,
                'data_sesudah' => $admin->only([
                    'id',
                    'name',
                    'nip',
                    'email',
                    'role',
                    'bidang_id',
                    'status_akun',
                ]),
                'keterangan' => "Mengaktifkan kembali akun Admin Bidang {$namaBidang}.",
            ]);

            return $admin;
        });

        return response()->json([
            'message' => 'Akun Admin Bidang berhasil diaktifkan kembali.',
            'data' => $admin->load('bidang:id,nama_bidang'),
        ]);
    }

    // MENGHAPUS ADMIN BIDANG MENGGUNAKAN SOFT DELETE

    public function destroy(Request $request, string $id): JsonResponse
    {
        DB::transaction(function () use ($id, $request) {
            $admin = User::query()
                ->where('role', 'admin_bidang')
                ->with('bidang:id,nama_bidang')
                ->lockForUpdate()
                ->findOrFail($id);

            $namaBidang = $this->namaBidang($admin);

            $sebelum = $admin->only([
                'id',
                'name',
                'email',
                'role',
                'bidang_id',
                'status_akun',
            ]);

            // Mencabut seluruh token login Admin Bidang.
            $admin->tokens()->delete();

            // Soft Delete: akun tidak dihapus secara permanen.
            $admin->delete();

            AuditLog::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'Hapus Admin Bidang',
                'nama_tabel' => 'users',
                'id_data' => (string) $admin->id,
                'data_sebelum' => $sebelum,
                'data_sesudah' => [
                    'id' => $admin->id,
                    'name' => $admin->name,
                    'email' => $admin->email,
                    'role' => $admin->role,
                    'bidang_id' => $admin->bidang_id,
                    'deleted_at' => $admin->deleted_at,
                ],
                'keterangan' => "Menghapus akun Admin Bidang {$namaBidang} menggunakan Soft Delete. Data Realisasi dan riwayat Audit Log tetap dipertahankan.",
            ]);
        });

        return response()->json([
            'message' => 'Akun Admin Bidang berhasil dihapus. Data Realisasi dan riwayat Audit Log tetap dipertahankan.',
        ]);
    }
}