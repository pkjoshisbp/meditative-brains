<?php

namespace App\Services;

use App\Models\MentalFitnessPlaylist;
use App\Models\SoundscapeLayerTrack;
use App\Models\TtsAudioProduct;
use App\Models\TtsMotivationMessage;
use App\Models\TtsSourceCategory;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class MentalFitnessPlaylistService
{
    public function __construct(
        private BackgroundMusicService $backgroundMusicService,
        private AudioSecurityService $audioSecurityService,
    ) {}

    public function rules(bool $creating = true): array
    {
        $required = $creating ? 'required' : 'sometimes';

        return [
            'name' => [$required, 'string', 'min:1', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'product_ids' => $creating
                ? ['nullable', 'required_without:tts_track_ids', 'array', 'max:100']
                : ['sometimes', 'array', 'max:100'],
            'product_ids.*' => ['integer', 'distinct', 'exists:tts_audio_products,id'],
            'tts_track_ids' => $creating
                ? ['nullable', 'required_without:product_ids', 'array', 'max:100']
                : ['sometimes', 'array', 'max:100'],
            'tts_track_ids.*' => ['integer', 'distinct', 'exists:tts_motivation_messages,id'],
            'selection_mode' => ['sometimes', 'string', 'in:whole_category,selected_tracks,mixed'],
            'playback_config' => [$required, 'array'],
            'playback_config.repeat_count' => ['sometimes', 'integer', 'between:1,20'],
            'playback_config.loop_playlist' => ['sometimes', 'boolean'],
            'playback_config.message_interval_seconds' => ['sometimes', 'integer', 'between:0,86400'],
            'playback_config.repeat_message_interval_seconds' => ['sometimes', 'integer', 'between:0,3600'],
            'playback_config.repeat_interval_seconds' => ['sometimes', 'integer', 'between:0,86400'],
            'playback_config.fade_in' => ['sometimes', 'boolean'],
            'playback_config.fade_out' => ['sometimes', 'boolean'],
            'background_music' => ['sometimes', 'array'],
            'background_music.track_id' => ['nullable', 'string', 'max:150'],
            'background_music.volume' => ['sometimes', 'numeric', 'between:0,1'],
            'background_music.loop' => ['sometimes', 'boolean'],
            'voice' => ['sometimes', 'array'],
            'voice.volume' => ['sometimes', 'numeric', 'between:0,1'],
            'daily_nudge_defaults' => ['sometimes', 'array'],
            'daily_nudge_defaults.duration_minutes' => ['sometimes', 'integer', 'between:1,1440'],
            'sound_layers' => ['sometimes', 'array', 'max:20'],
            'sound_layers.*.track_id' => ['required', 'integer', 'distinct', 'exists:soundscape_layer_tracks,id'],
            'sound_layers.*.volume' => ['required', 'numeric', 'between:0,1'],
            'sound_layers.*.enabled' => ['sometimes', 'boolean'],
        ];
    }

    public function settings(array $validated, ?array $existing = null): array
    {
        $defaults = [
            'playback_config' => [
                'repeat_count' => 1,
                'loop_playlist' => false,
                'message_interval_seconds' => 60,
                'repeat_message_interval_seconds' => 2,
                'repeat_interval_seconds' => 0,
                'fade_in' => false,
                'fade_out' => false,
            ],
            'background_music' => [
                'track_id' => null,
                'volume' => 0.40,
                'loop' => true,
            ],
            'voice' => ['volume' => 1.0],
            'daily_nudge_defaults' => ['duration_minutes' => 60],
        ];
        $current = array_replace_recursive($defaults, $existing ?? []);

        foreach (['playback_config', 'background_music', 'voice', 'daily_nudge_defaults'] as $section) {
            if (array_key_exists($section, $validated)) {
                $current[$section] = array_replace($current[$section] ?? [], $validated[$section]);
            }
        }

        $current['playback_config']['repeat_count'] = (int) $current['playback_config']['repeat_count'];
        $current['playback_config']['loop_playlist'] = (bool) $current['playback_config']['loop_playlist'];
        $current['playback_config']['message_interval_seconds'] = (int) $current['playback_config']['message_interval_seconds'];
        $current['playback_config']['repeat_message_interval_seconds'] = (int) $current['playback_config']['repeat_message_interval_seconds'];
        $current['playback_config']['repeat_interval_seconds'] = (int) $current['playback_config']['repeat_interval_seconds'];
        $current['playback_config']['fade_in'] = (bool) $current['playback_config']['fade_in'];
        $current['playback_config']['fade_out'] = (bool) $current['playback_config']['fade_out'];
        $current['background_music']['volume'] = (float) $current['background_music']['volume'];
        $current['background_music']['loop'] = (bool) $current['background_music']['loop'];
        $current['voice']['volume'] = (float) $current['voice']['volume'];
        $current['daily_nudge_defaults']['duration_minutes'] = (int) $current['daily_nudge_defaults']['duration_minutes'];

        return $current;
    }

    public function assertAssets(array $validated): void
    {
        $trackId = $validated['background_music']['track_id'] ?? null;
        if ($trackId && ! $this->backgroundMusicService->findTrack($trackId)) {
            throw ValidationException::withMessages([
                'background_music.track_id' => ['The selected background music track is unavailable.'],
            ]);
        }

        if (! isset($validated['sound_layers'])) {
            return;
        }

        $activeIds = SoundscapeLayerTrack::query()
            ->where('is_active', true)
            ->whereIn('id', collect($validated['sound_layers'])->pluck('track_id'))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        foreach ($validated['sound_layers'] as $index => $layer) {
            if (! in_array((int) $layer['track_id'], $activeIds, true)) {
                throw ValidationException::withMessages([
                    "sound_layers.$index.track_id" => ['The selected sound layer is inactive.'],
                ]);
            }
        }
    }

    public function assertProductAccess(User $user, array $productIds, string $field = 'product_ids'): void
    {
        $products = TtsAudioProduct::active()->whereIn('id', $productIds)->get()->keyBy('id');

        foreach (array_values($productIds) as $index => $productId) {
            $product = $products->get($productId);
            $categoryAccess = $product
                ? $user->hasTtsCategoryAccessExtended($product->category)
                : ['has_access' => false];
            if (! $product || (! $user->hasTtsProductAccess($product->id) && ! $categoryAccess['has_access'])) {
                throw ValidationException::withMessages([
                    "$field.$index" => ['You do not have access to this active track.'],
                ]);
            }
        }
    }

    public function assertTrackAccess(User $user, array $trackIds, string $field = 'tts_track_ids'): void
    {
        $tracks = TtsMotivationMessage::with('sourceCategory')
            ->whereIn('id', $trackIds)
            ->get()
            ->keyBy('id');

        foreach (array_values($trackIds) as $index => $trackId) {
            $track = $tracks->get($trackId);
            if (! $track || ! $this->userCanAccessTrack($user, $track)) {
                throw ValidationException::withMessages([
                    "$field.$index" => ['You do not have access to this TTS track category.'],
                ]);
            }
        }
    }

    public function assertSelection(array $validated, ?MentalFitnessPlaylist $playlist = null): void
    {
        $productIds = array_key_exists('product_ids', $validated)
            ? $validated['product_ids']
            : ($playlist?->products()->pluck('tts_audio_products.id')->all() ?? []);
        $trackIds = array_key_exists('tts_track_ids', $validated)
            ? $validated['tts_track_ids']
            : ($playlist?->ttsTracks()->pluck('tts_motivation_messages.id')->all() ?? []);

        if ($productIds === [] && $trackIds === []) {
            throw ValidationException::withMessages([
                'product_ids' => ['Select at least one whole category or individual TTS track.'],
            ]);
        }

        $actualMode = $this->selectionMode($productIds, $trackIds);
        if (isset($validated['selection_mode']) && $validated['selection_mode'] !== $actualMode) {
            throw ValidationException::withMessages([
                'selection_mode' => ["Selection mode must be {$actualMode} for the supplied IDs."],
            ]);
        }
    }

    public function syncRelations(MentalFitnessPlaylist $playlist, array $validated): void
    {
        if (array_key_exists('product_ids', $validated)) {
            $productOrder = collect(array_values($validated['product_ids']))
                ->mapWithKeys(fn ($id, $position) => [(int) $id => ['position' => $position]])
                ->all();
            $playlist->products()->detach();
            $playlist->products()->attach($productOrder);
        }

        if (array_key_exists('tts_track_ids', $validated)) {
            $trackOrder = collect(array_values($validated['tts_track_ids']))
                ->mapWithKeys(fn ($id, $position) => [(int) $id => ['position' => $position]])
                ->all();
            $playlist->ttsTracks()->detach();
            $playlist->ttsTracks()->attach($trackOrder);
        }

        if (array_key_exists('sound_layers', $validated)) {
            $playlist->layers()->sync(collect(array_values($validated['sound_layers']))
                ->mapWithKeys(fn (array $layer, int $position) => [
                    (int) $layer['track_id'] => [
                        'position' => $position,
                        'volume' => (float) $layer['volume'],
                        'is_enabled' => (bool) ($layer['enabled'] ?? true),
                    ],
                ])->all());
        }
    }

    public function canAccess(MentalFitnessPlaylist $playlist, User $user): bool
    {
        return ((int) $playlist->user_id === (int) $user->id)
            || ($playlist->isAdminTemplate() && $playlist->is_published);
    }

    public function payload(MentalFitnessPlaylist $playlist, ?User $user = null): array
    {
        $playlist->loadMissing(['products', 'ttsTracks.sourceCategory', 'layers']);
        $unavailable = [];
        $products = $playlist->products->map(function (TtsAudioProduct $product) use ($user, &$unavailable): array {
            $categoryAccess = $user
                ? $user->hasTtsCategoryAccessExtended($product->category)
                : ['has_access' => true, 'access_type' => 'admin'];
            $hasProductAccess = $user ? $user->hasTtsProductAccess($product->id) : true;
            $hasAccess = $product->is_active && ($hasProductAccess || $categoryAccess['has_access']);
            if (! $hasAccess) {
                $unavailable[] = $product->id;
            }

            return [
                'id' => $product->id,
                'position' => (int) $product->pivot->position,
                'name' => $product->name,
                'category_key' => $product->backend_category_id ?: 'tts-product-'.$product->id,
                'category_name' => $product->backend_category_name ?: $product->name,
                'language' => $product->language,
                'message_count' => collect($product->audio_urls ?? [])->filter()->count(),
                'has_access' => $hasAccess,
                'detail_url' => url('/api/tts/products/'.$product->id.'/detail'),
            ];
        })->values();

        $unavailableTrackIds = [];
        $ttsTracks = $playlist->ttsTracks->map(function (TtsMotivationMessage $track) use ($user, &$unavailableTrackIds): array {
            $hasAccess = ! $user || $this->userCanAccessTrack($user, $track);
            if (! $hasAccess) {
                $unavailableTrackIds[] = $track->id;
            }

            $audioUrls = $hasAccess ? $this->playableAudioUrls($track) : collect();
            [$categoryId, $categoryName] = $this->normalizedCategory($track->sourceCategory);

            return [
                'id' => $track->id,
                'position' => (int) $track->pivot->position,
                'track_name' => $track->track_name ?: 'Track '.$track->id,
                'category' => ['id' => $categoryId, 'name' => $categoryName],
                'source_category_id' => $track->source_category_id,
                'language' => $track->language,
                'speaker' => $track->speaker,
                'message_count' => count($track->messages ?? []),
                'audio_count' => $audioUrls->count(),
                'has_access' => $hasAccess,
                'audio_urls' => $audioUrls->values(),
                'messages' => $hasAccess ? collect($track->audio_urls ?? [])
                    ->map(fn ($url, $index) => $url ? (string) (($track->messages ?? [])[$index] ?? '') : null)
                    ->filter(fn ($text) => $text !== null)->values() : [],
            ];
        })->values();

        $layers = $playlist->layers->map(fn (SoundscapeLayerTrack $layer): array => [
            'id' => $layer->id,
            'position' => (int) $layer->pivot->position,
            'slug' => $layer->slug,
            'type' => $layer->type,
            'name' => $layer->name,
            'volume' => (float) $layer->pivot->volume,
            'enabled' => (bool) $layer->pivot->is_enabled,
            'is_active' => $layer->is_active,
            'download_url' => $layer->is_active ? URL::temporarySignedRoute(
                'api.soundscapes.layers.download',
                now()->addMinutes((int) config('soundscapes.download_url_minutes', 60)),
                ['track' => $layer],
            ) : null,
        ])->values();

        $settings = $this->settings([], $playlist->settings);
        $backgroundTrack = ! empty($settings['background_music']['track_id'])
            ? $this->backgroundMusicService->findTrack($settings['background_music']['track_id'])
            : null;

        return [
            'id' => $playlist->id,
            'name' => $playlist->name,
            'description' => $playlist->description,
            'source' => $playlist->source,
            'is_ready_made' => $playlist->isAdminTemplate(),
            'is_published' => $playlist->is_published,
            'editable' => $user && (int) $playlist->user_id === (int) $user->id,
            'can_use' => $unavailable === [] && $unavailableTrackIds === [],
            'unavailable_product_ids' => array_values($unavailable),
            'unavailable_tts_track_ids' => array_values($unavailableTrackIds),
            'selection_mode' => $this->selectionMode(
                $products->pluck('id')->all(),
                $ttsTracks->pluck('id')->all(),
            ),
            'product_ids' => $products->pluck('id')->all(),
            'products' => $products,
            'tts_track_ids' => $ttsTracks->pluck('id')->all(),
            'tts_tracks' => $ttsTracks,
            'playback_config' => $settings['playback_config'],
            'background_music' => array_merge($settings['background_music'], [
                'track' => $backgroundTrack,
            ]),
            'voice' => $settings['voice'],
            'daily_nudge_defaults' => $settings['daily_nudge_defaults'],
            'sound_layers' => $layers,
            'sort_order' => $playlist->sort_order,
            'created_at' => $playlist->created_at?->toIso8601String(),
            'updated_at' => $playlist->updated_at?->toIso8601String(),
        ];
    }

    private function selectionMode(array $productIds, array $trackIds): string
    {
        if ($productIds !== [] && $trackIds !== []) {
            return 'mixed';
        }

        return $trackIds !== [] ? 'selected_tracks' : 'whole_category';
    }

    private function userCanAccessTrack(User $user, TtsMotivationMessage $track): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        [$categoryId, $categoryName] = $this->normalizedCategory($track->sourceCategory);
        foreach (array_unique(array_filter([$categoryName, $track->sourceCategory?->category])) as $name) {
            if ($user->hasTtsCategoryAccessExtended($name)['has_access']) {
                return true;
            }
        }

        $categoryIds = array_unique(array_filter([
            (string) $track->source_category_id,
            $track->sourceCategory?->mongo_id,
            (string) $categoryId,
            TtsSourceCategory::find($categoryId)?->mongo_id,
        ]));
        $categoryNames = array_unique(array_filter([$categoryName, $track->sourceCategory?->category]));
        $productIds = TtsAudioProduct::active()
            ->where(function ($query) use ($categoryIds, $categoryNames): void {
                $query->whereIn('backend_category_id', $categoryIds)
                    ->orWhereIn('backend_category_name', $categoryNames);
            })
            ->pluck('id');

        return $productIds->contains(fn ($productId) => $user->hasTtsProductAccess($productId));
    }

    private function normalizedCategory(?TtsSourceCategory $category): array
    {
        if (! $category) {
            return [null, null];
        }

        $parts = preg_split('/\s+[\-–—]\s+/', $category->category, 2);
        if (count($parts) === 2) {
            $parent = TtsSourceCategory::where('category', $parts[0])->first();
            if ($parent) {
                return [$parent->id, $parent->category];
            }
        }

        return [$category->id, $category->category];
    }

    private function playableAudioUrls(TtsMotivationMessage $track)
    {
        return collect($track->audio_urls ?? [])->map(function ($url) {
            if (! is_string($url) || ! str_contains($url, '/audio/signed-stream')) {
                return $url;
            }

            parse_str((string) parse_url($url, PHP_URL_QUERY), $params);
            $encryptedPath = isset($params['path']) ? base64_decode((string) $params['path'], true) : false;
            if (! is_string($encryptedPath) || $encryptedPath === '' || ! Storage::disk('local')->exists($encryptedPath)) {
                return $url;
            }

            $preview = isset($params['preview']) && is_numeric($params['preview']) ? (int) $params['preview'] : null;

            return $this->audioSecurityService->generateSignedUrl($encryptedPath, $preview, 60 * 24);
        })->filter()->values();
    }
}
