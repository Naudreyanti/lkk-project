<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Urusan;
use App\Models\Program;
use App\Models\Kegiatan;
use App\Models\SubKegiatan;
use App\Models\TargetKinerja;
use App\Models\Realisasi;
use App\Exports\LaporanLkkExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;

class LaporanLkkController extends Controller
{
    /**
     * Validasi filter laporan.
     */
    private function validasiFilter(Request $request): array
    {
        return $request->validate([
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'bulan' => ['required', 'integer', 'between:1,12'],
        ]);
    }

    /**
     * Mengambil respons data dari controller perhitungan yang sudah ada.
     */
    private function ambilResponsData(
        string $controller,
        string $method,
        array $parameter
    ): array {
        $request = Request::create(
            '/api/laporan-lkk',
            'GET',
            $parameter
        );

        $response = app($controller)->{$method}($request);

        return $response->getData(true);
    }

    /**
     * Mengubah kumpulan data menjadi map berdasarkan ID.
     */
    private function buatMap(array $data, string $kolomId): array
    {
        $map = [];

        foreach ($data as $item) {
            if (!empty($item[$kolomId])) {
                $map[$item[$kolomId]] = $item;
            }
        }

        return $map;
    }

    /**
     * Mengambil seluruh hasil perhitungan dari controller yang tersedia.
     */
    private function ambilSumberPerhitungan(
        int $tahun,
        int $bulan
    ): array {
        $parameter = [
            'tahun' => $tahun,
            'bulan' => $bulan,
        ];

        // Capaian Anggaran.
        $anggaranSub = $this->ambilResponsData(
            CapaianAnggaranController::class,
            'index',
            ['tahun' => $tahun]
        );

        $anggaranKegiatan = $this->ambilResponsData(
            CapaianAnggaranController::class,
            'kegiatan',
            ['tahun' => $tahun]
        );

        $anggaranProgram = $this->ambilResponsData(
            CapaianAnggaranController::class,
            'program',
            ['tahun' => $tahun]
        );

        $anggaranUrusan = $this->ambilResponsData(
            CapaianAnggaranController::class,
            'urusan',
            ['tahun' => $tahun]
        );

        $anggaranTotal = $this->ambilResponsData(
            CapaianAnggaranController::class,
            'total',
            ['tahun' => $tahun]
        );

        // Capaian Outcome/Output.
        $outcomeSub = $this->ambilResponsData(
            CapaianOutcomeController::class,
            'index',
            $parameter
        );

        $outcomeKegiatan = $this->ambilResponsData(
            CapaianOutcomeController::class,
            'kegiatan',
            $parameter
        );

        $outcomeProgram = $this->ambilResponsData(
            CapaianOutcomeController::class,
            'program',
            $parameter
        );

        $outcomeUrusan = $this->ambilResponsData(
            CapaianOutcomeController::class,
            'urusan',
            $parameter
        );

        $outcomeTotal = $this->ambilResponsData(
            CapaianOutcomeController::class,
            'total',
            $parameter
        );

        // Realisasi Koefisien/Volume.
        $koefisienSub = $this->ambilResponsData(
            RealisasiKoefisienController::class,
            'index',
            $parameter
        );

        $koefisienKegiatan = $this->ambilResponsData(
            RealisasiKoefisienController::class,
            'kegiatan',
            $parameter
        );

        $koefisienProgram = $this->ambilResponsData(
            RealisasiKoefisienController::class,
            'program',
            $parameter
        );

        $koefisienTotal = $this->ambilResponsData(
            RealisasiKoefisienController::class,
            'total',
            $parameter
        );

        // Map Capaian Anggaran Sub Kegiatan.
        $mapAnggaranSub = [];

        foreach ($anggaranSub['data'] ?? [] as $item) {
            $idSubKegiatan =
                $item['indikator']['id_sub_kegiatan']
                ?? $item['indikator']['sub_kegiatan']['id_sub_kegiatan']
                ?? null;

            if ($idSubKegiatan) {
                $mapAnggaranSub[$idSubKegiatan] = $item;
            }
        }

        return [
            'anggaran_sub' => $mapAnggaranSub,

            'anggaran_kegiatan' => $this->buatMap(
                $anggaranKegiatan['data'] ?? [],
                'id_kegiatan'
            ),

            'anggaran_program' => $this->buatMap(
                $anggaranProgram['data'] ?? [],
                'id_program'
            ),

            'anggaran_urusan' => $this->buatMap(
                $anggaranUrusan['data'] ?? [],
                'id_urusan'
            ),

            'anggaran_total' => $anggaranTotal,

            'outcome_sub' => $this->buatMap(
                $outcomeSub['data'] ?? [],
                'id_sub_kegiatan'
            ),

            'outcome_kegiatan' => $this->buatMap(
                $outcomeKegiatan['data'] ?? [],
                'id_kegiatan'
            ),

            'outcome_program' => $this->buatMap(
                $outcomeProgram['data'] ?? [],
                'id_program'
            ),

            'outcome_urusan' => $this->buatMap(
                $outcomeUrusan['data'] ?? [],
                'id_urusan'
            ),

            'outcome_total' => $outcomeTotal,

            'koefisien_sub' => $this->buatMap(
                $koefisienSub['data'] ?? [],
                'id_sub_kegiatan'
            ),

            'koefisien_kegiatan' => $this->buatMap(
                $koefisienKegiatan['data'] ?? [],
                'id_kegiatan'
            ),

            'koefisien_program' => $this->buatMap(
                $koefisienProgram['data'] ?? [],
                'id_program'
            ),

            'koefisien_total' => $koefisienTotal,
        ];
    }

