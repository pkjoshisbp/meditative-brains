<?php

namespace App\Services;

use App\Models\MarketingEvent;
use App\Models\MarketingVisit;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class MarketingTracker
{
    public function currentVisit(?Authenticatable $user = null): ?MarketingVisit
    {
        $visitId = session()->get('marketing_visit_id');
        if ($visitId && ($visit = MarketingVisit::find($visitId))) return $visit;

        if ($user) {
            return MarketingVisit::where('user_id', $user->getAuthIdentifier())->latest('last_seen_at')->first();
        }

        $visitorId = request()->cookie('mf_vid');
        return $visitorId ? MarketingVisit::where('visitor_id', $visitorId)->latest('last_seen_at')->first() : null;
    }

    public function record(
        string $name,
        array $properties = [],
        ?float $value = null,
        ?string $currency = null,
        ?Authenticatable $user = null,
        ?string $sourceType = null,
        ?int $sourceId = null,
        ?string $eventId = null
    ): MarketingEvent {
        $user = $user ?: auth()->user();
        $visit = $this->currentVisit($user);
        $identity = $sourceType && $sourceId ? [
            'event_name' => $name, 'source_type' => $sourceType, 'source_id' => $sourceId,
        ] : ['event_id' => $eventId ?: (string) Str::uuid(), 'event_name' => $name];

        $event = MarketingEvent::firstOrCreate($identity, [
            'event_name' => $name,
            'visit_id' => optional($visit)->id,
            'user_id' => optional($user)->getAuthIdentifier(),
            'event_id' => $eventId ?: (string) Str::uuid(),
            'page_url' => request()->fullUrl(),
            'value' => $value,
            'currency' => $currency ? strtoupper($currency) : null,
            'properties' => $properties,
        ]);

        if ($event->wasRecentlyCreated && optional($visit)->consent_status === 'accepted' && !in_array($name, ['EngagedVisit','ScrollDepth','PageExit','ActiveTime','BrowserReady','PageDomReady','PageLoadComplete','PageLoadDelayed8s','PageVisible5s','VideoLanguageSelect','VideoPreviewOpen','VideoPreviewClose','FreeTrialCtaClick','VideoPreviewPlay','VideoPreviewQuarter','VideoPreviewHalf','VideoPreviewThreeQuarter','VideoPreviewComplete','VideoPreviewPause','SampleRead', 'WelcomeAudioPlay', 'WelcomeAudioQuarter', 'WelcomeAudioHalf', 'WelcomeAudioThreeQuarter', 'WelcomeAudioComplete', 'WelcomePopupShown', 'WelcomePopupClosed', 'WelcomePopupPlayClick', 'WelcomePopupCTA', 'WelcomePopupExitOpen'], true)) {
            $this->sendToMeta($event, $visit, $user);
        }

        return $event;
    }

    private function sendToMeta(MarketingEvent $event, MarketingVisit $visit, ?Authenticatable $user): void
    {
        $pixelId = config('marketing.meta_pixel_id');
        $token = config('marketing.meta_capi_access_token');
        if (! $pixelId || ! $token) return;

        $email = Str::lower(trim((string) data_get($user, 'email')));
        $phone = preg_replace('/\D+/', '', (string) (data_get($user, 'phone') ?: data_get($user, 'mobile')));
        $userData = array_filter([
            'em' => $email ? [hash('sha256', $email)] : null,
            'ph' => $phone ? [hash('sha256', $phone)] : null,
            'external_id' => $user ? [hash('sha256', (string) $user->getAuthIdentifier())] : null,
            'client_ip_address' => request()->ip(),
            'client_user_agent' => request()->userAgent() ?: $visit->user_agent,
            'fbp' => $visit->fbp,
            'fbc' => $visit->fbc,
        ]);

        $payload = ['data' => [[
            'event_name' => $event->event_name,
            'event_time' => $event->created_at->timestamp,
            'event_id' => $event->event_id,
            'action_source' => 'website',
            'event_source_url' => $event->page_url ?: $visit->landing_url,
            'user_data' => $userData,
            'custom_data' => array_filter([
                'currency' => $event->currency,
                'value' => $event->value !== null ? (float) $event->value : null,
                'content_name' => data_get($event->properties, 'content_name'),
                'content_ids' => data_get($event->properties, 'content_ids'),
                'content_type' => data_get($event->properties, 'content_type'),
            ], fn ($v) => $v !== null),
        ]]];

        if (config('marketing.meta_test_event_code')) {
            $payload['test_event_code'] = config('marketing.meta_test_event_code');
        }

        try {
            $response = Http::timeout(5)->post(
                'https://graph.facebook.com/'.config('marketing.meta_graph_version').'/'.$pixelId.'/events?access_token='.urlencode($token),
                $payload
            );
            $event->update([
                'meta_status' => $response->successful() ? 'sent' : 'failed',
                'meta_response' => Str::limit($response->body(), 2000),
                'meta_sent_at' => now(),
            ]);
        } catch (Throwable $e) {
            report($e);
            $event->update(['meta_status' => 'error', 'meta_response' => Str::limit($e->getMessage(), 2000)]);
        }
    }
}
