<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SoundscapeLayerTrack;
use App\Services\BackgroundMusicService;
use App\Services\SoundscapeSettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SoundscapeController extends Controller
{
    public function catalog(
        SoundscapeSettingsService $settingsService,
        BackgroundMusicService $backgroundMusicService,
    ): JsonResponse {
        $layers = SoundscapeLayerTrack::query()
            ->where('is_active', true)
            ->orderBy('type')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (SoundscapeLayerTrack $track): array => $this->layerPayload($track));
        $coreLayers = $layers->where('is_core', true);

        return response()->json([
            'data' => array_merge($settingsService->catalog(), [
                'background_music_tracks' => $backgroundMusicService->listTracks(),
                'layer_tracks' => $layers->values(),
                'layer_tracks_by_type' => $layers->groupBy('type')->map->values(),
                'core_download' => [
                    'policy' => 'download_and_cache_on_catalog_sync',
                    'track_count' => $coreLayers->count(),
                    'total_size_bytes' => $coreLayers->sum('size_bytes'),
                ],
            ]),
        ]);
    }

    public function download(SoundscapeLayerTrack $track): BinaryFileResponse
    {
        abort_unless(
            $track->is_active
            && $track->file_path
            && Storage::disk('local')->exists($track->file_path),
            404
        );

        return response()->file(Storage::disk('local')->path($track->file_path), [
            'Content-Type' => $track->mime_type,
            'Content-Disposition' => 'inline; filename="'.$track->slug.'.'.$track->format.'"',
            'Cache-Control' => 'private, max-age=3600',
            'ETag' => '"'.$track->sha256.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function layerPayload(SoundscapeLayerTrack $track): array
    {
        return [
            'id' => $track->id,
            'slug' => $track->slug,
            'type' => $track->type,
            'name' => $track->name,
            'description' => $track->description,
            'parameters' => [
                'beat_hz' => $track->beat_hz,
                'carrier_hz' => $track->carrier_hz,
                'frequency_hz' => $track->frequency_hz,
                'noise_color' => $track->noise_color,
            ],
            'default_volume' => $track->default_volume,
            'loop' => true,
            'is_core' => $track->is_core,
            'format' => $track->format,
            'mime_type' => $track->mime_type,
            'duration_ms' => $track->duration_ms,
            'size_bytes' => $track->size_bytes,
            'sha256' => $track->sha256,
            'version' => $track->updated_at?->getTimestamp(),
            'download_url' => URL::temporarySignedRoute(
                'api.soundscapes.layers.download',
                now()->addMinutes((int) config('soundscapes.download_url_minutes', 60)),
                ['track' => $track],
            ),
        ];
    }
}
