<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private function pesanValidasi(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'email' => ':attribute harus menggunakan format email yang valid.',
            'string' => ':attribute harus berupa teks.',
            'min' => ':attribute minimal :min karakter.',
            'confirmed' => 'Konfirmasi :attribute tidak sesuai.',
            'different' => ':attribute harus berbeda dari :other.',
        ];
    }

    private function namaAtribut(): array
    {
        return [
            'email' => 'Email',
            'password' => 'Kata Sandi',
            'password_lama' => 'Kata Sandi Lama',
            'password_baru' => 'Kata Sandi Baru',
        ];
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate(
            [
                'email' => ['required', 'email'],
                'password' => ['required', 'string'],
            ],
            $this->pesanValidasi(),
            $this->namaAtribut()
        );

        $user = User::where('email', $credentials['email'])->first();

        if (
            !$user ||
            !Hash::check($credentials['password'], $user->password)
        ) {
            throw ValidationException::withMessages([
                'email' => ['Email atau password tidak sesuai.'],
            ]);
        }

        // Tolak login jika akun berstatus Nonaktif.
        if ($user->status_akun !== 'Aktif') {
            throw ValidationException::withMessages([
                'email' => ['Akun kamu sedang dinonaktifkan. Silakan hubungi Super Admin.'],
            ]);
        }

        $token = $user->createToken('lkk-api')->plainTextToken;

        $wajibGantiPassword = (bool) $user->wajib_ganti_password;

        return response()->json([
            'message' => $wajibGantiPassword
                ? 'Login berhasil. Silakan ganti password terlebih dahulu.'
                : 'Login berhasil.',
            'token' => $token,
            'wajib_ganti_password' => $wajibGantiPassword,
            'user' => $user->load('bidang'),
        ]);
    }

    public function gantiPassword(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate(
            [
                'password_lama' => ['required', 'string'],
                'password_baru' => [
                    'required',
                    'string',
                    'min:8',
                    'confirmed',
                    'different:password_lama',
                ],
            ],
            $this->pesanValidasi(),
            $this->namaAtribut()
        );

        if (!Hash::check($validated['password_lama'], $user->password)) {
            throw ValidationException::withMessages([
                'password_lama' => ['Password lama tidak sesuai.'],
            ]);
        }

        $user->password = $validated['password_baru'];
        $user->wajib_ganti_password = false;
        $user->save();

        // Hapus token lain agar sesi lama tidak tetap aktif.
        // Token yang sedang digunakan tetap dipertahankan.
        $currentToken = $user->currentAccessToken();

        $user->tokens()
            ->when(
                $currentToken && isset($currentToken->id),
                fn ($query) => $query->where('id', '!=', $currentToken->id)
            )
            ->delete();

        return response()->json([
            'message' => 'Password berhasil diganti.',
            'wajib_ganti_password' => false,
            'user' => $user->load('bidang'),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        if ($token && method_exists($token, 'delete')) {
            $token->delete();
        }

        return response()->json([
            'message' => 'Logout berhasil.',
        ]);
    }
}