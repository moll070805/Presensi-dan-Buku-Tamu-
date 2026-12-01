<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('mysql_tamu')->table('tamu_operators', function (Blueprint $table) {
            $table->string('no_telp', 20)->nullable()->after('email');
        });
    }

    public function down(): void
    {
        Schema::connection('mysql_tamu')->table('tamu_operators', function (Blueprint $table) {
            $table->dropColumn('no_telp');
        });
    }
};
