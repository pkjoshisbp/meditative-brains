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
            'event_name' => ['required', Rule::in(['ViewContent', 'AddToCart', 'InitiateCheckout', 'Lead', 'PreviewPlay', 'PreviewAttempt', 'PreviewVisible', 'PreviewFetchSuccess', 'PreviewPlaybackError', 'Preview30Seconds', 'BrowserReady', 'PageDomReady', 'PageLoadComplete', 'PageLoadDelayed8s', 'PageVisible5s', 'VideoLanguageSelect', 'VideoPreviewOpen', 'VideoPreviewClose', 'FreeTrialCtaClick', 'VideoPreviewPlay', 'VideoPreviewQuarter', 'VideoPreviewHalf', 'VideoPreviewThreeQuarter', 'VideoPreviewComplete', 'VideoPreviewPause', 'PracticeSelection', 'SelectEdition', 'BuyIntent', 'OfferExplore', 'EngagedVisit', 'ScrollDepth', 'PageExit', 'ActiveTime', 'SampleRead', 'WelcomeAudioPlay', 'WelcomeAudioQuarter', 'WelcomeAudioHalf', 'WelcomeAudioThreeQuarter', 'WelcomeAudioComplete', 'WelcomePopupShown', 'WelcomePopupClosed', 'WelcomePopupPlayClick', 'WelcomePopupCTA', 'WelcomePopupExitOpen'])],
            'event_id' => ['nullable', 'uuid'],
            'value' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'currency' => ['nullable', 'string', 'size:3'],
            'properties' => ['nullable', 'array'],
            'properties.content_name' => ['nullable', 'string', 'max:190'],
            'properties.content_ids' => ['nullable', 'array', 'max:20'],
            'properties.content_type' => ['nullable', 'string', 'max:40'],
            'properties.language' => ['nullable', Rule::in(['en','hi'])],
            'properties.from_language' => ['nullable', Rule::in(['en','hi'])],
            'properties.format' => ['nullable', 'string', 'max:40'],
            'properties.placement' => ['nullable', 'string', 'max:60'],
            'properties.seconds_played' => ['nullable', 'integer', 'min:0', 'max:86400'],
        ]);

        // ActiveTime reports only seconds from a visible, recently active page.
        // Do not accept arbitrary properties or payloads for this internal metric.
        if ($data['event_name'] === 'ActiveTime') {
            $data['value'] = min(20, max(0, (float) ($data['value'] ?? 0)));
            if ($data['value'] < 1) return response()->json(['ok' => true, 'ignored' => true]);
            $data['properties'] = [];
        }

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
