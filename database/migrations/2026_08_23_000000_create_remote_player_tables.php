<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('remote_player_devices')) {
            Schema::create('remote_player_devices', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('device_uuid', 100);
                $table->string('name', 120);
                $table->string('platform', 30);
                $table->string('app_version', 40)->nullable();
                $table->json('capabilities')->nullable();
                $table->json('player_state')->nullable();
                $table->boolean('remote_control_enabled')->default(false);
                $table->timestamp('state_updated_at')->nullable();
                $table->timestamp('last_seen_at')->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'device_uuid']);
                $table->index(['user_id', 'last_seen_at']);
            });
        }

        if (! Schema::hasTable('remote_player_commands')) {
            Schema::create('remote_player_commands', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('target_device_id')->constrained('remote_player_devices')->cascadeOnDelete();
                $table->string('controller_device_uuid', 100);
                $table->string('action', 40);
                $table->json('payload')->nullable();
                $table->string('status', 20)->default('pending');
                $table->string('failure_reason', 255)->nullable();
                $table->timestamp('acknowledged_at')->nullable();
                // DATETIME avoids MariaDB's implicit zero default for a required TIMESTAMP
                // when NO_ZERO_DATE is enabled.
                $table->dateTime('expires_at');
                $table->timestamps();

                $table->index(['target_device_id', 'status', 'created_at'], 'remote_commands_device_status_idx');
                $table->index(['user_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('remote_player_commands');
        Schema::dropIfExists('remote_player_devices');
    }
};
