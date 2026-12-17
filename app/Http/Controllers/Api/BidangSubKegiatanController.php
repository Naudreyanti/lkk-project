<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Bidang;
use App\Models\SubKegiatan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BidangSubKegiatanController extends Controller
{
    public function index(Request $request, int $id)
    {
        $bidang = Bidang::find($id);

        if (!$bidang) {
            return response()->json([
                'message' => 'Data Bidang tidak ditemukan.',
            ], 404);
        }

        $selectedIds = $bidang->subKegiatans()
            ->pluck('sub_kegiatans.id_sub_kegiatan')
            ->values();

        $subKegiatans = SubKegiatan::with([
            'kegiatan.program.urusan',
            'indikator',
        ])
            ->orderBy('kode_sub_kegiatan')
            ->get()
            ->map(function ($subKegiatan) use ($selectedIds) {
                $subKegiatan->setAttribute(
                    'is_selected',
                    $selectedIds->contains($subKegiatan->id_sub_kegiatan)
                );

                return $subKegiatan;
            });

        return response()->json([
            'message' => 'Daftar alokasi Sub Kegiatan berhasil diambil.',
            'data' => [
                'bidang' => $bidang,
                'sub_kegiatans' => $subKegiatans,
                'selected_ids' => $selectedIds,
            ],
        ]);
    }

    /**
     * Menyimpan atau memperbarui alokasi Sub Kegiatan.
     * Alokasi yang sudah memiliki Target Kinerja tidak boleh dihapus.
     */
    public function update(Request $request, int $id)
    {
        $bidang = Bidang::find($id);

        if (!$bidang) {
            return response()->json([
                'message' => 'Data Bidang tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate([
            'id_sub_kegiatan' => [
                'required',
                'array',
            ],
            'id_sub_kegiatan.*' => [
                'required',
                'string',
                'uuid',
                'distinct',
            ],
        ], [
            'required' => ':attribute wajib diisi.',
            'array' => ':attribute harus berupa daftar.',
            'uuid' => ':attribute harus berupa UUID yang valid.',
            'distinct' => ':attribute tidak boleh duplikat.',
        ], [
            'id_sub_kegiatan' => 'Daftar Sub Kegiatan',
        ]);

        $selectedIds = collect($validated['id_sub_kegiatan'])
            ->unique()
            ->values();

        // Pastikan seluruh Sub Kegiatan tersedia dalam Master Data.
        $subKegiatanValid = SubKegiatan::query()
            ->whereIn('id_sub_kegiatan', $selectedIds)
            ->pluck('id_sub_kegiatan');

        if ($subKegiatanValid->count() !== $selectedIds->count()) {
            return response()->json([
                'message' => 'Terdapat Sub Kegiatan yang tidak ditemukan.',
            ], 422);
        }

        $hasil = DB::transaction(function () use (
            $bidang,
            $selectedIds,
            $request
        ) {
            // Ambil alokasi saat ini dan kunci baris pivot.
            $alokasiSaatIni = DB::table('bidang_sub_kegiatan')
                ->where('id_bidang', $bidang->id)
                ->lockForUpdate()
                ->pluck('id_sub_kegiatan')
                ->map(fn ($id) => (string) $id);

            // Cari Sub Kegiatan yang akan dilepas dari Bidang.
            $idDihapus = $alokasiSaatIni
                ->diff($selectedIds)
                ->values();

            // Periksa apakah Sub Kegiatan yang dilepas
            // sudah memiliki Target Kinerja pada Bidang tersebut.
            if ($idDihapus->isNotEmpty()) {
                $memilikiTargetKinerja = DB::table('target_kinerja as tk')
                    ->join(
                        'indikators as i',
                        'i.id_indikator',
                        '=',
                        'tk.id_indikator'
                    )
                    ->where('tk.bidang_id', $bidang->id)
                    ->whereIn('i.id_sub_kegiatan', $idDihapus)
                    ->exists();

                if ($memilikiTargetKinerja) {
                    return [
                        'error' => 'target_kinerja',
                    ];
                }
            }

            // Pastikan Sub Kegiatan yang dipilih belum dimiliki
            // oleh Bidang lain.
            $alokasiBidangLain = DB::table('bidang_sub_kegiatan')
                ->whereIn('id_sub_kegiatan', $selectedIds)
                ->where('id_bidang', '!=', $bidang->id)
                ->lockForUpdate()
                ->exists();

            if ($alokasiBidangLain) {
                return [
                    'error' => 'bidang',
                ];
            }

            $dataSebelum = $bidang->subKegiatans()
                ->get([
                    'sub_kegiatans.id_sub_kegiatan',
                    'kode_sub_kegiatan',
                    'nama_sub_kegiatan',
                ])
                ->toArray();

            // Sinkronisasi hanya untuk Bidang yang dipilih.
            $bidang->subKegiatans()->sync($selectedIds->all());

            $dataSesudah = $bidang->subKegiatans()
                ->get([
                    'sub_kegiatans.id_sub_kegiatan',
                    'kode_sub_kegiatan',
                    'nama_sub_kegiatan',
                ])
                ->toArray();

            if ($dataSebelum !== $dataSesudah) {
                AuditLog::create([
                    'user_id' => $request->user()->id,
                    'aktivitas' => 'UPDATE',
                    'nama_tabel' => 'bidang_sub_kegiatan',
                    'id_data' => (string) $bidang->id,
                    'data_sebelum' => $dataSebelum,
                    'data_sesudah' => $dataSesudah,
                    'waktu_aktivitas' => now(),
                    'keterangan' => 'Memperbarui alokasi Sub Kegiatan untuk Bidang ' . $bidang->nama_bidang . '.',
                ]);
            }

            return [
                'error' => null,
            ];
        });

        if ($hasil['error'] === 'target_kinerja') {
            return response()->json([
                'message' => 'Alokasi Sub Kegiatan tidak dapat dihapus karena sudah memiliki Target Kinerja.',
            ], 422);
        }

        if ($hasil['error'] === 'bidang') {
            return response()->json([
                'message' => 'Sub Kegiatan yang dipilih sudah dialokasikan ke Bidang lain.',
            ], 422);
        }

        return response()->json([
            'message' => 'Alokasi Sub Kegiatan berhasil diperbarui.',
            'data' => [
                'bidang_id' => $bidang->id,
                'selected_ids' => $bidang->subKegiatans()
                    ->pluck('sub_kegiatans.id_sub_kegiatan')
                    ->values(),
            ],
        ]);
    }
}