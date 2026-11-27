<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class RataRataCapaianController extends Controller
{
    /**
     * Menghitung Rata-rata Capaian Kinerja.
     * Rumus:
     * (Total Capaian Anggaran + Total Capaian Outcome) / 2
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'tahun' => [
                'required',
                'integer',
                'min:2000',
                'max:2100',
            ],
            'bulan' => [
                'required',
                'integer',
                'between:1,12',
            ],
        ], [
            'tahun.required' => 'Tahun wajib dipilih.',
            'tahun.integer' => 'Tahun harus berupa angka.',
            'tahun.min' => 'Tahun minimal 2000.',
            'tahun.max' => 'Tahun maksimal 2100.',
            'bulan.required' => 'Bulan laporan wajib dipilih.',
            'bulan.integer' => 'Bulan harus berupa angka.',
            'bulan.between' => 'Bulan harus antara 1 sampai 12.',
        ]);

        $tahun = (int) $validated['tahun'];
        $bulan = (int) $validated['bulan'];

        // Mengambil Total Capaian Anggaran
        $requestAnggaran = Request::create(
            '/api/super-admin/capaian-anggaran/total',
            'GET',
            [
                'tahun' => $tahun,
            ]
        );

        $responseAnggaran = app(CapaianAnggaranController::class)
            ->total($requestAnggaran);

        $dataAnggaran = $responseAnggaran->getData(true);

        $totalCapaianAnggaran = (float)
            $dataAnggaran['jumlah_total_capaian_anggaran'];

        // Mengambil Total Capaian Outcome/Output
        $requestOutcome = Request::create(
            '/api/super-admin/capaian-outcome/total',
            'GET',
            [
                'tahun' => $tahun,
                'bulan' => $bulan,
            ]
        );

        $responseOutcome = app(CapaianOutcomeController::class)
            ->total($requestOutcome);

        $dataOutcome = $responseOutcome->getData(true);

        $totalCapaianOutcome = (float)
            $dataOutcome['jumlah_total'];

        // Menghitung Rata-rata Capaian Kinerja
        $rataRataCapaian = round(
            (
                $totalCapaianAnggaran
                + $totalCapaianOutcome
            ) / 2,
            2
        );

        return response()->json([
            'message' => 'Rata-rata Capaian Kinerja berhasil dihitung.',
            'tahun' => $tahun,
            'bulan_laporan' => $bulan,
            'total_capaian_anggaran' => $totalCapaianAnggaran,
            'total_capaian_outcome' => $totalCapaianOutcome,
            'rata_rata_capaian_kinerja' => $rataRataCapaian,
        ]);
    }
}