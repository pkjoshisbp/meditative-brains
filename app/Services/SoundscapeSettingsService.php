<?php

namespace App\Services;

use App\Models\DynamicSoundscapePreset;
use Illuminate\Validation\Rule;

class SoundscapeSettingsService
{
    public function catalog(): array
    {
        // Static presets from config
        $staticPresets = collect(config('soundscapes.presets', []))
            ->map(function (array $preset, string $key): array {
                return [
                    'key' => $key,
                    'name' => $preset['name'],
                    'suggested_use' => $preset['suggested_use'] ?? null,
                    'type' => 'preset',
                    'editable' => false,
                    'save_as_only' => true,
                    'settings' => $this->resolve($key),
                ];
            })
            ->values()
            ->all();

        // Dynamic presets from database
        $dynamicPresets = DynamicSoundscapePreset::activeCatalog()->all();

        $allPresets = array_merge($staticPresets, $dynamicPresets);

        return [
            'version' => 1,
            'playback_model' => [
                'recommended_mode' => 'client_side_mix',
                'independent_players' => true,
                'server_rendering_available' => false,
                'mixing_location' => 'flutter_device',
                'layer_assets_download_once' => true,
            ],
            'medical_disclaimer' => 'Preset names describe suggested listening contexts only and are not medical or therapeutic claims.',
            'options' => config('soundscapes.options', []),
            'default_settings' => $this->resolve(),
            'presets' => $allPresets,
            'dynamic_presets_available' => count($dynamicPresets) > 0,
        ];
    }

    public function hasPreset(?string $presetKey): bool
    {
        return $presetKey !== null
            && (array_key_exists($presetKey, config('soundscapes.presets', []))
                || DynamicSoundscapePreset::query()
                    ->where('key', $presetKey)
                    ->where('is_active', true)
                    ->exists());
    }

    public function presetKeys(): array
    {
        return array_values(array_unique(array_merge(
            array_keys(config('soundscapes.presets', [])),
            DynamicSoundscapePreset::query()
                ->where('is_active', true)
                ->pluck('key')
                ->all(),
        )));
    }

    public function resolve(?string $presetKey = null, array $overrides = [], ?array $base = null): array
    {
        $settings = $base ?? config('soundscapes.default_settings', []);

        if ($presetKey !== null) {
            if (array_key_exists($presetKey, config('soundscapes.presets', []))) {
                $settings = $this->merge($settings, config("soundscapes.presets.{$presetKey}.settings", []));
            } else {
                $dynamicSettings = DynamicSoundscapePreset::query()
                    ->where('key', $presetKey)
                    ->where('is_active', true)
                    ->value('settings');

                if (is_string($dynamicSettings)) {
                    $dynamicSettings = json_decode($dynamicSettings, true, flags: JSON_THROW_ON_ERROR);
                }

                if (is_array($dynamicSettings)) {
                    $settings = $this->merge($settings, $dynamicSettings);
                }
            }
        }

        return $this->normalise($this->merge($settings, $overrides));
    }

