<?php

namespace Database\Seeders;

use App\Models\DynamicSoundscapePreset;
use Illuminate\Database\Seeder;

class DynamicSoundscapePresetSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $presets = [
            [
                'key' => 'deep-sleep',
                'name' => 'Deep Sleep',
                'category' => 'sleep',
                'suggested_use' => 'Gradual evening relaxation to prepare for deep sleep',
                'description' => 'Monaural beats descend from 5 Hz to 0.8 Hz over 45 minutes, paired with subtle pink noise for a calming soundscape.',
                'is_active' => true,
                'is_featured' => true,
                'sort_order' => 1,
                'settings' => [
                    'monaural' => [
                        'enabled' => true,
                        'source' => 'generated',
                        'carrier_hz' => 180,
                        'start_hz' => 5.0,
                        'end_hz' => 0.8,
                        'duration_seconds' => 2700, // 45 minutes
                        'curve' => 'smoothstep',
                        'oscillation_hz' => 0,
                        'oscillation_period_seconds' => 16,
                        'volume' => 0.15,
                    ],
                    'noise' => [
                        'enabled' => true,
                        'color' => 'pink',
                        'volume' => 0.03,
                    ],
                    'voice' => [
                        'enabled' => true,
                        'volume' => 0.80,
                    ],
                ],
            ],
            [
                'key' => 'wind-down',
                'name' => 'Wind Down',
                'category' => 'relax',
                'suggested_use' => 'Medium-length relaxation session to reduce stress and anxiety',
                'description' => 'Monaural beats gradually descend from 6 Hz to 3 Hz over 25 minutes for gentle unwinding.',
                'is_active' => true,
                'is_featured' => true,
                'sort_order' => 2,
                'settings' => [
                    'monaural' => [
                        'enabled' => true,
                        'source' => 'generated',
                        'carrier_hz' => 180,
                        'start_hz' => 6.0,
                        'end_hz' => 3.0,
                        'duration_seconds' => 1500, // 25 minutes
                        'curve' => 'smoothstep',
                        'oscillation_hz' => 0,
                        'oscillation_period_seconds' => 16,
                        'volume' => 0.12,
                    ],
                    'nature' => [
                        'enabled' => true,
                        'track_slug' => 'water-stream',
                        'volume' => 0.15,
                    ],
                    'voice' => [
                        'enabled' => true,
                        'volume' => 0.80,
                    ],
                ],
            ],
            [
                'key' => 'focus-work',
                'name' => 'Focus & Productivity',
                'category' => 'focus',
                'suggested_use' => 'Continuous brighter pulse for work, study, or creative sessions',
                'description' => 'Monaural beats continuously oscillate between 7.6 Hz and 8.0 Hz for maintaining alert focus.',
                'is_active' => true,
                'is_featured' => true,
                'sort_order' => 3,
                'settings' => [
                    'monaural' => [
                        'enabled' => true,
                        'source' => 'generated',
                        'carrier_hz' => 180,
                        'start_hz' => 7.8,
                        'end_hz' => 7.8,
                        'duration_seconds' => 3600, // 60 minutes
                        'curve' => 'oscillating',
                        'oscillation_hz' => 0.2,
                        'oscillation_period_seconds' => 16,
                        'volume' => 0.15,
                    ],
                    'noise' => [
                        'enabled' => true,
                        'color' => 'pink',
                        'volume' => 0.02,
                    ],
                    'voice' => [
                        'enabled' => true,
                        'volume' => 0.80,
                    ],
                ],
            ],
            [
                'key' => 'meditation-calm',
                'name' => 'Meditation & Calm',
                'category' => 'meditation',
                'suggested_use' => 'Gentle meditation session with descending pulse frequencies',
                'description' => 'Isochronic tones gradually descend from 8 Hz to 5 Hz over 30 minutes, ideal for meditation and mindfulness.',
                'is_active' => true,
                'is_featured' => true,
                'sort_order' => 4,
                'settings' => [
                    'isochronic' => [
                        'enabled' => true,
                        'source' => 'generated',
                        'carrier_hz' => 180,
                        'start_hz' => 8.0,
                        'end_hz' => 5.0,
                        'duration_seconds' => 1800, // 30 minutes
                        'curve' => 'smoothstep',
                        'oscillation_hz' => 0,
                        'oscillation_period_seconds' => 16,
                        'pulse_depth' => 0.85,
                        'pulse_shape' => 'smooth',
                        'volume' => 0.12,
                    ],
                    'nature' => [
                        'enabled' => true,
                        'track_slug' => 'forest-birds',
                        'volume' => 0.12,
                    ],
                    'voice' => [
                        'enabled' => true,
                        'volume' => 0.70,
                    ],
                ],
            ],
            [
                'key' => 'energy-boost',
                'name' => 'Energy Boost',
                'category' => 'energy',
                'suggested_use' => 'Quick pick-me-up for afternoon slumps or pre-workout sessions',
                'description' => 'Higher frequency monaural beats at 10–12 Hz to increase alertness and energy.',
                'is_active' => true,
                'is_featured' => false,
                'sort_order' => 5,
                'settings' => [
                    'monaural' => [
                        'enabled' => true,
                        'source' => 'generated',
                        'carrier_hz' => 200,
                        'start_hz' => 10.0,
                        'end_hz' => 12.0,
                        'duration_seconds' => 900, // 15 minutes
                        'curve' => 'linear',
                        'oscillation_hz' => 0,
                        'oscillation_period_seconds' => 16,
                        'volume' => 0.18,
                    ],
                    'voice' => [
                        'enabled' => true,
                        'volume' => 0.80,
                    ],
                ],
            ],
            [
                'key' => 'nap-recovery',
                'name' => 'Quick Nap & Recovery',
                'category' => 'sleep',
                'suggested_use' => 'Quick 20-minute power nap or recovery session',
                'description' => 'Isochronic tones drop quickly to theta waves (4–5 Hz) for rapid relaxation and brief restorative rest.',
                'is_active' => true,
                'is_featured' => false,
                'sort_order' => 6,
                'settings' => [
                    'isochronic' => [
                        'enabled' => true,
                        'source' => 'generated',
                        'carrier_hz' => 180,
                        'start_hz' => 10.0,
                        'end_hz' => 4.0,
                        'duration_seconds' => 1200, // 20 minutes
                        'curve' => 'smoothstep',
                        'oscillation_hz' => 0,
                        'oscillation_period_seconds' => 16,
                        'pulse_depth' => 0.80,
                        'pulse_shape' => 'smooth',
                        'volume' => 0.10,
                    ],
                    'nature' => [
                        'enabled' => true,
                        'track_slug' => 'rain',
                        'volume' => 0.15,
                    ],
                    'voice' => [
                        'enabled' => true,
                        'volume' => 0.60,
                    ],
                ],
            ],
            [
                'key' => 'deep-sleep-isochronic',
                'name' => 'Deep Sleep (Isochronic)',
                'category' => 'sleep',
                'suggested_use' => 'Gradual evening relaxation using audible rhythmic pulses',
                'description' => 'Isochronic pulse rate descends from 5 Hz to 0.8 Hz over 45 minutes.',
                'is_active' => true,
                'is_featured' => false,
                'sort_order' => 7,
                'settings' => [
                    'isochronic' => [
                        'enabled' => true,
                        'source' => 'generated',
                        'carrier_hz' => 180,
                        'start_hz' => 5.0,
                        'end_hz' => 0.8,
                        'duration_seconds' => 2700,
                        'curve' => 'smoothstep',
                        'oscillation_hz' => 0,
                        'oscillation_period_seconds' => 16,
                        'pulse_depth' => 0.85,
                        'pulse_shape' => 'smooth',
                        'volume' => 0.10,
                    ],
                ],
            ],
            [
                'key' => 'wind-down-isochronic',
                'name' => 'Wind Down (Isochronic)',
                'category' => 'relax',
                'suggested_use' => 'A 25-minute pulsed-tone relaxation session',
                'description' => 'Isochronic pulse rate descends from 6 Hz to 3 Hz over 25 minutes.',
                'is_active' => true,
                'is_featured' => false,
                'sort_order' => 8,
                'settings' => [
                    'isochronic' => [
                        'enabled' => true,
                        'source' => 'generated',
                        'carrier_hz' => 180,
                        'start_hz' => 6.0,
                        'end_hz' => 3.0,
                        'duration_seconds' => 1500,
                        'curve' => 'smoothstep',
                        'oscillation_hz' => 0,
                        'oscillation_period_seconds' => 16,
                        'pulse_depth' => 0.80,
                        'pulse_shape' => 'smooth',
                        'volume' => 0.10,
                    ],
                ],
            ],
            [
                'key' => 'focus-work-isochronic',
                'name' => 'Focus & Productivity (Isochronic)',
                'category' => 'focus',
                'suggested_use' => 'A gently varying pulse for work or study',
                'description' => 'Isochronic pulse rate continuously oscillates from 7.6 Hz to 8.0 Hz.',
                'is_active' => true,
                'is_featured' => false,
                'sort_order' => 9,
                'settings' => [
                    'isochronic' => [
                        'enabled' => true,
                        'source' => 'generated',
                        'carrier_hz' => 180,
                        'start_hz' => 7.8,
                        'end_hz' => 7.8,
                        'duration_seconds' => 3600,
                        'curve' => 'oscillating',
                        'oscillation_hz' => 0.2,
                        'oscillation_period_seconds' => 16,
                        'pulse_depth' => 0.75,
                        'pulse_shape' => 'smooth',
                        'volume' => 0.10,
                    ],
                ],
            ],
        ];

        foreach ($presets as $preset) {
            DynamicSoundscapePreset::firstOrCreate(
                ['key' => $preset['key']],
                $preset
            );
        }
    }
}
