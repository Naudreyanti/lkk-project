<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Pastikan data bidang sudah tersedia.
        $bidangDibutuhkan = [
            3 => 'Sekretariat',
            4 => 'PPI',
            5 => 'PKAP',
        ];

        foreach ($bidangDibutuhkan as $id => $nama) {
            $bidangAda = DB::table('bidangs')
                ->where('id', $id)
                ->where('nama_bidang', $nama)
                ->exists();

            if (! $bidangAda) {
                throw new RuntimeException(
                    "Data bidang {$nama} dengan ID {$id} belum tersedia."
                );
            }
        }

        // Akun Super Admin
        User::firstOrCreate(
            ['email' => 'admin@lkk.local'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('Superadmin123!'),
                'role' => 'super_admin',
                'bidang_id' => null,
                'status_akun' => 'Aktif',
                'wajib_ganti_password' => false,
            ]
        );

        // Akun Admin Bidang PPI
        User::firstOrCreate(
            ['email' => 'admin.ppi@lkk.local'],
            [
                'name' => 'Admin Bidang PPI',
                'password' => Hash::make('Adminbidang1'),
                'role' => 'admin_bidang',
                'bidang_id' => 4,
                'status_akun' => 'Aktif',
                'wajib_ganti_password' => false,
            ]
        );

        // Akun Admin Bidang PKAP
        User::firstOrCreate(
            ['email' => 'admin.pkap@lkk.local'],
            [
                'name' => 'Admin Bidang PKAP',
                'password' => Hash::make('qViQMXMub739Q7MN2vym'),
                'role' => 'admin_bidang',
                'bidang_id' => 5,
                'status_akun' => 'Aktif',
                'wajib_ganti_password' => true,
            ]
        );

        // Akun Admin Bidang Sekretariat (Nonaktif)
        User::firstOrCreate(
            ['email' => 'admin.sekretariat@lkk.local'],
            [
                'name' => 'Admin Bidang Sekretariat',
                'password' => Hash::make('ADMINBIDANG'),
                'role' => 'admin_bidang',
                'bidang_id' => 3,
                'status_akun' => 'Nonaktif',
                'wajib_ganti_password' => false,
            ]
        );
    }
}