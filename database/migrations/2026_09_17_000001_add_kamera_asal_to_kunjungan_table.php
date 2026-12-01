<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('mysql_tamu')->table('kunjungan', function (Blueprint $table) {
            if (! Schema::connection('mysql_tamu')->hasColumn('kunjungan', 'kamera_asal')) {
                $table->string('kamera_asal', 20)->nullable()->after('catatan');
            }
        });
    }

    public function down(): void
    {
        Schema::connection('mysql_tamu')->table('kunjungan', function (Blueprint $table) {
            $table->dropColumn('kamera_asal');
        });
    }
};
