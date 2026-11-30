<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class LaporanLkkExport implements FromView, WithEvents
{
    protected array $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function view(): View
    {
        return view('exports.laporan-lkk.index', [
            'laporan' => $this->data,
        ]);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {

                $sheet = $event->sheet->getDelegate();

                /*
                |--------------------------------------------------------------------------
                | Posisi baris berdasarkan Blade
                |--------------------------------------------------------------------------
                */

                $barisAwalHeader = 7;
                $barisAkhirHeader = 9;
                $barisAwalData = 10;

                $jumlahBarisData = count($this->data['baris'] ?? []);

                $barisAkhirData = $barisAwalData + $jumlahBarisData - 1;

                /*
                |--------------------------------------------------------------------------
                | Palet warna resmi
                |--------------------------------------------------------------------------
                */

                $warnaPutih = 'FFFFFF';
                $warnaBiru = 'B7DEE8';
                $warnaKuning = 'FFFF00';
                $warnaOranye = 'F79646';
                $warnaPeach = 'FDE9D9';
                $warnaAbu = 'F9FAFB';
                $warnaHitam = '000000';

                /*
                |--------------------------------------------------------------------------
                | Lebar kolom
                |--------------------------------------------------------------------------
                */

                $lebarKolom = [
                    'A' => 23,
                    'B' => 42,
                    'C' => 40,
                    'D' => 20,
                    'E' => 17,
                    'F' => 20,
                    'G' => 17,
                    'H' => 15,
                    'I' => 18,
                    'J' => 18,
                    'K' => 36,
                ];

                foreach ($lebarKolom as $kolom => $lebar) {
                    $sheet->getColumnDimension($kolom)->setWidth($lebar);
                }

                /*
                |--------------------------------------------------------------------------
                | Font dan tampilan umum
                |--------------------------------------------------------------------------
                */

                $sheet->getStyle('A1:K1000')
                    ->getFont()
                    ->setName('Bookman Old Style')
                    ->setSize(10)
                    ->getColor()
                    ->setARGB('FF' . $warnaHitam);

                $sheet->getStyle('A1:K1000')
                    ->getAlignment()
                    ->setVertical('center')
                    ->setWrapText(true);

                /*
                |--------------------------------------------------------------------------
                | Background laporan
                |--------------------------------------------------------------------------
                */

                $sheet->getStyle('A1:K1000')
                    ->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setRGB($warnaPutih);

                /*
                |--------------------------------------------------------------------------
                | Judul laporan
                |--------------------------------------------------------------------------
                */

                $sheet->getStyle('A1:K1')
                    ->getFont()
                    ->setName('Bookman Old Style')
                    ->setBold(true)
                    ->setSize(14);

                $sheet->getStyle('A1:K1')
                    ->getAlignment()
                    ->setHorizontal('center')
                    ->setVertical('center')
                    ->setWrapText(true);

                $sheet->getRowDimension(1)->setRowHeight(30);
                $sheet->getRowDimension(2)->setRowHeight(12);

                /*
                |--------------------------------------------------------------------------
                | Informasi laporan sebelah kiri
                |--------------------------------------------------------------------------
                */

                $sheet->getStyle('A3:B6')
                    ->getFont()
                    ->setBold(true);

                $sheet->getStyle('A3:E6')
                    ->getAlignment()
                    ->setHorizontal('left')
                    ->setVertical('center')
                    ->setWrapText(true);

                $sheet->getStyle('C3:E6')
                    ->getAlignment()
                    ->setHorizontal('left')
                    ->setVertical('center')
                    ->setWrapText(true);

                foreach ([3, 4, 5, 6] as $baris) {
                    $sheet->getRowDimension($baris)->setRowHeight(23);
                }

                $sheet->getRowDimension(4)->setRowHeight(30);

                /*
                |--------------------------------------------------------------------------
                | Kotak informasi jumlah
                |--------------------------------------------------------------------------
                */

                $sheet->getStyle('F3:K5')
                    ->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setRGB($warnaAbu);

                $sheet->getStyle('F3:K5')
                    ->getFont()
                    ->setBold(true)
                    ->getColor()
                    ->setARGB('FF' . $warnaHitam);

                $sheet->getStyle('F3:G5')
                    ->getAlignment()
                    ->setHorizontal('left')
                    ->setVertical('center')
                    ->setWrapText(true);

                $sheet->getStyle('H3:K5')
                    ->getAlignment()
                    ->setHorizontal('left')
                    ->setVertical('center')
                    ->setWrapText(true);

                $sheet->getStyle('F3:K5')
                    ->getBorders()
                    ->getAllBorders()
                    ->setBorderStyle(Border::BORDER_THIN)
                    ->getColor()
                    ->setRGB($warnaHitam);

                foreach ([3, 4, 5] as $baris) {
                    $sheet->getRowDimension($baris)->setRowHeight(22);
                }

                /*
                |--------------------------------------------------------------------------
                | Header utama tabel
                |--------------------------------------------------------------------------
                */

                $sheet->getStyle("A{$barisAwalHeader}:K{$barisAkhirHeader}")
                    ->getFont()
                    ->setName('Bookman Old Style')
                    ->setBold(true)
                    ->setSize(10)
                    ->getColor()
                    ->setARGB('FF' . $warnaHitam);

                $sheet->getStyle("A{$barisAwalHeader}:K{$barisAkhirHeader}")
                    ->getAlignment()
                    ->setHorizontal('center')
                    ->setVertical('center')
                    ->setWrapText(true);

                // Header kelompok dan rincian: biru muda.
                $sheet->getStyle('A7:K8')
                    ->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setRGB($warnaBiru);

                // Baris nomor kolom: kuning terang.
                $sheet->getStyle('A9:K9')
                    ->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setRGB($warnaKuning);

                // Border header hitam.
                $sheet->getStyle('A7:K9')
                    ->getBorders()
                    ->getAllBorders()
                    ->setBorderStyle(Border::BORDER_THIN)
                    ->getColor()
                    ->setRGB($warnaHitam);

                /*
                |--------------------------------------------------------------------------
                | Tinggi header
                |--------------------------------------------------------------------------
                */

                // Header utama.
                $sheet->getRowDimension(7)->setRowHeight(42);

                // Header subkolom dibuat lebih tinggi agar teks tidak terpotong.
                $sheet->getRowDimension(8)->setRowHeight(55);

                // Nomor kolom.
                $sheet->getRowDimension(9)->setRowHeight(22);

                /*
                |--------------------------------------------------------------------------
                | Header Koefisien / Volume
                |--------------------------------------------------------------------------
                */

                $sheet->setCellValue('E8', "KOEFISIEN/\nVOLUME");
                $sheet->setCellValue('G8', "KOEFISIEN/\nVOLUME");

                /*
                |--------------------------------------------------------------------------
                | Header Anggaran / Keuangan
                |--------------------------------------------------------------------------
                */

                $sheet->setCellValue('I8', "ANGGARAN/\nKEUANGAN");

                /*
                |--------------------------------------------------------------------------
                | Header Outcome / Output
                |--------------------------------------------------------------------------
                */

                $sheet->setCellValue('J8', "OUTCOME/\nOUTPUT");

                /*
                |--------------------------------------------------------------------------
                | Header Target dan Realisasi Anggaran
                |--------------------------------------------------------------------------
                */

                $sheet->setCellValue('D8', "ANGGARAN\n(Rp)");
                $sheet->setCellValue('F8', "ANGGARAN\n(Rp)");

                /*
                |--------------------------------------------------------------------------
                | Alignment khusus header subkolom
                |--------------------------------------------------------------------------
                */

                $sheet->getStyle('D8:J8')
                    ->getAlignment()
                    ->setHorizontal('center')
                    ->setVertical('center')
                    ->setWrapText(true);

                /*
                |--------------------------------------------------------------------------
                | Alignment khusus header utama
                |--------------------------------------------------------------------------
                */

                $sheet->getStyle('A7:K7')
                    ->getAlignment()
                    ->setHorizontal('center')
                    ->setVertical('center')
                    ->setWrapText(true);

                /*
                |--------------------------------------------------------------------------
                | Warna baris berdasarkan tingkat data
                |--------------------------------------------------------------------------
                */

                foreach ($this->data['baris'] ?? [] as $index => $item) {

                    $barisExcel = $barisAwalData + $index;

                    $warnaBaris = match ($item['tingkat'] ?? '') {
                        'program' => $warnaOranye,
                        'kegiatan' => $warnaPeach,
                        'sub_kegiatan' => $warnaPutih,
                        default => $warnaPutih,
                    };

                    $sheet->getStyle("A{$barisExcel}:K{$barisExcel}")
                        ->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()
                        ->setRGB($warnaBaris);
                }

                /*
                |--------------------------------------------------------------------------
                | Format angka dan isi tabel
                |--------------------------------------------------------------------------
                */

                if ($jumlahBarisData > 0) {

                    // Anggaran.
                    $sheet->getStyle("D{$barisAwalData}:D{$barisAkhirData}")
                        ->getNumberFormat()
                        ->setFormatCode('#,##0.00');

                    $sheet->getStyle("F{$barisAwalData}:F{$barisAkhirData}")
                        ->getNumberFormat()
                        ->setFormatCode('#,##0.00');

                    // Koefisien / Volume.
                    $sheet->getStyle("E{$barisAwalData}:E{$barisAkhirData}")
                        ->getNumberFormat()
                        ->setFormatCode('#,##0.00');

                    $sheet->getStyle("G{$barisAwalData}:G{$barisAkhirData}")
                        ->getNumberFormat()
                        ->setFormatCode('#,##0.00');

                    // Capaian: tampilkan angka tanpa simbol persen.
                    // Tidak mengubah nilai atau rumus perhitungan.
                    $sheet->getStyle("I{$barisAwalData}:J{$barisAkhirData}")
                        ->getNumberFormat()
                        ->setFormatCode('0.00');

                    /*
                    |--------------------------------------------------------------------------
                    | Alignment isi tabel
                    |--------------------------------------------------------------------------
                    */

                    $sheet->getStyle("A{$barisAwalData}:A{$barisAkhirData}")
                        ->getAlignment()
                        ->setHorizontal('left')
                        ->setVertical('center')
                        ->setWrapText(true);

                    $sheet->getStyle("B{$barisAwalData}:C{$barisAkhirData}")
                        ->getAlignment()
                        ->setHorizontal('left')
                        ->setVertical('center')
                        ->setWrapText(true);

                    $sheet->getStyle("D{$barisAwalData}:G{$barisAkhirData}")
                        ->getAlignment()
                        ->setHorizontal('right')
                        ->setVertical('center')
                        ->setWrapText(true);

                    $sheet->getStyle("H{$barisAwalData}:H{$barisAkhirData}")
                        ->getAlignment()
                        ->setHorizontal('center')
                        ->setVertical('center')
                        ->setWrapText(true);

                    $sheet->getStyle("I{$barisAwalData}:J{$barisAkhirData}")
                        ->getAlignment()
                        ->setHorizontal('right')
                        ->setVertical('center')
                        ->setWrapText(true);

                    $sheet->getStyle("K{$barisAwalData}:K{$barisAkhirData}")
                        ->getAlignment()
                        ->setHorizontal('left')
                        ->setVertical('center')
                        ->setWrapText(true);

                    /*
                    |--------------------------------------------------------------------------
                    | Border isi tabel
                    |--------------------------------------------------------------------------
                    */

                    $sheet->getStyle(
                        "A{$barisAwalData}:K{$barisAkhirData}"
                    )
                        ->getBorders()
                        ->getAllBorders()
                        ->setBorderStyle(Border::BORDER_THIN)
                        ->getColor()
                        ->setRGB($warnaHitam);

                    /*
                    |--------------------------------------------------------------------------
                    | Tinggi baris menyesuaikan teks
                    |--------------------------------------------------------------------------
                    */

                    for (
                        $baris = $barisAwalData;
                        $baris <= $barisAkhirData;
                        $baris++
                    ) {
                        $nama = (string) $sheet->getCell("B{$baris}")->getValue();

                        $indikator = (string) $sheet->getCell("C{$baris}")->getValue();

                        $panjangNama = mb_strlen($nama);
                        $panjangIndikator = mb_strlen($indikator);

                        $tinggi = max(
                            30,
                            ceil($panjangNama / 42) * 15,
                            ceil($panjangIndikator / 40) * 15
                        );

                        $tinggi = min($tinggi, 90);

                        $sheet->getRowDimension($baris)->setRowHeight($tinggi);
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Baris Total
                    |--------------------------------------------------------------------------
                    */

                    $sheet->getStyle(
                        "A{$barisAkhirData}:K{$barisAkhirData}"
                    )
                        ->getFont()
                        ->setBold(true);
                }

                /*
                |--------------------------------------------------------------------------
                | Pengaturan halaman cetak
                |--------------------------------------------------------------------------
                */

                $sheet->getPageSetup()
                    ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);

                $sheet->getPageSetup()
                    ->setPaperSize(PageSetup::PAPERSIZE_A4);

                $sheet->getPageSetup()
                    ->setFitToWidth(1)
                    ->setFitToHeight(0);

                $sheet->getPageMargins()
                    ->setTop(0.5)
                    ->setBottom(0.5)
                    ->setLeft(0.25)
                    ->setRight(0.25);

                $sheet->getPageSetup()
                    ->setRowsToRepeatAtTopByStartAndEnd(7, 9);

                /*
                |--------------------------------------------------------------------------
                | Freeze header
                |--------------------------------------------------------------------------
                */

                $sheet->freezePane('A10');
            },
        ];
    }
}