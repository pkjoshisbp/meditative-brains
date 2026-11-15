<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TtsMotivationMessage;
use App\Models\TtsSourceCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TtsTrackController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'track_id' => ['nullable', 'integer', 'exists:tts_motivation_messages,id'],
            'category_id' => ['nullable', 'integer', 'exists:tts_source_categories,id'],
            'category' => ['nullable', 'string', 'max:255'],
            'search' => ['nullable', 'string', 'max:100'],
            'language' => ['nullable', 'string', 'max:20'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $categoryFilter = $validated['category'] ?? null;
        if (! $categoryFilter && isset($validated['category_id'])) {
            $categoryFilter = TtsSourceCategory::find($validated['category_id'])?->category;
        }

        $tracks = TtsMotivationMessage::query()
            ->with('sourceCategory:id,category')
            ->when($validated['track_id'] ?? null, fn ($query, $id) => $query->whereKey($id))
            ->when($categoryFilter, function ($query, $category): void {
                $escapedCategory = addcslashes($category, '%_\\');
                $query->whereHas('sourceCategory', function ($categoryQuery) use ($category, $escapedCategory): void {
                    $categoryQuery->where('category', $category)
                        ->orWhere('category', 'like', $escapedCategory.' - %');
                });
            })
            ->when($validated['language'] ?? null, fn ($query, $language) => $query->where('language', $language))
            ->when($validated['search'] ?? null, function ($query, $search): void {
                $term = '%'.mb_strtolower($search).'%';
                $query->where(function ($searchQuery) use ($term): void {
                    $searchQuery->whereRaw('LOWER(track_name) LIKE ?', [$term])
                        ->orWhereHas('sourceCategory', fn ($categoryQuery) => $categoryQuery
                            ->whereRaw('LOWER(category) LIKE ?', [$term]));
                });
            })
            ->orderBy('track_name')
            ->limit($validated['limit'] ?? 50)
            ->get();

        $categoryLookup = TtsSourceCategory::query()->pluck('id', 'category');

        return response()->json([
            'data' => $tracks->map(fn (TtsMotivationMessage $track) => $this->payload($track, $request, $categoryLookup))->values(),
            'meta' => [
                'count' => $tracks->count(),
                'filters' => collect($validated)->only(['category_id', 'category', 'search', 'language']),
            ],
        ]);
    }

    private function payload(TtsMotivationMessage $track, Request $request, $categoryLookup): array
    {
        // Stored signed URLs can expire long before the track is played.
        // Re-sign known encrypted paths per API request instead of returning stale links.
        $audioSecurity = app(\App\Services\AudioSecurityService::class);
        $audioUrls = collect($track->audio_urls ?? [])->map(function ($url) use ($audioSecurity) {
            if (!is_string($url) || trim($url) === '') return null;
            $path = parse_url($url, PHP_URL_PATH);
            if ($path !== '/audio/signed-stream') return $url;
            $query = [];
            parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $query);
            $encoded = $query['path'] ?? null;
            $decoded = is_string($encoded) ? base64_decode($encoded, true) : false;
            if (!$decoded || !str_starts_with($decoded, 'audio/encrypted/')) return $url;
            return $audioSecurity->generateSignedUrl($decoded, null, 1440);
        })->filter()->values();
        $user = $request->user();
        $sourceCategoryName = $track->sourceCategory?->category ?? '';
        $categoryName = $sourceCategoryName;
        $categoryId = $track->source_category_id;
        $parts = preg_split('/\s+[\-–—]\s+/', $sourceCategoryName, 2);
        if (count($parts) === 2 && $categoryLookup->has($parts[0])) {
            $categoryName = $parts[0];
            $categoryId = $categoryLookup->get($parts[0]);
        }

        $hasAccess = $user->isAdmin()
            || $user->hasTtsCategoryAccessExtended($categoryName)['has_access'];

        return [
            'id' => $track->id,
            'track_name' => $track->track_name ?: 'Track '.$track->id,
            'category' => [
                'id' => $categoryId,
                'name' => $categoryName,
            ],
            'source_category_id' => $track->source_category_id,
            'language' => $track->language,
            'speaker' => $track->speaker,
            'message_count' => count($track->messages ?? []),
            'audio_count' => $audioUrls->count(),
            'has_access' => $hasAccess,
            'audio_urls' => $hasAccess ? $audioUrls : [],
            // Filter text using the original audio indices so missing clips
            // cannot shift the message displayed for later audio.
            'messages' => $hasAccess ? collect($track->audio_urls ?? [])
                ->map(fn ($url, $index) => $url ? (string) (($track->messages ?? [])[$index] ?? '') : null)
                ->filter(fn ($text) => $text !== null)->values() : [],
        ];
    }
}
