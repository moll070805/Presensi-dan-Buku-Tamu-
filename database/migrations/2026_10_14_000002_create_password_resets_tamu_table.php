<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('mysql_tamu')->create('password_resets_tamu', function (Blueprint $table) {
            $table->string('identity')->index();
            $table->string('otp', 6);
            $table->string('token')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::connection('mysql_tamu')->dropIfExists('password_resets_tamu');
    }
};
