<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('mysql_tamu')->create('tamu', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nama', 100);
            $table->string('instansi', 100)->nullable();
            $table->string('no_telp', 20);
            $table->string('email', 100)->nullable();
            $table->timestamps();

            $table->index('no_telp');
        });
    }

    public function down(): void
    {
        Schema::connection('mysql_tamu')->dropIfExists('tamu');
    }
};
