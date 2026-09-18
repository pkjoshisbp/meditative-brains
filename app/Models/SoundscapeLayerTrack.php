<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class SoundscapeLayerTrack extends Model
{
    public const TYPES = ['isochronic', 'monaural', 'solfeggio', 'noise', 'nature'];

    public const GENERATABLE_TYPES = ['isochronic', 'monaural', 'solfeggio', 'noise'];

    protected $fillable = [
        'type',
        'name',
        'slug',
        'description',
        'beat_hz',
        'carrier_hz',
        'frequency_hz',
        'noise_color',
        'file_path',
        'format',
        'mime_type',
        'duration_ms',
        'size_bytes',
        'sha256',
        'default_volume',
        'is_core',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'beat_hz' => 'float',
        'carrier_hz' => 'float',
        'frequency_hz' => 'float',
        'duration_ms' => 'integer',
        'size_bytes' => 'integer',
        'default_volume' => 'float',
        'is_core' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    protected static function booted(): void
    {
        static::deleting(function (SoundscapeLayerTrack $track): void {
            if ($track->file_path) {
                Storage::disk('local')->delete($track->file_path);
            }
        });
    }
}
