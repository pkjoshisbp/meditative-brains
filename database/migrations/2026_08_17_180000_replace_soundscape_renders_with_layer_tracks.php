<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('soundscape_renders');

        Schema::create('soundscape_layer_tracks', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30);
            $table->string('name', 120);
            $table->string('slug', 150)->unique();
            $table->text('description')->nullable();
            $table->decimal('beat_hz', 8, 3)->nullable();
            $table->decimal('carrier_hz', 8, 3)->nullable();
            $table->decimal('frequency_hz', 8, 3)->nullable();
            $table->string('noise_color', 20)->nullable();
            $table->string('file_path');
            $table->string('format', 10)->default('m4a');
            $table->string('mime_type', 80)->default('audio/mp4');
            $table->unsignedInteger('duration_ms');
            $table->unsignedBigInteger('size_bytes');
            $table->string('sha256', 64);
            $table->decimal('default_volume', 5, 4)->default(0.0800);
            $table->boolean('is_core')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['type', 'is_active', 'sort_order'], 'soundscape_layers_catalog_index');
            $table->index(['is_core', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('soundscape_layer_tracks');

        Schema::create('soundscape_renders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('soundscape_profile_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('queued');
            $table->json('settings');
            $table->string('background_track_id', 150);
            $table->unsignedInteger('duration_seconds');
            $table->string('output_path')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }
};
