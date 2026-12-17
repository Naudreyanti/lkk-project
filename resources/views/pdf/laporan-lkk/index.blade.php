<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan LKK</title>

    <style>
        @page {
            size: A4 landscape;
            margin: 12mm 8mm;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 8px;
            color: #000000;
            background-color: #FFFFFF;
        }

        .judul {
            text-align: center;
            font-weight: bold;
            font-size: 13px;
            margin-bottom: 14px;
            color: #000000;
        }

        /* HEADER IDENTITAS LAPORAN */
        .identitas {
            width: 100%;
            margin-bottom: 12px;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .identitas td {
            padding: 5px 4px;
            vertical-align: middle;
            color: #000000;
            font-size: 8px;
        }

        .identitas .label {
            width: 20%;
            font-weight: bold;
        }

        .identitas .nilai {
            width: 43%;
        }

        /* Ruang pemisah antara identitas kantor dan jumlah master */
        .identitas .pemisah {
            width: 3%;
            padding: 0;
            background-color: #FFFFFF;
        }

        .identitas .jumlah-label {
            width: 24%;
            background-color: #F9FAFB;
            font-weight: bold;
            padding-left: 5px;
            padding-right: 2px;
        }

        .identitas .jumlah-nilai {
            width: 10%;
            background-color: #F9FAFB;
            text-align: center;
            font-weight: bold;
            padding-left: 2px;
            padding-right: 2px;
        }

        /* TABEL LAPORAN */
        .tabel-laporan {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .tabel-laporan th,
        .tabel-laporan td {
            border: 1px solid #000000;
            padding: 4px;
            vertical-align: middle;
            word-wrap: break-word;
            color: #000000;
        }

        .tabel-laporan thead {
            display: table-header-group;
        }

        .tabel-laporan th {
            background-color: #B7DEE8;
            color: #000000;
            text-align: center;
            font-weight: bold;
            white-space: normal;
            line-height: 1.3;
            padding: 5px 3px;
        }

        /* HEADER YANG MEMILIKI 2 BARIS */
        .header-dua-baris {
            line-height: 1.4;
            text-align: center;
            vertical-align: middle;
        }

        .nomor-kolom td {
            background-color: #FFFF00;
            color: #000000;
            text-align: center;
            font-weight: bold;
        }

        .urusan td {
            background-color: #FFFFFF;
            font-weight: bold;
        }

        .program td {
            background-color: #F79646;
            font-weight: bold;
        }

        .kegiatan td {
            background-color: #FDE9D9;
            font-weight: bold;
        }

        .sub_kegiatan td {
            background-color: #FFFFFF;
        }

        .sub_kegiatan td:nth-child(2) {
            padding-left: 12px;
        }

        .angka {
            text-align: right;
        }

        .tengah {
            text-align: center;
        }

        /* CATATAN LAPORAN */
        .subjudul {
            font-weight: bold;
            margin-top: 14px;
            margin-bottom: 5px;
        }

        .catatan {
            width: 100%;
            border-collapse: collapse;
        }

        .catatan td {
            border: 1px solid #000000;
            padding: 6px;
            height: 35px;
            vertical-align: top;
            background-color: #FFFFFF;
            color: #000000;
        }

        /* TANDA TANGAN */
        .ttd {
            width: 100%;
            margin-top: 25px;
        }

        .ttd td {
            text-align: left;
            vertical-align: top;
            padding: 4px;
            color: #000000;
        }

        /* Ruang kosong untuk tanda tangan manual */
        .ruang-ttd {
            height: 72pt;
        }

        /* Garis tanda tangan dan NIP sejajar */
        .garis-ttd {
            width: 65%;
            height: 1px;
            border-bottom: 1px dotted #000000;
        }

        .nip-ttd {
            width: 65%;
            margin-top: 4px;
            text-align: left;
        }

        .hindari-potong {
            page-break-inside: avoid;
        }
    </style>
</head>

<body>

    @php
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

        $namaBulan = $laporan['nama_bulan']
            ?? $daftarBulan[$laporan['bulan'] ?? 1];
    @endphp

    <div class="judul">
        LAPORAN CAPAIAN PELAKSANAAN PROGRAM/KEGIATAN PERANGKAT DAERAH
    </div>

    <!-- HEADER IDENTITAS DAN JUMLAH -->
    <table class="identitas">
        <colgroup>
            <col style="width: 20%">
            <col style="width: 43%">
            <col style="width: 3%">
            <col style="width: 24%">
            <col style="width: 10%">
        </colgroup>

        <tr>
            <td class="label">KODE BIDANG URUSAN</td>

            <td class="nilai">
                : {{ $laporan['kode_bidang_urusan'] ?? '5.03 dan 5.04' }}
            </td>

            <td class="pemisah"></td>

            <td class="jumlah-label">JUMLAH PROGRAM</td>

            <td class="jumlah-nilai">
                {{ $laporan['jumlah_program'] ?? 0 }}
            </td>
        </tr>

        <tr>
            <td class="label">UNIT ORGANISASI</td>

            <td class="nilai">
                : {{ $laporan['unit_organisasi'] ?? 'Badan Kepegawaian dan Pengembangan Sumber Daya Manusia Kabupaten Buleleng' }}
            </td>

            <td class="pemisah"></td>

            <td class="jumlah-label">JUMLAH KEGIATAN</td>

            <td class="jumlah-nilai">
                {{ $laporan['jumlah_kegiatan'] ?? 0 }}
            </td>
        </tr>

        <tr>
            <td class="label">LAPORAN CAPAIAN BULAN</td>

            <td class="nilai">: {{ $namaBulan }}</td>

            <td class="pemisah"></td>

            <td class="jumlah-label">JUMLAH SUB KEGIATAN</td>

            <td class="jumlah-nilai">
                {{ $laporan['jumlah_sub_kegiatan'] ?? 0 }}
            </td>
        </tr>

        <tr>
            <td class="label">RKA/DPA TAHUN ANGGARAN</td>

            <td class="nilai">: {{ $laporan['tahun'] ?? '' }}</td>

            <td class="pemisah"></td>

            <td colspan="2"></td>
        </tr>

        {{-- BIDANG DITAMPILKAN HANYA JIKA FILTER BIDANG DIPILIH --}}
        @if(!empty($laporan['bidang']))
            <tr>
                <td class="label">BIDANG</td>

                <td class="nilai">
                    : {{ $laporan['bidang'] }}
                </td>

                <td class="pemisah"></td>

                <td colspan="2"></td>
            </tr>
        @endif
    </table>

    <!-- TABEL LAPORAN LKK -->
    <table class="tabel-laporan">
        <thead>
            <tr>
                <th rowspan="2" width="10%">
                    KODE PROGRAM,<br>
                    KEGIATAN &<br>
                    SUB KEGIATAN
                </th>

                <th rowspan="2" width="15%">
                    NAMA PROGRAM,<br>
                    KEGIATAN &<br>
                    SUB KEGIATAN
                </th>

                <th rowspan="2" width="13%">
                    INDIKATOR/<br>
                    TOLAK UKUR<br>
                    KINERJA
                </th>

                <th colspan="2">TARGET KINERJA</th>

                <th colspan="2">REALISASI KINERJA</th>

                <th rowspan="2" width="6%">
                    SATUAN
                </th>

                <th colspan="2">CAPAIAN KINERJA (%)</th>

                <th rowspan="2" width="8%">
                    KETERANGAN /<br>
                    RATA-RATA<br>
                    CAPAIAN KINERJA (%)
                </th>
            </tr>

            <tr>
                <!-- TARGET KINERJA -->
                <th width="8%">
                    ANGGARAN<br>
                    (Rp)
                </th>

                <th width="7%" class="header-dua-baris">
                    KOEFISIEN/<br>
                    VOLUME
                </th>

                <!-- REALISASI KINERJA -->
                <th width="8%">
                    ANGGARAN<br>
                    (Rp)
                </th>

                <th width="7%" class="header-dua-baris">
                    KOEFISIEN/<br>
                    VOLUME
                </th>

                <!-- CAPAIAN KINERJA -->
                <th width="7%" class="header-dua-baris">
                    ANGGARAN/<br>
                    KEUANGAN
                </th>

                <th width="7%" class="header-dua-baris">
                    OUTCOME/<br>
                    OUTPUT
                </th>
            </tr>

            <!-- NOMOR KOLOM -->
            <tr class="nomor-kolom">
                @for ($i = 1; $i <= 11; $i++)
                    <td>{{ $i }}</td>
                @endfor
            </tr>
        </thead>

        <tbody>
            @forelse ($laporan['baris'] ?? [] as $baris)
                <tr class="{{ $baris['tingkat'] ?? '' }}">
                    <td>{{ $baris['kode'] ?? '' }}</td>

                    <td>{{ $baris['nama'] ?? '' }}</td>

                    <td>{{ $baris['indikator'] ?? '' }}</td>

                    <!-- TARGET ANGGARAN -->
                    <td class="angka">
                        {{ isset($baris['target_anggaran'])
                            ? number_format((float) $baris['target_anggaran'], 0, ',', '.')
                            : '' }}
                    </td>

                    <!-- TARGET VOLUME -->
                    <td class="angka">
                        {{ ($baris['tingkat'] ?? '') === 'urusan'
                            ? ''
                            : ($baris['target_volume'] ?? '') }}
                    </td>

                    <!-- REALISASI ANGGARAN -->
                    <td class="angka">
                        {{ isset($baris['realisasi_anggaran'])
                            ? number_format((float) $baris['realisasi_anggaran'], 0, ',', '.')
                            : '' }}
                    </td>

                    <!-- REALISASI VOLUME -->
                    <td class="angka">
                        {{ ($baris['tingkat'] ?? '') === 'urusan'
                            ? ''
                            : ($baris['realisasi_volume'] ?? '') }}
                    </td>

                    <td class="tengah">
                        {{ $baris['satuan'] ?? '' }}
                    </td>

                    <td class="angka">
                        {{ $baris['capaian_anggaran'] ?? '' }}
                    </td>

                    <td class="angka">
                        {{ $baris['capaian_outcome'] ?? '' }}
                    </td>

                    {{-- Rata-rata capaian hanya ditampilkan pada baris total --}}
                    <td class="angka">
                        {{ ($baris['tingkat'] ?? '') === 'total'
                            ? ($baris['rata_rata_capaian'] ?? '')
                            : '' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" class="tengah">
                        Data laporan tidak tersedia.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- CATATAN LAPORAN -->
    <div class="hindari-potong">
        <div class="subjudul">
            FAKTOR PENGHAMBAT KEBERHASILAN PENCAPAIAN KINERJA:
        </div>

        <table class="catatan">
            <tr>
                <td>{{ $laporan['permasalahan'] ?? '' }}</td>
            </tr>
        </table>

        <div class="subjudul">
            UPAYA TINDAK LANJUT YANG TELAH DILAKUKAN PERANGKAT DAERAH:
        </div>

        <table class="catatan">
            <tr>
                <td>{{ $laporan['upaya_tindak_lanjut'] ?? '' }}</td>
            </tr>
        </table>
    </div>

    <!-- TANDA TANGAN -->
    <table class="ttd">
        <tr>
            <td width="55%"></td>

            <td width="45%">
                Singaraja, {{ now()->locale('id')->translatedFormat('d F Y') }}

                <br><br>

                Kepala Badan Kepegawaian dan Pengembangan SDM
                <br>
                Kabupaten Buleleng

                <div class="ruang-ttd"></div>

                <div class="garis-ttd"></div>

                <div class="nip-ttd">
                    NIP. ..............................................
                </div>
            </td>
        </tr>
    </table>

</body>
</html>