<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SoundscapeLayerTrack;
use App\Services\SoundscapeLayerGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SoundscapeLayerController extends Controller
{
    public function index(): View
    {
        $tracks = SoundscapeLayerTrack::query()
            ->orderBy('type')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.soundscapes.layers', [
            'tracks' => $tracks,
            'totalSizeBytes' => $tracks->sum('size_bytes'),
            'coreSizeBytes' => $tracks->where('is_core', true)->sum('size_bytes'),
            'types' => SoundscapeLayerTrack::TYPES,
            'generatableTypes' => SoundscapeLayerTrack::GENERATABLE_TYPES,
            'noiseColors' => config('soundscapes.options.noise_colors', []),
        ]);
    }

    public function generate(Request $request, SoundscapeLayerGenerator $generator): RedirectResponse
    {
        $validated = $request->validate($this->creationRules());
        $slug = Str::slug($validated['name']);
        $this->ensureSlugAvailable($slug);

        $attributes = $this->trackAttributes($validated, $slug);
        $metadata = $generator->generate($attributes, (int) $validated['duration_seconds']);

        SoundscapeLayerTrack::create(array_merge($attributes, $metadata));

        return back()->with('success', "Generated {$validated['name']} as a compact M4A loop.");
    }

    public function upload(Request $request, SoundscapeLayerGenerator $generator): RedirectResponse
    {
        $validated = $request->validate(array_merge($this->metadataRules(), [
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(SoundscapeLayerTrack::GENERATABLE_TYPES)],
            'audio_file' => ['required', 'file', 'mimes:mp3,aac,m4a,wav,ogg', 'max:10240'],
        ]));
        $slug = Str::slug($validated['name']);
        $this->ensureSlugAvailable($slug);

        $attributes = $this->trackAttributes($validated, $slug);
        $metadata = $generator->normaliseUpload($request->file('audio_file'), $validated['type'], $slug);
        SoundscapeLayerTrack::create(array_merge($attributes, $metadata));

        return back()->with('success', "Uploaded and normalized {$validated['name']}.");
    }

    public function generateCommon(SoundscapeLayerGenerator $generator): RedirectResponse
    {
        set_time_limit(0);
        $created = 0;
        $skipped = 0;
        $failed = [];
        $duration = (int) config('soundscapes.common_library.duration_seconds', 30);

        foreach ($generator->commonDefinitions() as $definition) {
            if (SoundscapeLayerTrack::where('slug', $definition['slug'])->exists()) {
                $skipped++;

                continue;
            }

            try {
                $metadata = $generator->generate($definition, $duration);
                SoundscapeLayerTrack::create(array_merge($definition, $metadata, [
                    'is_active' => true,
                ]));
                $created++;
            } catch (\Throwable $exception) {
                $failed[] = $definition['name'].': '.$exception->getMessage();
            }
        }

        $message = "Common library complete: {$created} created, {$skipped} already present.";
        if ($failed !== []) {
            return back()->with('success', $message)->withErrors([
                'generation' => implode(' | ', $failed),
            ]);
        }

        return back()->with('success', $message);
    }

    public function update(Request $request, SoundscapeLayerTrack $track): RedirectResponse
    {
        $validated = $request->validate([
            'description' => ['nullable', 'string', 'max:1000'],
            'default_volume' => ['required', 'numeric', 'between:0,1'],
            'sort_order' => ['required', 'integer', 'between:0,10000'],
            'is_core' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $track->update([
            'description' => $validated['description'] ?? null,
            'default_volume' => $validated['default_volume'],
            'sort_order' => $validated['sort_order'],
            'is_core' => $request->boolean('is_core'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', "Updated {$track->name}.");
    }

    public function destroy(SoundscapeLayerTrack $track): RedirectResponse
    {
        $name = $track->name;
        $track->delete();

        return back()->with('success', "Deleted {$name} and its cached source file.");
    }

    public function preview(SoundscapeLayerTrack $track)
    {
        abort_unless($track->file_path && Storage::disk('local')->exists($track->file_path), 404);

        return response()->file(Storage::disk('local')->path($track->file_path), [
            'Content-Type' => $track->mime_type,
            'Content-Disposition' => 'inline; filename="'.$track->slug.'.'.$track->format.'"',
        ]);
    }

    private function creationRules(): array
    {
        return array_merge($this->metadataRules(), [
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(SoundscapeLayerTrack::TYPES)],
            'duration_seconds' => ['required', 'integer', 'between:10,120'],
            'beat_hz' => ['nullable', 'required_if:type,isochronic,monaural', 'numeric', 'between:0.5,40'],
            'carrier_hz' => ['nullable', 'required_if:type,isochronic,monaural', 'numeric', 'between:40,1000'],
            'frequency_hz' => ['nullable', 'required_if:type,solfeggio', 'numeric', 'between:20,20000'],
            'noise_color' => [
                'nullable',
                'required_if:type,noise',
                Rule::in(config('soundscapes.options.noise_colors', [])),
            ],
        ]);
    }

    private function metadataRules(): array
    {
        return [
            'description' => ['nullable', 'string', 'max:1000'],
            'default_volume' => ['required', 'numeric', 'between:0,1'],
            'is_core' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'between:0,10000'],
            'beat_hz' => ['nullable', 'numeric', 'between:0.5,40'],
            'carrier_hz' => ['nullable', 'numeric', 'between:40,1000'],
            'frequency_hz' => ['nullable', 'numeric', 'between:20,20000'],
            'noise_color' => ['nullable', Rule::in(config('soundscapes.options.noise_colors', []))],
        ];
    }

    private function trackAttributes(array $validated, string $slug): array
    {
        $usesBeat = in_array($validated['type'], ['isochronic', 'monaural'], true);

        return [
            'type' => $validated['type'],
            'name' => trim($validated['name']),
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'beat_hz' => $usesBeat ? ($validated['beat_hz'] ?? null) : null,
            'carrier_hz' => $usesBeat ? ($validated['carrier_hz'] ?? null) : null,
            'frequency_hz' => $validated['type'] === 'solfeggio' ? ($validated['frequency_hz'] ?? null) : null,
            'noise_color' => $validated['type'] === 'noise' ? ($validated['noise_color'] ?? null) : null,
            'default_volume' => $validated['default_volume'],
            'is_core' => (bool) ($validated['is_core'] ?? false),
            'is_active' => true,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ];
    }

    private function ensureSlugAvailable(string $slug): void
    {
        if ($slug === '' || SoundscapeLayerTrack::where('slug', $slug)->exists()) {
            throw ValidationException::withMessages([
                'name' => 'A layer track with this name already exists.',
            ]);
        }
    }
}
