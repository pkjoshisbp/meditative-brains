<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DynamicSoundscapePreset extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'name',
        'description',
        'suggested_use',
        'category',
        'settings',
        'is_active',
        'is_featured',
        'sort_order',
    ];

    protected $casts = [
        'settings' => 'array',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'sort_order' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (DynamicSoundscapePreset $model): void {
            if (! $model->sort_order) {
                $model->sort_order = (int) static::query()->max('sort_order') + 1;
            }
        });
    }

    /**
     * Get all active presets for the API catalog.
     */
    public static function activeCatalog()
    {
        return static::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (self $preset): array => $preset->toApiResponse());
    }

    /**
     * Format preset for API response.
     */
    public function toApiResponse(): array
    {
        return [
            'key' => $this->key,
            'name' => $this->name,
            'description' => $this->description,
            'suggested_use' => $this->suggested_use,
            'category' => $this->category,
            'is_featured' => $this->is_featured,
            'type' => 'dynamic_preset',
            'editable' => false,
            'save_as_only' => true,
            'settings' => $this->settings,
        ];
    }

    /**
     * Validate preset structure against expected schema.
     */
    public static function validateSettings(array $settings): array
    {
        $errors = [];

        // Validate monaural settings if present
        if (($settings['monaural']['enabled'] ?? false) === true) {
            $mono = $settings['monaural'];
            if (($mono['source'] ?? null) === 'generated') {
                $errors = array_merge($errors, self::validateMonauralSettings($mono));
            }
        }

        // Validate isochronic settings if present
        if (($settings['isochronic']['enabled'] ?? false) === true) {
            $iso = $settings['isochronic'];
            if (($iso['source'] ?? null) === 'generated') {
                $errors = array_merge($errors, self::validateIsochronicSettings($iso));
            }
        }

        // Validate nature/background settings
        if (isset($settings['nature']) && $settings['nature']['enabled'] ?? false) {
            $errors = array_merge($errors, self::validateNatureSettings($settings['nature']));
        }

        // Validate voice settings
        if (isset($settings['voice']) && $settings['voice']['enabled'] ?? false) {
            $errors = array_merge($errors, self::validateVoiceSettings($settings['voice']));
        }

        if ($errors) {
            throw new \InvalidArgumentException('Preset settings validation failed: '.implode(', ', $errors));
        }

        return $settings;
    }

    private static function validateMonauralSettings(array $settings): array
    {
        $errors = [];

        if (! in_array($settings['curve'] ?? null, ['linear', 'smoothstep', 'oscillating'], true)) {
            $errors[] = 'Monaural curve must be linear, smoothstep, or oscillating';
        }

        if (($settings['carrier_hz'] ?? 0) < 40 || $settings['carrier_hz'] > 1000) {
            $errors[] = 'Monaural carrier frequency must be between 40-1000 Hz';
        }

        if (($settings['start_hz'] ?? 0) < 0.5 || $settings['start_hz'] > 40) {
            $errors[] = 'Monaural start frequency must be between 0.5-40 Hz';
        }

        if (($settings['end_hz'] ?? 0) < 0.5 || $settings['end_hz'] > 40) {
            $errors[] = 'Monaural end frequency must be between 0.5-40 Hz';
        }

        if (($settings['duration_seconds'] ?? 0) < 300 || $settings['duration_seconds'] > 7200) {
            $errors[] = 'Monaural duration must be between 5-120 minutes';
        }

        if (($settings['volume'] ?? 0) < 0 || $settings['volume'] > 1) {
            $errors[] = 'Monaural volume must be between 0-1';
        }

        if (isset($settings['oscillation_hz']) && (abs($settings['oscillation_hz']) > 5)) {
            $errors[] = 'Monaural oscillation amplitude must not exceed ±5 Hz';
        }

        if (($settings['curve'] ?? null) === 'oscillating'
            && (($settings['oscillation_period_seconds'] ?? 0) < 2
                || $settings['oscillation_period_seconds'] > 300)) {
            $errors[] = 'Monaural oscillation period must be between 2-300 seconds';
        }

        return $errors;
    }

    private static function validateIsochronicSettings(array $settings): array
    {
        $errors = [];

        if (! in_array($settings['curve'] ?? null, ['linear', 'smoothstep', 'oscillating'], true)) {
            $errors[] = 'Isochronic curve must be linear, smoothstep, or oscillating';
        }

        if (! in_array($settings['pulse_shape'] ?? null, ['smooth', 'sharp'], true)) {
            $errors[] = 'Isochronic pulse shape must be smooth or sharp';
        }

        if (($settings['carrier_hz'] ?? 0) < 40 || $settings['carrier_hz'] > 1000) {
            $errors[] = 'Isochronic carrier frequency must be between 40-1000 Hz';
        }

        if (($settings['start_hz'] ?? 0) < 0.5 || $settings['start_hz'] > 40) {
            $errors[] = 'Isochronic start frequency must be between 0.5-40 Hz';
        }

        if (($settings['end_hz'] ?? 0) < 0.5 || $settings['end_hz'] > 40) {
            $errors[] = 'Isochronic end frequency must be between 0.5-40 Hz';
        }

        if (($settings['duration_seconds'] ?? 0) < 300 || $settings['duration_seconds'] > 7200) {
            $errors[] = 'Isochronic duration must be between 5-120 minutes';
        }

        if (($settings['volume'] ?? 0) < 0 || $settings['volume'] > 1) {
            $errors[] = 'Isochronic volume must be between 0-1';
        }

        if (($settings['pulse_depth'] ?? 0) < 0 || $settings['pulse_depth'] > 1) {
            $errors[] = 'Isochronic pulse depth must be between 0-1';
        }

        if (isset($settings['oscillation_hz']) && abs($settings['oscillation_hz']) > 5) {
            $errors[] = 'Isochronic oscillation amplitude must not exceed ±5 Hz';
        }

        if (($settings['curve'] ?? null) === 'oscillating'
            && (($settings['oscillation_period_seconds'] ?? 0) < 2
                || $settings['oscillation_period_seconds'] > 300)) {
            $errors[] = 'Isochronic oscillation period must be between 2-300 seconds';
        }

        return $errors;
    }

    private static function validateNatureSettings(array $settings): array
    {
        $errors = [];

        if (($settings['volume'] ?? 0) < 0 || $settings['volume'] > 1) {
            $errors[] = 'Nature track volume must be between 0-1';
        }

        if (empty($settings['track_slug'])) {
            $errors[] = 'Nature track slug is required when enabled';
        }

        return $errors;
    }

    private static function validateVoiceSettings(array $settings): array
    {
        $errors = [];

        if (($settings['volume'] ?? 0) < 0 || $settings['volume'] > 1) {
            $errors[] = 'Voice volume must be between 0-1';
        }

        return $errors;
    }
}
