<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }
        if (! Schema::hasTable('peserta_magang') || ! Schema::hasTable('users')) {
            return;
        }
        try {
            Schema::table('peserta_magang', function (Blueprint $table) {
                if (! Schema::hasColumn('peserta_magang', 'user_id')) {
                    $table->char('user_id', 36)->nullable()->unique();
                }
                if (! Schema::hasColumn('peserta_magang', 'employee_no')) {
                    $table->string('employee_no', 32)->nullable()->unique();
                }
                if (! Schema::hasColumn('peserta_magang', 'pembimbing_user_id') && env('ALIGN_ADD_PEMBIMBING', true)) {
                    $table->char('pembimbing_user_id', 36)->nullable();
                }
                if (! Schema::hasColumn('peserta_magang', 'tempat_lahir')) {
                    $table->string('tempat_lahir', 100)->nullable();
                }
                if (! Schema::hasColumn('peserta_magang', 'tanggal_lahir')) {
                    $table->date('tanggal_lahir')->nullable();
                }
                if (! Schema::hasColumn('peserta_magang', 'alamat')) {
                    $table->text('alamat')->nullable();
                }
                if (! Schema::hasColumn('peserta_magang', 'foto_profil')) {
                    $table->string('foto_profil', 255)->nullable();
                }
                if (! Schema::hasColumn('peserta_magang', 'foto_ktp')) {
                    $table->string('foto_ktp', 255)->nullable();
                }
                if (! Schema::hasColumn('peserta_magang', 'verified')) {
                    $table->boolean('verified')->default(false);
                }
            });
        } catch (Throwable $e) {
        }
        if (Schema::hasTable('peserta') && Schema::hasTable('peserta_magang')) {
            try {
                DB::statement("INSERT INTO peserta_magang
                    (nama, nik, nim, nama_lembaga, program_studi, bidang_magang, periode_mulai, periode_selesai,
                     jenis_kelamin, tempat_lahir, tanggal_lahir, alamat, foto_profil, foto_ktp, status, verified,
                     user_id, employee_no, pembimbing_user_id, created_at, updated_at)
                    SELECT nama_lengkap, nik, nim, universitas, jurusan, COALESCE(bidang, divisi),
                     tanggal_mulai, tanggal_selesai, 'L', tempat_lahir, tanggal_lahir, alamat,
                     foto_profil, foto_ktp,
                     CASE status WHEN 'ditolak' THEN 'nonaktif' ELSE status END,
                     verified, user_id, employee_no, pembimbing_id, created_at, updated_at
                    FROM peserta p
                    WHERE NOT EXISTS (SELECT 1 FROM peserta_magang m WHERE m.user_id = p.user_id)");
            } catch (Throwable $e) {
            }
        }
        if (Schema::hasTable('camera_absensi')) {
            try {
                if (DB::table('camera_absensi')->count() === 0) {
                    DB::table('camera_absensi')->insert([
                        'nama_camera' => 'Terminal Hikvision',
                        'jenis_camera' => 'hikvision',
                        'lokasi' => 'Pintu Masuk',
                        'device_identifier' => 'hik-terminal-01',
                        'ip_address' => env('HIK_ABSEN_RTSP_URL') ? parse_url((string) env('HIK_ABSEN_RTSP_URL'), PHP_URL_HOST) : null,
                        'status' => 'aktif',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            } catch (Throwable $e) {
            }
        }
    }

    public function down(): void {}
};
