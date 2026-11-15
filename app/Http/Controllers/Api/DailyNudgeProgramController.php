<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DailyNudgeProgram;
use App\Models\DailyNudgeProgramBlock;
use App\Models\MentalFitnessPlaylist;
use App\Models\TtsAudioProduct;
use App\Models\User;
use App\Services\MentalFitnessPlaylistService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class DailyNudgeProgramController extends Controller
{
    public function __construct(private MentalFitnessPlaylistService $playlistService) {}

    public function index(Request $request): JsonResponse
    {
        $started = microtime(true);
        $programs = DailyNudgeProgram::query()
            ->where('user_id', $request->user()->id)
            ->with(['blocks.product', 'blocks.playlist.products', 'blocks.playlist.layers'])
            ->orderByDesc('updated_at')
            ->get()
            ->map(fn (DailyNudgeProgram $program) => $this->programPayload($program, $request->user()));

        $response = response()->json(['data' => $programs]);
        Log::info('Daily Nudges API timing', ['duration_ms' => round((microtime(true) - $started) * 1000), 'bytes' => strlen($response->getContent())]);
        return $response;
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatePayload($request, true);
        $this->assertBlockAccess($request, $validated['blocks']);

        $program = DB::transaction(function () use ($request, $validated) {
            $program = DailyNudgeProgram::create([
                'user_id' => $request->user()->id,
                ...$this->programAttributes($validated),
            ]);
            $this->replaceBlocks($program, $validated['blocks']);

            return $program;
        });

        return response()->json([
            'data' => $this->programPayload($program->load([
                'blocks.product', 'blocks.playlist.products', 'blocks.playlist.layers',
            ]), $request->user()),
        ], 201);
    }

    public function show(Request $request, int $program): JsonResponse
    {
        return response()->json([
            'data' => $this->programPayload(
                $this->ownedProgram($request, $program)->load([
                    'blocks.product', 'blocks.playlist.products', 'blocks.playlist.layers',
                ]),
                $request->user()
            ),
        ]);
    }

    public function update(Request $request, int $program): JsonResponse
    {
        $dailyProgram = $this->ownedProgram($request, $program);
        $validated = $this->validatePayload($request, false);

        $effectiveRepeatDaily = $validated['repeat_daily'] ?? $dailyProgram->repeat_daily;
        $effectiveStartTime = array_key_exists('starts_at', $validated)
            ? $validated['starts_at']
            : $dailyProgram->starts_at;
        if ($effectiveRepeatDaily && empty($effectiveStartTime)) {
            throw ValidationException::withMessages([
                'starts_at' => ['A start time is required when daily repetition is enabled.'],
            ]);
        }

        if (array_key_exists('blocks', $validated)) {
            $this->assertBlockAccess($request, $validated['blocks']);
        }

        DB::transaction(function () use ($dailyProgram, $validated): void {
            $attributes = $this->programAttributes($validated);
            if ($attributes !== []) {
                $dailyProgram->update($attributes);
            }
            if (array_key_exists('blocks', $validated)) {
                $this->replaceBlocks($dailyProgram, $validated['blocks']);
            }
        });

        return response()->json([
            'data' => $this->programPayload($dailyProgram->fresh([
                'blocks.product', 'blocks.playlist.products', 'blocks.playlist.layers',
            ]), $request->user()),
        ]);
    }

    public function destroy(Request $request, int $program): JsonResponse
    {
        $this->ownedProgram($request, $program)->delete();

        return response()->json(['message' => 'Daily program deleted.']);
    }

    private function validatePayload(Request $request, bool $creating): array
    {
        $required = $creating ? 'required' : 'sometimes';
        $validated = $request->validate([
            'name' => [$required, 'string', 'min:1', 'max:120'],
            'timezone' => ['sometimes', 'string', 'timezone'],
            'starts_at' => ['nullable', 'date_format:H:i'],
            'repeat_daily' => ['sometimes', 'boolean'],
            'is_enabled' => ['sometimes', 'boolean'],
            'blocks' => [$required, 'array', 'min:1', 'max:24'],
            'blocks.*.tts_audio_product_id' => [
                'nullable', 'integer', 'exists:tts_audio_products,id',
                'required_without:blocks.*.mental_fitness_playlist_id',
            ],
            'blocks.*.mental_fitness_playlist_id' => [
                'nullable', 'integer', 'exists:mental_fitness_playlists,id',
                'required_without:blocks.*.tts_audio_product_id',
            ],
            'blocks.*.duration_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'blocks.*.interval_minutes' => [
                'nullable', 'integer', 'min:1', 'max:1440',
                'required_with:blocks.*.tts_audio_product_id',
            ],
            'blocks.*.playback_order' => ['sometimes', 'in:shuffled,sequential'],
            'blocks.*.loop_after_exhaustion' => ['sometimes', 'boolean'],
        ]);

        if (isset($validated['blocks'])) {
            foreach ($validated['blocks'] as $index => $block) {
                if (! empty($block['tts_audio_product_id']) && ! empty($block['mental_fitness_playlist_id'])) {
                    throw ValidationException::withMessages([
                        "blocks.$index" => ['Select either a playlist or a TTS category, not both.'],
                    ]);
                }
            }

            $totalMinutes = collect($validated['blocks'])->sum('duration_minutes');
            if ($totalMinutes > 1440) {
                throw ValidationException::withMessages([
                    'blocks' => ['A daily program cannot exceed 1,440 minutes.'],
                ]);
            }
        }

        if (($validated['repeat_daily'] ?? false) && empty($validated['starts_at'])) {
            throw ValidationException::withMessages([
                'starts_at' => ['A start time is required when daily repetition is enabled.'],
            ]);
        }

        return $validated;
    }

    private function assertBlockAccess(Request $request, array $blocks): void
    {
        $playlistIds = collect($blocks)->pluck('mental_fitness_playlist_id')->filter()->unique();
        $playlists = MentalFitnessPlaylist::query()
            ->whereIn('id', $playlistIds)
            ->with('products')
            ->get()
            ->keyBy('id');

        $products = TtsAudioProduct::active()
            ->whereIn('id', collect($blocks)->pluck('tts_audio_product_id')->filter())
            ->get()
            ->keyBy('id');

        foreach ($blocks as $index => $block) {
            if (! empty($block['mental_fitness_playlist_id'])) {
                $playlist = $playlists->get($block['mental_fitness_playlist_id']);
                if (! $playlist || ! $this->playlistService->canAccess($playlist, $request->user())) {
                    throw ValidationException::withMessages([
                        "blocks.$index.mental_fitness_playlist_id" => ['The selected playlist is unavailable.'],
                    ]);
                }
                $this->playlistService->assertProductAccess(
                    $request->user(),
                    $playlist->products->pluck('id')->all(),
                    "blocks.$index.mental_fitness_playlist_id"
                );

                continue;
            }

            $product = $products->get($block['tts_audio_product_id']);
            if (! $product) {
                throw ValidationException::withMessages([
                    "blocks.$index.tts_audio_product_id" => ['The selected category is inactive.'],
                ]);
            }

            $categoryAccess = $request->user()->hasTtsCategoryAccessExtended($product->category);
            if (! $request->user()->hasTtsProductAccess($product->id) && ! $categoryAccess['has_access']) {
                throw ValidationException::withMessages([
                    "blocks.$index.tts_audio_product_id" => ['You do not have access to this category.'],
                ]);
            }
        }
    }

    private function programAttributes(array $validated): array
    {
        return collect($validated)->only([
            'name',
            'timezone',
            'starts_at',
            'repeat_daily',
            'is_enabled',
        ])->all();
    }

    private function replaceBlocks(DailyNudgeProgram $program, array $blocks): void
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

    private function ownedProgram(Request $request, int $id): DailyNudgeProgram
    {
        return DailyNudgeProgram::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);
    }

    private function programPayload(DailyNudgeProgram $program, User $user): array
    {
        $program->loadMissing([
            'blocks.product', 'blocks.playlist.products', 'blocks.playlist.layers',
        ]);

        return [
            'id' => $program->id,
            'name' => $program->name,
            'timezone' => $program->timezone,
            'starts_at' => $program->starts_at,
            'repeat_daily' => $program->repeat_daily,
            'is_enabled' => $program->is_enabled,
            'total_duration_minutes' => $program->blocks->sum('duration_minutes'),
            'blocks' => $program->blocks->map(
                fn (DailyNudgeProgramBlock $block) => $this->blockPayload($block, $user)
            )->values(),
            'created_at' => $program->created_at?->toIso8601String(),
            'updated_at' => $program->updated_at?->toIso8601String(),
        ];
    }

    private function blockPayload(DailyNudgeProgramBlock $block, User $user): array
    {
        if ($block->playlist) {
            return [
                'id' => $block->id,
                'position' => $block->position,
                'type' => 'mental_fitness_playlist',
                'mental_fitness_playlist_id' => $block->mental_fitness_playlist_id,
                'duration_minutes' => $block->duration_minutes,
                'playlist' => $this->playlistService->payload($block->playlist, $user),
            ];
        }

        $product = $block->product;
        $messageCount = collect($product?->audio_urls ?? [])->filter()->count();
        $categoryAccess = $product
            ? $user->hasTtsCategoryAccessExtended($product->category)
            : ['has_access' => false, 'access_type' => 'none'];
        $hasProductAccess = $product ? $user->hasTtsProductAccess($product->id) : false;

        return [
            'id' => $block->id,
            'position' => $block->position,
            'type' => 'legacy_category',
            'tts_audio_product_id' => $block->tts_audio_product_id,
            'category_key' => $product?->backend_category_id ?: 'tts-product-'.$block->tts_audio_product_id,
            'category_name' => $product?->backend_category_name ?: $product?->name,
            'language' => $product?->language,
            'message_count' => $messageCount,
            'has_access' => $hasProductAccess || $categoryAccess['has_access'],
            'access_type' => $hasProductAccess
                ? 'product_purchase'
                : ($categoryAccess['has_access'] ? $categoryAccess['access_type'] : 'none'),
            'duration_minutes' => $block->duration_minutes,
            'interval_minutes' => $block->interval_minutes,
            'playback_order' => $block->playback_order,
            'loop_after_exhaustion' => $block->loop_after_exhaustion,
            'detail_url' => url('/api/tts/products/'.$block->tts_audio_product_id.'/detail'),
        ];
    }
}
