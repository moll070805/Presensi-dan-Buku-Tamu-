<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('presensi', function (Blueprint $table) {
            if (! Schema::hasColumn('presensi', 'catatan_masuk')) {
                $table->text('catatan_masuk')->nullable()->after('catatan');
            }
            if (! Schema::hasColumn('presensi', 'catatan_keluar')) {
                $table->text('catatan_keluar')->nullable()->after('catatan_masuk');
            }
        });

        DB::table('presensi')
            ->select('id', 'catatan')
            ->orderBy('id')
            ->chunkById(500, function ($rows) {
                foreach ($rows as $row) {
                    $catatan = trim((string) $row->catatan);
                    if ($catatan === '') {
                        continue;
                    }

                    $masuk = null;
                    $keluar = null;

                    if (str_contains($catatan, ';')) {
                        foreach (array_map('trim', explode(';', $catatan)) as $part) {
                            if ($part === '') {
                                continue;
                            }
                            if (str_starts_with($part, 'Pulang cepat')) {
                                $keluar = $keluar ? $keluar.'; '.$part : $part;
                            } else {
                                $masuk = $masuk ? $masuk.'; '.$part : $part;
                            }
                        }
                    } elseif (str_starts_with($catatan, 'Pulang cepat')) {
                        $keluar = $catatan;
                    } else {
                        $masuk = $catatan;
                    }

                    DB::table('presensi')->where('id', $row->id)->update([
                        'catatan_masuk' => $masuk,
                        'catatan_keluar' => $keluar,
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('presensi', function (Blueprint $table) {
            $table->dropColumn(['catatan_masuk', 'catatan_keluar']);
        });
    }
};
