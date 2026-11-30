<table>
    <thead>
        {{-- Judul laporan --}}
        <tr>
            <th colspan="11">
                LAPORAN CAPAIAN PELAKSANAAN PROGRAM/KEGIATAN PERANGKAT DAERAH
            </th>
        </tr>

        {{-- Baris kosong --}}
        <tr>
            <th colspan="11"></th>
        </tr>

        {{-- Informasi laporan sebelah kiri dan jumlah sebelah kanan --}}
        <tr>
            <th colspan="2">KODE BIDANG URUSAN :</th>
            <th colspan="3">
                {{ $laporan['kode_bidang_urusan'] ?? '5.03 KEPEGAWAIAN dan 5.04 PENDIDIKAN DAN PELATIHAN' }}
            </th>

            <th colspan="2">JUMLAH PROGRAM</th>
            <th colspan="4">{{ $laporan['jumlah_program'] ?? 0 }}</th>
        </tr>

        <tr>
            <th colspan="2">UNIT ORGANISASI :</th>
            <th colspan="3">
                {{ $laporan['kode_unit_organisasi'] ?? '' }}
                {{ $laporan['unit_organisasi'] ?? '' }}
            </th>

            <th colspan="2">JUMLAH KEGIATAN</th>
            <th colspan="4">{{ $laporan['jumlah_kegiatan'] ?? 0 }}</th>
        </tr>

        <tr>
            <th colspan="2">LAPORAN CAPAIAN BULAN :</th>
            <th colspan="3">{{ $laporan['nama_bulan'] ?? '' }}</th>

            <th colspan="2">JUMLAH SUB KEGIATAN</th>
            <th colspan="4">{{ $laporan['jumlah_sub_kegiatan'] ?? 0 }}</th>
        </tr>

        <tr>
            <th colspan="2">RKA/DPA TAHUN ANGGARAN :</th>
            <th colspan="3">{{ $laporan['tahun'] ?? '' }}</th>
            <th colspan="6"></th>
        </tr>

        {{-- Header utama tabel --}}
        <tr>
            <th rowspan="2">
                KODE PROGRAM,<br>
                KEGIATAN &amp;<br>
                SUB KEGIATAN
            </th>

            <th rowspan="2">
                NAMA PROGRAM,<br>
                KEGIATAN &amp;<br>
                SUB KEGIATAN
            </th>

            <th rowspan="2">
                INDIKATOR/<br>
                TOLAK UKUR<br>
                KINERJA
            </th>

            <th colspan="2">TARGET KINERJA</th>

            <th colspan="2">REALISASI KINERJA</th>

            <th rowspan="2">SATUAN</th>

            <th colspan="2">CAPAIAN KINERJA (%)</th>

            <th rowspan="2">
                KETERANGAN /<br>
                RATA-RATA<br>
                CAPAIAN KINERJA (%)
            </th>
        </tr>

        {{-- Header subkolom --}}
        <tr>
            <th>
                ANGGARAN<br>
                (Rp)
            </th>

            <th>
                KOEFISIEN/<br>
                VOLUME
            </th>

            <th>
                ANGGARAN<br>
                (Rp)
            </th>

            <th>
                KOEFISIEN/<br>
                VOLUME
            </th>

            <th>
                ANGGARAN/<br>
                KEUANGAN
            </th>

            <th>
                OUTCOME/<br>
                OUTPUT
            </th>
        </tr>

        {{-- Nomor kolom --}}
        <tr>
            @for ($i = 1; $i <= 11; $i++)
                <th>{{ $i }}</th>
            @endfor
        </tr>
    </thead>

    <tbody>
        @forelse ($laporan['baris'] ?? [] as $baris)
            <tr>
                <td>{{ $baris['kode'] ?? '' }}</td>
                <td>{{ $baris['nama'] ?? '' }}</td>
                <td>{{ $baris['indikator'] ?? '' }}</td>
                <td>{{ $baris['target_anggaran'] ?? '' }}</td>
                <td>{{ $baris['target_volume'] ?? '' }}</td>
                <td>{{ $baris['realisasi_anggaran'] ?? '' }}</td>
                <td>{{ $baris['realisasi_volume'] ?? '' }}</td>
                <td>{{ $baris['satuan'] ?? '' }}</td>
                <td>{{ $baris['capaian_anggaran'] ?? '' }}</td>
                <td>{{ $baris['capaian_outcome'] ?? '' }}</td>
                <td>{{ $baris['rata_rata_capaian'] ?? '' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="11">Data laporan tidak tersedia.</td>
            </tr>
        @endforelse
    </tbody>

    <tfoot>
        <tr>
            <td colspan="11"></td>
        </tr>

        <tr>
            <td colspan="11">
                FAKTOR PENGHAMBAT KEBERHASILAN PENCAPAIAN KINERJA:
            </td>
        </tr>

        <tr>
            <td colspan="11">{{ $laporan['permasalahan'] ?? '' }}</td>
        </tr>

        <tr>
            <td colspan="11">
                UPAYA TINDAK LANJUT YANG TELAH DILAKUKAN PERANGKAT DAERAH:
            </td>
        </tr>

        <tr>
            <td colspan="11">{{ $laporan['upaya_tindak_lanjut'] ?? '' }}</td>
        </tr>

        <tr>
            <td colspan="11"></td>
        </tr>

        <tr>
            <td colspan="7"></td>
            <td colspan="4">
                Singaraja, ................................ {{ $laporan['tahun'] ?? '' }}
            </td>
        </tr>

        <tr>
            <td colspan="7"></td>
            <td colspan="4">
                Kepala Badan Kepegawaian dan Pengembangan SDM
            </td>
        </tr>

        <tr>
            <td colspan="7"></td>
            <td colspan="4"></td>
        </tr>

        <tr>
            <td colspan="7"></td>
            <td colspan="4"></td>
        </tr>

        <tr>
            <td colspan="7"></td>
            <td colspan="4">
                ...................................................
            </td>
        </tr>

        <tr>
            <td colspan="7"></td>
            <td colspan="4">
                NIP. ..............................................
            </td>
        </tr>
    </tfoot>
</table>