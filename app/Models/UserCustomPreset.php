<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserCustomPreset extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'description',
        'settings',
        'is_default',
        'last_used_at',
    ];

    protected $casts = [
        'settings' => 'array',
        'is_default' => 'boolean',
        'last_used_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Set this as the user's default preset.
     */
    public function makeDefault(): void
    {
        // Unset other defaults for this user
        static::query()
            ->where('user_id', $this->user_id)
            ->where('id', '!=', $this->id)
            ->update(['is_default' => false]);

        // Set this as default
        $this->update(['is_default' => true]);
    }

    /**
     * Update last_used_at timestamp.
     */
    public function recordUsage(): void
    {
        $this->update(['last_used_at' => now()]);
    }

    /**
     * Get user's default preset or the most recently used.
     */
    public static function getDefaultForUser($userId)
    {
        return static::query()
            ->where('user_id', $userId)
            ->orderByDesc('is_default')
            ->orderByDesc('last_used_at')
            ->first();
    }

    /**
     * Validate custom preset settings against guardrails.
     */
    public static function validateSettings(array $settings): array
    {
        $errors = [];

        // Validate monaural settings if present
        if (($settings['monaural']['enabled'] ?? false) === true) {
            $mono = $settings['monaural'];
            $errors = array_merge($errors, self::validateMonauralSettings($mono));
        }

        // Validate isochronic settings if present
        if (($settings['isochronic']['enabled'] ?? false) === true) {
            $iso = $settings['isochronic'];
            $errors = array_merge($errors, self::validateIsochronicSettings($iso));
        }

        if ($errors) {
            throw new \InvalidArgumentException('Custom preset settings validation failed: '.implode(', ', $errors));
        }

        return $settings;
    }

    private static function validateMonauralSettings(array $settings): array
    {
        $errors = [];

        if (($settings['source'] ?? null) !== 'generated') {
            $errors[] = 'Monaural source must be generated';
        }

        if (($settings['carrier_hz'] ?? 0) < 120 || $settings['carrier_hz'] > 400) {
            $errors[] = 'Carrier frequency must be between 120-400 Hz (conservative range)';
        }

        if (($settings['start_hz'] ?? 0) < 0.5 || $settings['start_hz'] > 40) {
            $errors[] = 'Start frequency must be between 0.5-40 Hz';
        }

        if (($settings['end_hz'] ?? 0) < 0.5 || $settings['end_hz'] > 40) {
            $errors[] = 'End frequency must be between 0.5-40 Hz';
        }

        if (($settings['duration_seconds'] ?? 0) < 300 || $settings['duration_seconds'] > 7200) {
            $errors[] = 'Duration must be between 5-120 minutes';
        }

        if (($settings['volume'] ?? 0) < 0 || $settings['volume'] > 1) {
            $errors[] = 'Volume must be between 0-1';
        }

        if (isset($settings['oscillation_hz']) && (abs($settings['oscillation_hz']) > 5)) {
            $errors[] = 'Oscillation amplitude must not exceed ±5 Hz';
        }

        if (! in_array($settings['curve'] ?? null, ['linear', 'smoothstep', 'oscillating'], true)) {
            $errors[] = 'Monaural curve must be linear, smoothstep, or oscillating';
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

        if (($settings['source'] ?? null) !== 'generated') {
            $errors[] = 'Isochronic source must be generated';
        }

        if (($settings['carrier_hz'] ?? 0) < 120 || $settings['carrier_hz'] > 400) {
            $errors[] = 'Carrier frequency must be between 120-400 Hz (conservative range)';
        }

        if (($settings['start_hz'] ?? 0) < 0.5 || $settings['start_hz'] > 40) {
            $errors[] = 'Start frequency must be between 0.5-40 Hz';
        }

        if (($settings['end_hz'] ?? 0) < 0.5 || $settings['end_hz'] > 40) {
            $errors[] = 'End frequency must be between 0.5-40 Hz';
        }

        if (($settings['duration_seconds'] ?? 0) < 300 || $settings['duration_seconds'] > 7200) {
            $errors[] = 'Duration must be between 5-120 minutes';
        }

        if (($settings['volume'] ?? 0) < 0 || $settings['volume'] > 1) {
            $errors[] = 'Volume must be between 0-1';
        }

        if (($settings['pulse_depth'] ?? 0) < 0 || $settings['pulse_depth'] > 1) {
            $errors[] = 'Pulse depth must be between 0-1';
        }

        if (! in_array($settings['pulse_shape'] ?? null, ['smooth', 'sharp'], true)) {
            $errors[] = 'Isochronic pulse shape must be smooth or sharp';
        }

        if (! in_array($settings['curve'] ?? null, ['linear', 'smoothstep', 'oscillating'], true)) {
            $errors[] = 'Isochronic curve must be linear, smoothstep, or oscillating';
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
}
