<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE presensi MODIFY status ENUM('masuk','keluar','terlambat','IZIN','SAKIT','ALPA') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE presensi MODIFY status ENUM('masuk','keluar','terlambat') NOT NULL");
    }
};
