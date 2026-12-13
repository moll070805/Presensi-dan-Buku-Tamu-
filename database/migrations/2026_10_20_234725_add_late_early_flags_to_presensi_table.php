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
            if (! Schema::hasColumn('presensi', 'is_terlambat')) {
                $table->boolean('is_terlambat')->default(false)->after('status');
            }
            if (! Schema::hasColumn('presensi', 'terlambat_menit')) {
                $table->unsignedInteger('terlambat_menit')->nullable()->after('is_terlambat');
            }
            if (! Schema::hasColumn('presensi', 'is_pulang_cepat')) {
                $table->boolean('is_pulang_cepat')->default(false)->after('terlambat_menit');
            }
            if (! Schema::hasColumn('presensi', 'pulang_cepat_menit')) {
                $table->unsignedInteger('pulang_cepat_menit')->nullable()->after('is_pulang_cepat');
            }
        });

        $this->backfill();
    }

    public function down(): void
    {
        Schema::table('presensi', function (Blueprint $table) {
            $table->dropColumn(['is_terlambat', 'terlambat_menit', 'is_pulang_cepat', 'pulang_cepat_menit']);
        });
    }

    protected function backfill(): void
    {
        DB::table('presensi')
            ->select('id', 'status', 'catatan')
            ->orderBy('id')
            ->chunkById(500, function ($rows) {
                foreach ($rows as $row) {
                    $catatan = (string) $row->catatan;
                    $data = [];

                    if ($row->status === 'terlambat' || str_starts_with($catatan, 'Terlambat')) {
                        $data['is_terlambat'] = true;
                        $data['terlambat_menit'] = $this->parseDurasi($catatan, 'Terlambat');
                    }

                    if (str_contains($catatan, 'Pulang cepat')) {
                        $data['is_pulang_cepat'] = true;
                        $data['pulang_cepat_menit'] = $this->parseDurasi($catatan, 'Pulang cepat');
                    }

                    if ($data) {
                        DB::table('presensi')->where('id', $row->id)->update($data);
                    }
                }
            });
    }

    protected function parseDurasi(string $catatan, string $label): ?int
    {
        $pattern = '/'.preg_quote($label, '/').'\s*(?:\(([^)]+)\)|\s+(.+?))(?:;|$)/u';
        if (! preg_match($pattern, $catatan, $m)) {
            return null;
        }

        $text = trim($m[1] !== '' ? $m[1] : ($m[2] ?? ''));
        $jam = 0;
        $menit = 0;

        if (preg_match('/(\d+)\s*jam/i', $text, $jm)) {
            $jam = (int) $jm[1];
        }
        if (preg_match('/(\d+)\s*menit/i', $text, $mm)) {
            $menit = (int) $mm[1];
        }
        if (! $jam && ! $menit && preg_match('/^(\d+)$/', $text, $only)) {
            $menit = (int) $only[1];
        }

        return ($jam * 60) + $menit;
    }
};
