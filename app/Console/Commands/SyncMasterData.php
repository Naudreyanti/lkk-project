<?php

namespace App\Console\Commands;

use Database\Seeders\MasterDataSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

#[Signature('db:sync')]
#[Description('Sinkronisasi data master BKPSDM tanpa menghapus data operasional')]
class SyncMasterData extends Command
{
    public function handle(): int
    {
        // Pastikan command hanya berjalan pada database proyek.
        $database = DB::connection()->getDatabaseName();

        if ($database !== 'lkk_bkpsdm') {
            $this->components->error(
                "Sinkronisasi dibatalkan. Database aktif adalah '{$database}', bukan 'lkk_bkpsdm'."
            );

            return self::FAILURE;
        }

        // Hanya tabel master yang boleh disentuh.
        $masterTables = [
            'bidangs',
            'satuans',
            'urusans',
            'programs',
            'kegiatans',
            'sub_kegiatans',
            'indikators',
            'bidang_program',
        ];

        foreach ($masterTables as $table) {
            if (!Schema::hasTable($table)) {
                $this->components->error(
                    "Tabel {$table} belum tersedia. Jalankan migrasi terlebih dahulu."
                );

                return self::FAILURE;
            }
        }

        $this->components->info(
            'Memulai sinkronisasi data master BKPSDM...'
        );

        try {
            app(MasterDataSeeder::class)->run();

            $this->components->info(
                'Sinkronisasi data master berhasil.'
            );

            $this->line('Data master telah diperbarui.');
            $this->line('Data akun dan data operasional tidak disentuh.');

            return self::SUCCESS;
        } catch (Throwable $e) {
            report($e);

            $this->components->error(
                'Sinkronisasi gagal. Perubahan dalam transaksi telah dibatalkan.'
            );

            $this->line($e->getMessage());

            return self::FAILURE;
        }
    }
}