    /**
     * Mengambil Target Kinerja yang sudah memiliki realisasi
     * pada bulan dan tahun laporan yang dipilih.
     */
    private function ambilTargetVolume(
        int $tahun,
        int $bulan
    ): array {
        $targets = TargetKinerja::with([
            'indikator',
            'satuan',
        ])
            ->where('tahun', $tahun)
            ->whereHas('realisasi', function ($query) use ($tahun, $bulan) {
                $query->whereHas('periode', function ($periode) use ($tahun, $bulan) {
                    $periode
                        ->where('tahun', $tahun)
                        ->where('bulan', $bulan);
                });
            })
            ->get();

        $hasil = [
            'program' => [],
            'kegiatan' => [],
            'sub_kegiatan' => [],
        ];

        foreach ($targets as $target) {
            $indikator = $target->indikator;

            if (!$indikator) {
                continue;
            }

            if ($indikator->id_program) {
                $hasil['program'][$indikator->id_program] = $target;
            } elseif ($indikator->id_kegiatan) {
                $hasil['kegiatan'][$indikator->id_kegiatan] = $target;
            } elseif ($indikator->id_sub_kegiatan) {
                $hasil['sub_kegiatan'][$indikator->id_sub_kegiatan] = $target;
            }
        }

        return $hasil;
    }

    /**
     * Membuat satu baris data laporan.
     */
    private function buatBaris(
        string $tingkat,
        string $kode,
        string $nama,
        ?string $id,
        ?string $indikator,
        $targetVolume,
        array $anggaran,
        array $koefisien,
        array $outcome,
        ?string $namaSatuan = null
    ): array {
        $targetAnggaran = (float) ($anggaran['target_anggaran'] ?? 0);
        $realisasiAnggaran = (float) ($anggaran['realisasi_anggaran'] ?? 0);

        $capaianAnggaran = (float) ($anggaran['capaian_anggaran'] ?? 0);
        $capaianOutcome = (float) ($outcome['capaian_outcome'] ?? 0);

        $rataRataCapaian = round(
            ($capaianAnggaran + $capaianOutcome) / 2,
            2
        );

        return [
            'tingkat' => $tingkat,
            'id' => $id,
            'kode' => $kode,
            'nama' => $nama,
            'indikator' => $indikator,

            'target_anggaran' => $targetAnggaran,
            'target_volume' => $targetVolume,

            'realisasi_anggaran' => $realisasiAnggaran,
            'realisasi_volume' => $koefisien['realisasi_koefisien'] ?? '',

            'satuan' => $namaSatuan
                ?? $anggaran['satuan']['nama_satuan']
                ?? $koefisien['satuan']['nama_satuan']
                ?? '',

            'capaian_anggaran' => $capaianAnggaran,
            'capaian_outcome' => $capaianOutcome,
            'rata_rata_capaian' => $rataRataCapaian,
        ];
    }

    /**
     * Mengambil permasalahan dan upaya tindak lanjut
     * hanya dari bulan dan tahun laporan yang dipilih.
     */
    private function ambilCatatan(int $tahun, int $bulan): array
    {
        $realisasi = Realisasi::with('periode')
            ->whereHas('periode', function ($query) use ($tahun, $bulan) {
                $query
                    ->where('tahun', $tahun)
                    ->where('bulan', $bulan);
            })
            ->get();

        $permasalahan = $realisasi
            ->pluck('permasalahan')
            ->filter(fn ($value) => filled($value))
            ->map(fn ($value) => trim($value))
            ->unique()
            ->values()
            ->implode("\n");

        $upaya = $realisasi
            ->pluck('upaya_tindak_lanjut')
            ->filter(fn ($value) => filled($value))
            ->map(fn ($value) => trim($value))
            ->unique()
            ->values()
            ->implode("\n");

        return [
            'permasalahan' => $permasalahan,
            'upaya_tindak_lanjut' => $upaya,
        ];
    }

