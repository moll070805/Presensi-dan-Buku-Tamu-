<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Hadir Peserta Magang</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 15mm 15mm 15mm 15mm;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Arial', 'Helvetica', sans-serif;
            font-size: 9pt;
            color: #000;
            margin: 0;
            background: #fff;
        }
        /* Kop Surat - tabel 3 kolom tanpa border */
        .kop-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 3mm;
        }
        .kop-table td {
            border: 0;
            vertical-align: middle;
            padding: 0;
        }
        .kop-logo-col {
            width: 15%;
            text-align: left;
        }
        .kop-text-col {
            width: 70%;
            text-align: center;
        }
        .kop-balance-col {
            width: 15%;
        }
        .kop-pemerintah {
            font-size: 14pt;
            font-weight: bold;
            color: #000;
            margin: 0;
            text-transform: uppercase;
        }
        .kop-dinas {
            font-size: 12pt;
            font-weight: bold;
            color: #000;
            line-height: 1.4;
            margin: 0;
            text-transform: uppercase;
        }
        .garis-tebal {
            border: 0;
            border-top: 2pt solid #000;
            margin: 0;
        }
        .garis-tipis {
            border: 0;
            border-top: 0.5pt solid #000;
            margin: 0;
        }
        /* Judul */
        .judul {
            text-align: center;
            margin: 4mm 0 0 0;
        }
        .judul h1 {
            font-size: 12pt;
            font-weight: bold;
            color: #000;
            margin: 0 0 1mm 0;
            text-transform: uppercase;
        }
        .judul .sub {
            font-size: 12pt;
            font-weight: bold;
            color: #000;
            margin: 0 0 1mm 0;
            text-transform: uppercase;
        }
        .judul .periode {
            font-size: 12pt;
            font-weight: bold;
            color: #000;
            margin: 0;
            text-transform: uppercase;
        }
        /* Identitas Peserta - tabel tanpa border */
        .identitas {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8mm;
            font-size: 9pt;
        }
        .identitas td {
            border: 0;
            padding: 1.5mm 2mm;
            vertical-align: top;
        }
        .identitas td.label {
            font-weight: normal;
            width: 40mm;
            text-align: left;
            color: #000;
        }
        .identitas td.colon {
            width: 4mm;
            text-align: left;
            font-weight: normal;
            color: #000;
        }
        .identitas td.val {
            width: auto;
            color: #000;
        }
        /* Tabel Daftar Hadir */
        table.laporan {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5mm;
            font-size: 9pt;
        }
        table.laporan th {
            font-weight: bold;
            text-align: center;
            padding: 2mm 1mm;
            border-bottom: 0.5pt solid #000;
            color: #000;
            font-size: 9pt;
        }
        table.laporan td {
            border-bottom: 0.5pt solid #000;
            padding: 1.5mm 1mm;
            vertical-align: top;
            color: #000;
        }
        table.laporan tr { page-break-inside: avoid; }
        table.laporan tbody tr:last-child td {
            border-bottom: 0;
        }
        /* Rekapitulasi - teks sederhana */
        .ringkasan {
            margin-top: 5mm;
            font-size: 9pt;
        }
        .ringkasan table {
            border-collapse: collapse;
        }
        .ringkasan td {
            border: 0;
            padding: 1mm 2mm;
            vertical-align: top;
            color: #000;
        }
        .ringkasan td.label {
            font-weight: bold;
            width: 40mm;
            text-align: left;
        }
        .ringkasan td.colon {
            width: 4mm;
            text-align: left;
            font-weight: bold;
        }
        .ringkasan td.val {
            width: auto;
        }
        /* Tanda Tangan */
        .ttd {
            width: 100%;
            margin-top: 8mm;
            page-break-inside: avoid;
        }
        .ttd-table {
            width: 100%;
            border-collapse: collapse;
        }
        .ttd-table td {
            border: 0;
            vertical-align: top;
            padding: 0 6mm;
            text-align: center;
        }
        .ttd-col {
            width: 50%;
        }
        .ttd-jabatan {
            font-size: 9pt;
            color: #000;
        }
        .ttd-ruang {
            height: 12mm;
        }
        .ttd-nama {
            font-size: 9pt;
            font-weight: bold;
            color: #000;
            text-decoration: underline;
        }
        .ttd-nip {
            font-size: 8pt;
            color: #000;
        }
        .ttd-tanggal {
            text-align: right;
            font-size: 9pt;
            color: #000;
            margin-top: 2mm;
        }
        /* Footer */
        .footer {
            text-align: center;
            font-size: 8pt;
            color: #000;
            margin-top: 6mm;
        }
        .no-data {
            text-align: center;
            padding: 20px;
            color: #000;
            font-size: 9pt;
        }
    </style>
