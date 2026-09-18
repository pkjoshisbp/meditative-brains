<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mental_fitness_playlists', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('source', 20)->default('user');
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->json('settings');
            $table->boolean('is_published')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['source', 'is_published', 'sort_order'], 'fitness_playlists_catalog_idx');
            $table->index(['user_id', 'updated_at']);
        });

        Schema::create('mental_fitness_playlist_products', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('mental_fitness_playlist_id');
            $table->unsignedBigInteger('tts_audio_product_id');
            $table->unsignedSmallInteger('position');
            $table->timestamps();

            $table->foreign('mental_fitness_playlist_id', 'mfp_products_playlist_fk')
                ->references('id')->on('mental_fitness_playlists')->cascadeOnDelete();
            $table->foreign('tts_audio_product_id', 'mfp_products_tts_fk')
                ->references('id')->on('tts_audio_products')->restrictOnDelete();

            $table->unique(
                ['mental_fitness_playlist_id', 'tts_audio_product_id'],
                'fitness_playlist_product_unique'
            );
            $table->unique(
                ['mental_fitness_playlist_id', 'position'],
                'fitness_playlist_product_position_unique'
            );
        });

        Schema::create('mental_fitness_playlist_layers', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('mental_fitness_playlist_id');
            $table->unsignedBigInteger('soundscape_layer_track_id');
            $table->unsignedSmallInteger('position');
            $table->decimal('volume', 4, 3)->default(0.100);
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();

            $table->foreign('mental_fitness_playlist_id', 'mfp_layers_playlist_fk')
                ->references('id')->on('mental_fitness_playlists')->cascadeOnDelete();
            $table->foreign('soundscape_layer_track_id', 'mfp_layers_track_fk')
                ->references('id')->on('soundscape_layer_tracks')->restrictOnDelete();

            $table->unique(
                ['mental_fitness_playlist_id', 'soundscape_layer_track_id'],
                'fitness_playlist_layer_unique'
            );
        });

        Schema::table('daily_nudge_program_blocks', function (Blueprint $table): void {
            $table->unsignedBigInteger('mental_fitness_playlist_id')
                ->nullable()->after('tts_audio_product_id');
            $table->foreign('mental_fitness_playlist_id', 'daily_nudge_blocks_playlist_fk')
                ->references('id')->on('mental_fitness_playlists')->restrictOnDelete();
        });

        // Playlist-backed blocks do not require a legacy single-product category.
        Schema::table('daily_nudge_program_blocks', function (Blueprint $table): void {
            $table->unsignedBigInteger('tts_audio_product_id')->nullable()->change();
            $table->unsignedSmallInteger('interval_minutes')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('daily_nudge_program_blocks', function (Blueprint $table): void {
            $table->dropForeign('daily_nudge_blocks_playlist_fk');
            $table->dropColumn('mental_fitness_playlist_id');
        });

        Schema::dropIfExists('mental_fitness_playlist_layers');
        Schema::dropIfExists('mental_fitness_playlist_products');
        Schema::dropIfExists('mental_fitness_playlists');
    }
};
