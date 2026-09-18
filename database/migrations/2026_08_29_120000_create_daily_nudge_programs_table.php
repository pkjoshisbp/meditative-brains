<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_nudge_programs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('timezone', 64)->default('UTC');
            $table->time('starts_at')->nullable();
            $table->boolean('repeat_daily')->default(false);
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();

            $table->index(['user_id', 'is_enabled']);
        });

        Schema::create('daily_nudge_program_blocks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('daily_nudge_program_id')
                ->constrained('daily_nudge_programs')
                ->cascadeOnDelete();
            $table->foreignId('tts_audio_product_id')
                ->constrained('tts_audio_products')
                ->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->unsignedSmallInteger('duration_minutes');
            $table->unsignedSmallInteger('interval_minutes');
            $table->string('playback_order', 20)->default('shuffled');
            $table->boolean('loop_after_exhaustion')->default(true);
            $table->timestamps();

            $table->unique(
                ['daily_nudge_program_id', 'position'],
                'daily_nudge_blocks_program_position_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_nudge_program_blocks');
        Schema::dropIfExists('daily_nudge_programs');
    }
};
