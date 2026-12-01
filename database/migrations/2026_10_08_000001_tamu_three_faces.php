<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('mysql_tamu')->table('tamu', function (Blueprint $table) {
            if (! Schema::connection('mysql_tamu')->hasColumn('tamu', 'foto_wajah_kiri')) {
                $table->string('foto_wajah_kiri', 255)->nullable()->after('foto');
            }
            if (! Schema::connection('mysql_tamu')->hasColumn('tamu', 'foto_wajah_kanan')) {
                $table->string('foto_wajah_kanan', 255)->nullable()->after('foto_wajah_kiri');
            }
        });
        Schema::connection('mysql_tamu')->table('tamu_face_data', function (Blueprint $table) {
            if (! Schema::connection('mysql_tamu')->hasColumn('tamu_face_data', 'foto_wajah_kiri')) {
                $table->string('foto_wajah_kiri', 255)->nullable()->after('foto_wajah');
            }
            if (! Schema::connection('mysql_tamu')->hasColumn('tamu_face_data', 'foto_wajah_kanan')) {
                $table->string('foto_wajah_kanan', 255)->nullable()->after('foto_wajah_kiri');
            }
        });
    }

    public function down(): void
    {
        Schema::connection('mysql_tamu')->table('tamu_face_data', function (Blueprint $table) {
            $table->dropColumn(['foto_wajah_kanan', 'foto_wajah_kiri']);
        });
        Schema::connection('mysql_tamu')->table('tamu', function (Blueprint $table) {
            $table->dropColumn(['foto_wajah_kanan', 'foto_wajah_kiri']);
        });
    }
};
