<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const FULL_ROLES = ['admin', 'petugas', 'peserta', 'pembimbing', 'kabid', 'pengelola'];

    private const BASE_ROLES = ['admin', 'petugas', 'peserta'];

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

    public function up(): void
    {
        $this->apply(self::FULL_ROLES);
    }

    public function down(): void
    {
        $this->apply(self::BASE_ROLES);
    }
};
