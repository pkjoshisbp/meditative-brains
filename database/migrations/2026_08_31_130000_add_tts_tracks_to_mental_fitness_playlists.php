<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mental_fitness_playlist_tts_tracks', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('mental_fitness_playlist_id');
            $table->unsignedBigInteger('tts_motivation_message_id');
            $table->unsignedSmallInteger('position');
            $table->timestamps();

            $table->foreign('mental_fitness_playlist_id', 'mfp_tts_tracks_playlist_fk')
                ->references('id')->on('mental_fitness_playlists')->cascadeOnDelete();
            $table->foreign('tts_motivation_message_id', 'mfp_tts_tracks_track_fk')
                ->references('id')->on('tts_motivation_messages')->restrictOnDelete();
            $table->unique(
                ['mental_fitness_playlist_id', 'tts_motivation_message_id'],
                'fitness_playlist_tts_track_unique'
            );
            $table->unique(
                ['mental_fitness_playlist_id', 'position'],
                'fitness_playlist_tts_track_position_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mental_fitness_playlist_tts_tracks');
    }
};
