<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Exports\LaporanLkkExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;

class LaporanLkkController extends Controller
{
    private function validasiFilter(Request $request): array
    {
        return $request->validate([
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'bulan' => ['required', 'integer', 'between:1,12'],
            'bidang_id' => [
                'sometimes',
                'nullable',
                'integer',
                'exists:bidangs,id',
            ],
        ]);
    }

    private function ambilDataLaporan(
        int $tahun,
        int $bulan,
        ?int $bidangId = null
    ): array {
        $parameter = [
            'tahun' => $tahun,
            'bulan' => $bulan,
        ];

        if ($bidangId !== null) {
            $parameter['bidang_id'] = $bidangId;
        }

        $requestPreview = Request::create(
            '/api/master-data-preview',
            'GET',
            $parameter
        );

        $response = app(MasterDataPreviewController::class)
            ->index($requestPreview);

        $hasil = $response->getData(true);

        return $hasil['data'] ?? [];
    }

    /**
     * Preview data laporan.
     */
    public function index(Request $request)
    {
        $validated = $this->validasiFilter($request);

        $laporan = $this->ambilDataLaporan(
            (int) $validated['tahun'],
            (int) $validated['bulan'],
            isset($validated['bidang_id'])
                ? (int) $validated['bidang_id']
                : null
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
            (int) $validated['bulan'],
            isset($validated['bidang_id'])
                ? (int) $validated['bidang_id']
                : null
        );

        $pdf = Pdf::loadView(
            'pdf.laporan-lkk.index',
            ['laporan' => $laporan]
        )->setPaper('a4', 'landscape');

        $namaBulan = strtoupper($laporan['nama_bulan']);

        // Nama bidang ditambahkan jika filter bidang digunakan.
        $namaBidangFile = !empty($laporan['bidang'])
            ? strtoupper(
                trim(
                    preg_replace(
                        '/[^A-Za-z0-9]+/',
                        '_',
                        $laporan['bidang']
                    ),
                    '_'
                )
            )
            : null;

        $namaFile = 'LKK_BKPSDM'
            . ($namaBidangFile ? '_' . $namaBidangFile : '')
            . '_' . $namaBulan . ' ' . $laporan['tahun'] . '.pdf';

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
            (int) $validated['bulan'],
            isset($validated['bidang_id'])
                ? (int) $validated['bidang_id']
                : null
        );

        $namaBulan = strtoupper($laporan['nama_bulan']);

        // Nama bidang ditambahkan jika filter bidang digunakan.
        $namaBidangFile = !empty($laporan['bidang'])
            ? strtoupper(
                trim(
                    preg_replace(
                        '/[^A-Za-z0-9]+/',
                        '_',
                        $laporan['bidang']
                    ),
                    '_'
                )
            )
            : null;

        $namaFile = 'LKK_BKPSDM'
            . ($namaBidangFile ? '_' . $namaBidangFile : '')
            . '_' . $namaBulan . ' ' . $laporan['tahun'] . '.xlsx';

        return Excel::download(
            new LaporanLkkExport($laporan),
            $namaFile
        );
    }
}