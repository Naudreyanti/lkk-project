<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bidang;
use App\Models\Urusan;
use App\Models\TargetKinerja;
use App\Models\Realisasi;
use App\Models\SubKegiatan;
use Illuminate\Http\Request;

class MasterDataPreviewController extends Controller
{
    private function ambilResponsData(
        string $controller,
        string $method,
        array $parameter
    ): array {
        $request = Request::create(
            '/api/master-data-preview',
            'GET',
            $parameter
        );

        $response = app($controller)->{$method}($request);

        return $response->getData(true);
    }

    private function buatMap(array $data, string $kolomId): array
    {
        $map = [];

        foreach ($data as $item) {
            if (isset($item[$kolomId])) {
                $map[(string) $item[$kolomId]] = $item;
            }
        }

        return $map;
    }

    private function buatMapAnggaranSesuaiAlokasi(
        $subKegiatans,
        array $mapAnggaranSub
    ): array {
        $hasil = [
            'kegiatan' => [],
            'program' => [],
            'urusan' => [],
        ];

        foreach ($subKegiatans as $subKegiatan) {
            $idSub = (string) $subKegiatan->id_sub_kegiatan;

            $kegiatan = $subKegiatan->kegiatan;
            $program = $kegiatan?->program;

            if (!$kegiatan || !$program) {
                continue;
            }

            $targetAnggaran = (float) (
                $mapAnggaranSub[$idSub]['target_anggaran'] ?? 0
            );

            $realisasiAnggaran = (float) (
                $mapAnggaranSub[$idSub]['realisasi_anggaran'] ?? 0
            );

            $tingkatan = [
                'kegiatan' => (string) $kegiatan->id_kegiatan,
                'program' => (string) $program->id_program,
                'urusan' => (string) $program->id_urusan,
            ];

            foreach ($tingkatan as $tingkat => $id) {
                if ($id === '') {
                    continue;
                }

                if (!isset($hasil[$tingkat][$id])) {
                    $hasil[$tingkat][$id] = [
                        'target_anggaran' => 0,
                        'realisasi_anggaran' => 0,
                        'capaian_anggaran' => 0,
                    ];
                }

                $hasil[$tingkat][$id]['target_anggaran']
                    += $targetAnggaran;

                $hasil[$tingkat][$id]['realisasi_anggaran']
                    += $realisasiAnggaran;
            }
        }

        foreach ($hasil as $tingkat => $data) {
            foreach ($data as $id => $item) {
                $target = (float) $item['target_anggaran'];
                $realisasi = (float) $item['realisasi_anggaran'];

                $hasil[$tingkat][$id]['capaian_anggaran'] = $target > 0
                    ? round(($realisasi / $target) * 100, 2)
                    : 0;
            }
        }

        return $hasil;
    }