    public function validationRules(string $prefix = 'settings'): array
    {
        $noiseColors = config('soundscapes.options.noise_colors', ['white', 'pink', 'brown']);

        return [
            $prefix => ['sometimes', 'array'],
            "{$prefix}.selection" => ['sometimes', 'array'],
            "{$prefix}.selection.product_ids" => ['sometimes', 'array', 'max:100'],
            "{$prefix}.selection.product_ids.*" => ['integer', 'min:1'],
            "{$prefix}.background_music" => ['sometimes', 'array'],
            "{$prefix}.background_music.track_id" => ['nullable', 'string', 'max:150'],
            "{$prefix}.background_music.volume" => ['sometimes', 'numeric', 'between:0,1'],
            "{$prefix}.background_music.loop" => ['sometimes', 'boolean'],
            "{$prefix}.isochronic" => ['sometimes', 'array'],
            "{$prefix}.isochronic.enabled" => ['sometimes', 'boolean'],
            "{$prefix}.isochronic.source" => ['sometimes', 'string', 'in:generated,file'],
            "{$prefix}.isochronic.beat_hz" => ['sometimes', 'numeric', 'between:0.5,40'],
            "{$prefix}.isochronic.carrier_hz" => ['sometimes', 'numeric', 'between:40,1000'],
            "{$prefix}.isochronic.start_hz" => ['sometimes', 'numeric', 'between:0.5,40'],
            "{$prefix}.isochronic.end_hz" => ['sometimes', 'numeric', 'between:0.5,40'],
            "{$prefix}.isochronic.duration_seconds" => ['sometimes', 'integer', 'between:300,7200'],
            "{$prefix}.isochronic.curve" => ['sometimes', 'string', 'in:linear,smoothstep,oscillating'],
            "{$prefix}.isochronic.oscillation_hz" => ['sometimes', 'numeric', 'between:0,5'],
            "{$prefix}.isochronic.oscillation_period_seconds" => ['sometimes', 'numeric', 'between:2,300'],
            "{$prefix}.isochronic.pulse_depth" => ['sometimes', 'numeric', 'between:0,1'],
            "{$prefix}.isochronic.pulse_shape" => ['sometimes', 'string', 'in:smooth,sharp'],
            "{$prefix}.isochronic.volume" => ['sometimes', 'numeric', 'between:0,1'],
            "{$prefix}.monaural" => ['sometimes', 'array'],
            "{$prefix}.monaural.enabled" => ['sometimes', 'boolean'],
            "{$prefix}.monaural.source" => ['sometimes', 'string', 'in:generated,file'],
            "{$prefix}.monaural.beat_hz" => ['sometimes', 'numeric', 'between:0.5,40'],
            "{$prefix}.monaural.carrier_hz" => ['sometimes', 'numeric', 'between:40,1000'],
            "{$prefix}.monaural.start_hz" => ['sometimes', 'numeric', 'between:0.5,40'],
            "{$prefix}.monaural.end_hz" => ['sometimes', 'numeric', 'between:0.5,40'],
            "{$prefix}.monaural.duration_seconds" => ['sometimes', 'integer', 'between:300,7200'],
            "{$prefix}.monaural.curve" => ['sometimes', 'string', 'in:linear,smoothstep,oscillating'],
            "{$prefix}.monaural.oscillation_hz" => ['sometimes', 'numeric', 'between:0,5'],
            "{$prefix}.monaural.oscillation_period_seconds" => ['sometimes', 'numeric', 'between:2,300'],
            "{$prefix}.monaural.volume" => ['sometimes', 'numeric', 'between:0,1'],
            "{$prefix}.noise" => ['sometimes', 'array'],
            "{$prefix}.noise.enabled" => ['sometimes', 'boolean'],
            "{$prefix}.noise.color" => ['sometimes', 'string', Rule::in($noiseColors)],
            "{$prefix}.noise.volume" => ['sometimes', 'numeric', 'between:0,1'],
            "{$prefix}.nature" => ['sometimes', 'array'],
            "{$prefix}.nature.enabled" => ['sometimes', 'boolean'],
            "{$prefix}.nature.track_slug" => ['nullable', 'string', 'max:120'],
            "{$prefix}.nature.volume" => ['sometimes', 'numeric', 'between:0,1'],
            "{$prefix}.solfeggio" => ['sometimes', 'array'],
            "{$prefix}.solfeggio.enabled" => ['sometimes', 'boolean'],
            "{$prefix}.solfeggio.frequency_hz" => ['sometimes', 'numeric', 'between:20,20000'],
            "{$prefix}.solfeggio.volume" => ['sometimes', 'numeric', 'between:0,1'],
            "{$prefix}.voice" => ['sometimes', 'array'],
            "{$prefix}.voice.enabled" => ['sometimes', 'boolean'],
            "{$prefix}.voice.volume" => ['sometimes', 'numeric', 'between:0,1'],
            "{$prefix}.playback" => ['sometimes', 'array'],
            "{$prefix}.playback.repeat_count" => ['sometimes', 'integer', 'between:1,20'],
            "{$prefix}.playback.loop_playlist" => ['sometimes', 'boolean'],
            "{$prefix}.playback.message_interval_seconds" => ['sometimes', 'integer', 'between:0,3600'],
            "{$prefix}.playback.repeat_message_interval_seconds" => ['sometimes', 'integer', 'between:0,3600'],
            "{$prefix}.playback.repeat_interval_seconds" => ['sometimes', 'integer', 'between:0,3600'],
            "{$prefix}.playback.fade_in" => ['sometimes', 'boolean'],
            "{$prefix}.playback.fade_out" => ['sometimes', 'boolean'],
        ];
    }

    private function normalise(array $settings): array
    {
        $settings['selection']['product_ids'] = array_values(array_unique(array_map(
            'intval',
            $settings['selection']['product_ids'] ?? []
        )));

        foreach (['background_music', 'isochronic', 'monaural', 'noise', 'nature', 'solfeggio', 'voice'] as $section) {
            if (array_key_exists('enabled', $settings[$section] ?? [])) {
                $settings[$section]['enabled'] = (bool) $settings[$section]['enabled'];
            }
            if (array_key_exists('volume', $settings[$section] ?? [])) {
                $settings[$section]['volume'] = (float) $settings[$section]['volume'];
            }
        }

        $settings['background_music']['loop'] = (bool) ($settings['background_music']['loop'] ?? true);

        foreach (['isochronic', 'monaural'] as $section) {
            foreach (['beat_hz', 'carrier_hz', 'start_hz', 'end_hz', 'oscillation_hz', 'oscillation_period_seconds', 'pulse_depth'] as $key) {
                if (array_key_exists($key, $settings[$section] ?? [])) {
                    $settings[$section][$key] = (float) $settings[$section][$key];
                }
            }
            if (array_key_exists('duration_seconds', $settings[$section] ?? [])) {
                $settings[$section]['duration_seconds'] = (int) $settings[$section]['duration_seconds'];
            }
        }

        $settings['solfeggio']['frequency_hz'] = (float) $settings['solfeggio']['frequency_hz'];

        foreach (['repeat_count', 'message_interval_seconds', 'repeat_message_interval_seconds', 'repeat_interval_seconds'] as $key) {
            $settings['playback'][$key] = (int) $settings['playback'][$key];
        }
        foreach (['loop_playlist', 'fade_in', 'fade_out'] as $key) {
            $settings['playback'][$key] = (bool) $settings['playback'][$key];
        }

        return $settings;
    }

    private function merge(array $base, array $overrides): array
    {
        foreach ($overrides as $key => $value) {
            if (is_array($value)
                && isset($base[$key])
                && is_array($base[$key])
                && ! array_is_list($base[$key])) {
                $base[$key] = $this->merge($base[$key], $value);
            } else {
                $base[$key] = $value;
            }
        }

        return $base;
    }
}
