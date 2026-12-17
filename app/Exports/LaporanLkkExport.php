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

                $offset = !empty($this->data['bidang']) ? 1 : 0;

                $barisAwalHeader = 7 + $offset;
                $barisAkhirHeader = 9 + $offset;
                $barisSubHeader = 8 + $offset;
                $barisAwalData = 10 + $offset;

                $jumlahBarisData = count($this->data['baris'] ?? []);

                $barisAkhirData = $barisAwalData + $jumlahBarisData - 1;

                // Posisi judul Faktor Penghambat dan Upaya Tindak Lanjut.
                $jumlahBarisTampil = max(1, $jumlahBarisData);

                $barisJudulFaktor = $barisAwalData + $jumlahBarisTampil + 1;
                $barisJudulUpaya = $barisAwalData + $jumlahBarisTampil + 3;

                /*
                | Posisi tanda tangan
                */

                $barisTanggalTtd = $barisJudulUpaya + 3;
                $barisJabatanTtd = $barisJudulUpaya + 4;

                // Tiga baris kosong untuk ruang tanda tangan.
                $barisRuangTtdAwal = $barisJudulUpaya + 5;
                $barisRuangTtdAkhir = $barisJudulUpaya + 7;

                // Baris garis tanda tangan dan NIP.
                $barisNamaTtd = $barisJudulUpaya + 8;
                $barisNipTtd = $barisJudulUpaya + 9;

                /*
                | Palet warna resmi
                */

                $warnaPutih = 'FFFFFF';
                $warnaBiru = 'B7DEE8';
                $warnaKuning = 'FFFF00';
                $warnaOranye = 'F79646';
                $warnaPeach = 'FDE9D9';
                $warnaAbu = 'F9FAFB';
                $warnaHitam = '000000';

                /*
                | Lebar kolom
                */

                $lebarKolom = [
                    'A' => 36,
                    'B' => 48,
                    'C' => 46,
                    'D' => 20,
                    'E' => 17,
                    'F' => 20,
                    'G' => 17,
                    'H' => 15,
                    'I' => 18,
                    'J' => 18,
                    'K' => 38,
                ];

                foreach ($lebarKolom as $kolom => $lebar) {
                    $sheet->getColumnDimension($kolom)->setWidth($lebar);
                }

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
                | Background laporan
                */

                $sheet->getStyle('A1:K1000')
                    ->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setRGB($warnaPutih);

                /*
                | Judul laporan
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
                | Informasi laporan sebelah kiri
                */

                $barisAkhirInformasi = 6 + $offset;

                // Label informasi dibuat tebal dan rata kiri.
                $sheet->getStyle("A3:A{$barisAkhirInformasi}")
                    ->getFont()
                    ->setBold(true);

                $sheet->getStyle("A3:A{$barisAkhirInformasi}")
                    ->getAlignment()
                    ->setHorizontal('left')
                    ->setVertical('center')
                    ->setWrapText(false);

                // Nilai informasi dibuat rata kiri.
                $sheet->getStyle("B3:E{$barisAkhirInformasi}")
                    ->getAlignment()
                    ->setHorizontal('left')
                    ->setVertical('center')
                    ->setWrapText(true);

                for ($baris = 3; $baris <= $barisAkhirInformasi; $baris++) {
                    $sheet->getRowDimension($baris)->setRowHeight(23);
                }

                $sheet->getRowDimension(4)->setRowHeight(30);

                $sheet->getStyle('F3:K5')
                    ->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setRGB($warnaAbu);

                // Label jumlah dibuat tebal.
                $sheet->getStyle('F3:G5')
                    ->getFont()
                    ->setBold(true)
                    ->getColor()
                    ->setARGB('FF' . $warnaHitam);

                $sheet->getStyle('H3:K5')
                    ->getFont()
                    ->setBold(true)
                    ->getColor()
                    ->setARGB('FF' . $warnaHitam);

                // Label jumlah rata kiri.
                $sheet->getStyle('F3:G5')
                    ->getAlignment()
                    ->setHorizontal('left')
                    ->setVertical('center')
                    ->setWrapText(true);

                // Nilai jumlah rata kiri.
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

                $sheet->getStyle(
                    "A{$barisAwalHeader}:K{$barisAkhirHeader}"
                )
                    ->getFont()
                    ->setName('Bookman Old Style')
                    ->setBold(true)
                    ->setSize(10)
                    ->getColor()
                    ->setARGB('FF' . $warnaHitam);

                $sheet->getStyle(
                    "A{$barisAwalHeader}:K{$barisAkhirHeader}"
                )
                    ->getAlignment()
                    ->setHorizontal('center')
                    ->setVertical('center')
                    ->setWrapText(true);

                // Header kelompok dan rincian: biru muda.
                $sheet->getStyle(
                    "A{$barisAwalHeader}:K{$barisSubHeader}"
                )
                    ->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setRGB($warnaBiru);

                // Baris nomor kolom: kuning terang.
                $sheet->getStyle(
                    "A{$barisAkhirHeader}:K{$barisAkhirHeader}"
                )
                    ->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setRGB($warnaKuning);

                // Border header hitam.
                $sheet->getStyle(
                    "A{$barisAwalHeader}:K{$barisAkhirHeader}"
                )
                    ->getBorders()
                    ->getAllBorders()
                    ->setBorderStyle(Border::BORDER_THIN)
                    ->getColor()
                    ->setRGB($warnaHitam);

                // Header utama.
                $sheet->getRowDimension($barisAwalHeader)->setRowHeight(42);

                // Header subkolom dibuat lebih tinggi agar teks tidak terpotong.
                $sheet->getRowDimension($barisSubHeader)->setRowHeight(55);

                // Nomor kolom.
                $sheet->getRowDimension($barisAkhirHeader)->setRowHeight(22);

                $sheet->setCellValue(
                    "E{$barisSubHeader}",
                    "KOEFISIEN/\nVOLUME"
                );

                $sheet->setCellValue(
                    "G{$barisSubHeader}",
                    "KOEFISIEN/\nVOLUME"
                );

                $sheet->setCellValue(
                    "I{$barisSubHeader}",
                    "ANGGARAN/\nKEUANGAN"
                );

                $sheet->setCellValue(
                    "J{$barisSubHeader}",
                    "OUTCOME/\nOUTPUT"
                );


                $sheet->setCellValue(
                    "D{$barisSubHeader}",
                    "ANGGARAN\n(Rp)"
                );

                $sheet->setCellValue(
                    "F{$barisSubHeader}",
                    "ANGGARAN\n(Rp)"
                );


                $sheet->getStyle(
                    "D{$barisSubHeader}:J{$barisSubHeader}"
                )
                    ->getAlignment()
                    ->setHorizontal('center')
                    ->setVertical('center')
                    ->setWrapText(true);

                $sheet->getStyle(
                    "A{$barisAwalHeader}:K{$barisAwalHeader}"
                )
                    ->getAlignment()
                    ->setHorizontal('center')
                    ->setVertical('center')
                    ->setWrapText(true);

                /*
                Warna baris berdasarkan tingkat data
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

                    // Kolom E (Target Volume) dan G (Realisasi Volume)
                    // dikosongkan khusus baris Urusan.
                    if (($item['tingkat'] ?? '') === 'urusan') {
                        $sheet->setCellValue("E{$barisExcel}", null);
                        $sheet->setCellValue("G{$barisExcel}", null);
                    }

                    // Kolom K hanya menampilkan nilai pada baris total.
                    if (($item['tingkat'] ?? '') !== 'total') {
                        $sheet->setCellValue("K{$barisExcel}", null);
                    }
                }

                if ($jumlahBarisData > 0) {

                    // Anggaran.
                    $sheet->getStyle(
                        "D{$barisAwalData}:D{$barisAkhirData}"
                    )
                        ->getNumberFormat()
                        ->setFormatCode('#,##0.00');

                    $sheet->getStyle(
                        "F{$barisAwalData}:F{$barisAkhirData}"
                    )
                        ->getNumberFormat()
                        ->setFormatCode('#,##0.00');

                    // Koefisien / Volume.
                    $sheet->getStyle(
                        "E{$barisAwalData}:E{$barisAkhirData}"
                    )
                        ->getNumberFormat()
                        ->setFormatCode('#,##0.00');

                    $sheet->getStyle(
                        "G{$barisAwalData}:G{$barisAkhirData}"
                    )
                        ->getNumberFormat()
                        ->setFormatCode('#,##0.00');

                    $sheet->getStyle(
                        "I{$barisAwalData}:J{$barisAkhirData}"
                    )
                        ->getNumberFormat()
                        ->setFormatCode('0.00');

                    $sheet->getStyle(
                        "A{$barisAwalData}:A{$barisAkhirData}"
                    )
                        ->getAlignment()
                        ->setHorizontal('left')
                        ->setVertical('center')
                        ->setWrapText(true);

                    $sheet->getStyle(
                        "B{$barisAwalData}:C{$barisAkhirData}"
                    )
                        ->getAlignment()
                        ->setHorizontal('left')
                        ->setVertical('center')
                        ->setWrapText(true);

                    $sheet->getStyle(
                        "D{$barisAwalData}:G{$barisAkhirData}"
                    )
                        ->getAlignment()
                        ->setHorizontal('right')
                        ->setVertical('center')
                        ->setWrapText(true);

                    $sheet->getStyle(
                        "H{$barisAwalData}:H{$barisAkhirData}"
                    )
                        ->getAlignment()
                        ->setHorizontal('center')
                        ->setVertical('center')
                        ->setWrapText(true);

                    $sheet->getStyle(
                        "I{$barisAwalData}:J{$barisAkhirData}"
                    )
                        ->getAlignment()
                        ->setHorizontal('right')
                        ->setVertical('center')
                        ->setWrapText(true);

                    $sheet->getStyle(
                        "K{$barisAwalData}:K{$barisAkhirData}"
                    )
                        ->getAlignment()
                        ->setHorizontal('left')
                        ->setVertical('center')
                        ->setWrapText(true);

                    $sheet->getStyle(
                        "A{$barisAwalData}:K{$barisAkhirData}"
                    )
                        ->getBorders()
                        ->getAllBorders()
                        ->setBorderStyle(Border::BORDER_THIN)
                        ->getColor()
                        ->setRGB($warnaHitam);

                    /*
                    Tinggi baris menyesuaikan panjang teks
                    */

                    for (
                        $baris = $barisAwalData;
                        $baris <= $barisAkhirData;
                        $baris++
                    ) {
                        $nama = (string) $sheet->getCell("B{$baris}")->getValue();

                        $indikator = (string) $sheet->getCell("C{$baris}")->getValue();

                        // Perkiraan jumlah baris teks berdasarkan lebar kolom.
                        $jumlahBarisNama = 0;

                        foreach (preg_split('/\r\n|\r|\n/', $nama) as $teks) {
                            $jumlahBarisNama += max(
                                1,
                                ceil(mb_strlen($teks) / $lebarKolom['B'])
                            );
                        }

                        $jumlahBarisIndikator = 0;

                        foreach (preg_split('/\r\n|\r|\n/', $indikator) as $teks) {
                            $jumlahBarisIndikator += max(
                                1,
                                ceil(mb_strlen($teks) / $lebarKolom['C'])
                            );
                        }

                        $jumlahBarisTeks = max(
                            1,
                            $jumlahBarisNama,
                            $jumlahBarisIndikator
                        );

                        $tinggi = max(30, $jumlahBarisTeks * 15);

                        $sheet->getRowDimension($baris)->setRowHeight($tinggi);
                    }

                    /*
                    Baris Tota
                    */

                    $sheet->getStyle(
                        "A{$barisAkhirData}:K{$barisAkhirData}"
                    )
                        ->getFont()
                        ->setBold(true);
                }

                /*
                Judul Faktor Penghambat dan Upaya Tindak Lanjut
                */

                $sheet->getStyle(
                    "A{$barisJudulFaktor}:K{$barisJudulFaktor}"
                )
                    ->getFont()
                    ->setBold(true);

                $sheet->getStyle(
                    "A{$barisJudulUpaya}:K{$barisJudulUpaya}"
                )
                    ->getFont()
                    ->setBold(true);

                // Tanggal dan jabatan.
                $sheet->getRowDimension($barisTanggalTtd)->setRowHeight(22);
                $sheet->getRowDimension($barisJabatanTtd)->setRowHeight(30);

                for (
                    $baris = $barisRuangTtdAwal;
                    $baris <= $barisRuangTtdAkhir;
                    $baris++
                ) {
                    $sheet->getRowDimension($baris)->setRowHeight(24);
                }

                // Nama dan NIP.
                $sheet->getRowDimension($barisNamaTtd)->setRowHeight(22);
                $sheet->getRowDimension($barisNipTtd)->setRowHeight(22);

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
                    ->setRowsToRepeatAtTopByStartAndEnd(
                        $barisAwalHeader,
                        $barisAkhirHeader
                    );

                $sheet->freezePane("A{$barisAwalData}");
            },
        ];
    }
}