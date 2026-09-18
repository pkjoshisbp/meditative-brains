<?php

namespace App\Livewire\Admin;

use App\Models\MentalFitnessPlaylist;
use App\Models\SoundscapeLayerTrack;
use App\Models\TtsAudioProduct;
use App\Models\TtsMotivationMessage;
use App\Services\BackgroundMusicService;
use App\Services\MentalFitnessPlaylistService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;

class DailyNudgePlaylistManager extends Component
{
    public ?int $editingId = null;

    public string $name = '';

    public string $description = '';

    public array $productIds = [];

    public array $productOrders = [];

    public array $ttsTrackIds = [];

    public array $ttsTrackOrders = [];

    public int $messageIntervalSeconds = 60;

    public int $repeatCount = 1;

    public int $repeatMessageIntervalSeconds = 2;

    public int $repeatIntervalSeconds = 0;

    public bool $loopPlaylist = false;

    public bool $fadeIn = false;

    public bool $fadeOut = false;

    public string $backgroundMusicTrack = '';

    public float $backgroundMusicVolume = 0.4;

    public bool $backgroundMusicLoop = true;

    public float $voiceVolume = 1.0;

    public array $layerSelections = [];

    public array $layerVolumes = [];

    public bool $isPublished = true;

    public int $sortOrder = 0;

    public int $durationMinutes = 60;

    public array $products = [];

    public array $ttsTracks = [];

    public array $layers = [];

    public array $backgroundTracks = [];

    public array $playlists = [];

    public function mount(BackgroundMusicService $backgroundMusicService): void
    {
        $this->products = TtsAudioProduct::active()
            ->orderBy('language')->orderBy('sort_order')->orderBy('name')
            ->get(['id', 'name', 'backend_category_name', 'language'])
            ->map(fn (TtsAudioProduct $product) => [
                'id' => $product->id,
                'name' => $product->backend_category_name ?: $product->name,
                'language' => $product->language,
            ])->all();
        foreach ($this->products as $position => $product) {
            $this->productOrders[$product['id']] = $position + 1;
        }
        $this->ttsTracks = TtsMotivationMessage::query()
            ->with('sourceCategory:id,category')
            ->orderBy('language')->orderBy('source_category_id')->orderBy('track_name')
            ->get(['id', 'source_category_id', 'track_name', 'language', 'messages', 'audio_urls'])
            ->map(fn (TtsMotivationMessage $track) => [
                'id' => $track->id,
                'name' => $track->track_name ?: 'Track '.$track->id,
                'category' => $track->sourceCategory?->category ?: 'Uncategorized',
                'language' => $track->language,
                'message_count' => count($track->messages ?? []),
                'audio_count' => collect($track->audio_urls ?? [])->filter()->count(),
            ])
            ->filter(fn (array $track) => $track['audio_count'] > 0)
            ->values()
            ->all();
        foreach ($this->ttsTracks as $position => $track) {
            $this->ttsTrackOrders[$track['id']] = $position + 1;
        }
        $this->layers = SoundscapeLayerTrack::query()
            ->where('is_active', true)->orderBy('type')->orderBy('sort_order')->orderBy('name')
            ->get(['id', 'name', 'type', 'default_volume'])
            ->map(fn (SoundscapeLayerTrack $layer) => [
                'id' => $layer->id,
                'name' => $layer->name,
                'type' => $layer->type,
                'default_volume' => (float) $layer->default_volume,
            ])->all();
        foreach ($this->layers as $layer) {
            $this->layerSelections[$layer['id']] = false;
            $this->layerVolumes[$layer['id']] = $layer['default_volume'];
        }
        $this->backgroundTracks = $backgroundMusicService->listTracks();
        $this->loadPlaylists();
    }

