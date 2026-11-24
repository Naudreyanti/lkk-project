<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Periode;
use App\Models\Realisasi;
use App\Models\TargetKinerja;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RealisasiController extends Controller
{
    private function relasiRealisasi(): array
    {
        return [
            'targetKinerja.indikator.subKegiatan.kegiatan.program.urusan',
            'targetKinerja.bidang',
            'periode',
            'penginput',
        ];
    }

    private function pesanValidasi(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'uuid' => ':attribute harus berupa UUID yang valid.',
            'exists' => ':attribute yang dipilih tidak ditemukan.',
            'numeric' => ':attribute harus berupa angka.',
            'min' => ':attribute minimal :min.',
            'string' => ':attribute harus berupa teks.',
            'max' => ':attribute maksimal :max karakter.',
        ];
    }

    private function namaAtribut(): array
    {
        return [
            'id_target_kinerja' => 'Target Kinerja',
            'id_periode' => 'Periode',
            'realisasi_volume' => 'Nilai realisasi',
            'permasalahan' => 'Permasalahan',
            'upaya_tindak_lanjut' => 'Upaya tindak lanjut',
        ];
    }

    /**
     * Validasi nilai realisasi:
     * - Minimal 0.
     * - Maksimal 16 angka sebelum koma.
     * - Maksimal 2 angka setelah koma.
     */
    private function aturanRealisasiVolume(): array
    {
        return [
            'required',
            'numeric',
            'min:0',
            function ($attribute, $value, $fail) {
                if (
                    preg_match(
                        '/\A\d{1,16}(?:\.\d{1,2})?\z/',
                        (string) $value
                    ) !== 1
                ) {
                    $fail(
                        'Nilai realisasi maksimal 16 angka sebelum koma dan 2 angka di belakang koma.'
                    );
                }
            },
        ];
    }

    /**
     * Mengubah angka desimal menjadi bilangan bulat berskala 100.
     */
    private function keSatuanTerkecil($nilai): string
    {
        $nilai = trim((string) $nilai);

        if (
            preg_match(
                '/\A(\d+)(?:\.(\d{1,2}))?\z/',
                $nilai,
                $matches
            ) !== 1
        ) {
            throw new \InvalidArgumentException(
                'Format angka desimal tidak valid.'
            );
        }

        $bagianUtuh = ltrim($matches[1], '0');

        if ($bagianUtuh === '') {
            $bagianUtuh = '0';
        }

        $bagianDesimal = str_pad(
            $matches[2] ?? '',
            2,
            '0'
        );

        $hasil = ltrim(
            $bagianUtuh . $bagianDesimal,
            '0'
        );

        return $hasil === '' ? '0' : $hasil;
    }

    /**
     * Menjumlahkan dua bilangan bulat berbentuk string.
     */
    private function tambahSatuanTerkecil(
        string $angkaPertama,
        string $angkaKedua
    ): string {
        $angkaPertama = strrev($angkaPertama);
        $angkaKedua = strrev($angkaKedua);

        $panjang = max(
            strlen($angkaPertama),
            strlen($angkaKedua)
        );

        $hasil = '';
        $sisa = 0;

        for ($i = 0; $i < $panjang; $i++) {
            $digitPertama = isset($angkaPertama[$i])
                ? (int) $angkaPertama[$i]
                : 0;

            $digitKedua = isset($angkaKedua[$i])
                ? (int) $angkaKedua[$i]
                : 0;

            $jumlah = $digitPertama + $digitKedua + $sisa;

            $hasil .= (string) ($jumlah % 10);
            $sisa = intdiv($jumlah, 10);
        }

        if ($sisa > 0) {
            $hasil .= (string) $sisa;
        }

        return strrev($hasil);
    }

    /**
     * Membandingkan dua bilangan bulat berbentuk string.
     */
    private function bandingkanSatuanTerkecil(
        string $angkaPertama,
        string $angkaKedua
    ): int {
        $angkaPertama = ltrim($angkaPertama, '0');
        $angkaKedua = ltrim($angkaKedua, '0');

        $angkaPertama = $angkaPertama === ''
            ? '0'
            : $angkaPertama;

        $angkaKedua = $angkaKedua === ''
            ? '0'
            : $angkaKedua;

        if (strlen($angkaPertama) > strlen($angkaKedua)) {
            return 1;
        }

        if (strlen($angkaPertama) < strlen($angkaKedua)) {
            return -1;
        }

        return strcmp($angkaPertama, $angkaKedua) <=> 0;
    }

    /**
     * Memeriksa apakah Target Kinerja berasal dari Bidang pengguna.
     */
    private function memilikiAksesBidang(
        TargetKinerja $target,
        int $idBidang
    ): bool {
        return (int) $target->bidang_id === $idBidang;
    }

    /**
     * Memeriksa kewajiban catatan evaluasi akhir tahun.
     */
    private function validasiEvaluasiAkhirTahun(
        TargetKinerja $target,
        Periode $periode,
        string|int|float $realisasiVolume,
        ?Realisasi $realisasiSaatIni,
        ?string $permasalahan,
        ?string $upayaTindakLanjut
    ): void {
        $totalRealisasiLain = Realisasi::query()
            ->where('id_target_kinerja', $target->id_target_kinerja)
            ->whereHas('periode', function ($query) use ($periode) {
                $query->where('tahun', $periode->tahun);
            })
            ->when(
                $realisasiSaatIni,
                function ($query) use ($realisasiSaatIni) {
                    $query->where(
                        'id_realisasi',
                        '!=',
                        $realisasiSaatIni->id_realisasi
                    );
                }
            )
            ->sum('realisasi_volume');

        $totalTahunan = $this->tambahSatuanTerkecil(
            $this->keSatuanTerkecil($totalRealisasiLain),
            $this->keSatuanTerkecil($realisasiVolume)
        );

        $targetTahunan = $this->keSatuanTerkecil(
            $target->target_volume
        );

        if ((int) $periode->bulan === 12) {
            $catatanPermasalahan = $permasalahan;
            $catatanTindakLanjut = $upayaTindakLanjut;
        } else {
            $realisasiDesember = Realisasi::query()
                ->where('id_target_kinerja', $target->id_target_kinerja)
                ->whereHas('periode', function ($query) use ($periode) {
                    $query->where('tahun', $periode->tahun)
                        ->where('bulan', 12);
                })
                ->first();

            if (!$realisasiDesember) {
                return;
            }

            $catatanPermasalahan = $realisasiDesember->permasalahan;
            $catatanTindakLanjut = $realisasiDesember->upaya_tindak_lanjut;
        }

        if (
            $this->bandingkanSatuanTerkecil(
                $totalTahunan,
                $targetTahunan
            ) < 0
        ) {
            $pesan = [];

            if (blank($catatanPermasalahan)) {
                $pesan['permasalahan'] = [
                    'Permasalahan wajib diisi karena realisasi tahunan belum mencapai target.',
                ];
            }

            if (blank($catatanTindakLanjut)) {
                $pesan['upaya_tindak_lanjut'] = [
                    'Upaya tindak lanjut wajib diisi karena realisasi tahunan belum mencapai target.',
                ];
            }

            if (!empty($pesan)) {
                throw ValidationException::withMessages($pesan);
            }
        }
    }

    /**
     * Menampilkan daftar Realisasi.
     * Super Admin melihat semua data.
     * Admin Bidang hanya melihat data yang diinput sendiri
     * dan berasal dari Bidangnya.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        if (!in_array($user->role, ['super_admin', 'admin_bidang'])) {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk mengakses fitur ini.',
            ], 403);
        }

        $query = Realisasi::with($this->relasiRealisasi());

        if ($user->role === 'admin_bidang') {
            if (!$user->bidang_id) {
                return response()->json([
                    'message' => 'Akun Admin Bidang belum memiliki Bidang.',
                    'data' => [],
                ]);
            }

            $query->where('id_penginput', $user->id)
                ->whereHas('targetKinerja', function ($targetQuery) use ($user) {
                    $targetQuery->where('bidang_id', $user->bidang_id);
                });
        }

        if ($request->filled('id_periode')) {
            $query->where('id_periode', $request->id_periode);
        }

        if ($request->filled('id_target_kinerja')) {
            $query->where(
                'id_target_kinerja',
                $request->id_target_kinerja
            );
        }

        $data = $query->orderByDesc('created_at')
            ->paginate(20);

        return response()->json([
            'message' => 'Data realisasi berhasil diambil.',
            'data' => $data,
        ]);
    }

    /**
     * Menginput Realisasi baru atau memperbarui data yang sudah ada.
     * Satu Target Kinerja hanya memiliki satu Realisasi untuk setiap Periode.
     */
    public function store(Request $request)
    {
        $user = $request->user();

        if ($user->role !== 'admin_bidang') {
            return response()->json([
                'message' => 'Hanya Admin Bidang yang dapat menginput realisasi.',
            ], 403);
        }

        if (!$user->bidang_id) {
            return response()->json([
                'message' => 'Akun Admin Bidang belum memiliki Bidang.',
            ], 403);
        }

        $validated = $request->validate(
            [
                'id_target_kinerja' => [
                    'required',
                    'uuid',
                    'exists:target_kinerja,id_target_kinerja',
                ],
                'id_periode' => [
                    'required',
                    'uuid',
                    'exists:periodes,id_periode',
                ],
                'realisasi_volume' => $this->aturanRealisasiVolume(),
                'permasalahan' => [
                    'nullable',
                    'string',
                    'max:10000',
                ],
                'upaya_tindak_lanjut' => [
                    'nullable',
                    'string',
                    'max:10000',
                ],
            ],
            $this->pesanValidasi(),
            $this->namaAtribut()
        );

        [$realisasi, $dataBaru] = DB::transaction(function () use (
            $validated,
            $user
        ) {
            // 1. Ambil Target Kinerja dan kunci barisnya.
            $target = TargetKinerja::with([
                'indikator.subKegiatan.kegiatan.program.urusan',
                'bidang',
            ])
                ->where(
                    'id_target_kinerja',
                    $validated['id_target_kinerja']
                )
                ->lockForUpdate()
                ->firstOrFail();

            // 2. Pastikan target berasal dari Bidang pengguna.
            if (
                !$this->memilikiAksesBidang(
                    $target,
                    (int) $user->bidang_id
                )
            ) {
                abort(403, 'Kamu tidak memiliki akses ke Target Kinerja ini.');
            }

            // 3. Ambil dan kunci Periode.
            $periode = Periode::where(
                'id_periode',
                $validated['id_periode']
            )
                ->lockForUpdate()
                ->firstOrFail();

            // 4. Periksa status Periode.
            if ($periode->status !== 'Terbuka') {
                abort(
                    422,
                    'Realisasi hanya dapat diinput atau diperbarui ketika periode berstatus Terbuka.'
                );
            }

            // 5. Periksa status Target Kinerja.
            if ($target->status !== 'Terbuka') {
                abort(
                    422,
                    'Target Kinerja sedang Terkunci sehingga realisasi tidak dapat diubah.'
                );
            }

            // 6. Pastikan tahun Target Kinerja dan Periode sama.
            if ((int) $target->tahun !== (int) $periode->tahun) {
                abort(
                    422,
                    'Tahun Periode tidak sesuai dengan tahun Target Kinerja.'
                );
            }

            // 7. Cari Realisasi yang sudah ada untuk target dan periode.
            $realisasi = Realisasi::where(
                'id_target_kinerja',
                $target->id_target_kinerja
            )
                ->where('id_periode', $periode->id_periode)
                ->lockForUpdate()
                ->first();

            $dataBaru = $realisasi === null;

            // Cegah akun lain mengambil alih data.
            if (
                $realisasi &&
                (int) $realisasi->id_penginput !== (int) $user->id
            ) {
                abort(
                    403,
                    'Kamu tidak memiliki akses untuk memperbarui realisasi yang diinput oleh akun lain.'
                );
            }

            // 8. Tentukan nilai akhir kedua catatan.
            $permasalahan = array_key_exists('permasalahan', $validated)
                ? $validated['permasalahan']
                : ($realisasi?->permasalahan);

            $upayaTindakLanjut = array_key_exists(
                'upaya_tindak_lanjut',
                $validated
            )
                ? $validated['upaya_tindak_lanjut']
                : ($realisasi?->upaya_tindak_lanjut);

            // 9. Validasi evaluasi akhir tahun.
            $this->validasiEvaluasiAkhirTahun(
                $target,
                $periode,
                $validated['realisasi_volume'],
                $realisasi,
                $permasalahan,
                $upayaTindakLanjut
            );

            // 10. Simpan atau perbarui data Realisasi.
            if ($dataBaru) {
                $realisasi = Realisasi::create([
                    'id_target_kinerja' => $target->id_target_kinerja,
                    'id_periode' => $periode->id_periode,
                    'id_penginput' => $user->id,
                    'realisasi_volume' => $validated['realisasi_volume'],
                    'permasalahan' => $permasalahan,
                    'upaya_tindak_lanjut' => $upayaTindakLanjut,
                ]);

                $dataSebelum = null;
                $aktivitas = 'CREATE';
                $keterangan = 'Menginput realisasi kinerja bulanan.';
            } else {
                $dataSebelum = $realisasi->load(
                    $this->relasiRealisasi()
                )->toArray();

                $realisasi->update([
                    'realisasi_volume' => $validated['realisasi_volume'],
                    'permasalahan' => $permasalahan,
                    'upaya_tindak_lanjut' => $upayaTindakLanjut,
                ]);

                $aktivitas = 'UPDATE';
                $keterangan = 'Memperbarui realisasi kinerja bulanan.';
            }

            // 11. Ambil data terbaru.
            $realisasi->refresh()->load(
                $this->relasiRealisasi()
            );

            // 12. Catat aktivitas ke Audit Log.
            AuditLog::create([
                'user_id' => $user->id,
                'aktivitas' => $aktivitas,
                'nama_tabel' => 'realisasi',
                'id_data' => $realisasi->id_realisasi,
                'data_sebelum' => $dataSebelum,
                'data_sesudah' => $realisasi->toArray(),
                'keterangan' => $keterangan,
            ]);

            return [$realisasi, $dataBaru];
        });

        return response()->json([
            'message' => $dataBaru
                ? 'Realisasi berhasil disimpan.'
                : 'Realisasi berhasil diperbarui.',
            'data' => $realisasi,
        ], $dataBaru ? 201 : 200);
    }

    /**
     * Menampilkan detail satu data Realisasi.
     * Admin Bidang hanya dapat melihat Realisasi yang diinput
     * oleh akunnya sendiri dan berasal dari Bidangnya.
     */
    public function show(Request $request, Realisasi $realisasi)
    {
        $user = $request->user();

        if (!in_array($user->role, ['super_admin', 'admin_bidang'])) {
            return response()->json([
                'message' => 'Kamu tidak memiliki izin untuk mengakses fitur ini.',
            ], 403);
        }

        if ($user->role === 'admin_bidang') {
            if (!$user->bidang_id) {
                return response()->json([
                    'message' => 'Akun Admin Bidang belum memiliki Bidang.',
                ], 403);
            }

            $memilikiAkses = Realisasi::where(
                'id_realisasi',
                $realisasi->id_realisasi
            )
                ->where('id_penginput', $user->id)
                ->whereHas('targetKinerja', function ($targetQuery) use ($user) {
                    $targetQuery->where('bidang_id', $user->bidang_id);
                })
                ->exists();

            if (!$memilikiAkses) {
                return response()->json([
                    'message' => 'Kamu tidak memiliki akses ke data realisasi ini.',
                ], 403);
            }
        }

        $realisasi->load($this->relasiRealisasi());

        return response()->json([
            'message' => 'Detail realisasi berhasil diambil.',
            'data' => $realisasi,
        ]);
    }

    /**
     * Memperbarui Realisasi yang sudah ada.
     * Admin Bidang hanya dapat memperbarui data yang diinput sendiri.
     */
    public function update(Request $request, Realisasi $realisasi)
    {
        $user = $request->user();

        if ($user->role !== 'admin_bidang') {
            return response()->json([
                'message' => 'Hanya Admin Bidang yang dapat memperbarui realisasi.',
            ], 403);
        }

        if (!$user->bidang_id) {
            return response()->json([
                'message' => 'Akun Admin Bidang belum memiliki Bidang.',
            ], 403);
        }

        $validated = $request->validate(
            [
                'realisasi_volume' => $this->aturanRealisasiVolume(),
                'permasalahan' => [
                    'nullable',
                    'string',
                    'max:10000',
                ],
                'upaya_tindak_lanjut' => [
                    'nullable',
                    'string',
                    'max:10000',
                ],
            ],
            $this->pesanValidasi(),
            $this->namaAtribut()
        );

        $realisasi = DB::transaction(function () use (
            $realisasi,
            $validated,
            $user
        ) {
            // 1. Ambil dan kunci data Realisasi terbaru.
            $realisasi = Realisasi::where(
                'id_realisasi',
                $realisasi->id_realisasi
            )
                ->lockForUpdate()
                ->firstOrFail();

            // 2. Periksa kepemilikan Realisasi.
            if ((int) $realisasi->id_penginput !== (int) $user->id) {
                abort(
                    403,
                    'Kamu tidak memiliki akses ke data realisasi ini.'
                );
            }

            // 3. Ambil Target Kinerja dan kunci barisnya.
            $target = TargetKinerja::with([
                'indikator.subKegiatan.kegiatan.program.urusan',
                'bidang',
            ])
                ->where(
                    'id_target_kinerja',
                    $realisasi->id_target_kinerja
                )
                ->lockForUpdate()
                ->firstOrFail();

            // 4. Pastikan Target Kinerja berasal dari Bidang pengguna.
            if (
                !$this->memilikiAksesBidang(
                    $target,
                    (int) $user->bidang_id
                )
            ) {
                abort(403, 'Kamu tidak memiliki akses ke Target Kinerja ini.');
            }

            // 5. Ambil dan kunci Periode.
            $periode = Periode::where(
                'id_periode',
                $realisasi->id_periode
            )
                ->lockForUpdate()
                ->firstOrFail();

            // 6. Periksa status Periode.
            if ($periode->status !== 'Terbuka') {
                abort(
                    422,
                    'Realisasi tidak dapat diperbarui karena periode tidak berstatus Terbuka.'
                );
            }

            // 7. Periksa status Target Kinerja.
            if ($target->status !== 'Terbuka') {
                abort(
                    422,
                    'Target Kinerja sedang Terkunci sehingga realisasi tidak dapat diubah.'
                );
            }

            // 8. Pastikan tahun Target Kinerja dan Periode sama.
            if ((int) $target->tahun !== (int) $periode->tahun) {
                abort(
                    422,
                    'Tahun Periode tidak sesuai dengan tahun Target Kinerja.'
                );
            }

            // 9. Simpan kondisi sebelum perubahan.
            $dataSebelum = $realisasi->load(
                $this->relasiRealisasi()
            )->toArray();

            // 10. Tentukan nilai akhir catatan.
            $permasalahan = array_key_exists('permasalahan', $validated)
                ? $validated['permasalahan']
                : $realisasi->permasalahan;

            $upayaTindakLanjut = array_key_exists(
                'upaya_tindak_lanjut',
                $validated
            )
                ? $validated['upaya_tindak_lanjut']
                : $realisasi->upaya_tindak_lanjut;

            // 11. Validasi evaluasi akhir tahun.
            $this->validasiEvaluasiAkhirTahun(
                $target,
                $periode,
                $validated['realisasi_volume'],
                $realisasi,
                $permasalahan,
                $upayaTindakLanjut
            );

            // 12. Perbarui data tanpa mengubah pemiliknya.
            $realisasi->update([
                'realisasi_volume' => $validated['realisasi_volume'],
                'permasalahan' => $permasalahan,
                'upaya_tindak_lanjut' => $upayaTindakLanjut,
            ]);

            // 13. Ambil data terbaru.
            $realisasi->refresh()->load(
                $this->relasiRealisasi()
            );

            // 14. Catat aktivitas ke Audit Log.
            AuditLog::create([
                'user_id' => $user->id,
                'aktivitas' => 'UPDATE',
                'nama_tabel' => 'realisasi',
                'id_data' => $realisasi->id_realisasi,
                'data_sebelum' => $dataSebelum,
                'data_sesudah' => $realisasi->toArray(),
                'keterangan' => 'Memperbarui realisasi kinerja bulanan.',
            ]);

            return $realisasi;
        });

        return response()->json([
            'message' => 'Realisasi berhasil diperbarui.',
            'data' => $realisasi,
        ]);
    }
}