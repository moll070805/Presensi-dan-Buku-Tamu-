<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom TIMESTAMP MySQL otomatis mendapat "ON UPDATE CURRENT_TIMESTAMP",
     * sehingga setiap UPDATE (mis. saat menaikkan attempts) ikut mengubah
     * expires_at menjadi waktu sekarang dan membuat OTP valid langsung kedaluwarsa.
     * Ubah ke DATETIME agar nilainya stabil.
     */
    public function up(): void
    {
        if (! Schema::hasTable('password_resets') || ! Schema::hasColumn('password_resets', 'expires_at')) {
            return;
        }

        Schema::table('password_resets', function (Blueprint $table) {
            $table->dateTime('expires_at')->change();
        });
    }

    public function down(): void
    {
        // Tidak dikembalikan ke TIMESTAMP agar bug tidak muncul lagi.
    }
};
