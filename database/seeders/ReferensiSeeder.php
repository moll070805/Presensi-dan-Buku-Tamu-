<?php

namespace Database\Seeders;

use App\Models\Agama;
use App\Models\Jabatan;
use App\Models\PangkatGolongan;
use App\Models\Pegawai;
use App\Models\StatusPegawai;
use App\Models\UnitOrganisasi;
use Illuminate\Database\Seeder;

class ReferensiSeeder extends Seeder
{
    public function run(): void
    {
        $agamas = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'];
        foreach ($agamas as $nama) {
            Agama::firstOrCreate(['nama_agama' => $nama]);
        }

        $jabatans = ['Kepala Bidang', 'Pembimbing Magang', 'Staff'];
        foreach ($jabatans as $nama) {
            Jabatan::firstOrCreate(['nama_jabatan' => $nama]);
        }

        $units = ['Bidang Magang', 'Sekretariat'];
        foreach ($units as $nama) {
            UnitOrganisasi::firstOrCreate(['nama_unit' => $nama]);
        }

        $statuses = ['PNS', 'PPPK', 'Honorer'];
        foreach ($statuses as $nama) {
            StatusPegawai::firstOrCreate(['nama_status' => $nama]);
        }

        // Daftar pangkat per status pegawai. Honorer sengaja tidak punya pangkat.
        $pangkatPerStatus = [
            'PNS' => [
                'I/a', 'I/b', 'I/c', 'I/d',
                'II/a', 'II/b', 'II/c', 'II/d',
                'III/a', 'III/b', 'III/c', 'III/d',
                'IV/a', 'IV/b', 'IV/c', 'IV/d', 'IV/e',
            ],
            // PPPK tidak punya pangkat; yang ada golongan I sampai XVII
            // (Perpres 98/2020 tentang Gaji dan Tunjangan PPPK).
            'PPPK' => array_map(
                fn (int $n) => 'Golongan '.self::romawi($n),
                range(1, 17)
            ),
        ];

        foreach ($pangkatPerStatus as $namaStatus => $daftarPangkat) {
            $statusId = StatusPegawai::firstOrCreate(['nama_status' => $namaStatus])->status_pegawai_id;
            foreach ($daftarPangkat as $nama) {
                PangkatGolongan::updateOrCreate(
                    ['nama_pangkat' => $nama],
                    ['status_pegawai_id' => $statusId]
                );
            }
        }

        $islam = Agama::where('nama_agama', 'Islam')->first();
        $jab = Jabatan::where('nama_jabatan', 'Pembimbing Magang')->first();
        $unit = UnitOrganisasi::first();
        $st = StatusPegawai::where('nama_status', 'PNS')->first();
        Pegawai::firstOrCreate(
            ['nip' => '198001012010011001'],
            [
                'nama' => 'Pembimbing Dinas',
                'email' => 'pembimbing.dinas@example.com',
                'phone' => '081200000001',
                'agama_id' => $islam?->agama_id,
                'jenis_kelamin' => 'Laki-laki',
                'jabatan_id' => $jab?->jabatan_id,
                'unit_organisasi_id' => $unit?->unit_organisasi_id,
                'status_pegawai_id' => $st?->status_pegawai_id,
            ]
        );
    }

    private static function romawi(int $angka): string
    {
        $simbol = [1000 => 'M', 900 => 'CM', 500 => 'D', 400 => 'CD', 100 => 'C', 90 => 'XC',
            50 => 'L', 40 => 'XL', 10 => 'X', 9 => 'IX', 5 => 'V', 4 => 'IV', 1 => 'I'];

        $hasil = '';
        foreach ($simbol as $nilai => $huruf) {
            while ($angka >= $nilai) {
                $hasil .= $huruf;
                $angka -= $nilai;
            }
        }

        return $hasil;
    }
}