    /**
     * Menyusun seluruh data laporan LKK.
     * Hanya menampilkan hierarki yang memiliki Target Kinerja
     * dengan realisasi pada bulan dan tahun laporan.
     */
    private function ambilDataLaporan(
        int $tahun,
        int $bulan
    ): array {
        $sumber = $this->ambilSumberPerhitungan($tahun, $bulan);

        $targetVolume = $this->ambilTargetVolume($tahun, $bulan);

        $urusans = Urusan::with([
            'programs.indikator',
            'programs.kegiatans.indikator',
            'programs.kegiatans.subKegiatans.indikator',
        ])
            ->orderBy('kode_urusan')
            ->get();

        $baris = [];

        $jumlahProgram = 0;
        $jumlahKegiatan = 0;
        $jumlahSubKegiatan = 0;

        foreach ($urusans as $urusan) {
            $barisUrusan = [];
            $adaProgram = false;

            foreach ($urusan->programs as $program) {
                $idProgram = $program->id_program;

                $targetProgram = $targetVolume['program'][$idProgram] ?? null;

                $barisProgram = [];
                $barisKegiatan = [];

                $jumlahKegiatanProgram = 0;
                $jumlahSubKegiatanProgram = 0;

                foreach ($program->kegiatans as $kegiatan) {
                    $idKegiatan = $kegiatan->id_kegiatan;

                    $targetKegiatan =
                        $targetVolume['kegiatan'][$idKegiatan] ?? null;

                    $barisSubKegiatan = [];

                    foreach ($kegiatan->subKegiatans as $subKegiatan) {
                        $idSubKegiatan = $subKegiatan->id_sub_kegiatan;

                        $targetSub =
                            $targetVolume['sub_kegiatan'][$idSubKegiatan] ?? null;

                        // Sub Kegiatan tanpa target yang memiliki realisasi
                        // pada periode laporan tidak ditampilkan.
                        if (!$targetSub) {
                            continue;
                        }

                        $barisSubKegiatan[] = $this->buatBaris(
                            'sub_kegiatan',
                            $subKegiatan->kode_sub_kegiatan,
                            $subKegiatan->nama_sub_kegiatan,
                            $idSubKegiatan,
                            $subKegiatan->indikator?->nama_indikator,
                            $targetSub->target_volume,
                            $sumber['anggaran_sub'][$idSubKegiatan] ?? [],
                            $sumber['koefisien_sub'][$idSubKegiatan] ?? [],
                            $sumber['outcome_sub'][$idSubKegiatan] ?? [],
                            $targetSub->satuan?->nama_satuan
                        );
                    }

                    // Kegiatan ditampilkan jika memiliki target langsung
                    // atau mempunyai Sub Kegiatan yang memenuhi syarat.
                    if (!$targetKegiatan && empty($barisSubKegiatan)) {
                        continue;
                    }

                    $barisKegiatan[] = $this->buatBaris(
                        'kegiatan',
                        $kegiatan->kode_kegiatan,
                        $kegiatan->nama_kegiatan,
                        $idKegiatan,
                        $kegiatan->indikator?->nama_indikator,
                        $targetKegiatan?->target_volume ?? '',
                        $sumber['anggaran_kegiatan'][$idKegiatan] ?? [],
                        $sumber['koefisien_kegiatan'][$idKegiatan] ?? [],
                        $sumber['outcome_kegiatan'][$idKegiatan] ?? [],
                        $targetKegiatan?->satuan?->nama_satuan
                    );

                    foreach ($barisSubKegiatan as $barisSub) {
                        $barisKegiatan[] = $barisSub;
                    }

                    $jumlahKegiatanProgram++;
                    $jumlahSubKegiatanProgram += count($barisSubKegiatan);
                }

                // Program ditampilkan jika memiliki target langsung
                // atau mempunyai Kegiatan yang memenuhi syarat.
                if (!$targetProgram && empty($barisKegiatan)) {
                    continue;
                }

                $barisProgram[] = $this->buatBaris(
                    'program',
                    $program->kode_program,
                    $program->nama_program,
                    $idProgram,
                    $program->indikator?->nama_indikator,
                    $targetProgram?->target_volume ?? '',
                    $sumber['anggaran_program'][$idProgram] ?? [],
                    $sumber['koefisien_program'][$idProgram] ?? [],
                    $sumber['outcome_program'][$idProgram] ?? [],
                    $targetProgram?->satuan?->nama_satuan
                );

                foreach ($barisKegiatan as $barisAnak) {
                    $barisProgram[] = $barisAnak;
                }

                foreach ($barisProgram as $barisItem) {
                    $barisUrusan[] = $barisItem;
                }

                $jumlahProgram++;
                $jumlahKegiatan += $jumlahKegiatanProgram;
                $jumlahSubKegiatan += $jumlahSubKegiatanProgram;

                $adaProgram = true;
            }

            // Urusan hanya ditampilkan jika memiliki Program yang lolos filter.
            if (!$adaProgram) {
                continue;
            }

            array_unshift(
                $barisUrusan,
                $this->buatBaris(
                    'urusan',
                    $urusan->kode_urusan,
                    $urusan->nama_urusan,
                    $urusan->id_urusan,
                    null,
                    '',
                    $sumber['anggaran_urusan'][$urusan->id_urusan] ?? [],
                    [],
                    $sumber['outcome_urusan'][$urusan->id_urusan] ?? []
                )
            );

            foreach ($barisUrusan as $barisItem) {
                $baris[] = $barisItem;
            }
        }

        // Total tetap menggunakan sumber perhitungan yang sudah ada.
        $totalAnggaran = $sumber['anggaran_total'];

        $totalOutcome = (float) (
            $sumber['outcome_total']['jumlah_total'] ?? 0
        );

        $totalKoefisien = (float) (
            $sumber['koefisien_total']['realisasi_koefisien'] ?? 0
        );

        $totalCapaianAnggaran = (float) (
            $totalAnggaran['jumlah_total_capaian_anggaran'] ?? 0
        );

        $totalRataRata = round(
            ($totalCapaianAnggaran + $totalOutcome) / 2,
            2
        );

        $baris[] = [
            'tingkat' => 'total',
            'id' => null,
            'kode' => '',
            'nama' => 'JUMLAH TOTAL',
            'indikator' => '',
            'target_anggaran' => $totalAnggaran['jumlah_total_target_anggaran'] ?? 0,
            'target_volume' => '',
            'realisasi_anggaran' => $totalAnggaran['jumlah_total_realisasi_anggaran'] ?? 0,
            'realisasi_volume' => $totalKoefisien,
            'satuan' => '',
            'capaian_anggaran' => $totalCapaianAnggaran,
            'capaian_outcome' => $totalOutcome,
            'rata_rata_capaian' => $totalRataRata,
        ];

        $catatan = $this->ambilCatatan($tahun, $bulan);

        $daftarBulan = [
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

        return array_merge([
            'tahun' => $tahun,
            'bulan' => $bulan,
            'nama_bulan' => $daftarBulan[$bulan],

            'kode_bidang_urusan' => '5.03 KEPEGAWAIAN dan 5.04 PENDIDIKAN DAN PELATIHAN',

            'kode_unit_organisasi' => '5.03.5.04.0.00.01.0000',

            'unit_organisasi' => 'Badan Kepegawaian dan Pengembangan Sumber Daya Manusia Kabupaten Buleleng',

            'jumlah_program' => $jumlahProgram,
            'jumlah_kegiatan' => $jumlahKegiatan,
            'jumlah_sub_kegiatan' => $jumlahSubKegiatan,

            'baris' => $baris,
        ], $catatan);
    }

    /**
     * Preview data laporan.
     */
    public function index(Request $request)
    {
        $validated = $this->validasiFilter($request);

        $laporan = $this->ambilDataLaporan(
            (int) $validated['tahun'],
            (int) $validated['bulan']
        );

        return response()->json([
            'message' => 'Data laporan LKK berhasil diambil.',
            'data' => $laporan,
        ]);
    }

    /**
     * Unduh laporan dalam format PDF.
     */
    public function pdf(Request $request)
    {
        $validated = $this->validasiFilter($request);

        $laporan = $this->ambilDataLaporan(
            (int) $validated['tahun'],
            (int) $validated['bulan']
        );

        $pdf = Pdf::loadView(
            'pdf.laporan-lkk.index',
            ['laporan' => $laporan]
        )->setPaper('a4', 'landscape');

        $namaBulan = strtoupper($laporan['nama_bulan']);

        $namaFile = 'LKK_BKPSDM_' . $namaBulan . ' ' . $laporan['tahun'] . '.pdf';

        return $pdf->download($namaFile);
    }

    /**
     * Unduh laporan dalam format Excel.
     */
    public function excel(Request $request)
    {
        $validated = $this->validasiFilter($request);

        $laporan = $this->ambilDataLaporan(
            (int) $validated['tahun'],
            (int) $validated['bulan']
        );

        $namaBulan = strtoupper($laporan['nama_bulan']);

        $namaFile = 'LKK_BKPSDM_' . $namaBulan . ' ' . $laporan['tahun'] . '.xlsx';

        return Excel::download(
            new LaporanLkkExport($laporan),
            $namaFile
        );
    }
}