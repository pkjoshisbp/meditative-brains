<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TtsAudioProduct;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DailyNudgeCategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'language' => ['nullable', 'string', 'max:20'],
            'include_locked' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();
        $includeLocked = (bool) ($validated['include_locked'] ?? false);
        $products = TtsAudioProduct::active()
            ->when(
                $validated['language'] ?? null,
                fn ($query, $language) => $query->where('language', $language)
            )
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $categories = $products->map(function (TtsAudioProduct $product) use ($user, $includeLocked) {
            $categoryAccess = $user->hasTtsCategoryAccessExtended($product->category);
            $hasProductAccess = $user->hasTtsProductAccess($product->id);
            $hasAccess = $hasProductAccess || $categoryAccess['has_access'];

            if (! $includeLocked && ! $hasAccess) {
                return null;
            }

            return $this->categoryPayload(
                $product,
                $hasAccess,
                $hasProductAccess
                    ? 'product_purchase'
                    : ($categoryAccess['has_access'] ? $categoryAccess['access_type'] : 'none')
            );
        })->filter()->values();

        return response()->json([
            'data' => $categories,
            'meta' => [
                'count' => $categories->count(),
                'language' => $validated['language'] ?? null,
                'include_locked' => $includeLocked,
                'playback_rule' => 'one_category_at_a_time',
            ],
        ]);
    }

    private function categoryPayload(
        TtsAudioProduct $product,
        bool $hasAccess,
        string $accessType
    ): array {
        $audioUrls = collect($product->audio_urls ?? [])
            ->map(fn ($item) => is_array($item)
                ? ($item['url'] ?? $item['audio_url'] ?? $item['src'] ?? $item['path'] ?? null)
                : $item)
            ->filter()
            ->unique()
            ->values();

        return [
            'id' => $product->id,
            'category_key' => $product->backend_category_id ?: 'tts-product-'.$product->id,
            'name' => $product->backend_category_name ?: $product->name,
            'product_name' => $product->name,
            'storefront_category' => $product->category,
            'language' => $product->language,
            'description' => $product->short_description ?: $product->description,
            'cover_url' => $product->cover_image_url,
            'message_count' => $audioUrls->count(),
            'has_access' => $hasAccess,
            'access_type' => $accessType,
            'detail_url' => url('/api/tts/products/'.$product->id.'/detail'),
            'playback_defaults' => [
                'order' => 'shuffled',
                'loop_after_exhaustion' => true,
            ],
        ];
    }
}
