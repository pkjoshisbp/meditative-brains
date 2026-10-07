<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TtsAudioClip extends Model
{
    protected $fillable = [
        'category',
        'text_content',
        'engine',
        'language',
        'speaker',
        'speaker_style',
        'speaker_personality',
        'expression_style',
        'prosody_rate',
        'prosody_pitch',
        'prosody_volume',
        'audio_path',
        'audio_url',
    ];
}
