<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MentalFitnessPlaylist extends Model
{
    protected $fillable = [
        'user_id',
        'source',
        'name',
        'description',
        'settings',
        'is_published',
        'sort_order',
    ];

    protected $casts = [
        'settings' => 'array',
        'is_published' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function products()
    {
        return $this->belongsToMany(
            TtsAudioProduct::class,
            'mental_fitness_playlist_products'
        )->withPivot('position')->withTimestamps()->orderByPivot('position');
    }

    public function ttsTracks()
    {
        return $this->belongsToMany(
            TtsMotivationMessage::class,
            'mental_fitness_playlist_tts_tracks'
        )->withPivot('position')->withTimestamps()->orderByPivot('position');
    }

    public function layers()
    {
        return $this->belongsToMany(
            SoundscapeLayerTrack::class,
            'mental_fitness_playlist_layers'
        )->withPivot(['position', 'volume', 'is_enabled'])
            ->withTimestamps()
            ->orderByPivot('position');
    }

    public function dailyNudgeBlocks()
    {
        return $this->hasMany(DailyNudgeProgramBlock::class);
    }

    public function isAdminTemplate(): bool
    {
        return $this->source === 'admin';
    }
}
