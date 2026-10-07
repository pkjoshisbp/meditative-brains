<?php

namespace App\Http\Controllers;

use App\Services\MarketingTracker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MarketingEventController extends Controller
{
    public function store(Request $request, MarketingTracker $tracker): JsonResponse
    {
        $data = $request->validate([
            'event_name' => ['required', Rule::in(['ViewContent', 'AddToCart', 'InitiateCheckout', 'Lead'])],
            'event_id' => ['nullable', 'uuid'],
            'value' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'currency' => ['nullable', 'string', 'size:3'],
            'properties' => ['nullable', 'array'],
            'properties.content_name' => ['nullable', 'string', 'max:190'],
            'properties.content_ids' => ['nullable', 'array', 'max:20'],
            'properties.content_type' => ['nullable', 'string', 'max:40'],
        ]);

        $event = $tracker->record(
            $data['event_name'],
            $data['properties'] ?? [],
            isset($data['value']) ? (float) $data['value'] : null,
            $data['currency'] ?? null,
            $request->user(),
            null,
            null,
            $data['event_id'] ?? null
        );

        return response()->json(['ok' => true, 'event_id' => $event->event_id]);
    }

    public function consent(Request $request, MarketingTracker $tracker): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['accepted', 'rejected'])]]);
        if ($visit = $tracker->currentVisit($request->user())) {
            $visit->update([
                'consent_status' => $data['status'],
                'fbp' => $visit->fbp ?: $request->cookie('_fbp'),
                'fbc' => $visit->fbc ?: $request->cookie('_fbc'),
            ]);
        }

        return response()->json(['ok' => true]);
    }
}
