<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyNudgeProgramBlock extends Model
{
    protected $fillable = [
        'daily_nudge_program_id',
        'tts_audio_product_id',
        'mental_fitness_playlist_id',
        'position',
        'duration_minutes',
        'interval_minutes',
        'playback_order',
        'loop_after_exhaustion',
    ];

    protected $casts = [
        'position' => 'integer',
        'duration_minutes' => 'integer',
        'interval_minutes' => 'integer',
        'loop_after_exhaustion' => 'boolean',
    ];

    public function program()
    {
        return $this->belongsTo(DailyNudgeProgram::class, 'daily_nudge_program_id');
    }

    public function product()
    {
        return $this->belongsTo(TtsAudioProduct::class, 'tts_audio_product_id');
    }

    public function playlist()
    {
        return $this->belongsTo(MentalFitnessPlaylist::class, 'mental_fitness_playlist_id');
    }
}
