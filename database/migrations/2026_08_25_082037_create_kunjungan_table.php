<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('mysql_tamu')->create('kunjungan', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tamu_id');
            $table->uuid('user_id')->nullable();
            $table->text('tujuan');
            $table->string('bertemu', 100)->nullable();
            $table->timestamp('waktu_in');
            $table->timestamp('waktu_out')->nullable();
            $table->text('catatan')->nullable();
            $table->string('kamera_asal', 20)->nullable();
            $table->timestamps();

            $table->foreign('tamu_id')->references('id')->on('tamu')->onDelete('cascade');
            $table->index(['tamu_id', 'waktu_in']);
        });
    }

    public function down(): void
    {
        Schema::connection('mysql_tamu')->dropIfExists('kunjungan');
    }
};
