<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('password_resets')) {
            return;
        }

        Schema::table('password_resets', function (Blueprint $table) {
            if (! Schema::hasColumn('password_resets', 'channel')) {
                $table->string('channel', 20)->default('email')->after('email');
            }
            if (! Schema::hasColumn('password_resets', 'phone')) {
                $table->string('phone', 20)->nullable()->after('channel');
            }
            if (! Schema::hasColumn('password_resets', 'attempts')) {
                $table->unsignedTinyInteger('attempts')->default(0)->after('is_used');
            }
        });

        if (Schema::hasColumn('password_resets', 'email')) {
            Schema::table('password_resets', function (Blueprint $table) {
                $table->string('email')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('password_resets')) {
            return;
        }
        Schema::table('password_resets', function (Blueprint $table) {
            foreach (['channel', 'phone', 'attempts'] as $col) {
                if (Schema::hasColumn('password_resets', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
