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

class SuperAdminController extends Controller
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
        ];
    }

    private function namaAtribut(): array
    {
        return [
            'name' => 'Nama Super Admin',
            'email' => 'Email',
            'password' => 'Kata Sandi',
        ];
    }

    // MENAMPILKAN DAFTAR SUPER ADMIN

    public function index(): JsonResponse
    {
        $admins = User::query()
            ->where('role', 'super_admin')
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'email',
                'role',
                'status_akun',
                'wajib_ganti_password',
                'created_at',
            ]);

        return response()->json([
            'message' => 'Daftar Super Admin berhasil diambil.',
            'data' => $admins,
        ]);
    }

    // MENAMBAHKAN SUPER ADMIN

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        ], $this->pesanValidasi(), $this->namaAtribut());

        $passwordSementara = Str::random(20);

        $admin = DB::transaction(function () use (
            $validated,
            $request,
            $passwordSementara
        ) {
            $admin = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $passwordSementara,
                'role' => 'super_admin',
                'status_akun' => 'Aktif',
            ]);

            // Wajib mengganti password saat login pertama.
            $admin->wajib_ganti_password = true;
            $admin->save();

            AuditLog::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'Tambah Super Admin',
                'nama_tabel' => 'users',
                'id_data' => (string) $admin->id,
                'data_sebelum' => null,
                'data_sesudah' => $admin->only([
                    'id',
                    'name',
                    'email',
                    'role',
                    'status_akun',
                    'wajib_ganti_password',
                ]),
                'keterangan' => 'Menambahkan akun Super Admin dengan password sementara.',
            ]);

            return $admin;
        });

        return response()->json([
            'message' => 'Akun Super Admin berhasil dibuat. Berikan password sementara kepada pengguna.',
            'data' => $admin,
            'password_sementara' => $passwordSementara,
        ], 201);
    }

    // MENAMPILKAN DETAIL SUPER ADMIN

    public function show(string $id): JsonResponse
    {
        $admin = User::query()
            ->where('role', 'super_admin')
            ->findOrFail($id);

        return response()->json([
            'message' => 'Detail Super Admin berhasil diambil.',
            'data' => $admin,
        ]);
    }

    // MEMPERBARUI DATA SUPER ADMIN

    public function update(Request $request, string $id): JsonResponse
    {
        $admin = User::query()
            ->where('role', 'super_admin')
            ->findOrFail($id);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($admin->id),
            ],
            'password' => ['sometimes', 'required', 'string', 'min:8'],
        ], $this->pesanValidasi(), $this->namaAtribut());

        if (empty($validated)) {
            return response()->json([
                'message' => 'Tidak ada data yang dikirim untuk diperbarui.',
            ], 422);
        }

        DB::transaction(function () use ($admin, $validated, $request) {
            $sebelum = $admin->only([
                'id',
                'name',
                'email',
                'role',
                'status_akun',
                'wajib_ganti_password',
            ]);

            $admin->fill($validated);

            if (array_key_exists('password', $validated)) {
                $admin->wajib_ganti_password = true;

                // Cabut seluruh token lama.
                $admin->tokens()->delete();
            }

            $admin->save();

            AuditLog::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'Ubah Super Admin',
                'nama_tabel' => 'users',
                'id_data' => (string) $admin->id,
                'data_sebelum' => $sebelum,
                'data_sesudah' => $admin->only([
                    'id',
                    'name',
                    'email',
                    'role',
                    'status_akun',
                    'wajib_ganti_password',
                ]),
                'keterangan' => 'Memperbarui akun Super Admin.',
            ]);
        });

        return response()->json([
            'message' => 'Akun Super Admin berhasil diperbarui.',
            'data' => $admin->fresh(),
        ]);
    }

    // MENONAKTIFKAN SUPER ADMIN

    public function nonaktifkan(Request $request, string $id): JsonResponse
    {
        $admin = DB::transaction(function () use ($id, $request) {

            // Kunci data Super Admin selama pemeriksaan.
            $semuaSuperAdmin = User::query()
                ->where('role', 'super_admin')
                ->lockForUpdate()
                ->get(['id', 'status_akun']);

            $admin = User::query()
                ->where('role', 'super_admin')
                ->findOrFail($id);

            // Super Admin tidak boleh menonaktifkan dirinya sendiri.
            if ((string) $admin->id === (string) $request->user()->id) {
                abort(422, 'Kamu tidak dapat menonaktifkan akun Super Admin sendiri.');
            }

            if ($admin->status_akun === 'Nonaktif') {
                abort(422, 'Akun Super Admin sudah berstatus Nonaktif.');
            }

            // Pastikan minimal satu Super Admin tetap aktif.
            $jumlahAktif = $semuaSuperAdmin
                ->where('status_akun', 'Aktif')
                ->count();

            if ($jumlahAktif <= 1) {
                abort(422, 'Tidak dapat menonaktifkan Super Admin terakhir yang masih aktif.');
            }

            $sebelum = $admin->only([
                'id',
                'name',
                'email',
                'role',
                'status_akun',
            ]);

            $admin->status_akun = 'Nonaktif';
            $admin->save();

            // Cabut seluruh token login.
            $admin->tokens()->delete();

            AuditLog::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'Nonaktifkan Super Admin',
                'nama_tabel' => 'users',
                'id_data' => (string) $admin->id,
                'data_sebelum' => $sebelum,
                'data_sesudah' => $admin->only([
                    'id',
                    'name',
                    'email',
                    'role',
                    'status_akun',
                ]),
                'keterangan' => 'Menonaktifkan akun Super Admin dan mencabut seluruh token login.',
            ]);

            return $admin;
        });

        return response()->json([
            'message' => 'Akun Super Admin berhasil dinonaktifkan.',
            'data' => $admin,
        ]);
    }

    // MENGAKTIFKAN KEMBALI SUPER ADMIN

    public function aktifkan(Request $request, string $id): JsonResponse
    {
        $admin = DB::transaction(function () use ($id, $request) {
            $admin = User::query()
                ->where('role', 'super_admin')
                ->lockForUpdate()
                ->findOrFail($id);

            if ($admin->status_akun === 'Aktif') {
                abort(422, 'Akun Super Admin sudah berstatus Aktif.');
            }

            $sebelum = $admin->only([
                'id',
                'name',
                'email',
                'role',
                'status_akun',
            ]);

            $admin->status_akun = 'Aktif';
            $admin->save();

            AuditLog::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'Aktifkan Super Admin',
                'nama_tabel' => 'users',
                'id_data' => (string) $admin->id,
                'data_sebelum' => $sebelum,
                'data_sesudah' => $admin->only([
                    'id',
                    'name',
                    'email',
                    'role',
                    'status_akun',
                ]),
                'keterangan' => 'Mengaktifkan kembali akun Super Admin.',
            ]);

            return $admin;
        });

        return response()->json([
            'message' => 'Akun Super Admin berhasil diaktifkan kembali.',
            'data' => $admin,
        ]);
    }
}