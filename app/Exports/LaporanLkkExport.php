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
                | Penyesuaian posisi baris berdasarkan filter Bidang
                |--------------------------------------------------------------------------
                */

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
                |--------------------------------------------------------------------------
                | Posisi tanda tangan
                |--------------------------------------------------------------------------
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
                    'A' => 34,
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

                $barisAkhirInformasi = 6 + $offset;

                // Label informasi dibuat tebal dan rata kiri.
                // Titik dua sudah ditambahkan melalui Blade.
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

                // Label jumlah dibuat tebal.
                $sheet->getStyle('F3:G5')
                    ->getFont()
                    ->setBold(true)
                    ->getColor()
                    ->setARGB('FF' . $warnaHitam);

                // Nilai jumlah tetap menggunakan font tebal seperti sebelumnya.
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

                /*
                |--------------------------------------------------------------------------
                | Header utama tabel
                |--------------------------------------------------------------------------
                */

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

                /*
                |--------------------------------------------------------------------------
                | Tinggi header
                |--------------------------------------------------------------------------
                */

                // Header utama.
                $sheet->getRowDimension($barisAwalHeader)->setRowHeight(42);

                // Header subkolom dibuat lebih tinggi agar teks tidak terpotong.
                $sheet->getRowDimension($barisSubHeader)->setRowHeight(55);

                // Nomor kolom.
                $sheet->getRowDimension($barisAkhirHeader)->setRowHeight(22);

                /*
                |--------------------------------------------------------------------------
                | Header Koefisien / Volume
                |--------------------------------------------------------------------------
                */

                $sheet->setCellValue(
                    "E{$barisSubHeader}",
                    "KOEFISIEN/\nVOLUME"
                );

                $sheet->setCellValue(
                    "G{$barisSubHeader}",
                    "KOEFISIEN/\nVOLUME"
                );

                /*
                |--------------------------------------------------------------------------
                | Header Anggaran / Keuangan
                |--------------------------------------------------------------------------
                */

                $sheet->setCellValue(
                    "I{$barisSubHeader}",
                    "ANGGARAN/\nKEUANGAN"
                );

                /*
                |--------------------------------------------------------------------------
                | Header Outcome / Output
                |--------------------------------------------------------------------------
                */

                $sheet->setCellValue(
                    "J{$barisSubHeader}",
                    "OUTCOME/\nOUTPUT"
                );

                /*
                |--------------------------------------------------------------------------
                | Header Target dan Realisasi Anggaran
                |--------------------------------------------------------------------------
                */

                $sheet->setCellValue(
                    "D{$barisSubHeader}",
                    "ANGGARAN\n(Rp)"
                );

                $sheet->setCellValue(
                    "F{$barisSubHeader}",
                    "ANGGARAN\n(Rp)"
                );

                /*
                |--------------------------------------------------------------------------
                | Alignment khusus header subkolom
                |--------------------------------------------------------------------------
                */

                $sheet->getStyle(
                    "D{$barisSubHeader}:J{$barisSubHeader}"
                )
                    ->getAlignment()
                    ->setHorizontal('center')
                    ->setVertical('center')
                    ->setWrapText(true);

                /*
                |--------------------------------------------------------------------------
                | Alignment khusus header utama
                |--------------------------------------------------------------------------
                */

                $sheet->getStyle(
                    "A{$barisAwalHeader}:K{$barisAwalHeader}"
                )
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

                    // Kolom K hanya menampilkan nilai pada baris total.
                    if (($item['tingkat'] ?? '') !== 'total') {
                        $sheet->setCellValue("K{$barisExcel}", null);
                    }
                }

                /*
                |--------------------------------------------------------------------------
                | Format angka dan isi tabel
                |--------------------------------------------------------------------------
                */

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

                    // Capaian: tampilkan angka tanpa simbol persen.
                    // Tidak mengubah nilai atau rumus perhitungan.
                    $sheet->getStyle(
                        "I{$barisAwalData}:J{$barisAkhirData}"
                    )
                        ->getNumberFormat()
                        ->setFormatCode('0.00');

                    /*
                    |--------------------------------------------------------------------------
                    | Alignment isi tabel
                    |--------------------------------------------------------------------------
                    */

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
                | Judul Faktor Penghambat dan Upaya Tindak Lanjut
                |--------------------------------------------------------------------------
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

                /*
                |--------------------------------------------------------------------------
                | Ruang tanda tangan
                |--------------------------------------------------------------------------
                */

                // Tanggal dan jabatan.
                $sheet->getRowDimension($barisTanggalTtd)->setRowHeight(22);
                $sheet->getRowDimension($barisJabatanTtd)->setRowHeight(30);

                // Tiga baris kosong untuk ruang tanda tangan manual.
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
                    ->setRowsToRepeatAtTopByStartAndEnd(
                        $barisAwalHeader,
                        $barisAkhirHeader
                    );

                /*
                |--------------------------------------------------------------------------
                | Freeze header
                |--------------------------------------------------------------------------
                */

                $sheet->freezePane("A{$barisAwalData}");
            },
        ];
    }
}