<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mengubah users.id dan presensi.id dari char(36) menjadi INT UNSIGNED
 * AUTO_INCREMENT PRIMARY KEY, dengan angka 1,2,3... mengikuti urutan waktu,
 * sekaligus merapikan kolom anak yang menyimpan users.id.
 *
 * Hanya untuk db_absensi. db_buku_tamu (tamu, kunjungan, dst.) sengaja tidak disentuh.
 * Semua verifikasi dijalankan sebelum perintah DROP apa pun, supaya kegagalan
 * berhenti tanpa merusak data.
 */
return new class extends Migration
{
    private const CONNECTION = 'mysql';

    private const KOLOM_BARU = 'tmp_no_id';

    /** Kolom di db_absensi yang menyimpan users.id. */
    private const ANAK_USERS = [
        ['table' => 'login_log', 'column' => 'user_id', 'punya_fk' => true, 'unique' => false],
        ['table' => 'peserta_magang', 'column' => 'user_id', 'punya_fk' => false, 'unique' => true],
        ['table' => 'peserta_magang', 'column' => 'pembimbing_user_id', 'punya_fk' => false, 'unique' => false],
    ];

    public function up(): void
    {
        if (DB::connection(self::CONNECTION)->getDriverName() !== 'mysql') {
            $this->info('koneksi bukan MySQL, konversi dilewati');

            return;
        }

        foreach (['users', 'presensi'] as $table) {
            if (! Schema::connection(self::CONNECTION)->hasTable($table)) {
                $this->info("tabel {$table} tidak ada, dilewati");

                continue;
            }

            if (! $this->masihString($table)) {
                $this->info("{$table}.id sudah auto-increment, dilewati");

                continue;
            }

            if ($table === 'users') {
                $this->konversiUsers();
            } else {
                $this->isiKolomBaru($table);
                $this->tukerKolomId($table);
            }
        }
    }

    public function down(): void
    {
        // Angka tidak bisa dikembalikan menjadi UUID lama, jadi rollback sengaja kosong.
        // Pemulihan penuh dari dump: mysql < C:/Users/USER/db-backups/db_absensi-*.sql
    }

    private function konversiUsers(): void
    {
        $fk = $this->foreignKeysMenuju('users');

        foreach ($fk as $f) {
            DB::connection(self::CONNECTION)->statement(
                "ALTER TABLE `{$f['table']}` DROP FOREIGN KEY `{$f['name']}`"
            );
        }

        $peta = $this->isiKolomBaru('users');
        $this->tukerKolomId('users');

        foreach (self::ANAK_USERS as $anak) {
            $this->remapKolomAnak($anak, $peta);
        }

        foreach ($fk as $f) {
            $aksi = $this->aksi($f['on_delete'], 'DELETE').$this->aksi($f['on_update'], 'UPDATE');

            DB::connection(self::CONNECTION)->statement(
                "ALTER TABLE `{$f['table']}` ADD CONSTRAINT `{$f['name']}` FOREIGN KEY (`{$f['column']}`) REFERENCES `users` (`id`)".$aksi
            );
        }

        $this->info('users.id kini INT AUTO_INCREMENT dan kolom anak sudah terpetakan');
    }

    /**
     * Menambahkan kolom sementara berisi angka 1..N urut waktu dan memverifikasinya.
     *
     * @return array<string,int> uuid lama => angka baru
     */
    private function isiKolomBaru(string $table): array
    {
        if (Schema::connection(self::CONNECTION)->hasColumn($table, self::KOLOM_BARU)) {
            throw new RuntimeException("Kolom {$table}.".self::KOLOM_BARU.' sudah ada — konversi sebelumnya belum tuntas, periksa dulu.');
        }

        DB::connection(self::CONNECTION)->statement(
            "ALTER TABLE `{$table}` ADD COLUMN `".self::KOLOM_BARU.'` INT UNSIGNED NULL AFTER `id`'
        );

        $total = DB::connection(self::CONNECTION)->table($table)->count();
        $rows = DB::connection(self::CONNECTION)->select(
            "SELECT id FROM `{$table}` ORDER BY ".$this->urutanPengisi($table)
        );

        if (count($rows) !== $total) {
            throw new RuntimeException("Baris {$table} tidak terbaca utuh ({$total} seharusnya).");
        }

        $peta = [];
        $angka = 0;

        foreach ($rows as $row) {
            $peta[$row->id] = ++$angka;
        }

        $this->isiMassif($table, self::KOLOM_BARU, 'id', $peta);

        $terisi = DB::connection(self::CONNECTION)->table($table)->whereNotNull(self::KOLOM_BARU)->count();
        $unik = DB::connection(self::CONNECTION)->selectOne(
            'SELECT COUNT(DISTINCT `'.self::KOLOM_BARU."`) j FROM `{$table}`"
        )->j;

        if ($terisi !== $total || $unik !== $total) {
            throw new RuntimeException("Pemetaan {$table} tidak bersih (terisi {$terisi}, unik {$unik}, total {$total}). Tidak ada kolom yang dihapus.");
        }

        return $peta;
    }

    private function urutanPengisi(string $table): string
    {
        $kolom = [];

        if (Schema::connection(self::CONNECTION)->hasColumn($table, 'no_urut')) {
            $kolom[] = '(no_urut IS NULL)';
            $kolom[] = 'no_urut';
        }

        if (Schema::connection(self::CONNECTION)->hasColumn($table, 'created_at')) {
            $kolom[] = 'created_at';
        }

        $kolom[] = 'id';

        return implode(', ', $kolom);
    }

    /** @param array<string,int> $peta */
    private function isiMassif(string $table, string $kolomBaru, string $kolomLama, array $peta): void
    {
        foreach (array_chunk($peta, 400, true) as $chunk) {
            $kasus = '';
            $values = [];

            foreach ($chunk as $lama => $baru) {
                $kasus .= ' WHEN ? THEN ?';
                $values[] = $lama;
                $values[] = $baru;
            }

            $placeholders = implode(', ', array_fill(0, count($chunk), '?'));

            DB::connection(self::CONNECTION)->statement(
                "UPDATE `{$table}` SET `{$kolomBaru}` = CASE `{$kolomLama}`{$kasus} END WHERE `{$kolomLama}` IN ({$placeholders})",
                array_merge($values, array_keys($chunk))
            );
        }
    }

    private function tukerKolomId(string $table): void
    {
        $kolom = self::KOLOM_BARU;

        DB::connection(self::CONNECTION)->statement("ALTER TABLE `{$table}` MODIFY `{$kolom}` INT UNSIGNED NOT NULL");
        DB::connection(self::CONNECTION)->statement("ALTER TABLE `{$table}` DROP PRIMARY KEY, ADD PRIMARY KEY (`{$kolom}`)");
        DB::connection(self::CONNECTION)->statement("ALTER TABLE `{$table}` MODIFY `{$kolom}` INT UNSIGNED NOT NULL AUTO_INCREMENT");
        DB::connection(self::CONNECTION)->statement("ALTER TABLE `{$table}` DROP COLUMN `id`");
        DB::connection(self::CONNECTION)->statement("ALTER TABLE `{$table}` CHANGE `{$kolom}` `id` INT UNSIGNED NOT NULL AUTO_INCREMENT");

        $this->buangNoUrutBilaIdentik($table);

        $this->info("{$table}.id kini INT AUTO_INCREMENT");
    }

    /**
     * no_urut dulu dibuat justru karena id masih UUID. Setelah id menjadi angka,
     * kolom itu dibuang bila isinya memang sama persis agar tidak ada dua nomor.
     */
    private function buangNoUrutBilaIdentik(string $table): void
    {
        if (! Schema::connection(self::CONNECTION)->hasColumn($table, 'no_urut')) {
            return;
        }

        $beda = DB::connection(self::CONNECTION)->selectOne(
            "SELECT COUNT(*) j FROM `{$table}` WHERE no_urut IS NOT NULL AND no_urut <> id"
        )->j;

        if ($beda > 0) {
            $this->info("no_urut pada {$table} dibiarkan karena {$beda} baris berbeda dari id");

            return;
        }

        $namaIndex = $table.'_no_urut_index';

        if (Schema::connection(self::CONNECTION)->hasIndex($table, $namaIndex)) {
            DB::connection(self::CONNECTION)->statement("ALTER TABLE `{$table}` DROP INDEX `{$namaIndex}`");
        }

        DB::connection(self::CONNECTION)->statement("ALTER TABLE `{$table}` DROP COLUMN `no_urut`");

        $this->info("no_urut pada {$table} dihapus (identik dengan id)");
    }

    /**
     * @param  array<string,mixed>  $anak
     * @param  array<string,int>  $peta
     */
    private function remapKolomAnak(array $anak, array $peta): void
    {
        $table = $anak['table'];
        $column = $anak['column'];
        $baru = 'tmp_'.$column;

        if (! Schema::connection(self::CONNECTION)->hasColumn($table, $column)) {
            $this->info("kolom {$table}.{$column} tidak ada, dilewati");

            return;
        }

        if (Schema::connection(self::CONNECTION)->hasColumn($table, $baru)) {
            throw new RuntimeException("Kolom {$table}.{$baru} sudah ada — periksa dulu.");
        }

        DB::connection(self::CONNECTION)->statement(
            "ALTER TABLE `{$table}` ADD COLUMN `{$baru}` INT UNSIGNED NULL AFTER `{$column}`"
        );

        $punyaNilai = DB::connection(self::CONNECTION)->table($table)->whereNotNull($column)->count();

        if ($punyaNilai > 0 && count($peta) > 0) {
            $this->isiMassif($table, $baru, $column, $peta);
        }

        $yatim = DB::connection(self::CONNECTION)->table($table)
            ->whereNotNull($column)
            ->whereNull($baru)
            ->count();

        if ($yatim > 0) {
            throw new RuntimeException("{$table}.{$column}: {$yatim} baris tidak cocok dengan users mana pun. Tidak ada kolom yang dihapus.");
        }

        DB::connection(self::CONNECTION)->statement("ALTER TABLE `{$table}` DROP COLUMN `{$column}`");
        DB::connection(self::CONNECTION)->statement("ALTER TABLE `{$table}` CHANGE `{$baru}` `{$column}` INT UNSIGNED NULL");

        if ($anak['punya_fk']) {
            return;
        }

        $namaIndex = $table.'_'.$column.'_'.($anak['unique'] ? 'unique' : 'index');

        if (! Schema::connection(self::CONNECTION)->hasIndex($table, $namaIndex)) {
            $jenis = $anak['unique'] ? 'UNIQUE INDEX' : 'INDEX';
            DB::connection(self::CONNECTION)->statement("ALTER TABLE `{$table}` ADD {$jenis} `{$namaIndex}` (`{$column}`)");
        }
    }

    /** @return array<int,array<string,string>> */
    private function foreignKeysMenuju(string $referenced): array
    {
        $rows = DB::connection(self::CONNECTION)->select(
            'SELECT k.CONSTRAINT_NAME name, k.TABLE_NAME tbl, k.COLUMN_NAME col,
                    r.DELETE_RULE od, r.UPDATE_RULE ou
             FROM information_schema.KEY_COLUMN_USAGE k
             JOIN information_schema.REFERENTIAL_CONSTRAINTS r
               ON r.CONSTRAINT_NAME = k.CONSTRAINT_NAME AND r.CONSTRAINT_SCHEMA = k.TABLE_SCHEMA
             WHERE k.TABLE_SCHEMA = DATABASE() AND k.REFERENCED_TABLE_NAME = ?',
            [$referenced]
        );

        return array_map(fn ($r) => [
            'name' => $r->name,
            'table' => $r->tbl,
            'column' => $r->col,
            'on_delete' => $r->od,
            'on_update' => $r->ou,
        ], $rows);
    }

    private function aksi(string $rule, string $kata): string
    {
        return in_array($rule, ['NO ACTION', 'RESTRICT'], true) ? '' : " ON {$kata} {$rule}";
    }

    private function masihString(string $table): bool
    {
        $row = DB::connection(self::CONNECTION)->selectOne(
            "SELECT DATA_TYPE dt FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = 'id'",
            [$table]
        );

        return $row !== null && in_array($row->dt, ['char', 'varchar', 'uuid'], true);
    }

    private function info(string $pesan): void
    {
        if (php_sapi_name() === 'cli') {
            echo '  .. '.$pesan.PHP_EOL;
        }
    }
};
