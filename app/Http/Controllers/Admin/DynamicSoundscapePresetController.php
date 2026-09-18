<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DynamicSoundscapePreset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DynamicSoundscapePresetController extends Controller
{
    public function index(): View
    {
        $presets = DynamicSoundscapePreset::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(25);

        return view('admin.soundscapes.presets.index', [
            'presets' => $presets,
        ]);
    }

    public function create(): View
    {
        return view('admin.soundscapes.presets.create', [
            'categories' => $this->getCategories(),
            'curveTypes' => $this->getCurveTypes(),
            'pulseShapes' => $this->getPulseShapes(),
            'noiseColors' => config('soundscapes.options.noise_colors', []),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->validationRules());
        $validated['is_active'] = $request->boolean('is_active');
        $validated['is_featured'] = $request->boolean('is_featured');
        $validated['key'] = Str::slug($validated['name']);
        
        // Ensure unique key
        $originalKey = $validated['key'];
        $counter = 1;
        while (DynamicSoundscapePreset::where('key', $validated['key'])->exists()) {
            $validated['key'] = "{$originalKey}-{$counter}";
            $counter++;
        }

        // Parse and validate settings
        $settings = $this->parseSettings($request);
        $this->validateSettings($settings);
        $validated['settings'] = $settings;

        DynamicSoundscapePreset::create($validated);

        return redirect()->route('admin.soundscape-presets.index')
            ->with('success', "Preset '{$validated['name']}' created successfully.");
    }

    public function edit(DynamicSoundscapePreset $preset): View
    {
        return view('admin.soundscapes.presets.edit', [
            'preset' => $preset,
            'categories' => $this->getCategories(),
            'curveTypes' => $this->getCurveTypes(),
            'pulseShapes' => $this->getPulseShapes(),
            'noiseColors' => config('soundscapes.options.noise_colors', []),
        ]);
    }

    public function update(Request $request, DynamicSoundscapePreset $preset): RedirectResponse
    {
        $validated = $request->validate($this->validationRules());
        $validated['is_active'] = $request->boolean('is_active');
        $validated['is_featured'] = $request->boolean('is_featured');
        
        // Parse and validate settings
        $settings = $this->parseSettings($request);
        $this->validateSettings($settings);
        $validated['settings'] = $settings;

        $preset->update($validated);

        return redirect()->route('admin.soundscape-presets.index')
            ->with('success', "Preset '{$preset->name}' updated successfully.");
    }

    public function destroy(DynamicSoundscapePreset $preset): RedirectResponse
    {
        $name = $preset->name;
        $preset->delete();

        return redirect()->route('admin.soundscape-presets.index')
            ->with('success', "Preset '{$name}' deleted successfully.");
    }

    public function reorder(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'preset_ids' => ['required', 'array'],
            'preset_ids.*' => ['integer', 'min:1'],
        ]);

        foreach ($validated['preset_ids'] as $index => $presetId) {
            DynamicSoundscapePreset::where('id', $presetId)
                ->update(['sort_order' => $index]);
        }

        return back()->with('success', 'Preset order updated.');
    }

    public function toggleActive(DynamicSoundscapePreset $preset): RedirectResponse
    {
        $preset->update(['is_active' => ! $preset->is_active]);
        $status = $preset->is_active ? 'activated' : 'deactivated';

        return back()->with('success', "Preset {$status}.");
    }

    public function toggleFeatured(DynamicSoundscapePreset $preset): RedirectResponse
    {
        $preset->update(['is_featured' => ! $preset->is_featured]);
        $status = $preset->is_featured ? 'featured' : 'unfeatured';

        return back()->with('success', "Preset {$status}.");
    }

    private function validationRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'suggested_use' => ['nullable', 'string', 'max:500'],
            'category' => ['required', 'string', Rule::in(array_keys($this->getCategories()))],
            'is_active' => ['sometimes', 'boolean'],
            'is_featured' => ['sometimes', 'boolean'],
            // Monaural settings
            'monaural_enabled' => ['sometimes', 'boolean'],
            'monaural_source' => ['sometimes', 'string', 'in:generated'],
            'monaural_carrier_hz' => ['nullable', 'required_if:monaural_enabled,1', 'numeric', 'between:40,1000'],
            'monaural_start_hz' => ['nullable', 'required_if:monaural_enabled,1', 'numeric', 'between:0.5,40'],
            'monaural_end_hz' => ['nullable', 'required_if:monaural_enabled,1', 'numeric', 'between:0.5,40'],
            'monaural_duration_seconds' => ['nullable', 'required_if:monaural_enabled,1', 'integer', 'between:300,7200'],
            'monaural_curve' => ['nullable', 'required_if:monaural_enabled,1', 'string', 'in:linear,smoothstep,oscillating'],
            'monaural_oscillation_hz' => ['sometimes', 'numeric', 'between:0,5'],
            'monaural_oscillation_period_seconds' => ['nullable', 'required_if:monaural_curve,oscillating', 'numeric', 'between:2,300'],
            'monaural_volume' => ['sometimes', 'numeric', 'between:0,1'],
            // Isochronic settings
            'isochronic_enabled' => ['sometimes', 'boolean'],
            'isochronic_source' => ['sometimes', 'string', 'in:generated'],
            'isochronic_carrier_hz' => ['nullable', 'required_if:isochronic_enabled,1', 'numeric', 'between:40,1000'],
            'isochronic_start_hz' => ['nullable', 'required_if:isochronic_enabled,1', 'numeric', 'between:0.5,40'],
            'isochronic_end_hz' => ['nullable', 'required_if:isochronic_enabled,1', 'numeric', 'between:0.5,40'],
            'isochronic_duration_seconds' => ['nullable', 'required_if:isochronic_enabled,1', 'integer', 'between:300,7200'],
            'isochronic_curve' => ['nullable', 'required_if:isochronic_enabled,1', 'string', 'in:linear,smoothstep,oscillating'],
            'isochronic_oscillation_hz' => ['sometimes', 'numeric', 'between:0,5'],
            'isochronic_oscillation_period_seconds' => ['nullable', 'required_if:isochronic_curve,oscillating', 'numeric', 'between:2,300'],
            'isochronic_pulse_depth' => ['sometimes', 'numeric', 'between:0,1'],
            'isochronic_pulse_shape' => ['sometimes', 'string', 'in:smooth,sharp'],
            'isochronic_volume' => ['sometimes', 'numeric', 'between:0,1'],
            // Nature settings
            'nature_enabled' => ['sometimes', 'boolean'],
            'nature_track_slug' => ['sometimes', 'nullable', 'string', 'max:120'],
            'nature_volume' => ['sometimes', 'numeric', 'between:0,1'],
            // Voice settings
            'voice_enabled' => ['sometimes', 'boolean'],
            'voice_volume' => ['sometimes', 'numeric', 'between:0,1'],
            // Noise settings
            'noise_enabled' => ['sometimes', 'boolean'],
            'noise_color' => ['sometimes', 'string', Rule::in(config('soundscapes.options.noise_colors', []))],
            'noise_volume' => ['sometimes', 'numeric', 'between:0,1'],
        ];
    }

    private function parseSettings(Request $request): array
    {
        $settings = [
            'monaural' => $this->parseMonauralSettings($request),
            'isochronic' => $this->parseIsochronicSettings($request),
            'nature' => $this->parseNatureSettings($request),
            'voice' => $this->parseVoiceSettings($request),
            'noise' => $this->parseNoiseSettings($request),
        ];

        // Remove empty sections
        return array_filter($settings, function (array $section): bool {
            return isset($section['enabled']) && $section['enabled'];
        });
    }

    private function parseMonauralSettings(Request $request): array
    {
        if (! $request->boolean('monaural_enabled')) {
            return ['enabled' => false];
        }

        return [
            'enabled' => true,
            'source' => $request->input('monaural_source', 'generated'),
            'carrier_hz' => (float) $request->input('monaural_carrier_hz', 180),
            'start_hz' => (float) $request->input('monaural_start_hz'),
            'end_hz' => (float) $request->input('monaural_end_hz'),
            'duration_seconds' => (int) $request->input('monaural_duration_seconds'),
            'curve' => $request->input('monaural_curve', 'smoothstep'),
            'oscillation_hz' => (float) ($request->input('monaural_oscillation_hz') ?? 0),
            'oscillation_period_seconds' => (float) ($request->input('monaural_oscillation_period_seconds') ?? 16),
            'volume' => (float) $request->input('monaural_volume', 0.15),
        ];
    }

    private function parseIsochronicSettings(Request $request): array
    {
        if (! $request->boolean('isochronic_enabled')) {
            return ['enabled' => false];
        }

        return [
            'enabled' => true,
            'source' => $request->input('isochronic_source', 'generated'),
            'carrier_hz' => (float) $request->input('isochronic_carrier_hz', 180),
            'start_hz' => (float) $request->input('isochronic_start_hz'),
            'end_hz' => (float) $request->input('isochronic_end_hz'),
            'duration_seconds' => (int) $request->input('isochronic_duration_seconds'),
            'curve' => $request->input('isochronic_curve', 'smoothstep'),
            'oscillation_hz' => (float) ($request->input('isochronic_oscillation_hz') ?? 0),
            'oscillation_period_seconds' => (float) ($request->input('isochronic_oscillation_period_seconds') ?? 16),
            'pulse_depth' => (float) $request->input('isochronic_pulse_depth', 0.85),
            'pulse_shape' => $request->input('isochronic_pulse_shape', 'smooth'),
            'volume' => (float) $request->input('isochronic_volume', 0.12),
        ];
    }

    private function parseNatureSettings(Request $request): array
    {
        if (! $request->boolean('nature_enabled')) {
            return ['enabled' => false];
        }

        return [
            'enabled' => true,
            'track_slug' => $request->input('nature_track_slug'),
            'volume' => (float) $request->input('nature_volume', 0.18),
        ];
    }

    private function parseVoiceSettings(Request $request): array
    {
        if (! $request->boolean('voice_enabled')) {
            return ['enabled' => false];
        }

        return [
            'enabled' => true,
            'volume' => (float) $request->input('voice_volume', 0.80),
        ];
    }

    private function parseNoiseSettings(Request $request): array
    {
        if (! $request->boolean('noise_enabled')) {
            return ['enabled' => false];
        }

        return [
            'enabled' => true,
            'color' => $request->input('noise_color', 'pink'),
            'volume' => (float) $request->input('noise_volume', 0.05),
        ];
    }

    private function getCategories(): array
    {
        return [
            'sleep' => 'Sleep & Rest',
            'focus' => 'Focus & Productivity',
            'meditation' => 'Meditation',
            'relax' => 'Relaxation',
            'energy' => 'Energy Boost',
            'custom' => 'Custom',
        ];
    }

    private function getCurveTypes(): array
    {
        return [
            'linear' => 'Linear ramp',
            'smoothstep' => 'Smooth ease-in/out (recommended)',
            'oscillating' => 'Continuous oscillation',
        ];
    }

    private function getPulseShapes(): array
    {
        return [
            'smooth' => 'Smooth pulses',
            'sharp' => 'Sharp pulses',
        ];
    }

    private function validateSettings(array $settings): void
    {
        try {
            DynamicSoundscapePreset::validateSettings($settings);
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withMessages([
                'settings' => $exception->getMessage(),
            ]);
        }
    }
}
