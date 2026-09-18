<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MentalFitnessPlaylist;
use App\Services\MentalFitnessPlaylistService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MentalFitnessPlaylistController extends Controller
{
    public function index(Request $request, MentalFitnessPlaylistService $service): JsonResponse
    {
        $playlists = MentalFitnessPlaylist::query()
            ->where('user_id', $request->user()->id)
            ->where('source', 'user')
            ->with(['products', 'ttsTracks.sourceCategory', 'layers'])
            ->latest('updated_at')
            ->get()
            ->map(fn (MentalFitnessPlaylist $playlist) => $service->payload($playlist, $request->user()));

        return response()->json(['data' => $playlists]);
    }

    public function readyMade(Request $request, MentalFitnessPlaylistService $service): JsonResponse
    {
        $playlists = MentalFitnessPlaylist::query()
            ->where('source', 'admin')
            ->where('is_published', true)
            ->with(['products', 'ttsTracks.sourceCategory', 'layers'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (MentalFitnessPlaylist $playlist) => $service->payload($playlist, $request->user()));

        return response()->json(['data' => $playlists]);
    }

    public function store(Request $request, MentalFitnessPlaylistService $service): JsonResponse
    {
        $validated = $request->validate(array_merge($service->rules(), [
            'name' => [
                'required', 'string', 'min:1', 'max:120',
                Rule::unique('mental_fitness_playlists')->where(
                    fn ($query) => $query->where('user_id', $request->user()->id)->where('source', 'user')
                ),
            ],
        ]));
        $service->assertAssets($validated);
        $service->assertSelection($validated);
        $service->assertProductAccess($request->user(), $validated['product_ids'] ?? []);
        $service->assertTrackAccess($request->user(), $validated['tts_track_ids'] ?? []);

        $playlist = DB::transaction(function () use ($request, $validated, $service) {
            $playlist = MentalFitnessPlaylist::create([
                'user_id' => $request->user()->id,
                'source' => 'user',
                'name' => trim($validated['name']),
                'description' => $validated['description'] ?? null,
                'settings' => $service->settings($validated),
                'is_published' => false,
            ]);
            $service->syncRelations($playlist, $validated);

            return $playlist;
        });

        return response()->json(['data' => $service->payload($playlist->fresh(), $request->user())], 201);
    }

    public function show(Request $request, int $playlist, MentalFitnessPlaylistService $service): JsonResponse
    {
        return response()->json([
            'data' => $service->payload($this->accessible($request, $playlist, $service), $request->user()),
        ]);
    }

    public function update(
        Request $request,
        int $playlist,
        MentalFitnessPlaylistService $service,
    ): JsonResponse {
        $model = $this->owned($request, $playlist);
        $validated = $request->validate(array_merge($service->rules(false), [
            'name' => [
                'sometimes', 'required', 'string', 'min:1', 'max:120',
                Rule::unique('mental_fitness_playlists')->where(
                    fn ($query) => $query->where('user_id', $request->user()->id)->where('source', 'user')
                )->ignore($model->id),
            ],
        ]));
        $service->assertAssets($validated);
        $service->assertSelection($validated, $model);
        if (isset($validated['product_ids'])) {
            $service->assertProductAccess($request->user(), $validated['product_ids']);
        }
        if (isset($validated['tts_track_ids'])) {
            $service->assertTrackAccess($request->user(), $validated['tts_track_ids']);
        }

        DB::transaction(function () use ($model, $validated, $service): void {
            $attributes = [];
            foreach (['name', 'description'] as $field) {
                if (array_key_exists($field, $validated)) {
                    $attributes[$field] = $field === 'name' ? trim($validated[$field]) : $validated[$field];
                }
            }
            if (array_intersect(['playback_config', 'background_music', 'voice', 'daily_nudge_defaults'], array_keys($validated))) {
                $attributes['settings'] = $service->settings($validated, $model->settings);
            }
            if ($attributes) {
                $model->update($attributes);
            }
            $service->syncRelations($model, $validated);
        });

        return response()->json(['data' => $service->payload($model->fresh(), $request->user())]);
    }

    public function destroy(Request $request, int $playlist): JsonResponse
    {
        $model = $this->owned($request, $playlist);
        if ($model->dailyNudgeBlocks()->exists()) {
            throw ValidationException::withMessages([
                'playlist' => ['This playlist is used by a Daily Nudge program and cannot be deleted.'],
            ]);
        }

        $model->delete();

        return response()->json(null, 204);
    }

    private function owned(Request $request, int $id): MentalFitnessPlaylist
    {
        return MentalFitnessPlaylist::query()
            ->where('source', 'user')
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);
    }

    private function accessible(
        Request $request,
        int $id,
        MentalFitnessPlaylistService $service,
    ): MentalFitnessPlaylist {
        $playlist = MentalFitnessPlaylist::findOrFail($id);
        abort_unless($service->canAccess($playlist, $request->user()), 404);

        return $playlist;
    }
}
