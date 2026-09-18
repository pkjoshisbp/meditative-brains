<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SoundscapeProfile;
use App\Services\SoundscapeSettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SoundscapeProfileController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $profiles = $request->user()
            ->soundscapeProfiles()
            ->latest('updated_at')
            ->get()
            ->map(fn (SoundscapeProfile $profile): array => $this->payload($profile));

        return response()->json(['data' => $profiles]);
    }

    public function store(Request $request, SoundscapeSettingsService $settingsService): JsonResponse
    {
        $validated = $request->validate(array_merge([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('soundscape_profiles', 'name')
                    ->where(fn ($query) => $query->where('user_id', $request->user()->id)),
            ],
            'preset_key' => ['nullable', 'string', Rule::in($settingsService->presetKeys())],
        ], $settingsService->validationRules()));

        $profile = $request->user()->soundscapeProfiles()->create([
            'name' => trim($validated['name']),
            'source_preset_key' => $validated['preset_key'] ?? null,
            'settings' => $settingsService->resolve(
                $validated['preset_key'] ?? null,
                $validated['settings'] ?? [],
            ),
        ]);

        return response()->json(['data' => $this->payload($profile)], 201);
    }

    public function show(Request $request, SoundscapeProfile $profile): JsonResponse
    {
        $this->ensureOwned($request, $profile);

        return response()->json(['data' => $this->payload($profile)]);
    }

    public function update(
        Request $request,
        SoundscapeProfile $profile,
        SoundscapeSettingsService $settingsService,
    ): JsonResponse {
        $this->ensureOwned($request, $profile);

        $validated = $request->validate(array_merge([
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:100',
                Rule::unique('soundscape_profiles', 'name')
                    ->where(fn ($query) => $query->where('user_id', $request->user()->id))
                    ->ignore($profile->id),
            ],
        ], $settingsService->validationRules()));

        if (array_key_exists('name', $validated)) {
            $profile->name = trim($validated['name']);
        }
        if (array_key_exists('settings', $validated)) {
            $profile->settings = $settingsService->resolve(
                null,
                $validated['settings'],
                $profile->settings,
            );
        }
        $profile->save();

        return response()->json(['data' => $this->payload($profile->fresh())]);
    }

    public function destroy(Request $request, SoundscapeProfile $profile): JsonResponse
    {
        $this->ensureOwned($request, $profile);
        $profile->delete();

        return response()->json(null, 204);
    }

    private function ensureOwned(Request $request, SoundscapeProfile $profile): void
    {
        abort_unless((int) $profile->user_id === (int) $request->user()->id, 404);
    }

    private function payload(SoundscapeProfile $profile): array
    {
        return [
            'id' => $profile->id,
            'name' => $profile->name,
            'type' => 'user_profile',
            'editable' => true,
            'source_preset_key' => $profile->source_preset_key,
            'settings' => $profile->settings,
            'created_at' => $profile->created_at?->toIso8601String(),
            'updated_at' => $profile->updated_at?->toIso8601String(),
        ];
    }
}
