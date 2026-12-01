<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Nomor urut tampilan (no_urut) untuk tabel bertipe UUID, supaya baris punya
 * angka 1,2,3 yang stabil tanpa mengubah primary key maupun relasi.
 */
return new class extends Migration
{
    private const TARGETS = [
        ['connection' => 'mysql', 'table' => 'users'],
        ['connection' => 'mysql', 'table' => 'presensi'],
        ['connection' => 'mysql_tamu', 'table' => 'tamu'],
        ['connection' => 'mysql_tamu', 'table' => 'kunjungan'],
        ['connection' => 'mysql_tamu', 'table' => 'tamu_face_data'],
        ['connection' => 'mysql_tamu', 'table' => 'tamu_operators'],
    ];

    public function up(): void
    {
        foreach (self::TARGETS as $target) {
            $connection = $target['connection'];
            $table = $target['table'];

            if (! Schema::connection($connection)->hasTable($table)) {
                continue;
            }

            if (Schema::connection($connection)->hasColumn($table, 'no_urut')) {
                continue;
            }

            Schema::connection($connection)->table($table, function (Blueprint $blueprint) {
                $blueprint->unsignedBigInteger('no_urut')->nullable();
                $blueprint->index('no_urut');
            });

            $this->isiNomorUrut($connection, $table);
        }
    }

    public function down(): void
    {
        foreach (self::TARGETS as $target) {
            $connection = $target['connection'];
            $table = $target['table'];

            if (! Schema::connection($connection)->hasTable($table)) {
                continue;
            }

            if (! Schema::connection($connection)->hasColumn($table, 'no_urut')) {
                continue;
            }

            Schema::connection($connection)->table($table, function (Blueprint $blueprint) use ($table) {
                $blueprint->dropIndex($table.'_no_urut_index');
                $blueprint->dropColumn('no_urut');
            });
        }
    }

    private function isiNomorUrut(string $connection, string $table): void
    {
        $query = DB::connection($connection)->table($table);

        if (Schema::connection($connection)->hasColumn($table, 'created_at')) {
            $query->orderBy('created_at');
        }

        $urut = 0;

        $query->orderBy('id')->pluck('id')->each(function ($id) use ($connection, $table, &$urut) {
            $urut++;

            DB::connection($connection)->table($table)->where('id', $id)->update(['no_urut' => $urut]);
        });
    }
};
