<?php

namespace App\Http\Middleware;

use App\Models\MarketingEvent;
use App\Models\MarketingVisit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class CaptureMarketingAttribution
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') || $request->expectsJson() || $this->shouldSkip($request)) {
            return $next($request);
        }

        $visitorId = $request->cookie('mf_vid');
        if (! $visitorId || ! Str::isUuid($visitorId)) {
            $visitorId = (string) Str::uuid();
            cookie()->queue(cookie('mf_vid', $visitorId, config('marketing.cookie_days') * 1440, '/', null, true, true, false, 'lax'));
        }

        $visit = $request->session()->get('marketing_visit_id')
            ? MarketingVisit::find($request->session()->get('marketing_visit_id'))
            : null;

        $hasAttribution = collect(['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'fbclid', 'gclid'])
            ->contains(fn ($key) => $request->filled($key));

        if (! $visit || $hasAttribution) {
            $source = $this->source($request);
            $fbclid = $request->query('fbclid');
            $visit = MarketingVisit::create([
                'visitor_id' => $visitorId,
                'session_key' => $request->session()->getId(),
                'user_id' => optional($request->user())->id,
                'landing_url' => $request->fullUrl(),
                'landing_path' => '/'.ltrim($request->path(), '/'),
                'referrer' => $request->headers->get('referer'),
                'source' => $source,
                'utm_source' => $request->query('utm_source'),
                'utm_medium' => $request->query('utm_medium'),
                'utm_campaign' => $request->query('utm_campaign'),
                'utm_content' => $request->query('utm_content'),
                'utm_term' => $request->query('utm_term'),
                'fbclid' => $fbclid,
                'gclid' => $request->query('gclid'),
                'fbp' => $request->cookie('_fbp'),
                'fbc' => $request->cookie('_fbc') ?: ($fbclid ? 'fb.1.'.now()->timestamp.'.'.$fbclid : null),
                'device_type' => $this->device($request->userAgent()),
                'country' => $request->attributes->get('country_code'),
                'user_agent' => $request->userAgent(),
                'first_seen_at' => now(),
                'last_seen_at' => now(),
            ]);
            $request->session()->put('marketing_visit_id', $visit->id);

            MarketingEvent::firstOrCreate(
                ['event_name' => 'LandingPageView', 'source_type' => 'visit', 'source_id' => $visit->id],
                ['visit_id' => $visit->id, 'user_id' => optional($request->user())->id, 'event_id' => (string) Str::uuid(), 'page_url' => $request->fullUrl()]
            );
        } else {
            $visit->update([
                'user_id' => $visit->user_id ?: optional($request->user())->id,
                'page_views' => $visit->page_views + 1,
                'last_seen_at' => now(),
                'fbp' => $visit->fbp ?: $request->cookie('_fbp'),
                'fbc' => $visit->fbc ?: $request->cookie('_fbc'),
            ]);
        }

        return $next($request);
    }

    private function shouldSkip(Request $request): bool
    {
        return $request->is('admin*', 'api*', 'build*', 'storage*', 'livewire*', 'marketing*')
            || str_contains($request->path(), '.');
    }

    private function source(Request $request): string
    {
        if ($request->filled('utm_source')) return Str::lower($request->query('utm_source'));
        if ($request->filled('fbclid')) return 'facebook';
        if ($request->filled('gclid')) return 'google';
        $host = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);
        return $host && $host !== $request->getHost() ? Str::lower(preg_replace('/^www\./', '', $host)) : 'direct';
    }

    private function device(?string $agent): string
    {
        if (preg_match('/tablet|ipad/i', (string) $agent)) return 'tablet';
        if (preg_match('/mobile|android|iphone/i', (string) $agent)) return 'mobile';
        return 'desktop';
    }
}