</head>
<body>
    @php
        $logoSetting = \Schema::hasTable('settings') ? \App\Models\Setting::where('key', 'app.logo')->first() : null;
        $logoPath = $logoSetting ? storage_path('app/public/' . $logoSetting->value) : null;
        $bulanIndo = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $bulanNama = $bulanIndo[$bulan ?? date('n')] ?? date('F');
        $tanggalCetakIndo = \Carbon\Carbon::now('Asia/Jakarta')->format('d') . ' ' . $bulanIndo[\Carbon\Carbon::now('Asia/Jakarta')->month] . ' ' . \Carbon\Carbon::now('Asia/Jakarta')->format('Y');
    @endphp

    <!-- Kop Surat -->
    <table class="kop-table">
        <tr>
            <td class="kop-logo-col">
                @if ($logoPath && file_exists($logoPath))
                    <img src="{{ $logoPath }}" alt="Logo Pemerintah Aceh" style="width:24mm; height:auto;">
                @else
                    <div style="width:24mm;height:24mm;background:#000;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:bold;font-size:12pt;">DA</div>
                @endif
            </td>
            <td class="kop-text-col">
                <div class="kop-pemerintah">PEMERINTAH ACEH</div>
                <div class="kop-dinas">DINAS KOMUNIKASI, INFORMATIKA DAN PERSANDIAN ACEH</div>
            </td>
            <td class="kop-balance-col"></td>
        </tr>
    </table>
    <hr class="garis-tebal">
    <hr class="garis-tipis">

    <!-- Judul -->
    <div class="judul">
        <h1>Daftar Hadir</h1>
        <p class="sub">Peserta Magang Bidang {{ strtoupper($peserta->bidang_magang ?? '-') }}</p>
        <p class="periode">{{ strtoupper($bulanNama) }} {{ $tahun }}</p>
    </div>

    @if (!$peserta || !$rows || count($rows) === 0)
        <div class="no-data">Data presensi peserta pada periode ini belum tersedia.</div>
    @else
        @php
            $pembimbingNama = $peserta->pembimbing ? ($peserta->pembimbing->nama_lengkap ?: $peserta->pembimbing->username) : 'Belum ditetapkan';
            $pembimbingNip = $peserta->pembimbing && $peserta->pembimbing->pegawai ? ($peserta->pembimbing->pegawai->nip ?: '-') : '-';
        @endphp
        <!-- Identitas Peserta -->
        <table class="identitas">
            <tr>
                <td class="label">Nama Peserta</td>
                <td class="colon">:</td>
                <td class="val">{{ $peserta->nama_lengkap ?: $peserta->nama }}</td>
            </tr>
            <tr>
                <td class="label">NIM/NISN</td>
                <td class="colon">:</td>
                <td class="val">{{ $peserta->nim }}</td>
            </tr>
            <tr>
                <td class="label">Lembaga Pendidikan</td>
                <td class="colon">:</td>
                <td class="val">{{ $peserta->nama_lembaga }}</td>
            </tr>
            <tr>
                <td class="label">Jurusan</td>
                <td class="colon">:</td>
                <td class="val">{{ $peserta->program_studi ?: $peserta->jurusan }}</td>
            </tr>
            <tr>
                <td class="label">Pembimbing</td>
                <td class="colon">:</td>
                <td class="val">{{ $pembimbingNama }}</td>
            </tr>
            <tr>
                <td class="label">Periode</td>
                <td class="colon">:</td>
                <td class="val">{{ \Carbon\Carbon::parse($peserta->periode_mulai)->locale('id')->isoFormat('D MMMM Y') }} s.d {{ \Carbon\Carbon::parse($peserta->periode_selesai)->locale('id')->isoFormat('D MMMM Y') }}</td>
            </tr>
        </table>

        <!-- Tabel Daftar Hadir -->
        <table class="laporan">
            <thead>
                <tr>
                    <th style="width:5%">No</th>
                    <th style="width:20%">Nama</th>
                    <th style="width:14%">Tanggal</th>
                    <th style="width:10%">Masuk</th>
                    <th style="width:10%">Keluar</th>
                    <th style="width:15%">Status</th>
                    <th style="width:26%">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @php $no = 0; @endphp
                @foreach ($rows as $row)
                    @php $no++; @endphp
                    @php
                        $label = '-';
                        $ket = '-';
                        $ctm = (string)($row['catatan_masuk'] ?? '');
                        if (str_starts_with($ctm, 'IZIN|')) { $label = 'Izin'; $ket = 'Izin'; }
                        elseif (str_starts_with($ctm, 'SAKIT|')) { $label = 'Sakit'; $ket = 'Sakit'; }
                        elseif (str_starts_with($ctm, 'ALPA|')) { $label = 'Alpa'; $ket = 'Tidak hadir tanpa keterangan'; }
                        elseif ($row['is_terlambat'] === true || $row['status'] === 'terlambat' || str_starts_with($ctm, 'Terlambat')) { $label = 'Terlambat'; $ket = 'Terlambat masuk'; }
                        elseif ($row['status'] === 'masuk' || $row['status'] === 'keluar') {
                            if (is_null($row['waktu_out'])) { $label = 'Belum Check-out'; $ket = 'Belum melakukan check-out'; }
                            else { $label = 'Hadir'; $ket = 'Hadir tepat waktu'; }
                        }
                    @endphp
                    <tr>
                        <td style="text-align:center">{{ $no }}</td>
                        <td>{{ $peserta->nama_lengkap ?: $peserta->nama }}</td>
                        <td style="text-align:center">{{ \Carbon\Carbon::parse($row['tanggal'])->format('d/m/Y') }}</td>
                        <td style="text-align:center">{{ !empty($row['waktu_in']) ? \Carbon\Carbon::parse($row['waktu_in'])->setTimezone('Asia/Jakarta')->format('H:i') : '-' }}</td>
                        <td style="text-align:center">{{ !empty($row['waktu_out']) ? \Carbon\Carbon::parse($row['waktu_out'])->setTimezone('Asia/Jakarta')->format('H:i') : '-' }}</td>
                        <td style="text-align:center">{{ $label }}</td>
                        <td>{{ $ket }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <!-- Rekapitulasi -->
        <table class="ringkasan">
            <tr>
                <td class="label">Jumlah Kehadiran</td>
                <td class="colon">:</td>
                <td class="val">{{ $summary['hadir'] ?? 0 }}</td>
            </tr>
            <tr>
                <td class="label">Sakit</td>
                <td class="colon">:</td>
                <td class="val">{{ $summary['sakit'] ?? 0 }}</td>
            </tr>
            <tr>
                <td class="label">Izin</td>
                <td class="colon">:</td>
                <td class="val">{{ $summary['izin'] ?? 0 }}</td>
            </tr>
            <tr>
                <td class="label">Alpa</td>
                <td class="colon">:</td>
                <td class="val">{{ $summary['alpa'] ?? 0 }}</td>
            </tr>
        </table>

        <!-- Tanda Tangan -->
        <table class="ttd-table">
            <tr>
                <td class="ttd-col">
                    <div class="ttd-jabatan">Mengetahui dan Menyetujui,<br>Kepala Bidang</div>
                    <div class="ttd-ruang"></div>
                    <div class="ttd-nama">Fesrianevalda, ST,M.Cs</div>
                    <div class="ttd-nip">NIP. 198302172006041004</div>
                </td>
                <td class="ttd-col">
                    <div class="ttd-jabatan">{{ $tanggalCetakIndo }}<br>Pembimbing Peserta Magang,</div>
                    <div class="ttd-ruang"></div>
                    <div class="ttd-nama">{{ $pembimbingNama }}</div>
                    <div class="ttd-nip">NIP. {{ $pembimbingNip }}</div>
                </td>
            </tr>
        </table>

        <div class="footer">
            Dokumen laporan presensi peserta magang
        </div>
    @endif
</body>
</html>
