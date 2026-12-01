<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('peserta_magang')) {
            return;
        }

        if (!Schema::hasColumn('peserta_magang', 'pembimbing_dinas_id')) {
            return;
        }

        try {
            DB::statement("
                UPDATE peserta_magang pm
                JOIN pegawai p ON pm.pembimbing_dinas_id = p.pegawai_id
                JOIN users u ON u.pegawai_id = p.pegawai_id
                SET pm.pembimbing_user_id = u.id
                WHERE pm.pembimbing_user_id IS NULL AND pm.pembimbing_dinas_id IS NOT NULL
            ");
        } catch (\Exception $e) {
        }

        try {
            Schema::table('peserta_magang', function (Blueprint $table) {
                $table->dropForeign('peserta_magang_ibfk_2');
            });
        } catch (\Exception $e) {
        }

        try {
            Schema::table('peserta_magang', function (Blueprint $table) {
                $table->dropColumn('pembimbing_dinas_id');
            });
        } catch (\Exception $e) {
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('peserta_magang', function (Blueprint $table) {
            $table->unsignedBigInteger('pembimbing_dinas_id')->nullable()->after('pembimbing_lembaga');
            $table->foreign('pembimbing_dinas_id')->references('pegawai_id')->on('pegawai')->nullOnDelete();
        });
    }
};
