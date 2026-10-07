<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ContentAnnouncement;

class ContentAnnouncementController extends Controller
{
    public function index()
    {
        $items = ContentAnnouncement::active()
            ->orderBy('section')
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->get()
            ->groupBy('section')
            ->map(fn ($group) => $group->map(fn ($item) => [
                'id' => $item->id,
                'title' => $item->title,
                'description' => $item->description,
                'badge' => $item->badge,
                'action_url' => $item->action_url,
                'available_on' => $item->available_on?->toDateString(),
                'created_at' => $item->created_at?->toIso8601String(),
            ])->values());

        return response()->json([
            'new_this_week' => $items->get('new_this_week', []),
            'recently_added' => $items->get('recently_added', []),
            'coming_next' => $items->get('coming_next', []),
        ]);
    }
}
