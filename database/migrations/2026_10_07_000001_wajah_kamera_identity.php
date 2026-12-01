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

        Schema::table('pegawai', function (Blueprint $table) {
            if (! Schema::hasColumn('pegawai', 'employee_no')) {
                $table->string('employee_no', 32)->nullable()->unique()->after('nip');
            }
        });

        Schema::table('identitas_hikvision', function (Blueprint $table) {
            if (! Schema::hasColumn('identitas_hikvision', 'pegawai_id')) {
                $table->unsignedBigInteger('pegawai_id')->nullable()->after('tamu_id');
            }
        });
        try {
            DB::statement("ALTER TABLE identitas_hikvision MODIFY jenis_identitas ENUM('peserta','tamu','pegawai') NOT NULL");
        } catch (Throwable $e) {
        }
        try {
            if (Schema::hasColumn('identitas_hikvision', 'pegawai_id')) {
                $sm = Schema::getConnection()->getDoctrineSchemaManager();
                $indexes = array_map('strtolower', array_keys($sm->listTableIndexes('identitas_hikvision')));
                if (! in_array('identitas_hikvision_pegawai_id_foreign', $indexes)) {
                    Schema::table('identitas_hikvision', function (Blueprint $table) {
                        $table->foreign('pegawai_id')->references('pegawai_id')->on('pegawai')->nullOnDelete();
                    });
                }
            }
        } catch (Throwable $e) {
        }

        Schema::table('hikvision_events', function (Blueprint $table) {
            if (! Schema::hasColumn('hikvision_events', 'wajah_id')) {
                $table->unsignedBigInteger('wajah_id')->nullable()->after('employee_no');
            }
            if (! Schema::hasColumn('hikvision_events', 'peserta_id')) {
                $table->unsignedBigInteger('peserta_id')->nullable()->after('wajah_id');
            }
            if (! Schema::hasColumn('hikvision_events', 'tamu_id')) {
                $table->char('tamu_id', 36)->nullable()->after('peserta_id');
            }
            if (! Schema::hasColumn('hikvision_events', 'pegawai_id')) {
                $table->unsignedBigInteger('pegawai_id')->nullable()->after('tamu_id');
            }
        });
        try {
            DB::statement("ALTER TABLE hikvision_events MODIFY result ENUM('menunggu','presensi','tamu','tidak_dikenal','gagal','pegawai') NOT NULL DEFAULT 'menunggu'");
        } catch (Throwable $e) {
        }

        Schema::table('presensi', function (Blueprint $table) {
            if (! Schema::hasColumn('presensi', 'camera_id')) {
                $table->unsignedBigInteger('camera_id')->nullable()->after('peserta_id');
            }
            if (! Schema::hasColumn('presensi', 'wajah_id')) {
                $table->unsignedBigInteger('wajah_id')->nullable()->after('camera_id');
            }
            if (! Schema::hasColumn('presensi', 'hik_event_id')) {
                $table->unsignedBigInteger('hik_event_id')->nullable()->after('wajah_id');
            }
        });

        Schema::connection('mysql_tamu')->table('kunjungan', function (Blueprint $table) {
            if (! Schema::connection('mysql_tamu')->hasColumn('kunjungan', 'camera_id')) {
                $table->unsignedBigInteger('camera_id')->nullable()->after('tamu_id');
            }
            if (! Schema::connection('mysql_tamu')->hasColumn('kunjungan', 'face_data_id')) {
                $table->char('face_data_id', 36)->nullable()->after('camera_id');
            }
        });
    }

    public function down(): void {}
};
