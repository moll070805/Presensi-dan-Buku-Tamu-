<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const PERAN = ['admin', 'petugas', 'peserta', 'pembimbing', 'kabid'];

    public function up(): void
    {
        DB::connection('mysql')->table('users')->where('role', 'pengelola')->update(['role' => 'admin']);

        $this->apply(self::PERAN);
    }

    public function down(): void
    {
        $this->apply(array_merge(self::PERAN, ['pengelola']));
    }

    private function apply(array $roles): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            $quoted = implode(',', array_map(fn ($role) => "'{$role}'", $roles));
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM({$quoted}) NOT NULL DEFAULT 'peserta'");

            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });

        Schema::table('users', function (Blueprint $table) use ($roles) {
            $table->enum('role', $roles)->default('peserta')->after('email');
        });
    }
};