    private function ambilSumberPerhitungan(
        int $tahun,
        int $bulan,
        ?int $bidangId = null
    ): array {
        $parameter = [
            'tahun' => $tahun,
            'bulan' => $bulan,
        ];

        $parameterAnggaran = [
            'tahun' => $tahun,
        ];

        if ($bidangId !== null) {
            $parameter['bidang_id'] = $bidangId;
            $parameterAnggaran['bidang_id'] = $bidangId;
        }

        // Capaian Anggaran.
        $anggaranSub = $this->ambilResponsData(
            CapaianAnggaranController::class,
            'index',
            $parameterAnggaran
        );

        $anggaranKegiatan = $this->ambilResponsData(
            CapaianAnggaranController::class,
            'kegiatan',
            $parameterAnggaran
        );

        $anggaranProgram = $this->ambilResponsData(
            CapaianAnggaranController::class,
            'program',
            $parameterAnggaran
        );

        $anggaranUrusan = $this->ambilResponsData(
            CapaianAnggaranController::class,
            'urusan',
            $parameterAnggaran
        );

        $anggaranTotal = $this->ambilResponsData(
            CapaianAnggaranController::class,
            'total',
            $parameterAnggaran
        );

        // Capaian Outcome.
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

        // Map anggaran Sub Kegiatan.
        $mapAnggaranSub = [];

        foreach ($anggaranSub['data'] ?? [] as $item) {
            $idSubKegiatan =
                $item['indikator']['id_sub_kegiatan']
                ?? $item['indikator']['sub_kegiatan']['id_sub_kegiatan']
                ?? null;

            if ($idSubKegiatan) {
                $mapAnggaranSub[(string) $idSubKegiatan] = $item;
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


    private function ambilAlokasi(
        int $tahun,
        ?int $bidangId = null
    ): array {
        $query = TargetKinerja::with('indikator')
            ->where('tahun', $tahun);

        if ($bidangId !== null) {
            $query->where('bidang_id', $bidangId);
        }

        $targets = $query->get();

        $idSubKegiatans = [];

        foreach ($targets as $target) {
            $tingkat = $target->tingkat;

            if ($tingkat === 'sub_kegiatan') {
                $idSub = $target->id_data
                    ? (string) $target->id_data
                    : (string) ($target->indikator?->id_sub_kegiatan ?? '');

                if ($idSub !== '') {
                    $idSubKegiatans[] = $idSub;
                }

                continue;
            }

            if (!$tingkat && $target->indikator?->id_sub_kegiatan) {
                $idSubKegiatans[] = (string) $target->indikator->id_sub_kegiatan;
            }
        }

        $idSubKegiatans = array_values(array_unique($idSubKegiatans));

        $subKegiatans = SubKegiatan::with([
            'indikator',
            'kegiatan.indikator',
            'kegiatan.program.indikator',
        ])
            ->whereIn('id_sub_kegiatan', $idSubKegiatans)
            ->get();

        $programs = [];

        foreach ($subKegiatans as $subKegiatan) {
            $program = $subKegiatan->kegiatan?->program;

            if ($program) {
                $idProgram = (string) $program->id_program;
                $programs[$idProgram] = $program;
            }
        }

        return [
            'programs' => collect($programs)
                ->sortBy('kode_program')
                ->values(),

            'sub_kegiatans' => $subKegiatans
                ->sortBy('kode_sub_kegiatan')
                ->values(),
        ];
    }

    private function ambilTargetVolume(
        int $tahun,
        array $idProgram,
        array $idKegiatan,
        array $idSubKegiatan,
        ?int $bidangId = null
    ): array {
        $query = TargetKinerja::with([
            'indikator',
            'satuan',
        ])->where('tahun', $tahun);

        if ($bidangId !== null) {
            $query->where('bidang_id', $bidangId);
        }

        $targets = $query->get();

        $hasil = [
            'program' => [],
            'kegiatan' => [],
            'sub_kegiatan' => [],
            'total_program' => 0,
            'jumlah_target_program' => 0,
        ];

        foreach ($targets as $target) {
            $tingkat = $target->tingkat;
            $id = $target->id_data !== null
                ? (string) $target->id_data
                : null;

            if (!$tingkat || !$id) {
                $indikator = $target->indikator;

                if (!$indikator) {
                    continue;
                }

                if ($indikator->id_program) {
                    $tingkat = 'program';
                    $id = (string) $indikator->id_program;
                } elseif ($indikator->id_kegiatan) {
                    $tingkat = 'kegiatan';
                    $id = (string) $indikator->id_kegiatan;
                } elseif ($indikator->id_sub_kegiatan) {
                    $tingkat = 'sub_kegiatan';
                    $id = (string) $indikator->id_sub_kegiatan;
                }
            }

            if (!$tingkat || !$id) {
                continue;
            }

            $termasukAlokasi = match ($tingkat) {
                'program' => in_array($id, $idProgram, true),
                'kegiatan' => in_array($id, $idKegiatan, true),
                'sub_kegiatan' => in_array($id, $idSubKegiatan, true),
                default => false,
            };

            if (!$termasukAlokasi) {
                continue;
            }

            if (!isset($hasil[$tingkat][$id])) {
                $hasil[$tingkat][$id] = [
                    'target_volume' => 0,
                    'satuan' => $target->satuan?->nama_satuan ?? '',
                    'jumlah_target' => 0,
                ];
            }

            $nilai = (float) ($target->target_volume ?? 0);

            $hasil[$tingkat][$id]['target_volume'] += $nilai;
            $hasil[$tingkat][$id]['jumlah_target']++;

            if ($tingkat === 'program') {
                $hasil['total_program'] += $nilai;
                $hasil['jumlah_target_program']++;
            }
        }

        return $hasil;
    }

    private function buatBarisPreview(
        string $tingkat,
        string $id,
        string $kode,
        string $nama,
        ?string $indikator,
        array $target,
        array $anggaran,
        array $koefisien,
        array $outcome
    ): array {
        $targetVolume = (float) (
            $target['target_volume'] ?? 0
        );

        $targetAnggaran = (float) (
            $anggaran['target_anggaran'] ?? 0
        );

        $realisasiAnggaran = (float) (
            $anggaran['realisasi_anggaran'] ?? 0
        );

        $capaianAnggaran = (float) (
            $anggaran['capaian_anggaran'] ?? 0
        );

        $capaianOutcome = (float) (
            $outcome['capaian_outcome'] ?? 0
        );

        $rataRata = round(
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

            'realisasi_volume' => (float) (
                $koefisien['realisasi_koefisien'] ?? 0
            ),

            'satuan' => $target['satuan']
                ?? $anggaran['satuan']['nama_satuan']
                ?? $koefisien['satuan']['nama_satuan']
                ?? '',

            'capaian_anggaran' => $capaianAnggaran,
            'capaian_outcome' => $capaianOutcome,
            'rata_rata_capaian' => $rataRata,
        ];
    }

    private function ambilCatatan(
        int $tahun,
        int $bulan,
        array $idProgram,
        array $idKegiatan,
        array $idSubKegiatan,
        ?int $bidangId = null
    ): array {
        $query = TargetKinerja::with('indikator')
            ->where('tahun', $tahun);

        if ($bidangId !== null) {
            $query->where('bidang_id', $bidangId);
        }

        $targets = $query->get();

        $idTarget = [];

        foreach ($targets as $target) {
            $indikator = $target->indikator;

            if (!$indikator) {
                continue;
            }

            $termasuk = (
                $indikator->id_program
                && in_array(
                    (string) $indikator->id_program,
                    $idProgram,
                    true
                )
            ) || (
                $indikator->id_kegiatan
                && in_array(
                    (string) $indikator->id_kegiatan,
                    $idKegiatan,
                    true
                )
            ) || (
                $indikator->id_sub_kegiatan
                && in_array(
                    (string) $indikator->id_sub_kegiatan,
                    $idSubKegiatan,
                    true
                )
            );

            if ($termasuk) {
                $idTarget[] = $target->id_target_kinerja;
            }
        }

        $realisasi = Realisasi::with('periode')
            ->whereIn('id_target_kinerja', $idTarget)
            ->whereHas('periode', function ($query) use ($tahun, $bulan) {
                $query
                    ->where('tahun', $tahun)
                    ->where('bulan', $bulan);
            })
            ->get();

        return [
            'permasalahan' => $realisasi
                ->pluck('permasalahan')
                ->filter(fn ($value) => filled($value))
                ->map(fn ($value) => trim($value))
                ->unique()
                ->values()
                ->implode("\n"),

            'upaya_tindak_lanjut' => $realisasi
                ->pluck('upaya_tindak_lanjut')
                ->filter(fn ($value) => filled($value))
                ->map(fn ($value) => trim($value))
                ->unique()
                ->values()
                ->implode("\n"),
        ];
    }

    public function index(Request $request)
    {
        $validated = $request->validate([
            'bidang_id' => [
                'sometimes',
                'nullable',
                'integer',
                'exists:bidangs,id',
            ],
        ]);

        // Tahun dan bulan otomatis mengikuti waktu WITA.
        $tanggalSekarang = now('Asia/Makassar');

        $tahun = (int) $tanggalSekarang->year;
        $bulan = (int) $tanggalSekarang->month;

        $bidangId = isset($validated['bidang_id'])
            ? (int) $validated['bidang_id']
            : null;

        // Ambil alokasi sesuai Bidang yang dipilih.
        $alokasi = $this->ambilAlokasi($tahun, $bidangId);

        $programs = $alokasi['programs'];
        $subKegiatans = $alokasi['sub_kegiatans'];

        $idPrograms = $programs
            ->pluck('id_program')
            ->map(fn ($id) => (string) $id)
            ->all();

        $idSubKegiatans = $subKegiatans
            ->pluck('id_sub_kegiatan')
            ->map(fn ($id) => (string) $id)
            ->all();

        $idKegiatans = $subKegiatans
            ->pluck('id_kegiatan')
            ->filter()
            ->map(fn ($id) => (string) $id)
            ->unique()
            ->values()
            ->all();

        // Target volume hanya untuk Bidang terpilih.
        $targetVolume = $this->ambilTargetVolume(
            $tahun,
            $idPrograms,
            $idKegiatans,
            $idSubKegiatans,
            $bidangId
        );

        $sumber = $this->ambilSumberPerhitungan(
            $tahun,
            $bulan,
            $bidangId
        );

        $anggaranSesuaiAlokasi = $this->buatMapAnggaranSesuaiAlokasi(
            $subKegiatans,
            $sumber['anggaran_sub']
        );

        $sumber['anggaran_kegiatan'] =
            $anggaranSesuaiAlokasi['kegiatan'];

        $sumber['anggaran_program'] =
            $anggaranSesuaiAlokasi['program'];

        $sumber['anggaran_urusan'] =
            $anggaranSesuaiAlokasi['urusan'];

        $idUrusans = $programs
            ->pluck('id_urusan')
            ->filter()
            ->unique()
            ->values();

        $urusans = Urusan::with([
            'programs.indikator',
            'programs.kegiatans.indikator',
            'programs.kegiatans.subKegiatans.indikator',
        ])
            ->whereIn('id_urusan', $idUrusans)
            ->orderBy('kode_urusan')
            ->get();

        $baris = [];

        $jumlahProgram = 0;
        $jumlahKegiatan = 0;
        $jumlahSubKegiatan = 0;

        foreach ($urusans as $urusan) {
            $barisUrusan = [];
            $programDitemukan = false;

            $programUrusan = $programs->filter(
                fn ($program) =>
                    (string) $program->id_urusan
                    === (string) $urusan->id_urusan
            );

            foreach ($programUrusan as $program) {
                $idProgram = (string) $program->id_program;

                $targetProgram =
                    $targetVolume['program'][$idProgram] ?? [];

                $barisProgram = [];

                $barisKegiatan = [];

                $kegiatanProgram = $program->kegiatans->filter(
                    fn ($kegiatan) =>
                        in_array(
                            (string) $kegiatan->id_kegiatan,
                            $idKegiatans,
                            true
                        )
                );

                foreach ($kegiatanProgram as $kegiatan) {
                    $idKegiatan = (string) $kegiatan->id_kegiatan;

                    $targetKegiatan =
                        $targetVolume['kegiatan'][$idKegiatan] ?? [];

                    $barisSubKegiatan = [];

                    $subKegiatanProgram = $subKegiatans
                        ->filter(
                            fn ($sub) =>
                                (string) $sub->id_kegiatan
                                === $idKegiatan
                        );

                    foreach ($subKegiatanProgram as $subKegiatan) {
                        $idSub = (string) $subKegiatan->id_sub_kegiatan;

                        $barisSubKegiatan[] = $this->buatBarisPreview(
                            'sub_kegiatan',
                            $idSub,
                            $subKegiatan->kode_sub_kegiatan,
                            $subKegiatan->nama_sub_kegiatan,
                            $subKegiatan->indikator?->nama_indikator,
                            $targetVolume['sub_kegiatan'][$idSub] ?? [],
                            $sumber['anggaran_sub'][$idSub] ?? [],
                            $sumber['koefisien_sub'][$idSub] ?? [],
                            $sumber['outcome_sub'][$idSub] ?? []
                        );

                        $jumlahSubKegiatan++;
                    }

                    if (count($barisSubKegiatan) === 0) {
                        continue;
                    }

                    $barisKegiatan[] = $this->buatBarisPreview(
                        'kegiatan',
                        $idKegiatan,
                        $kegiatan->kode_kegiatan,
                        $kegiatan->nama_kegiatan,
                        $kegiatan->indikator?->nama_indikator,
                        $targetKegiatan,
                        $sumber['anggaran_kegiatan'][$idKegiatan] ?? [],
                        $sumber['koefisien_kegiatan'][$idKegiatan] ?? [],
                        $sumber['outcome_kegiatan'][$idKegiatan] ?? []
                    );

                    foreach ($barisSubKegiatan as $barisSub) {
                        $barisKegiatan[] = $barisSub;
                    }

                    $jumlahKegiatan++;
                }

                $barisProgram[] = $this->buatBarisPreview(
                    'program',
                    $idProgram,
                    $program->kode_program,
                    $program->nama_program,
                    $program->indikator?->nama_indikator,
                    $targetProgram,
                    $sumber['anggaran_program'][$idProgram] ?? [],
                    $sumber['koefisien_program'][$idProgram] ?? [],
                    $sumber['outcome_program'][$idProgram] ?? []
                );

                foreach ($barisKegiatan as $barisKeg) {
                    $barisProgram[] = $barisKeg;
                }

                foreach ($barisProgram as $barisItem) {
                    $barisUrusan[] = $barisItem;
                }

                $jumlahProgram++;
                $programDitemukan = true;
            }

            if (!$programDitemukan) {
                continue;
            }

            array_unshift(
                $barisUrusan,
                $this->buatBarisPreview(
                    'urusan',
                    (string) $urusan->id_urusan,
                    $urusan->kode_urusan,
                    $urusan->nama_urusan,
                    null,
                    [],
                    $sumber['anggaran_urusan'][
                        (string) $urusan->id_urusan
                    ] ?? [],
                    [],
                    $sumber['outcome_urusan'][
                        (string) $urusan->id_urusan
                    ] ?? []
                )
            );

            foreach ($barisUrusan as $barisItem) {
                $baris[] = $barisItem;
            }
        }

        $idUrusanTerdaftar = $urusans
            ->pluck('id_urusan')
            ->map(fn ($id) => (string) $id)
            ->all();

        $programTanpaUrusan = $programs->filter(
            fn ($program) =>
                !in_array(
                    (string) $program->id_urusan,
                    $idUrusanTerdaftar,
                    true
                )
        );

        foreach ($programTanpaUrusan as $program) {
            $idProgram = (string) $program->id_program;

            $barisProgram = [
                $this->buatBarisPreview(
                    'program',
                    $idProgram,
                    $program->kode_program,
                    $program->nama_program,
                    $program->indikator?->nama_indikator,
                    $targetVolume['program'][$idProgram] ?? [],
                    $sumber['anggaran_program'][$idProgram] ?? [],
                    $sumber['koefisien_program'][$idProgram] ?? [],
                    $sumber['outcome_program'][$idProgram] ?? []
                ),
            ];

            $kegiatanProgram = $program->kegiatans->filter(
                fn ($kegiatan) =>
                    in_array(
                        (string) $kegiatan->id_kegiatan,
                        $idKegiatans,
                        true
                    )
            );

            foreach ($kegiatanProgram as $kegiatan) {
                $idKegiatan = (string) $kegiatan->id_kegiatan;

                $subKegiatanProgram = $subKegiatans->filter(
                    fn ($sub) =>
                        (string) $sub->id_kegiatan === $idKegiatan
                );

                if ($subKegiatanProgram->isEmpty()) {
                    continue;
                }

                $barisProgram[] = $this->buatBarisPreview(
                    'kegiatan',
                    $idKegiatan,
                    $kegiatan->kode_kegiatan,
                    $kegiatan->nama_kegiatan,
                    $kegiatan->indikator?->nama_indikator,
                    $targetVolume['kegiatan'][$idKegiatan] ?? [],
                    $sumber['anggaran_kegiatan'][$idKegiatan] ?? [],
                    $sumber['koefisien_kegiatan'][$idKegiatan] ?? [],
                    $sumber['outcome_kegiatan'][$idKegiatan] ?? []
                );

                $jumlahKegiatan++;

                foreach ($subKegiatanProgram as $subKegiatan) {
                    $idSub = (string) $subKegiatan->id_sub_kegiatan;

                    $barisProgram[] = $this->buatBarisPreview(
                        'sub_kegiatan',
                        $idSub,
                        $subKegiatan->kode_sub_kegiatan,
                        $subKegiatan->nama_sub_kegiatan,
                        $subKegiatan->indikator?->nama_indikator,
                        $targetVolume['sub_kegiatan'][$idSub] ?? [],
                        $sumber['anggaran_sub'][$idSub] ?? [],
                        $sumber['koefisien_sub'][$idSub] ?? [],
                        $sumber['outcome_sub'][$idSub] ?? []
                    );

                    $jumlahSubKegiatan++;
                }
            }

            foreach ($barisProgram as $barisItem) {
                $baris[] = $barisItem;
            }

            $jumlahProgram++;
        }

        $barisProgramPreview = array_values(
            array_filter(
                $baris,
                fn ($item) => $item['tingkat'] === 'program'
            )
        );

        $jumlahProgramPreview = count($barisProgramPreview);

        // Total Target Volume tetap menggunakan rumus sebelumnya.
        $totalTargetVolume = (
            $targetVolume['jumlah_target_program'] > 0
        )
            ? round(
                $targetVolume['total_program']
                / $targetVolume['jumlah_target_program'],
                2
            )
            : 0;

        // Total Anggaran dan Realisasi hanya dari tingkat Program.
        $totalTargetAnggaran = array_sum(
            array_column($barisProgramPreview, 'target_anggaran')
        );

        $totalRealisasiAnggaran = array_sum(
            array_column($barisProgramPreview, 'realisasi_anggaran')
        );

        // Capaian Anggaran = Realisasi / Target x 100.
        $totalCapaianAnggaran = $totalTargetAnggaran > 0
            ? round(
                ($totalRealisasiAnggaran / $totalTargetAnggaran) * 100,
                2
            )
            : 0;

        // Total Outcome = rata-rata seluruh capaian Program.
        $totalOutcome = $jumlahProgramPreview > 0
            ? round(
                array_sum(
                    array_column($barisProgramPreview, 'capaian_outcome')
                ) / $jumlahProgramPreview,
                2
            )
            : 0;

        // Total Realisasi Volume = rata-rata seluruh Program.
        $totalKoefisien = $jumlahProgramPreview > 0
            ? round(
                array_sum(
                    array_column($barisProgramPreview, 'realisasi_volume')
                ) / $jumlahProgramPreview,
                2
            )
            : 0;

        // Rata-rata Capaian = (Anggaran + Outcome) / 2.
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

            'target_anggaran' => $totalTargetAnggaran,
            'target_volume' => $totalTargetVolume,

            'realisasi_anggaran' => $totalRealisasiAnggaran,
            'realisasi_volume' => $totalKoefisien,

            'satuan' => '',

            'capaian_anggaran' => $totalCapaianAnggaran,
            'capaian_outcome' => $totalOutcome,
            'rata_rata_capaian' => $totalRataRata,
        ];

        $catatan = $this->ambilCatatan(
            $tahun,
            $bulan,
            $idPrograms,
            $idKegiatans,
            $idSubKegiatans,
            $bidangId
        );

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

        $data = array_merge([
            'tahun' => $tahun,
            'bulan' => $bulan,
            'nama_bulan' => $daftarBulan[$bulan],

            'bidang' => $bidangId !== null
                ? Bidang::find($bidangId)?->nama_bidang
                : null,

            'kode_bidang_urusan' =>
                '5.03 KEPEGAWAIAN dan 5.04 PENDIDIKAN DAN PELATIHAN',

            'kode_unit_organisasi' =>
                '5.03.5.04.0.00.01.0000',

            'unit_organisasi' =>
                'Badan Kepegawaian dan Pengembangan Sumber Daya Manusia Kabupaten Buleleng',

            'jumlah_program' => $jumlahProgram,
            'jumlah_kegiatan' => $jumlahKegiatan,
            'jumlah_sub_kegiatan' => $jumlahSubKegiatan,

            'baris' => $baris,
        ], $catatan);

        return response()->json([
            'message' => 'Preview Master Data berhasil diambil.',
            'data' => $data,
        ]);
    }
}