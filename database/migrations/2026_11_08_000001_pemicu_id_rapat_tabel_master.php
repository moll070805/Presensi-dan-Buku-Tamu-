<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Pemicu BEFORE INSERT pada tabel master db_absensi supaya primary key integer
 * memakai ulang nomor terkecil yang kosong: ID 3 dihapus -> data berikutnya
 * menjadi ID 3, bukan melompat ke nomor baru.
 *
 * Tabel yang ditulis otomatis oleh terminal wajah (presensi, capture_wajah_absensi,
 * hikvision_events, login_log) dan tabel internal Laravel (migrations) sengaja tidak
 * disentuh agar insert presensi tidak pernah gagal karena rebutan nomor.
 *
 * Tidak ada kode aplikasi yang diubah. down() menghapus seluruh pemicunya.
 */
return new class extends Migration
{
    private const CONNECTION = 'mysql';

    /** @var array<int, array{table: string, pk: string}> */
    private const TARGETS = [
        ['table' => 'agama', 'pk' => 'agama_id'],
        ['table' => 'jabatan', 'pk' => 'jabatan_id'],
        ['table' => 'pangkat_golongan', 'pk' => 'pangkat_golongan_id'],
        ['table' => 'status_pegawai', 'pk' => 'status_pegawai_id'],
        ['table' => 'unit_organisasi', 'pk' => 'unit_organisasi_id'],
        ['table' => 'pegawai', 'pk' => 'pegawai_id'],
        ['table' => 'peserta_magang', 'pk' => 'peserta_id'],
        ['table' => 'users', 'pk' => 'id'],
        ['table' => 'hari_liburs', 'pk' => 'id'],
        ['table' => 'camera_absensi', 'pk' => 'camera_id'],
        ['table' => 'wajah_peserta', 'pk' => 'wajah_id'],
        ['table' => 'identitas_hikvision', 'pk' => 'identitas_id'],
    ];

    public function up(): void
    {
        if (! $this->mysql()) {
            return;
        }

        foreach (self::TARGETS as $target) {
            $table = $target['table'];
            $pk = $target['pk'];

            if (! $this->punyaAutoIncrement($table, $pk)) {
                continue;
            }

            DB::connection(self::CONNECTION)->statement('DROP TRIGGER IF EXISTS `'.$this->nama($table).'`');
            DB::connection(self::CONNECTION)->statement($this->sqlPemicu($table, $pk));
        }
    }

    public function down(): void
    {
        if (! $this->mysql()) {
            return;
        }

        foreach (self::TARGETS as $target) {
            DB::connection(self::CONNECTION)->statement('DROP TRIGGER IF EXISTS `'.$this->nama($target['table']).'`');
        }
    }

    private function mysql(): bool
    {
        return DB::connection(self::CONNECTION)->getDriverName() === 'mysql';
    }

    private function nama(string $table): string
    {
        return 'trg_'.$table.'_id_rapat';
    }

    private function punyaAutoIncrement(string $table, string $pk): bool
    {
        $rows = DB::connection(self::CONNECTION)->select(
            'SELECT EXTRA FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$table, $pk]
        );

        return count($rows) > 0 && str_contains(strtolower($rows[0]->EXTRA), 'auto_increment');
    }

    /**
     * Nomor eksplisit dari pemanggil tetap dihormati (NEW.pk tidak null/0),
     * jadi import dan pivot manual tidak diubah perilaku.
     */
    private function sqlPemicu(string $table, string $pk): string
    {
        return 'CREATE TRIGGER `'.$this->nama($table).'` BEFORE INSERT ON `'.$table.'` FOR EACH ROW BEGIN '
            .'DECLARE v_id BIGINT UNSIGNED; '
            .'DECLARE v_cnt INT; '
            .'IF NEW.`'.$pk.'` IS NULL OR NEW.`'.$pk.'` = 0 THEN '
            .'SET v_id = 1; '
            .'SELECT COUNT(*) INTO v_cnt FROM `'.$table.'` WHERE `'.$pk.'` = v_id; '
            .'WHILE v_cnt > 0 DO '
            .'SET v_id = v_id + 1; '
            .'SELECT COUNT(*) INTO v_cnt FROM `'.$table.'` WHERE `'.$pk.'` = v_id; '
            .'END WHILE; '
            .'SET INSERT_ID = v_id; '
            .'SET NEW.`'.$pk.'` = v_id; '
            .'END IF; '
            .'END';
    }
};
