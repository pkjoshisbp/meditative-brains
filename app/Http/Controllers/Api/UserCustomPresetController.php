<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserCustomPreset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class UserCustomPresetController extends Controller
{
    /**
     * Get all custom presets for the authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        $presets = UserCustomPreset::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('is_default')
            ->orderByDesc('last_used_at')
            ->get()
            ->map(fn (UserCustomPreset $preset): array => $this->presetToApiResponse($preset));

        return response()->json([
            'data' => $presets,
        ]);
    }

    /**
     * Create a new custom preset.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('user_custom_presets', 'name')
                    ->where(fn ($query) => $query->where('user_id', $request->user()->id)),
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'settings' => ['required', 'array'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        try {
            UserCustomPreset::validateSettings($validated['settings']);
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages([
                'settings' => $e->getMessage(),
            ]);
        }

        $validated['user_id'] = $request->user()->id;

        $preset = UserCustomPreset::create($validated);

        if ($validated['is_default'] ?? false) {
            $preset->makeDefault();
        }

        return response()->json([
            'data' => $this->presetToApiResponse($preset),
        ], 201);
    }

    /**
     * Get a specific custom preset.
     */
    public function show(Request $request, UserCustomPreset $preset): JsonResponse
    {
        $this->authorize('view', $preset);

        return response()->json([
            'data' => $this->presetToApiResponse($preset),
        ]);
    }

    /**
     * Update a custom preset.
     */
    public function update(Request $request, UserCustomPreset $preset): JsonResponse
    {
        $this->authorize('update', $preset);

        $validated = $request->validate([
            'name' => [
                'sometimes',
                'string',
                'max:120',
                Rule::unique('user_custom_presets', 'name')
                    ->where(fn ($query) => $query->where('user_id', $request->user()->id))
                    ->ignore($preset->id),
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'settings' => ['sometimes', 'array'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        if (isset($validated['settings'])) {
            try {
                UserCustomPreset::validateSettings($validated['settings']);
            } catch (\InvalidArgumentException $e) {
                throw ValidationException::withMessages([
                    'settings' => $e->getMessage(),
                ]);
            }
        }

        $preset->update($validated);

        if ($validated['is_default'] ?? false) {
            $preset->makeDefault();
        }

        return response()->json([
            'data' => $this->presetToApiResponse($preset),
        ]);
    }

    /**
     * Delete a custom preset.
     */
    public function destroy(Request $request, UserCustomPreset $preset): JsonResponse
    {
        $this->authorize('delete', $preset);

        $preset->delete();

        return response()->json(null, 204);
    }

    /**
     * Set a preset as the user's default.
     */
    public function makeDefault(Request $request, UserCustomPreset $preset): JsonResponse
    {
        $this->authorize('update', $preset);

        $preset->makeDefault();

        return response()->json([
            'data' => $this->presetToApiResponse($preset),
        ]);
    }

    /**
     * Record that a preset was used.
     */
    public function recordUsage(Request $request, UserCustomPreset $preset): JsonResponse
    {
        $this->authorize('update', $preset);

        $preset->recordUsage();

        return response()->json([
            'data' => $this->presetToApiResponse($preset),
        ]);
    }

    /**
     * Format preset for API response.
     */
    private function presetToApiResponse(UserCustomPreset $preset): array
    {
        return [
            'id' => $preset->id,
            'name' => $preset->name,
            'description' => $preset->description,
            'settings' => $preset->settings,
            'is_default' => $preset->is_default,
            'last_used_at' => $preset->last_used_at?->toIso8601String(),
            'created_at' => $preset->created_at->toIso8601String(),
            'updated_at' => $preset->updated_at->toIso8601String(),
        ];
    }
}
