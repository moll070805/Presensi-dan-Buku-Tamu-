<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notification_logs')) {
            Schema::create('notification_logs', function (Blueprint $table) {
                $table->uuid('notif_id')->primary();
                $table->uuid('user_id')->nullable();
                $table->string('role', 30)->nullable();
                $table->string('channel', 20);
                $table->string('status', 30)->default('pending');
                $table->text('error')->nullable();
                $table->unsignedInteger('attempts')->default(1);
                $table->timestamps();

                $table->index('user_id');
                $table->index('channel');
                $table->index('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('notification_logs')) {
            Schema::dropIfExists('notification_logs');
        }
    }
};
