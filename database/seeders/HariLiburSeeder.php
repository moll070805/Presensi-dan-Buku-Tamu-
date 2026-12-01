<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class HariLiburSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        \DB::table('hari_liburs')->insertOrIgnore([
            ['tanggal' => '2026-01-01', 'nama' => 'Tahun Baru', 'jenis' => 'nasional', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['tanggal' => '2026-02-10', 'nama' => 'Isra dan Mi\'raj', 'jenis' => 'nasional', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['tanggal' => '2026-02-17', 'nama' => 'Libur Nasional', 'jenis' => 'nasional', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['tanggal' => '2026-03-09', 'nama' => 'Hari Raya Nyepi', 'jenis' => 'nasional', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['tanggal' => '2026-03-10', 'nama' => 'Cuti Bersama Nyepi', 'jenis' => 'cuti_bersama', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['tanggal' => '2026-03-11', 'nama' => 'Cuti Bersama Nyepi', 'jenis' => 'cuti_bersama', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['tanggal' => '2026-03-31', 'nama' => 'Hari Raya Idul Fitri', 'jenis' => 'nasional', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['tanggal' => '2026-04-01', 'nama' => 'Hari Raya Idul Fitri', 'jenis' => 'nasional', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['tanggal' => '2026-04-02', 'nama' => 'Cuti Bersama Idul Fitri', 'jenis' => 'cuti_bersama', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['tanggal' => '2026-04-03', 'nama' => 'Cuti Bersama Idul Fitri', 'jenis' => 'cuti_bersama', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['tanggal' => '2026-04-09', 'nama' => 'Hari Raya Idul Adha', 'jenis' => 'nasional', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['tanggal' => '2026-04-28', 'nama' => 'Tahun Baru Hijriyah', 'jenis' => 'nasional', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['tanggal' => '2026-05-01', 'nama' => 'Hari Buruh', 'jenis' => 'nasional', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['tanggal' => '2026-05-14', 'nama' => 'Maulid Nabi Muhammad', 'jenis' => 'nasional', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['tanggal' => '2026-05-28', 'nama' => 'Hari Raya Waisak', 'jenis' => 'nasional', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['tanggal' => '2026-06-01', 'nama' => 'Hari Pancasila', 'jenis' => 'nasional', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['tanggal' => '2026-08-17', 'nama' => 'Hari Kemerdekaan', 'jenis' => 'nasional', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['tanggal' => '2026-09-16', 'nama' => 'Hari Olahraga Nasional', 'jenis' => 'nasional', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['tanggal' => '2026-12-25', 'nama' => 'Hari Raya Natal', 'jenis' => 'nasional', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['tanggal' => '2026-12-26', 'nama' => 'Cuti Bersama Natal', 'jenis' => 'cuti_bersama', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['tanggal' => '2026-12-31', 'nama' => 'Libur Akhir Tahun', 'jenis' => 'khusus_kantor', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
