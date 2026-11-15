<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\AffiliateProfile;
use App\Models\Order;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\TtsAudioProduct;
use App\Models\TtsAudiobook;
use App\Models\TtsAudiobookChapter;
use App\Models\TtsMotivationMessage;
use App\Models\MentalFitnessPlaylist;
use App\Models\DailyNudgeProgram;
use App\Models\DailyNudgeProgramBlock;
use App\Models\SoundscapeLayerTrack;
use App\Models\RemotePlayerDevice;
use App\Services\AffiliateService;
use App\Services\AudioSecurityService;
use App\Services\BackgroundMusicService;
use App\Services\MentalFitnessPlaylistService;
use App\Services\StudentPricingService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class AccountController extends Controller
{
    public function __construct(private StudentPricingService $studentPricing, private AffiliateService $affiliateService)
    {
        $this->middleware('auth');
    }

    public function dashboard()
    {
        $user = Auth::user();
        $orderCount   = $user->orders()->count();
        $activeSubscription = $user->subscriptions()->where('status', 'active')->latest()->first();
        $recentOrders = $user->orders()->latest()->limit(3)->get();

        return view('account.dashboard', compact('user', 'orderCount', 'activeSubscription', 'recentOrders'));
    }

    public function library()
    {
        $user = Auth::user();
        $activeSubscription = $user->subscriptions()->active()->latest()->first();
        $activePlan = $activeSubscription
            ? SubscriptionPlan::where('slug', $activeSubscription->plan_type)->first()
            : null;

        $purchasedProducts = $user->getPurchasedProducts()
            ->load(['category', 'media', 'linkedAudiobook.chapters']);
        $purchasedTtsProducts = $user->completedTtsProductPurchases()
            ->with('product.linkedAudiobook.chapters')
            ->latest('purchased_at')
            ->get()
            ->pluck('product')
            ->filter()
            ->unique('id')
            ->values();

        $subscriptionProducts = collect();
        $subscriptionTtsProducts = collect();

        if ($activePlan?->includesMusicLibrary()) {
            $subscriptionProducts = Product::with(['category', 'media', 'linkedAudiobook.chapters'])
                ->where('is_active', true)->where('is_bundle', false)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();
        }

        if ($activePlan?->includesAllTtsCategories()) {
            $subscriptionTtsProducts = TtsAudioProduct::with('linkedAudiobook.chapters')
                ->active()
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();
        } elseif ($activePlan && $activePlan->getIncludedTtsCategories() !== []) {
            $subscriptionTtsProducts = TtsAudioProduct::with('linkedAudiobook.chapters')
                ->active()
                ->whereIn('category', $activePlan->getIncludedTtsCategories())
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();
        }

        $libraryProducts = $purchasedProducts
            ->merge($subscriptionProducts)
            ->unique('id')
            ->values();

        $libraryTtsProducts = $purchasedTtsProducts
            ->merge($subscriptionTtsProducts)
            ->unique('id')
            ->values();

        $readingProducts = $libraryProducts
            ->filter(fn (Product $product) => $product->pdf_file_path || $product->html_book_path || $product->html_book_url)
            ->values();
        $readingTtsProducts = $libraryTtsProducts
            ->filter(fn (TtsAudioProduct $product) => $product->pdf_file_path || $product->html_book_path || $product->html_book_url)
            ->values();

        $purchasedProductIds = $purchasedProducts->pluck('id')->all();
        $purchasedTtsProductIds = $purchasedTtsProducts->pluck('id')->all();

        return view('account.library', compact(
            'user',
            'libraryProducts',
            'libraryTtsProducts',
            'readingProducts',
            'readingTtsProducts',
            'activeSubscription',
            'activePlan',
            'purchasedProductIds',
            'purchasedTtsProductIds'
        ));
    }

    public function devices()
    {
        $user = Auth::user();
        $devices = $user->devices()
            ->orderByDesc('last_seen_at')
            ->orderByDesc('id')
            ->get();

        return view('account.devices', [
            'devices' => $devices,
            'deviceLimit' => $user->effectiveDeviceLimit(),
            'deviceCount' => $devices->count(),
        ]);
    }

    public function revokeDevice(string $deviceUuid)
    {
        $user = Auth::user();
        $device = $user->devices()->where('device_uuid', $deviceUuid)->firstOrFail();

        $user->tokens()
            ->where('name', $user::deviceTokenName($device->device_uuid))
            ->delete();
        $device->delete();

        return redirect()->route('account.devices')->with('success', 'Device logged out successfully.');
    }

    public function remotePlayer(Request $request)
    {
        $controllerUuid = $this->ensureWebRemoteController($request);

        return view('account.remote-player', [
            'devices' => $this->remotePlayerDevicesPayload($controllerUuid),
            'controllerUuid' => $controllerUuid,
        ]);
    }

    public function remotePlayerState(Request $request)
    {
        $controllerUuid = $this->ensureWebRemoteController($request);

        return response()->json([
            'data' => $this->remotePlayerDevicesPayload($controllerUuid),
        ]);
    }

    public function sendRemotePlayerCommand(Request $request, string $deviceUuid)
    {
        $controllerUuid = $this->ensureWebRemoteController($request);
        $payload = $request->input('payload', []);
        if (! is_array($payload)) {
            $payload = [];
        }

        $request->merge([
            'controller_device_uuid' => $controllerUuid,
            'payload' => $payload,
        ]);

        return app(\App\Http\Controllers\Api\RemotePlayerController::class)
            ->sendCommand($request, $deviceUuid);
    }

    private function ensureWebRemoteController(Request $request): string
    {
        $controllerUuid = (string) $request->session()->get('remote_player_controller_uuid', '');
        if ($controllerUuid === '') {
            $controllerUuid = 'web-'.Str::uuid()->toString();
            $request->session()->put('remote_player_controller_uuid', $controllerUuid);
        }

        RemotePlayerDevice::query()->updateOrCreate(
            [
                'user_id' => Auth::id(),
                'device_uuid' => $controllerUuid,
            ],
            [
                'name' => 'Web Customer Panel',
                'platform' => 'web',
                'capabilities' => ['controller'],
                'remote_control_enabled' => false,
                'last_seen_at' => now(),
            ]
        );

        return $controllerUuid;
    }

    private function remotePlayerDevicesPayload(string $controllerUuid)
    {
        $onlineAfter = now()->subSeconds(config('remote_player.online_seconds'));

        return RemotePlayerDevice::query()
            ->where('user_id', Auth::id())
            ->where('device_uuid', '!=', $controllerUuid)
            ->whereIn('platform', ['windows', 'macos'])
            ->where('remote_control_enabled', true)
            ->orderByDesc('last_seen_at')
            ->get()
            ->map(fn (RemotePlayerDevice $device) => [
                'device_uuid' => $device->device_uuid,
                'name' => $device->name,
                'platform' => $device->platform,
                'app_version' => $device->app_version,
                'online' => $device->last_seen_at?->greaterThanOrEqualTo($onlineAfter) ?? false,
                'state' => $device->player_state ?? [],
                'last_seen_at' => $device->last_seen_at?->toIso8601String(),
                'state_updated_at' => $device->state_updated_at?->toIso8601String(),
            ])
            ->values();
    }

    public function attentionGuide()
    {
        $serverGuides = \App\Models\TtsAttentionGuide::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(fn ($guide) => [
                'id' => 'server-'.$guide->id,
                'server_id' => $guide->id,
                'text' => $guide->text,
                'interval_seconds' => max(1, (int) round($guide->interval_ms / 1000)),
                'language' => $guide->language ?: 'en-US',
                'speaker' => $guide->speaker,
                'source' => 'server',
                'editable' => false,
            ])
            ->values();

        return view('account.attention-guide', compact('serverGuides'));
    }

    public function mentalFitnessMusic(BackgroundMusicService $backgroundMusicService)
    {
        $tracks = collect($backgroundMusicService->listTracks())
            ->map(fn (array $track) => [
                'id' => $track['id'],
                'name' => $track['name'],
                'description' => $track['description'] ?? '',
                'stream_url' => $track['stream_url'],
                'size_bytes' => $track['size_bytes'] ?? null,
            ])
            ->values();

        $layers = SoundscapeLayerTrack::query()
            ->where('is_active', true)
            ->orderBy('type')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (SoundscapeLayerTrack $track) => [
                'id' => $track->id,
                'slug' => $track->slug,
                'type' => $track->type,
                'name' => $track->name,
                'description' => $track->description,
                'default_volume' => (float) $track->default_volume,
                'download_url' => \Illuminate\Support\Facades\URL::temporarySignedRoute(
                    'api.soundscapes.layers.download',
                    now()->addMinutes((int) config('soundscapes.download_url_minutes', 60)),
                    ['track' => $track]
                ),
            ])
            ->values();

        return view('account.mental-fitness-music', compact('tracks', 'layers'));
    }

    public function dailyNudges(MentalFitnessPlaylistService $playlistService)
    {
        $user = Auth::user();

        $categories = TtsAudioProduct::active()
            ->orderBy('language')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->filter(function (TtsAudioProduct $product) use ($user) {
                $access = $user->hasTtsCategoryAccessExtended($product->category);

                return $user->hasTtsProductAccess($product->id) || ($access['has_access'] ?? false);
            })
            ->map(fn (TtsAudioProduct $product) => [
                'id' => $product->id,
                'name' => $product->backend_category_name ?: $product->name,
                'product_name' => $product->name,
                'category' => $product->category,
                'language' => $product->language,
                'message_count' => collect($product->audio_urls ?? [])->filter()->count(),
            ])
            ->values();

        $playlistModels = MentalFitnessPlaylist::query()
            ->where(function ($query) use ($user) {
                $query->where(function ($owned) use ($user) {
                    $owned->where('user_id', $user->id)->where('source', 'user');
                })->orWhere(function ($ready) {
                    $ready->where('source', 'admin')->where('is_published', true);
                });
            })
            ->with(['products', 'ttsTracks.sourceCategory', 'layers'])
            ->orderBy('source')
            ->orderBy('name')
            ->get();

        $playlists = $playlistModels
            ->filter(fn (MentalFitnessPlaylist $playlist) => $playlistService->canAccess($playlist, $user))
            ->map(fn (MentalFitnessPlaylist $playlist) => $playlistService->payload($playlist, $user))
            ->filter(fn (array $playlist) => $playlist['can_use'])
            ->values();

        $categoryPlayback = TtsAudioProduct::active()
            ->whereIn('id', $categories->pluck('id'))
            ->get()
            ->mapWithKeys(fn (TtsAudioProduct $product) => [
                (string) $product->id => [
                    'id' => $product->id,
                    'name' => $product->backend_category_name ?: $product->name,
                    'audio_urls' => $this->freshPlayableUrls($product->audio_urls ?? []),
                ],
            ]);

        $playlistPlayback = $playlistModels
            ->filter(fn (MentalFitnessPlaylist $playlist) => $playlists->contains(
                fn (array $item) => (int) $item['id'] === (int) $playlist->id
            ))
            ->mapWithKeys(fn (MentalFitnessPlaylist $playlist) => [
                (string) $playlist->id => $this->dailyNudgePlaylistPlaybackPayload($playlist, $playlistService, $user),
            ]);

        $programs = DailyNudgeProgram::query()
            ->where('user_id', $user->id)
            ->with(['blocks.product', 'blocks.playlist.products', 'blocks.playlist.ttsTracks.sourceCategory', 'blocks.playlist.layers'])
            ->latest('updated_at')
            ->get()
            ->map(fn (DailyNudgeProgram $program) => $this->dailyNudgePayload($program, $user, $playlistService))
            ->values();

        $timezones = collect([
            'UTC',
            'Asia/Kolkata',
            'Asia/Dubai',
            'Asia/Singapore',
            'Asia/Tokyo',
            'Europe/London',
            'Europe/Paris',
            'America/New_York',
            'America/Chicago',
            'America/Denver',
            'America/Los_Angeles',
            'Australia/Sydney',
        ])->merge($programs->pluck('timezone'))->filter()->unique()->values();

        return view('account.daily-nudges', compact(
            'user',
            'categories',
            'playlists',
            'programs',
            'timezones',
            'categoryPlayback',
            'playlistPlayback'
        ));
    }

    public function storeDailyNudge(Request $request, MentalFitnessPlaylistService $playlistService)
    {
        $validated = $this->validateDailyNudgeRequest($request);
        $this->assertDailyNudgeBlockAccess($validated['blocks'], Auth::user(), $playlistService);

        DB::transaction(function () use ($validated) {
            $program = DailyNudgeProgram::create([
                'user_id' => Auth::id(),
                'name' => trim($validated['name']),
                'timezone' => $validated['timezone'],
                'starts_at' => $validated['starts_at'] ?: null,
                'repeat_daily' => (bool) $validated['repeat_daily'],
                'is_enabled' => (bool) $validated['is_enabled'],
            ]);
            $this->replaceDailyNudgeBlocks($program, $validated['blocks']);
        });

        return redirect()->route('account.daily-nudges')->with('success', 'Daily Nudge program created.');
    }

    public function updateDailyNudge(
        Request $request,
        DailyNudgeProgram $program,
        MentalFitnessPlaylistService $playlistService
    ) {
        $this->assertOwnedDailyNudge($program);
        $validated = $this->validateDailyNudgeRequest($request);
        $this->assertDailyNudgeBlockAccess($validated['blocks'], Auth::user(), $playlistService);

        DB::transaction(function () use ($program, $validated) {
            $program->update([
                'name' => trim($validated['name']),
                'timezone' => $validated['timezone'],
                'starts_at' => $validated['starts_at'] ?: null,
                'repeat_daily' => (bool) $validated['repeat_daily'],
                'is_enabled' => (bool) $validated['is_enabled'],
            ]);
            $this->replaceDailyNudgeBlocks($program, $validated['blocks']);
        });

        return redirect()->route('account.daily-nudges')->with('success', 'Daily Nudge program updated.');
    }

    public function toggleDailyNudge(Request $request, DailyNudgeProgram $program)
    {
        $this->assertOwnedDailyNudge($program);
        $validated = $request->validate(['is_enabled' => 'required|boolean']);

        if ($validated['is_enabled'] && $program->repeat_daily && empty($program->starts_at)) {
            return back()->withErrors(['schedule' => 'Set a start time before enabling this repeating program.']);
        }

        $program->update(['is_enabled' => (bool) $validated['is_enabled']]);

        return redirect()->route('account.daily-nudges')->with('success', $program->is_enabled ? 'Daily Nudge enabled.' : 'Daily Nudge paused.');
    }

    public function deleteDailyNudge(DailyNudgeProgram $program)
    {
        $this->assertOwnedDailyNudge($program);
        $program->delete();

        return redirect()->route('account.daily-nudges')->with('success', 'Daily Nudge program deleted.');
    }

    private function validateDailyNudgeRequest(Request $request): array
    {
        $validated = $request->validate([
            'name' => 'required|string|min:1|max:120',
            'timezone' => 'required|string|timezone',
            'starts_at' => 'nullable|date_format:H:i',
            'repeat_daily' => 'required|boolean',
            'is_enabled' => 'required|boolean',
            'blocks' => 'required|array|min:1|max:24',
            'blocks.*.type' => 'required|in:category,playlist',
            'blocks.*.tts_audio_product_id' => 'nullable|integer|exists:tts_audio_products,id',
            'blocks.*.mental_fitness_playlist_id' => 'nullable|integer|exists:mental_fitness_playlists,id',
            'blocks.*.duration_minutes' => 'required|integer|min:1|max:1440',
            'blocks.*.interval_minutes' => 'nullable|integer|min:1|max:1440',
            'blocks.*.playback_order' => 'nullable|in:shuffled,sequential',
            'blocks.*.loop_after_exhaustion' => 'nullable|boolean',
        ]);

        foreach ($validated['blocks'] as $index => &$block) {
            if ($block['type'] === 'playlist') {
                if (empty($block['mental_fitness_playlist_id'])) {
                    throw ValidationException::withMessages([
                        "blocks.$index.mental_fitness_playlist_id" => ['Choose a playlist.'],
                    ]);
                }
                $block['tts_audio_product_id'] = null;
                $block['interval_minutes'] = null;
                $block['playback_order'] = 'sequential';
                $block['loop_after_exhaustion'] = true;
            } else {
                if (empty($block['tts_audio_product_id'])) {
                    throw ValidationException::withMessages([
                        "blocks.$index.tts_audio_product_id" => ['Choose a category.'],
                    ]);
                }
                $block['mental_fitness_playlist_id'] = null;
                $block['interval_minutes'] = (int) ($block['interval_minutes'] ?? 15);
                $block['playback_order'] = $block['playback_order'] ?? 'shuffled';
                $block['loop_after_exhaustion'] = (bool) ($block['loop_after_exhaustion'] ?? true);
            }
            $block['duration_minutes'] = (int) $block['duration_minutes'];
        }
        unset($block);

        if (collect($validated['blocks'])->sum('duration_minutes') > 1440) {
            throw ValidationException::withMessages([
                'blocks' => ['A Daily Nudge program cannot exceed 1,440 minutes (24 hours).'],
            ]);
        }

        $validated['repeat_daily'] = (bool) $validated['repeat_daily'];
        $validated['is_enabled'] = (bool) $validated['is_enabled'];
        if ($validated['repeat_daily'] && empty($validated['starts_at'])) {
            throw ValidationException::withMessages([
                'starts_at' => ['A start time is required when daily repetition is enabled.'],
            ]);
        }

        return $validated;
    }

    private function assertDailyNudgeBlockAccess(
        array $blocks,
        $user,
        MentalFitnessPlaylistService $playlistService
    ): void {
        foreach ($blocks as $index => $block) {
            if ($block['type'] === 'playlist') {
                $playlist = MentalFitnessPlaylist::with(['products', 'ttsTracks.sourceCategory'])
                    ->find($block['mental_fitness_playlist_id']);
                if (! $playlist || ! $playlistService->canAccess($playlist, $user)) {
                    throw ValidationException::withMessages([
                        "blocks.$index.mental_fitness_playlist_id" => ['The selected playlist is unavailable.'],
                    ]);
                }
                $playlistService->assertProductAccess(
                    $user,
                    $playlist->products->pluck('id')->all(),
                    "blocks.$index.mental_fitness_playlist_id"
                );
                $playlistService->assertTrackAccess(
                    $user,
                    $playlist->ttsTracks->pluck('id')->all(),
                    "blocks.$index.mental_fitness_playlist_id"
                );
                continue;
            }

            $product = TtsAudioProduct::active()->find($block['tts_audio_product_id']);
            $categoryAccess = $product
                ? $user->hasTtsCategoryAccessExtended($product->category)
                : ['has_access' => false];

            if (! $product || (! $user->hasTtsProductAccess($product->id) && ! ($categoryAccess['has_access'] ?? false))) {
                throw ValidationException::withMessages([
                    "blocks.$index.tts_audio_product_id" => ['You do not have access to this category.'],
                ]);
            }
        }
    }

    private function replaceDailyNudgeBlocks(DailyNudgeProgram $program, array $blocks): void
    {
        $program->blocks()->delete();
        foreach (array_values($blocks) as $position => $block) {
            $program->blocks()->create([
                'tts_audio_product_id' => $block['tts_audio_product_id'] ?? null,
                'mental_fitness_playlist_id' => $block['mental_fitness_playlist_id'] ?? null,
                'position' => $position,
                'duration_minutes' => $block['duration_minutes'],
                'interval_minutes' => $block['interval_minutes'] ?? null,
                'playback_order' => $block['playback_order'] ?? 'shuffled',
                'loop_after_exhaustion' => $block['loop_after_exhaustion'] ?? true,
            ]);
        }
    }

    private function assertOwnedDailyNudge(DailyNudgeProgram $program): void
    {
        abort_unless((int) $program->user_id === (int) Auth::id(), 404);
    }

    private function dailyNudgePayload(
        DailyNudgeProgram $program,
        $user,
        MentalFitnessPlaylistService $playlistService
    ): array {
        $program->loadMissing([
            'blocks.product',
            'blocks.playlist.products',
            'blocks.playlist.ttsTracks.sourceCategory',
            'blocks.playlist.layers',
        ]);

        return [
            'id' => $program->id,
            'name' => $program->name,
            'timezone' => $program->timezone ?: 'UTC',
            'starts_at' => $program->starts_at ? substr((string) $program->starts_at, 0, 5) : null,
            'repeat_daily' => (bool) $program->repeat_daily,
            'is_enabled' => (bool) $program->is_enabled,
            'total_duration_minutes' => $program->blocks->sum('duration_minutes'),
            'blocks' => $program->blocks->map(function (DailyNudgeProgramBlock $block) use ($user, $playlistService) {
                if ($block->playlist) {
                    return [
                        'id' => $block->id,
                        'type' => 'playlist',
                        'mental_fitness_playlist_id' => $block->mental_fitness_playlist_id,
                        'name' => $block->playlist->name,
                        'duration_minutes' => (int) $block->duration_minutes,
                        'playlist' => $playlistService->payload($block->playlist, $user),
                    ];
                }

                return [
                    'id' => $block->id,
                    'type' => 'category',
                    'tts_audio_product_id' => $block->tts_audio_product_id,
                    'name' => $block->product?->backend_category_name ?: $block->product?->name ?: 'Category',
                    'language' => $block->product?->language,
                    'duration_minutes' => (int) $block->duration_minutes,
                    'interval_minutes' => (int) ($block->interval_minutes ?: 15),
                    'playback_order' => $block->playback_order ?: 'shuffled',
                    'loop_after_exhaustion' => (bool) $block->loop_after_exhaustion,
                ];
            })->values(),
        ];
    }

    public function mentalFitnessAudio(MentalFitnessPlaylistService $service)
    {
        $user = Auth::user();

        $products = TtsAudioProduct::active()
            ->orderBy('language')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->filter(function (TtsAudioProduct $product) use ($user) {
                $categoryAccess = $user->hasTtsCategoryAccessExtended($product->category);

                return $user->hasTtsProductAccess($product->id) || ($categoryAccess['has_access'] ?? false);
            })
            ->values();

        $tracks = TtsMotivationMessage::with('sourceCategory')
            ->orderBy('language')
            ->orderBy('track_name')
            ->get()
            ->filter(function (TtsMotivationMessage $track) use ($user, $service) {
                try {
                    $service->assertTrackAccess($user, [$track->id]);

                    return true;
                } catch (ValidationException) {
                    return false;
                }
            })
            ->values();

        $playlists = MentalFitnessPlaylist::query()
            ->where('user_id', $user->id)
            ->where('source', 'user')
            ->with(['products', 'ttsTracks.sourceCategory', 'layers'])
            ->latest('updated_at')
            ->get()
            ->map(fn (MentalFitnessPlaylist $playlist) => $service->payload($playlist, $user))
            ->values();

        $languages = $products->pluck('language')
            ->merge($tracks->pluck('language'))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $productPlayback = $products->map(fn (TtsAudioProduct $product) => [
            'id' => $product->id,
            'name' => $product->display_name ?: $product->name,
            'category' => $product->category,
            'language' => $product->language,
            'audio_urls' => $this->freshPlayableUrls($product->audio_urls ?? []),
        ])->values();

        $trackPlayback = $tracks->map(function (TtsMotivationMessage $track) {
            $urls = collect($track->audio_urls ?? []);
            $messages = collect($track->messages ?? []);

            $items = $urls->map(function ($url, $index) use ($messages) {
                if (! $url) {
                    return null;
                }

                $fresh = $this->freshPlayableUrl((string) $url);
                if (! $fresh) {
                    return null;
                }

                return [
                    'url' => $fresh,
                    'message' => (string) ($messages[$index] ?? ''),
                ];
            })->filter()->values();

            return [
                'id' => $track->id,
                'name' => $track->track_name ?: 'Track '.$track->id,
                'category' => $track->sourceCategory?->category ?: 'Other',
                'language' => $track->language,
                'items' => $items,
            ];
        })->values();

        $backgroundMusicTracks = collect(app(BackgroundMusicService::class)->listTracks())
            ->map(fn (array $track) => [
                'id' => $track['id'] ?? $track['filename'] ?? null,
                'name' => $track['name'] ?? $track['title'] ?? $track['filename'] ?? 'Background music',
                'stream_url' => $track['stream_url'] ?? null,
            ])
            ->filter(fn (array $track) => ! empty($track['id']) && ! empty($track['stream_url']))
            ->values();

        return view('account.mental-fitness-audio', compact(
            'user',
            'products',
            'tracks',
            'playlists',
            'languages',
            'productPlayback',
            'trackPlayback',
            'backgroundMusicTracks'
        ));
    }

    public function storeMentalFitnessPlaylist(Request $request, MentalFitnessPlaylistService $service)
    {
        $user = Auth::user();
        $validated = $this->validateMentalFitnessPlaylistRequest($request);
        $service->assertSelection($validated);
        $service->assertAssets($validated);
        $service->assertProductAccess($user, $validated['product_ids']);
        $service->assertTrackAccess($user, $validated['tts_track_ids']);

        $playlist = DB::transaction(function () use ($user, $validated, $service) {
            $playlist = MentalFitnessPlaylist::create([
                'user_id' => $user->id,
                'source' => 'user',
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'settings' => $service->settings($validated),
                'is_published' => false,
            ]);
            $service->syncRelations($playlist, $validated);

            return $playlist;
        });

        return redirect()
            ->route('account.mental-fitness-audio')
            ->with('success', 'Mental Fitness playlist saved.');
    }

    public function updateMentalFitnessPlaylist(
        Request $request,
        MentalFitnessPlaylist $playlist,
        MentalFitnessPlaylistService $service
    ) {
        $user = Auth::user();
        abort_unless($playlist->source === 'user' && (int) $playlist->user_id === (int) $user->id, 404);

        $validated = $this->validateMentalFitnessPlaylistRequest($request, $playlist->id);
        $service->assertSelection($validated, $playlist);
        $service->assertAssets($validated);
        $service->assertProductAccess($user, $validated['product_ids']);
        $service->assertTrackAccess($user, $validated['tts_track_ids']);

        DB::transaction(function () use ($playlist, $validated, $service) {
            $playlist->update([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'settings' => $service->settings($validated, $playlist->settings),
            ]);
            $service->syncRelations($playlist, $validated);
        });

        return redirect()
            ->route('account.mental-fitness-audio')
            ->with('success', 'Mental Fitness playlist updated.');
    }

    public function deleteMentalFitnessPlaylist(MentalFitnessPlaylist $playlist)
    {
        $user = Auth::user();
        abort_unless($playlist->source === 'user' && (int) $playlist->user_id === (int) $user->id, 404);

        if ($playlist->dailyNudgeBlocks()->exists()) {
            return redirect()
                ->route('account.mental-fitness-audio')
                ->withErrors(['playlist' => 'This playlist is used by a Daily Nudge program and cannot be deleted.']);
        }

        $playlist->delete();

        return redirect()
            ->route('account.mental-fitness-audio')
            ->with('success', 'Playlist deleted.');
    }

    private function validateMentalFitnessPlaylistRequest(Request $request, ?int $playlistId = null): array
    {
        $validated = $request->validate([
            'name' => [
                'required', 'string', 'min:1', 'max:120',
                Rule::unique('mental_fitness_playlists', 'name')
                    ->where(fn ($query) => $query->where('user_id', Auth::id())->where('source', 'user'))
                    ->ignore($playlistId),
            ],
            'description' => 'nullable|string|max:2000',
            'product_ids' => 'nullable|array|max:100',
            'product_ids.*' => 'integer|distinct|exists:tts_audio_products,id',
            'tts_track_ids' => 'nullable|array|max:100',
            'tts_track_ids.*' => 'integer|distinct|exists:tts_motivation_messages,id',
            'message_interval_seconds' => 'nullable|integer|min:0|max:86400',
            'repeat_message_interval_seconds' => 'nullable|integer|min:0|max:3600',
            'repeat_count' => 'nullable|integer|min:1|max:20',
            'loop_playlist' => 'nullable|boolean',
            'background_music_track_id' => 'nullable|string|max:150',
            'background_music_volume' => 'nullable|numeric|min:0|max:1',
            'voice_volume' => 'nullable|numeric|min:0|max:1',
        ]);

        $validated['product_ids'] = array_values($validated['product_ids'] ?? []);
        $validated['tts_track_ids'] = array_values($validated['tts_track_ids'] ?? []);
        $validated['selection_mode'] = $validated['product_ids'] && $validated['tts_track_ids']
            ? 'mixed'
            : ($validated['tts_track_ids'] ? 'selected_tracks' : 'whole_category');
        $validated['playback_config'] = [
            'repeat_count' => (int) ($validated['repeat_count'] ?? 1),
            'loop_playlist' => $request->boolean('loop_playlist'),
            'message_interval_seconds' => (int) ($validated['message_interval_seconds'] ?? 60),
            'repeat_message_interval_seconds' => (int) ($validated['repeat_message_interval_seconds'] ?? 2),
            'repeat_interval_seconds' => 0,
            'fade_in' => false,
            'fade_out' => false,
        ];
        $validated['background_music'] = [
            'track_id' => $validated['background_music_track_id'] ?? null,
            'volume' => (float) ($validated['background_music_volume'] ?? 0.25),
            'loop' => true,
        ];
        $validated['voice'] = [
            'volume' => (float) ($validated['voice_volume'] ?? 1.0),
        ];

        return $validated;
    }

    public function listenAudiobook(TtsAudiobook $audiobook)
    {
        $user = Auth::user();

        $hasRegularAccess = Product::where('linked_audiobook_id', $audiobook->id)
            ->get()
            ->contains(fn (Product $product) => ($product->is_active || $user->hasPurchased($product->id)) && $user->hasMusicProductAccess($product->id));

        $hasTtsAccess = TtsAudioProduct::active()
            ->where('linked_audiobook_id', $audiobook->id)
            ->get()
            ->contains(fn (TtsAudioProduct $product) =>
                $user->hasTtsProductAccess($product->id)
                || $user->hasTtsCategoryAccess($product->category)
                || $user->hasActiveSubscription()
            );

        abort_unless($hasRegularAccess || $hasTtsAccess, 403);

        $chapters = $audiobook->chapters()
            ->get()
            ->filter(fn (TtsAudiobookChapter $chapter) =>
                ($chapter->status === 'done' || $chapter->status === null)
                && ($chapter->audio_path || $chapter->audio_url)
            )
            ->map(function (TtsAudiobookChapter $chapter) {
                $streamUrl = null;

                if ($chapter->audio_path && Storage::disk('local')->exists($chapter->audio_path)) {
                    $streamUrl = app(AudioSecurityService::class)
                        ->generateSignedUrl($chapter->audio_path, null, 60 * 24);
                } elseif ($chapter->audio_url) {
                    $streamUrl = $chapter->audio_url;
                }

                return [
                    'id' => $chapter->id,
                    'chapter_number' => $chapter->chapter_number,
                    'title' => $chapter->title ?: 'Chapter ' . $chapter->chapter_number,
                    'stream_url' => $streamUrl,
                ];
            })
            ->filter(fn (array $chapter) => ! empty($chapter['stream_url']))
            ->values();

        abort_if($chapters->isEmpty(), 404, 'No playable audiobook chapters are available yet.');

        return view('account.audiobook-player', [
            'user' => $user,
            'audiobook' => $audiobook,
            'chapters' => $chapters,
        ]);
    }

    public function downloadProductPdf(Product $product)
    {
        $user = Auth::user();
        abort_unless($user->hasMusicProductAccess($product->id), 403);
        abort_unless($user->getPurchasedProducts()->contains('id', $product->id), 403);
        abort_unless($product->pdf_file_path, 404);

        $path = $this->resolveBookAssetPath($product->pdf_file_path);
        abort_unless($path && is_file($path), 404);

        return response()->download($path, ($product->slug ?: 'product-' . $product->id) . '.pdf');
    }

    public function readProductHtml(Product $product, ?string $assetPath = null)
    {
        $user = Auth::user();
        abort_unless($user->hasMusicProductAccess($product->id), 403);

        if ($product->html_book_url && ! $product->html_book_path && ! $assetPath) {
            return redirect()->away($product->html_book_url);
        }

        abort_unless($product->html_book_path, 404);

        return $this->serveHtmlBookAsset(
            $product->html_book_path,
            $assetPath,
            route('account.library.products.read', ['product' => $product]) . '/'
        );
    }

    public function downloadTtsProductPdf(TtsAudioProduct $product)
    {
        $user = Auth::user();
        abort_unless($user->hasTtsProductAccess($product->id) || $user->hasTtsCategoryAccess($product->category), 403);
        abort_unless($user->completedTtsProductPurchases()->where('tts_audio_product_id', $product->id)->exists(), 403);
        abort_unless($product->pdf_file_path, 404);

        $path = $this->resolveBookAssetPath($product->pdf_file_path);
        abort_unless($path && is_file($path), 404);

        return response()->download($path, $product->slug . '.pdf');
    }

    public function readTtsProductHtml(TtsAudioProduct $product, ?string $assetPath = null)
    {
        $user = Auth::user();
        abort_unless($user->hasTtsProductAccess($product->id) || $user->hasTtsCategoryAccess($product->category), 403);

        if ($product->html_book_url && ! $product->html_book_path && ! $assetPath) {
            return redirect()->away($product->html_book_url);
        }

        abort_unless($product->html_book_path, 404);

        return $this->serveHtmlBookAsset(
            $product->html_book_path,
            $assetPath,
            route('account.library.tts-products.read', ['product' => $product]) . '/'
        );
    }

    public function orders()
    {
        $user = Auth::user();
        $orders = $user->orders()->latest()->paginate(10);

        return view('account.orders', compact('user', 'orders'));
    }

    public function profile()
    {
        $user = Auth::user();
        $this->studentPricing->refreshUserStatus($user);
        $user->load(['passkeys' => fn ($query) => $query->latest()]);

        return view('account.profile', compact('user'));
    }

    public function settings()
    {
        return view('account.settings');
    }

    public function equalizer()
    {
        return view('account.equalizer');
    }

    public function help()
    {
        return view('account.help');
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'nullable|string|max:64|alpha_dash|unique:users,username,' . $user->id,
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'mobile' => 'nullable|string|max:20|unique:users,mobile,' . $user->id,
        ]);

        $user->update([
            'name' => $request->name,
            'username' => $request->filled('username') ? trim($request->username) : null,
            'email' => $request->email,
            'mobile' => $request->filled('mobile') ? trim($request->mobile) : null,
        ]);

        return redirect()->route('account.profile')->with('success', 'Profile updated successfully.');
    }

    public function deleteProfile(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'confirm_text' => ['required', Rule::in(['DELETE'])],
        ]);

        $user = Auth::user();
        if (! Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['delete_current_password' => 'Current password is incorrect.']);
        }

        if ($user->student_document_path) {
            Storage::disk('public')->delete($user->student_document_path);
        }

        $user->tokens()->delete();
        Auth::logout();
        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Your Mental Fitness account has been deleted.');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password'      => 'required',
            'password'              => 'required|min:8|confirmed',
            'password_confirmation' => 'required',
        ]);

        $user = Auth::user();

        if (! Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $user->update(['password' => Hash::make($request->password)]);

        return redirect()->route('account.profile')->with('success', 'Password changed successfully.');
    }

    public function submitStudentVerification(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'student_institution' => 'required|string|max:255',
            'student_id_number' => 'required|string|max:255',
            'student_document' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
        ]);

        $data = [
            'student_status' => 'pending',
            'student_expires_at' => now()->addDays(14),
            'student_verified_at' => null,
            'student_reviewed_at' => null,
            'student_reviewed_by' => null,
            'student_institution' => $request->student_institution,
            'student_id_number' => $request->student_id_number,
            'student_review_notes' => null,
        ];

        if ($request->hasFile('student_document')) {
            if ($user->student_document_path) {
                Storage::disk('public')->delete($user->student_document_path);
            }

            $data['student_document_path'] = $request->file('student_document')
                ->store('student-verification/' . $user->id, 'public');
            $data['student_document_uploaded_at'] = now();
        }

        $user->update($data);

        return redirect()->route('account.profile')->with('success', 'Student verification submitted. Student pricing is active while your request is under review.');
    }

    public function affiliate()
    {
        $user = Auth::user();
        $affiliateProfile = $user->affiliateProfile()
            ->with(['conversions', 'payouts'])
            ->first();

        $stats = [
            'clicks' => $affiliateProfile?->clicks()->count() ?? 0,
            'conversions' => $affiliateProfile?->conversions()->count() ?? 0,
            'gross_sales' => (float) ($affiliateProfile?->conversions()->sum('gross_amount') ?? 0),
            'approved_commissions' => (float) ($affiliateProfile?->conversions()->where('status', 'approved')->sum('commission_amount') ?? 0),
            'paid_commissions' => (float) ($affiliateProfile?->conversions()->where('status', 'paid')->sum('commission_amount') ?? 0),
        ];

        $recentConversions = $affiliateProfile
            ? $affiliateProfile->conversions()->latest()->limit(10)->get()
            : collect();
        $recentPayouts = $affiliateProfile
            ? $affiliateProfile->payouts()->latest('paid_at')->limit(10)->get()
            : collect();

        return view('account.affiliate', compact('user', 'affiliateProfile', 'stats', 'recentConversions', 'recentPayouts'));
    }

    public function applyAffiliate(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'payout_email' => 'nullable|email|max:255',
            'application_notes' => 'nullable|string|max:2000',
        ]);

        $this->affiliateService->apply($user, $request->only('payout_email', 'application_notes'));

        return redirect()->route('account.affiliate')->with('success', 'Affiliate application saved. Once approved, your custom commission rate and referral link will be active.');
    }

    private function dailyNudgePlaylistPlaybackPayload(
        MentalFitnessPlaylist $playlist,
        MentalFitnessPlaylistService $service,
        $user
    ): array {
        $playlist->loadMissing(['products', 'ttsTracks.sourceCategory']);
        $payload = $service->payload($playlist, $user);
        $items = [];

        foreach ($playlist->products as $product) {
            foreach ($this->freshPlayableUrls($product->audio_urls ?? []) as $index => $url) {
                $items[] = [
                    'url' => $url,
                    'source' => $product->display_name ?: $product->name,
                    'message' => ($product->category ?: $product->name).' #'.($index + 1),
                ];
            }
        }

        foreach ($playlist->ttsTracks as $track) {
            $urls = collect($track->audio_urls ?? []);
            $messages = collect($track->messages ?? []);
            foreach ($urls as $index => $url) {
                if (! $url) continue;
                $fresh = $this->freshPlayableUrl((string) $url);
                if (! $fresh) continue;
                $items[] = [
                    'url' => $fresh,
                    'source' => $track->track_name ?: 'Track '.$track->id,
                    'message' => (string) ($messages[$index] ?? ''),
                ];
            }
        }

        return [
            'id' => $playlist->id,
            'name' => $playlist->name,
            'items' => $items,
            'playback_config' => $payload['playback_config'],
            'background_music' => $payload['background_music'],
            'voice' => $payload['voice'],
        ];
    }

    private function freshPlayableUrls(array $urls): array
    {
        return collect($urls)
            ->map(function ($item) {
                $url = is_array($item)
                    ? ($item['url'] ?? $item['audio_url'] ?? $item['src'] ?? $item['path'] ?? null)
                    : $item;

                return is_string($url) ? $this->freshPlayableUrl($url) : null;
            })
            ->filter()
            ->values()
            ->all();
    }

    private function freshPlayableUrl(string $url): ?string
    {
        if ($url === '') {
            return null;
        }

        if (str_contains($url, '/audio/signed-stream')) {
            parse_str((string) parse_url($url, PHP_URL_QUERY), $params);
            $encodedPath = $params['path'] ?? null;
            $encryptedPath = $encodedPath ? base64_decode((string) $encodedPath, true) : false;

            if (is_string($encryptedPath) && $encryptedPath !== '' && Storage::disk('local')->exists($encryptedPath)) {
                $preview = isset($params['preview']) && is_numeric($params['preview'])
                    ? (int) $params['preview']
                    : null;

                return app(AudioSecurityService::class)->generateSignedUrl($encryptedPath, $preview, 60 * 24);
            }
        }

        $legacyPrefixes = [
            'https://meditative-brains.com:3001',
            'http://meditative-brains.com:3001',
            'https://motivation.mywebsolutions.co.in:3000',
            'http://motivation.mywebsolutions.co.in:3000',
            'https://motivation.mywebsolutions.co.in:3001',
            'http://motivation.mywebsolutions.co.in:3001',
        ];
        foreach ($legacyPrefixes as $oldBase) {
            if (str_starts_with($url, $oldBase)) {
                return 'https://mentalfitness.store:3001'.substr($url, strlen($oldBase));
            }
        }

        if (str_starts_with($url, '/')) {
            return url($url);
        }

        return $url;
    }

    private function resolveBookAssetPath(string $path): ?string
    {
        $path = ltrim($path, '/');
        $candidates = [
            base_path($path),
            public_path($path),
            storage_path('app/public/' . $path),
        ];

        foreach ($candidates as $candidate) {
            $real = realpath($candidate);
            if (! $real) {
                continue;
            }

            $allowedRoots = [
                realpath(base_path('ebook')),
                realpath(public_path()),
                realpath(storage_path('app/public')),
            ];

            foreach (array_filter($allowedRoots) as $root) {
                if (str_starts_with($real, $root . DIRECTORY_SEPARATOR) || $real === $root) {
                    return $real;
                }
            }
        }

        return null;
    }

    private function isPathInsideBookFolder(string $resolvedPath, string $htmlBookPath): bool
    {
        $bookIndex = $this->resolveBookAssetPath($htmlBookPath);
        if (! $bookIndex) {
            return false;
        }

        $bookRoot = realpath(dirname($bookIndex));
        return $bookRoot
            && (str_starts_with($resolvedPath, $bookRoot . DIRECTORY_SEPARATOR) || $resolvedPath === $bookRoot);
    }

    private function serveHtmlBookAsset(string $htmlBookPath, ?string $assetPath, string $baseUrl)
    {
        $path = $assetPath
            ? $this->resolveBookAssetPath(dirname($htmlBookPath) . '/' . $assetPath)
            : $this->resolveBookAssetPath($htmlBookPath);

        abort_unless($path && is_file($path), 404);

        if (! $this->isPathInsideBookFolder($path, $htmlBookPath)) {
            abort(404);
        }

        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'html') {
            return response()->file($path);
        }

        $html = file_get_contents($path);

        if (str_contains($html, '<head>')) {
            $html = str_replace('<head>', '<head><base href="' . e($baseUrl) . '">', $html);
        }

        return response($html)->header('Content-Type', 'text/html; charset=UTF-8');
    }
}
