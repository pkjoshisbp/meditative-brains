<?php

return [
    'ffmpeg_binary' => env('FFMPEG_BINARY', 'ffmpeg'),
    'ffprobe_binary' => env('FFPROBE_BINARY', 'ffprobe'),
    'generation_timeout_seconds' => (int) env('SOUNDSCAPE_GENERATION_TIMEOUT', 120),
    'layer_directory' => 'soundscapes/layers',
    'default_duration_seconds' => 30,
    'download_url_minutes' => 60,

    'options' => [
        'beat_frequencies_hz' => [1, 2, 3, 4, 5, 6, 7, 8, 10, 12, 14, 18, 20, 25, 30, 40],
        'carrier_frequencies_hz' => [180, 200, 220, 250, 300],
        'solfeggio_frequencies_hz' => [174, 285, 396, 417, 432, 528, 639, 741, 852, 963],
        'noise_colors' => ['white', 'pink', 'brown', 'blue', 'violet'],
    ],

    'common_library' => [
        'duration_seconds' => 30,
        'carrier_hz' => 200,
        'isochronic_beat_hz' => [1, 2, 3, 4, 5, 6, 7, 8, 10, 12, 14, 18, 20, 25, 30, 40],
        'monaural_beat_hz' => [2, 3, 4, 6, 8, 10, 12, 14, 20],
        'solfeggio_frequency_hz' => [174, 285, 396, 417, 432, 528, 639, 741, 852, 963],
        'noise_colors' => ['white', 'pink', 'brown'],
    ],

    'default_settings' => [
        'selection' => [
            'product_ids' => [],
        ],
        'background_music' => [
            'track_id' => null,
            'volume' => 0.60,
            'loop' => true,
        ],
        'isochronic' => [
            'enabled' => false,
            'beat_hz' => 8.0,
            'carrier_hz' => 200.0,
            'volume' => 0.08,
        ],
        'monaural' => [
            'enabled' => false,
            'beat_hz' => 8.0,
            'carrier_hz' => 200.0,
            'volume' => 0.06,
        ],
        'noise' => [
            'enabled' => false,
            'color' => 'pink',
            'volume' => 0.05,
        ],
        'nature' => [
            'enabled' => false,
            'track_slug' => null,
            'volume' => 0.15,
        ],
        'solfeggio' => [
            'enabled' => false,
            'frequency_hz' => 528.0,
            'volume' => 0.05,
        ],
        'voice' => [
            'enabled' => true,
            'volume' => 0.80,
        ],
        'playback' => [
            'repeat_count' => 1,
            'loop_playlist' => false,
            'message_interval_seconds' => 2,
            'repeat_message_interval_seconds' => 2,
            'repeat_interval_seconds' => 0,
            'fade_in' => false,
            'fade_out' => false,
        ],
    ],

    /*
     * These are editable starting points, not medical or therapeutic claims.
     * Built-in presets are returned read-only; the app saves changes as a new
     * user-owned profile.
     */
    'presets' => [
        'focus' => [
            'name' => 'Focus',
            'suggested_use' => 'A brighter pulse for work or study sessions.',
            'settings' => [
                'isochronic' => ['enabled' => true, 'beat_hz' => 10.0, 'volume' => 0.08],
                'noise' => ['enabled' => true, 'color' => 'pink', 'volume' => 0.03],
            ],
        ],
        'relax' => [
            'name' => 'Relax',
            'suggested_use' => 'A gentle starting point for unwinding.',
            'settings' => [
                'isochronic' => ['enabled' => true, 'beat_hz' => 8.0, 'volume' => 0.08],
                'noise' => ['enabled' => true, 'color' => 'pink', 'volume' => 0.03],
                'nature' => ['enabled' => false, 'track_slug' => 'water-stream', 'volume' => 0.15],
            ],
        ],
        'meditation' => [
            'name' => 'Meditation',
            'suggested_use' => 'A slower suggested audio profile for meditation.',
            'settings' => [
                'isochronic' => ['enabled' => true, 'beat_hz' => 6.0, 'volume' => 0.08],
                'noise' => ['enabled' => true, 'color' => 'pink', 'volume' => 0.04],
                'nature' => ['enabled' => false, 'track_slug' => 'water-stream', 'volume' => 0.12],
            ],
        ],
        'deep_relaxation' => [
            'name' => 'Deep Relaxation',
            'suggested_use' => 'A low-frequency starting point for quiet sessions.',
            'settings' => [
                'isochronic' => ['enabled' => true, 'beat_hz' => 4.0, 'volume' => 0.08],
                'noise' => ['enabled' => true, 'color' => 'pink', 'volume' => 0.07],
            ],
        ],
        'sleep' => [
            'name' => 'Sleep',
            'suggested_use' => 'A very slow suggested profile for bedtime listening.',
            'settings' => [
                'background_music' => ['volume' => 0.60],
                'isochronic' => ['enabled' => true, 'beat_hz' => 2.0, 'volume' => 0.08],
                'noise' => ['enabled' => true, 'color' => 'pink', 'volume' => 0.10],
                'nature' => ['enabled' => false, 'track_slug' => 'water-stream', 'volume' => 0.10],
                'voice' => ['enabled' => true, 'volume' => 0.20],
            ],
        ],
    ],
];
