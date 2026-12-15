<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rekapitulasi Presensi Peserta Magang</title>
    <style>
        @page {
            size: Letter portrait;
            margin: 25px 25px 50px 25px;
            @bottom-right {
                content: "Report by Sistem Presensi Magang | Hal " counter(page) " dari " counter(pages);
                font-size: 8pt;
                color: #000080;
                font-style: italic;
                font-family: Arial, Helvetica, sans-serif;
            }
        }
        * { box-sizing: border-box; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10pt;
            font-style: normal;
            color: #000000;
            line-height: 1.3;
            margin: 0;
            padding: 0;
        }
        header {
            text-align: center;
            margin-bottom: 8px;
        }
        h1 {
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 0 0 4px 0;
            color: #000;
        }
        h2 {
            font-size: 11pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 2px 0 0 0;
            color: #000;
        }
        .periode-text {
            font-size: 11pt;
            font-weight: bold;
            color: #000;
            margin-top: 4px;
        }
        .identitas {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 10pt;
        }
        .identitas td {
            border: 0;
            padding: 2px 4px;
            vertical-align: top;
        }
        .identitas .label {
            font-weight: normal;
            width: 32%;
            text-align: left;
            color: #000;
            white-space: nowrap;
        }
        .identitas .colon {
            width: 3%;
            text-align: left;
            font-weight: normal;
            color: #000;
        }
        .identitas .value {
            width: 65%;
            color: #000;
        }
        .presensi-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 12px;
            font-size: 10pt;
        }
        .presensi-table th,
        .presensi-table td {
            border: 0.7px solid #000000;
            padding: 4px 3px;
            vertical-align: middle;
            font-style: normal;
        }
        .presensi-table th {
            background-color: #ffffff;
            font-weight: bold;
            text-align: center;
        }
        .presensi-table thead {
            display: table-header-group;
        }
        .presensi-table tr {
            page-break-inside: avoid;
        }
        .presensi-table tbody tr.hadir { background: #ffffff; }
        .presensi-table tbody tr.izin { background: #F8D5B5; }
        .presensi-table tbody tr.sakit { background: #F8D5B5; }
        .presensi-table tbody tr.alpa { background: #ffffff; }
        .presensi-table tbody tr.terlambat { background: #ffffff; }
        .presensi-table tbody tr.lain { background: #ffffff; }
        .presensi-table td:nth-child(1) { width: 5%; text-align: center; }
        .presensi-table td:nth-child(2) { width: 9%; text-align: center; }
        .presensi-table td:nth-child(3) { width: 15%; text-align: center; }
        .presensi-table td:nth-child(4) { width: 10%; text-align: center; }
        .presensi-table td:nth-child(5) { width: 10%; text-align: center; }
        .presensi-table td:nth-child(6) { width: 11%; text-align: center; }
        .presensi-table td:nth-child(7) { width: 40%; text-align: left; }
        .summary-block {
            page-break-inside: avoid;
            margin-top: 10px;
            font-size: 10pt;
        }
        .summary-table {
            width: 100%;
            border-collapse: collapse;
        }
        .summary-table td {
            border: 0;
            padding: 1px 4px;
            vertical-align: top;
            color: #000;
        }
        .summary-table .label {
            font-weight: normal;
            width: 35%;
            text-align: left;
        }
        .summary-table .colon {
            width: 3%;
            text-align: left;
        }
        .summary-table .value {
            width: 62%;
            text-align: left;
        }
        .summary-table .persen-row td {
            font-weight: bold;
        }
        .ttd-combined {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            page-break-inside: avoid;
        }
        .ttd-combined td {
            border: 0;
            padding: 0;
            vertical-align: top;
        }
        .ttd-pembimbing-col {
            width: 50%;
            text-align: center;
        }
        .ttd-kabid-col {
            text-align: center;
        }
        .ttd-ruang {
            height: 45px;
        }
        .ttd-jabatan {
            font-size: 10pt;
            color: #000;
        }
        .ttd-nama {
            font-size: 11pt;
            font-weight: bold;
            text-decoration: underline;
            color: #000;
        }
        .ttd-nip {
            font-size: 9pt;
            color: #000;
        }
        .no-data {
            text-align: center;
            padding: 20px;
            color: #000;
            font-size: 10pt;
        }
    </style>
</head>
<body>
    <header>
        <h1>REKAPITULASI PRESENSI PESERTA MAGANG / PKL</h1>
        <h2>DINAS KOMUNIKASI, INFORMATIKA DAN PERSANDIAN ACEH</h2>
        <h2>BIDANG TEKNOLOGI INFORMASI DAN KOMUNIKASI</h2>
        <p class="periode-text">PERIODE: {{ $start_date_display }} S.D. {{ $end_date_display }}</p>
    </header>

    @if (!$peserta || !$rows || count($rows) === 0)
        <div class="no-data">Data presensi peserta pada periode ini belum tersedia.</div>
    @else
        <table class="identitas">
            <tr>
                <td class="label">Nama Lengkap</td>
                <td class="colon">:</td>
                <td class="value">{{ $peserta->nama_lengkap ?: $peserta->nama ?: '-' }}</td>
            </tr>
            <tr>
                <td class="label">NIM / NISN</td>
                <td class="colon">:</td>
                <td class="value">{{ $peserta->nim ?: '-' }}</td>
            </tr>
            <tr>
                <td class="label">Asal Instansi / Kampus</td>
                <td class="colon">:</td>
                <td class="value">{{ $peserta->nama_lembaga ?: '-' }}</td>
            </tr>
            <tr>
                <td class="label">Program Studi / Jurusan</td>
                <td class="colon">:</td>
                <td class="value">{{ $peserta->program_studi ?: $peserta->bidang_magang ?: '-' }}</td>
            </tr>
            <tr>
                <td class="label">Periode Magang/PKL</td>
                <td class="colon">:</td>
                <td class="value">
                    {{ $peserta->periode_mulai ? \Illuminate\Support\Carbon::parse($peserta->periode_mulai)->locale('id')->isoFormat('D MMMM Y') : '-' }} s.d.
                    {{ $peserta->periode_selesai ? \Illuminate\Support\Carbon::parse($peserta->periode_selesai)->locale('id')->isoFormat('D MMMM Y') : '-' }}
                </td>
            </tr>
        </table>

        <table class="presensi-table">
            <thead>
                <tr>
                    <th>NO</th>
                    <th>HARI</th>
                    <th>TANGGAL</th>
                    <th>MASUK</th>
                    <th>PULANG</th>
                    <th>STATUS</th>
                    <th>KETERANGAN / AKTIVITAS SINGKAT</th>
                </tr>
            </thead>
            <tbody>
                @php $no = 0; @endphp
                @foreach ($rows as $row)
                    @php
                        $no++;
                        $catatan = (string)($row['catatan_masuk'] ?? $row['catatan'] ?? '');
                        $label_status = '-';
                        $nama_hari = \Carbon\Carbon::parse($row['tanggal'])->locale('id')->dayName;
                        $TanggalIndo = \Carbon\Carbon::parse($row['tanggal'])->locale('id')->isoFormat('D MMMM Y');
                        $Masuk = '-';
                        $Pulang = '-';
                        $Keterangan = '-';
                        $row_class = 'lain';
                        
                        if (str_starts_with($catatan, 'IZIN|')) {
                            $label_status = 'Izin';
                            $Keterangan = 'Izin';
                            $row_class = 'izin';
                        } elseif (str_starts_with($catatan, 'SAKIT|')) {
                            $label_status = 'Sakit';
                            $Keterangan = 'Sakit';
                            $row_class = 'sakit';
                        } elseif (str_starts_with($catatan, 'ALPA|')) {
                            $label_status = 'Alpa';
                            $Keterangan = 'Tanpa keterangan';
                            $row_class = 'alpa';
                        } elseif ($row['is_terlambat'] === true || $row['status'] === 'terlambat' || str_starts_with($catatan, 'Terlambat')) {
                            $label_status = 'Terlambat';
                            $Keterangan = 'Terlambat masuk';
                            $row_class = 'terlambat';
                        } elseif ($row['status'] === 'masuk' || $row['status'] === 'keluar') {
                            if (!is_null($row['waktu_in'])) {
                                $label_status = 'Hadir';
                                $Keterangan = 'Hadir tepat waktu';
                                $row_class = 'hadir';
                            }
                            if (!is_null($row['waktu_in'])) {
                                $Masuk = \Carbon\Carbon::parse($row['waktu_in'])->setTimezone('Asia/Jakarta')->format('H:i');
                            }
                            if (!is_null($row['waktu_out'])) {
                                $Pulang = \Carbon\Carbon::parse($row['waktu_out'])->setTimezone('Asia/Jakarta')->format('H:i');
                            }
                        }
                    @endphp
                    <tr class="{{ $row_class }}">
                        <td>{{ $no }}</td>
                        <td>{{ $nama_hari }}</td>
                        <td>{{ $TanggalIndo }}</td>
                        <td>{{ $Masuk }}</td>
                        <td>{{ $Pulang }}</td>
                        <td>{{ $label_status !== '-' ? $label_status : '-' }}</td>
                        <td>{{ $Keterangan === '-' ? '-' : htmlspecialchars($Keterangan) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="summary-block">
            <table class="summary-table">
                <tr>
                    <td class="label">Hari Kerja Efektif</td>
                    <td class="colon">:</td>
                    <td class="value">{{ $hariKerjaEfektif }} Hari</td>
                </tr>
                <tr>
                    <td class="label">Hadir</td>
                    <td class="colon">:</td>
                    <td class="value">{{ $summary['hadir'] ?? 0 }} Hari</td>
                </tr>
                <tr>
                    <td class="label">Sakit</td>
                    <td class="colon">:</td>
                    <td class="value">{{ $summary['sakit'] ?? 0 }} Hari</td>
                </tr>
                <tr>
                    <td class="label">Izin</td>
                    <td class="colon">:</td>
                    <td class="value">{{ $summary['izin'] ?? 0 }} Hari</td>
                </tr>
                <tr>
                    <td class="label">Tanpa Keterangan</td>
                    <td class="colon">:</td>
                    <td class="value">{{ $summary['alpa'] ?? 0 }} Hari</td>
                </tr>
                <tr class="persen-row">
                    <td class="label">Persentase Kehadiran</td>
                    <td class="colon">:</td>
                    <td class="value">{{ $persenKehadiran }}%</td>
                </tr>
            </table>
        </div>

        <table class="ttd-combined">
            <tr>
                <td style="width: 50%;"></td>
                <td class="ttd-pembimbing-col">
                    Banda Aceh, {{ $end_date_display }}<br>
                    Pembimbing Lapangan,<br><br>
                    <div class="ttd-ruang"></div>
                    <span class="ttd-nama">{{ $pembimbing_nama }}</span><br>
                    <span class="ttd-nip">NIP. {{ $pembimbing_nip }}</span>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="ttd-kabid-col" style="padding-top: 15px;">
                    Mengetahui dan menyetujui,<br>
                    Kepala Bidang Teknologi Informasi<br>
                    dan Komunikasi<br><br>
                    <div class="ttd-ruang"></div>
                    <span class="ttd-nama">{{ $kepalaBidang_nama }}</span><br>
                    <span class="ttd-nip">NIP. {{ $kepalaBidang_nip }}</span>
                </td>
            </tr>
        </table>
    @endif
</body>
</html>