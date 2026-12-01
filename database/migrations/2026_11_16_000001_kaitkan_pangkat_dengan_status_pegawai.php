<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pangkat/golongan dikaitkan ke status pegawai supaya dropdown pada formulir pegawai
 * hanya menampilkan pangkat milik status yang sedang dipilih (PNS atau PPPK).
 *
 * Kolom yang masih null berarti pangkat itu berlaku untuk semua status.
 * Tiga baris lama (III/a, III/b, IV/a) dipindah ke PNS karena isinya ruang PNS.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('pangkat_golongan', 'status_pegawai_id')) {
            Schema::table('pangkat_golongan', function (Blueprint $table) {
                $table->unsignedInteger('status_pegawai_id')->nullable()->after('nama_pangkat');
            });
        }

        $this->tambahKunciAsing();

        $pns = DB::table('status_pegawai')->where('nama_status', 'PNS')->value('status_pegawai_id');
        if ($pns) {
            DB::table('pangkat_golongan')->whereNull('status_pegawai_id')->update(['status_pegawai_id' => $pns]);
        }
    }

    public function down(): void
    {
        $this->hapusKunciAsing();

        if (Schema::hasColumn('pangkat_golongan', 'status_pegawai_id')) {
            Schema::table('pangkat_golongan', function (Blueprint $table) {
                $table->dropColumn('status_pegawai_id');
            });
        }
    }

    private function punyaKunciAsing(): bool
    {
        $baris = DB::select(
            'SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL',
            ['pangkat_golongan', 'status_pegawai_id']
        );

        return count($baris) > 0;
    }

    private function tambahKunciAsing(): void
    {
        // SQLite tidak mengenal ADD CONSTRAINT dan dipakai phpunit.
        if (DB::connection()->getDriverName() !== 'mysql' || $this->punyaKunciAsing()) {
            return;
        }

        DB::statement('ALTER TABLE pangkat_golongan
            ADD CONSTRAINT fk_pangkat_golongan_status_pegawai
            FOREIGN KEY (status_pegawai_id) REFERENCES status_pegawai (status_pegawai_id)
            ON DELETE SET NULL');
    }

    private function hapusKunciAsing(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql' || ! $this->punyaKunciAsing()) {
            return;
        }

        DB::statement('ALTER TABLE pangkat_golongan DROP FOREIGN KEY fk_pangkat_golongan_status_pegawai');
    }
};
