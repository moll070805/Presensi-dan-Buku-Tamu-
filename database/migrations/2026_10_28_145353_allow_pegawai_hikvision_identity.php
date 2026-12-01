<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        try {
            DB::statement('ALTER TABLE identitas_hikvision DROP CONSTRAINT chk_hikvision_subjek');
        } catch (\Exception $e) {
        }
        DB::statement("ALTER TABLE identitas_hikvision ADD CONSTRAINT chk_hikvision_subjek CHECK ((jenis_identitas = 'peserta' AND peserta_id IS NOT NULL AND tamu_id IS NULL AND pegawai_id IS NULL) OR (jenis_identitas = 'tamu' AND tamu_id IS NOT NULL AND peserta_id IS NULL AND pegawai_id IS NULL) OR (jenis_identitas = 'pegawai' AND pegawai_id IS NOT NULL AND peserta_id IS NULL AND tamu_id IS NULL))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('ALTER TABLE identitas_hikvision DROP CONSTRAINT chk_hikvision_subjek');
        DB::statement("ALTER TABLE identitas_hikvision ADD CONSTRAINT chk_hikvision_subjek CHECK ((jenis_identitas = 'peserta' AND peserta_id IS NOT NULL AND tamu_id IS NULL) OR (jenis_identitas = 'tamu' AND tamu_id IS NOT NULL AND peserta_id IS NULL))");
    }
};