    protected function rules(): array
    {
        return [
            'name' => [
                'required', 'string', 'min:1', 'max:120',
                Rule::unique('mental_fitness_playlists')->where(
                    fn ($query) => $query->where('source', 'admin')
                )->ignore($this->editingId),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'productIds' => ['array', 'max:100'],
            'productIds.*' => ['integer', 'distinct', 'exists:tts_audio_products,id'],
            'productOrders.*' => ['integer', 'min:1', 'max:1000'],
            'ttsTrackIds' => ['array', 'max:100'],
            'ttsTrackIds.*' => ['integer', 'distinct', 'exists:tts_motivation_messages,id'],
            'ttsTrackOrders.*' => ['integer', 'min:1', 'max:1000'],
            'messageIntervalSeconds' => ['required', 'integer', 'between:0,86400'],
            'repeatCount' => ['required', 'integer', 'between:1,20'],
            'repeatMessageIntervalSeconds' => ['required', 'integer', 'between:0,3600'],
            'repeatIntervalSeconds' => ['required', 'integer', 'between:0,86400'],
            'backgroundMusicTrack' => ['nullable', 'string', 'max:150'],
            'backgroundMusicVolume' => ['required', 'numeric', 'between:0,1'],
            'voiceVolume' => ['required', 'numeric', 'between:0,1'],
            'layerVolumes.*' => ['numeric', 'between:0,1'],
            'isPublished' => ['boolean'],
            'sortOrder' => ['required', 'integer', 'min:0'],
            'durationMinutes' => ['required', 'integer', 'between:1,1440'],
        ];
    }

    public function save(MentalFitnessPlaylistService $service): void
    {
        $this->productIds = array_values(array_unique(array_map('intval', $this->productIds)));
        usort($this->productIds, fn (int $left, int $right): int =>
            ((int) ($this->productOrders[$left] ?? PHP_INT_MAX))
            <=> ((int) ($this->productOrders[$right] ?? PHP_INT_MAX))
        );
        $this->ttsTrackIds = array_values(array_unique(array_map('intval', $this->ttsTrackIds)));
        usort($this->ttsTrackIds, fn (int $left, int $right): int =>
            ((int) ($this->ttsTrackOrders[$left] ?? PHP_INT_MAX))
            <=> ((int) ($this->ttsTrackOrders[$right] ?? PHP_INT_MAX))
        );
        $this->validate();
        if ($this->productIds === [] && $this->ttsTrackIds === []) {
            $this->addError('ttsSelection', 'Select at least one whole category or individual TTS track.');

            return;
        }
        $payload = $this->payload();
        $service->assertAssets($payload);
        $service->assertSelection($payload);

        DB::transaction(function () use ($service, $payload): void {
            $playlist = $this->editingId
                ? MentalFitnessPlaylist::query()->where('source', 'admin')->findOrFail($this->editingId)
                : new MentalFitnessPlaylist(['source' => 'admin', 'user_id' => null]);

            $playlist->fill([
                'name' => trim($this->name),
                'description' => trim($this->description) ?: null,
                'settings' => $service->settings($payload, $playlist->exists ? $playlist->settings : null),
                'is_published' => $this->isPublished,
                'sort_order' => $this->sortOrder,
            ])->save();
            $service->syncRelations($playlist, $payload);
        });

        session()->flash('success', $this->editingId ? 'Ready playlist updated.' : 'Ready playlist created.');
        $this->resetForm();
        $this->loadPlaylists();
    }

    public function edit(int $id): void
    {
        $playlist = MentalFitnessPlaylist::query()
            ->where('source', 'admin')->with(['products', 'ttsTracks', 'layers'])->findOrFail($id);
        $settings = $playlist->settings;
        $this->editingId = $playlist->id;
        $this->name = $playlist->name;
        $this->description = (string) $playlist->description;
        $this->productIds = $playlist->products->pluck('id')->map(fn ($id) => (int) $id)->all();
        foreach ($playlist->products as $position => $product) {
            $this->productOrders[$product->id] = $position + 1;
        }
        $this->ttsTrackIds = $playlist->ttsTracks->pluck('id')->map(fn ($id) => (int) $id)->all();
        foreach ($playlist->ttsTracks as $position => $track) {
            $this->ttsTrackOrders[$track->id] = $position + 1;
        }
        $this->messageIntervalSeconds = (int) $settings['playback_config']['message_interval_seconds'];
        $this->repeatCount = (int) $settings['playback_config']['repeat_count'];
        $this->repeatMessageIntervalSeconds = (int) $settings['playback_config']['repeat_message_interval_seconds'];
        $this->repeatIntervalSeconds = (int) $settings['playback_config']['repeat_interval_seconds'];
        $this->loopPlaylist = (bool) $settings['playback_config']['loop_playlist'];
        $this->fadeIn = (bool) $settings['playback_config']['fade_in'];
        $this->fadeOut = (bool) $settings['playback_config']['fade_out'];
        $this->backgroundMusicTrack = (string) ($settings['background_music']['track_id'] ?? '');
        $this->backgroundMusicVolume = (float) $settings['background_music']['volume'];
        $this->backgroundMusicLoop = (bool) $settings['background_music']['loop'];
        $this->voiceVolume = (float) $settings['voice']['volume'];
        $this->isPublished = $playlist->is_published;
        $this->sortOrder = $playlist->sort_order;
        $this->durationMinutes = (int) ($settings['daily_nudge_defaults']['duration_minutes'] ?? 60);
        foreach ($this->layers as $layer) {
            $selected = $playlist->layers->firstWhere('id', $layer['id']);
            $this->layerSelections[$layer['id']] = (bool) $selected;
            $this->layerVolumes[$layer['id']] = $selected
                ? (float) $selected->pivot->volume
                : $layer['default_volume'];
        }
        $this->resetValidation();
    }

    public function togglePublished(int $id): void
    {
        $playlist = MentalFitnessPlaylist::query()->where('source', 'admin')->findOrFail($id);
        $playlist->update(['is_published' => ! $playlist->is_published]);
        $this->loadPlaylists();
    }

    public function delete(int $id): void
    {
        $playlist = MentalFitnessPlaylist::query()->where('source', 'admin')->findOrFail($id);
        if ($playlist->dailyNudgeBlocks()->exists()) {
            session()->flash('warning', 'This playlist is used by a Daily Nudge and cannot be deleted. Unpublish it instead.');

            return;
        }
        $playlist->delete();
        if ($this->editingId === $id) {
            $this->resetForm();
        }
        session()->flash('success', 'Ready playlist deleted.');
        $this->loadPlaylists();
    }

    public function cancelEdit(): void
    {
        $this->resetForm();
    }

    private function payload(): array
    {
        $soundLayers = collect($this->layers)
            ->filter(fn (array $layer) => (bool) ($this->layerSelections[$layer['id']] ?? false))
            ->map(fn (array $layer) => [
                'track_id' => $layer['id'],
                'volume' => (float) ($this->layerVolumes[$layer['id']] ?? $layer['default_volume']),
                'enabled' => true,
            ])->values()->all();

        return [
            'product_ids' => $this->productIds,
            'tts_track_ids' => $this->ttsTrackIds,
            'playback_config' => [
                'repeat_count' => $this->repeatCount,
                'loop_playlist' => $this->loopPlaylist,
                'message_interval_seconds' => $this->messageIntervalSeconds,
                'repeat_message_interval_seconds' => $this->repeatMessageIntervalSeconds,
                'repeat_interval_seconds' => $this->repeatIntervalSeconds,
                'fade_in' => $this->fadeIn,
                'fade_out' => $this->fadeOut,
            ],
            'background_music' => [
                'track_id' => $this->backgroundMusicTrack ?: null,
                'volume' => $this->backgroundMusicVolume,
                'loop' => $this->backgroundMusicLoop,
            ],
            'voice' => ['volume' => $this->voiceVolume],
            'daily_nudge_defaults' => ['duration_minutes' => $this->durationMinutes],
            'sound_layers' => $soundLayers,
        ];
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->description = '';
        $this->productIds = [];
        $this->ttsTrackIds = [];
        foreach ($this->products as $position => $product) {
            $this->productOrders[$product['id']] = $position + 1;
        }
        foreach ($this->ttsTracks as $position => $track) {
            $this->ttsTrackOrders[$track['id']] = $position + 1;
        }
        $this->messageIntervalSeconds = 60;
        $this->repeatCount = 1;
        $this->repeatMessageIntervalSeconds = 2;
        $this->repeatIntervalSeconds = 0;
        $this->loopPlaylist = false;
        $this->fadeIn = false;
        $this->fadeOut = false;
        $this->backgroundMusicTrack = '';
        $this->backgroundMusicVolume = 0.4;
        $this->backgroundMusicLoop = true;
        $this->voiceVolume = 1.0;
        $this->isPublished = true;
        $this->sortOrder = 0;
        $this->durationMinutes = 60;
        foreach ($this->layers as $layer) {
            $this->layerSelections[$layer['id']] = false;
            $this->layerVolumes[$layer['id']] = $layer['default_volume'];
        }
        $this->resetValidation();
    }

    private function loadPlaylists(): void
    {
        $this->playlists = MentalFitnessPlaylist::query()
            ->where('source', 'admin')->withCount(['products', 'ttsTracks', 'layers', 'dailyNudgeBlocks'])
            ->orderBy('sort_order')->orderBy('name')->get()->toArray();
    }

    public function render()
    {
        return view('livewire.admin.daily-nudge-playlist-manager')->layout('components.layouts.admin', [
            'title' => 'Daily Nudge Ready Playlists - Mental Fitness Store',
            'header' => 'Daily Nudge Ready Playlists',
        ]);
    }
}
