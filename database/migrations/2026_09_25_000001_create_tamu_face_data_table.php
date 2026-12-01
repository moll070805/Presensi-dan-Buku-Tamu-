<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('mysql_tamu')->create('tamu_face_data', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tamu_id');
            $table->json('embedding');
            $table->string('foto_wajah', 255);
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->foreign('tamu_id')->references('id')->on('tamu')->onDelete('cascade');
            $table->index('tamu_id');
        });
    }

    public function down(): void
    {
        Schema::connection('mysql_tamu')->dropIfExists('tamu_face_data');
    }
};
