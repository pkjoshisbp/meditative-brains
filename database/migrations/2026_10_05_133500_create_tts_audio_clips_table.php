<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tts_audio_clips', function (Blueprint $table) {
            $table->id();
            $table->string('category')->nullable()->index();
            $table->longText('text_content');
            $table->string('engine', 30)->default('azure');
            $table->string('language', 20);
            $table->string('speaker');
            $table->string('speaker_style')->nullable();
            $table->string('speaker_personality')->nullable();
            $table->string('expression_style')->nullable();
            $table->string('prosody_rate', 50)->nullable();
            $table->string('prosody_pitch', 50)->nullable();
            $table->string('prosody_volume', 50)->nullable();
            $table->string('audio_path')->nullable();
            $table->text('audio_url')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tts_audio_clips');
    }
};
