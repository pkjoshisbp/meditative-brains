<?php

namespace App\Livewire\Admin;

use App\Livewire\AdminComponent;
use App\Models\MarketingEvent;
use App\Models\MarketingVisit;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Support\MarketingTraffic;
use Livewire\Attributes\On;

class CampaignAnalytics extends AdminComponent
{
    public string $period = 'today';
    public string $fromDate = '';
    public string $toDate = '';

    #[On('campaign-analytics-changed')]
    public function refreshOnChange(): void {}


    protected function dateWindow(): array
    {
        if ($this->period === 'custom') {
            try {
                if ($this->fromDate && $this->toDate) {
                    $from = Carbon::createFromFormat('!Y-m-d', $this->fromDate);
                    $to = Carbon::createFromFormat('!Y-m-d', $this->toDate);
                    if ($from->lte($to)) return [$from->startOfDay(), $to->endOfDay()];
                }
            } catch (\Throwable $e) {}
            return [now()->addYear(), now()->addYear()];
        }
        return match ($this->period) {
            'yesterday' => [now()->subDay()->startOfDay(), now()->subDay()->endOfDay()],
            '24' => [now()->subHours(24), now()],
            '7', '30', '90' => [now()->subDays((int) $this->period - 1)->startOfDay(), now()->endOfDay()],
            default => [now()->startOfDay(), now()->endOfDay()],
        };
    }
    public string $source = '';
    public string $campaign = '';
    public string $landingUrl = 'https://mentalfitness.store/';
    public string $linkSource = 'facebook';
    public string $medium = 'paid_social';
    public string $linkCampaign = '';
    public string $content = '';

    protected string $pageTitle = 'Campaign Analytics';
    protected string $pageHeader = 'Campaign Analytics';

    public function getGeneratedLinkProperty(): string
    {
        $params = array_filter([
            'utm_source' => trim($this->linkSource),
            'utm_medium' => trim($this->medium),
            'utm_campaign' => trim($this->linkCampaign),
            'utm_content' => trim($this->content),
        ], fn ($value) => $value !== '');

        return $this->landingUrl.(str_contains($this->landingUrl, '?') ? '&' : '?').http_build_query($params);
    }

    protected function getViewData(): array
    {
        [$from, $to] = $this->dateWindow();
        $visits = MarketingTraffic::humans(MarketingVisit::query())
            ->whereBetween('first_seen_at', [$from, $to])
            ->when($this->source, fn ($q) => $q->where('source', $this->source))
            ->when($this->campaign, fn ($q) => $q->where('utm_campaign', $this->campaign));

        // Count engagement when it happened, including returning visitors.
        // New-visit KPIs above remain a separate first-seen cohort.
        $events = MarketingEvent::query()
            ->whereBetween('marketing_events.created_at', [$from, $to])
            ->whereHas('visit', function ($visit) {
                MarketingTraffic::humans($visit);
                if ($this->source) $visit->where('source', $this->source);
                if ($this->campaign) $visit->where('utm_campaign', $this->campaign);
            });

        // Current audiobook-preview videos have format metadata, whereas the old
        // introductory/free-trial player shared the same event names. Keep them
        // separate so the campaign report does not mislabel genuine audiobook plays.
        // First-party preview diagnostics: distinct visitors at each step,
        // never mistake repeated requests for distinct listeners.
        $previewDiagnostics = collect([
            'PreviewVisible' => 'Player visible',
            'PreviewAttempt' => 'Play attempted',
            'PreviewFetchSuccess' => 'Audio URL received',
            'PreviewPlay' => 'Audio playing',
            'VideoPreviewPlay' => 'Video/audio playing',
            'Preview30Seconds' => 'Listened 30 seconds',
            'PreviewPlaybackError' => 'Playback errors',
        ])->map(fn($label,$name)=>[
            'event'=>$name,'label'=>$label,
            'visits'=>(clone $events)->where('event_name',$name)->distinct()->count('visit_id'),
        ])->values();
        $previewErrorDetails = (clone $events)
            ->where('event_name','PreviewPlaybackError')
            ->selectRaw("COALESCE(JSON_UNQUOTE(JSON_EXTRACT(properties, '$.error_code')), 'unknown') AS reason, COUNT(*) AS total")
            ->groupBy('reason')->orderByDesc('total')->limit(8)->get();
        $audiobookVideoFormats = ['ryan_scenic', 'audiobook_scenic', 'scenic'];
        $audiobookVideoEvents = (clone $events)
            ->whereIn('event_name', [
                'VideoPreviewPlay', 'VideoPreviewPause', 'VideoPreviewQuarter',
                'VideoPreviewHalf', 'VideoPreviewThreeQuarter', 'VideoPreviewComplete',
            ])
            ->whereIn(DB::raw("JSON_UNQUOTE(JSON_EXTRACT(properties, '$.format'))"), $audiobookVideoFormats);
        $audiobookVideoBreakdown = (clone $audiobookVideoEvents)
            ->selectRaw("COALESCE(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(properties, '$.content_name')), ''), 'Practicing Happiness') as audiobook_name, COALESCE(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(properties, '$.edition')), ''), CASE WHEN JSON_UNQUOTE(JSON_EXTRACT(properties, '$.format')) = 'ryan_scenic' THEN 'en-us' ELSE 'en-in' END) as audiobook_edition, event_name, COUNT(*) as total")
            ->groupBy('audiobook_name', 'audiobook_edition', 'event_name')
            ->get();
        $audiobookVideoStats = $audiobookVideoBreakdown
            ->groupBy(fn ($entry) => $entry->audiobook_name.'|'.$entry->audiobook_edition)
            ->map(function ($entries) {
                $count = fn ($event) => (int) $entries->where('event_name', $event)->sum('total');
                return [
                    'name' => $entries->first()->audiobook_name,
                    'edition' => strtoupper($entries->first()->audiobook_edition),
                    'plays' => $count('VideoPreviewPlay'),
                    'pauses' => $count('VideoPreviewPause'),
                    'watched_25' => $count('VideoPreviewQuarter'),
                    'watched_50' => $count('VideoPreviewHalf'),
                    'watched_75' => $count('VideoPreviewThreeQuarter'),
                    'near_complete' => $count('VideoPreviewComplete'),
                ];
            })->sortBy('name')->values();

        // Report the actual introduction language, not the visitor's country.
        // Older video events without language metadata are shown as Unknown.
        $videoLanguageBreakdown = (clone $events)
            ->where(function ($query) use ($audiobookVideoFormats) {
                $query->whereNull(DB::raw("JSON_UNQUOTE(JSON_EXTRACT(properties, '$.format'))"))
                    ->orWhereNotIn(DB::raw("JSON_UNQUOTE(JSON_EXTRACT(properties, '$.format'))"), $audiobookVideoFormats);
            })
            ->whereIn('event_name', [
                'VideoLanguageSelect','VideoPreviewOpen','VideoPreviewPlay',
                'VideoPreviewQuarter','VideoPreviewHalf','VideoPreviewThreeQuarter',
                'VideoPreviewComplete','VideoPreviewPause',
            ])
            ->selectRaw("COALESCE(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(properties, '$.language')), ''), 'unknown') as language_code, event_name, COUNT(*) as total, COUNT(DISTINCT visit_id) as sessions")
            ->groupBy('language_code', 'event_name')
            ->get();
        $videoLanguageStats = collect(['en','hi','unknown'])->map(function ($lang) use ($videoLanguageBreakdown) {
            $entries = $videoLanguageBreakdown->where('language_code', $lang);
            $count = fn ($name) => (int) $entries->where('event_name', $name)->sum('total');
            return [
                'language' => $lang,
                'label' => $lang === 'en' ? 'English' : ($lang === 'hi' ? 'हिन्दी (Hindi)' : 'Unknown / earlier events'),
                'switches' => $count('VideoLanguageSelect'),
                'opens' => $count('VideoPreviewOpen'),
                'plays' => $count('VideoPreviewPlay'),
                'pauses' => $count('VideoPreviewPause'),
                'watched_25' => $count('VideoPreviewQuarter'),
                'watched_50' => $count('VideoPreviewHalf'),
                'watched_75' => $count('VideoPreviewThreeQuarter'),
                'near_complete' => $count('VideoPreviewComplete'),
            ];
        });
        // Funnel diagnostics use distinct visits, so no stage can exceed visits.
        // Signals may be absent if a browser leaves early or blocks requests.
        $browserReadyCount=(clone $events)->where('event_name','BrowserReady')->distinct()->count('visit_id');
        $pageDomReadyCount=(clone $events)->where('event_name','PageDomReady')->distinct()->count('visit_id');
        $pageLoadDelayedCount=(clone $events)->where('event_name','PageLoadDelayed8s')->distinct()->count('visit_id');
        $pageLoadCompleteCount=(clone $events)->where('event_name','PageLoadComplete')->distinct()->count('visit_id');
        $pageVisibleFiveCount=(clone $events)->where('event_name','PageVisible5s')->distinct()->count('visit_id');

        $purchases = (clone $events)->where('event_name', 'Purchase');
        $purchaseCount = $purchases->count();
        $visitCount = (clone $visits)->count();
        $registrations = (clone $events)->where('event_name', 'CompleteRegistration')->count();
        // Browser confirmation is separate from raw server arrivals. Keep missing
        // signals visible as unverified, not automatically labeled as bots.
        $browserConfirmedCohort = (clone $visits)->whereHas('events', function ($query) use ($from, $to) {
            $query->whereBetween('created_at', [$from, $to])
                  ->where('event_name', 'BrowserReady');
        })->count();
        $instagramBrowserArrivals = (clone $visits)->where('user_agent', 'like', '%Instagram%')->count();
        $facebookBrowserArrivals = (clone $visits)->where('user_agent', 'like', '%FB_IAB%')->count();
        $repeatedFbclidGroups = (clone $visits)->whereNotNull('fbclid')
            ->selectRaw('fbclid, COUNT(*) as request_count')
            ->groupBy('fbclid')->havingRaw('COUNT(*) > 1')->get();
        $repeatedFbclidExtra = (int) $repeatedFbclidGroups->sum(fn ($row) => $row->request_count - 1);

        $breakdown = MarketingTraffic::humans(MarketingVisit::query(), 'marketing_visits.user_agent')
            ->leftJoin('marketing_events', 'marketing_visits.id', '=', 'marketing_events.visit_id')
            ->whereBetween('marketing_visits.first_seen_at', [$from, $to])
            ->when($this->source, fn ($q) => $q->where('marketing_visits.source', $this->source))
            ->when($this->campaign, fn ($q) => $q->where('marketing_visits.utm_campaign', $this->campaign))
            ->groupBy('marketing_visits.source', 'marketing_visits.utm_medium', 'marketing_visits.utm_campaign')
            ->selectRaw("marketing_visits.source, COALESCE(marketing_visits.utm_medium, '-') as medium, COALESCE(marketing_visits.utm_campaign, '(none)') as campaign")
            ->selectRaw('COUNT(DISTINCT marketing_visits.id) as visits')
            ->selectRaw("COUNT(DISTINCT CASE WHEN marketing_events.event_name = 'CompleteRegistration' THEN marketing_events.id END) as registrations")
            ->selectRaw("COUNT(DISTINCT CASE WHEN marketing_events.event_name = 'Purchase' THEN marketing_events.id END) as purchases")
            ->selectRaw("COALESCE(SUM(CASE WHEN marketing_events.event_name = 'Purchase' THEN marketing_events.value ELSE 0 END), 0) as revenue")
            ->orderByDesc('revenue')
            ->limit(100)
            ->get();

        // Kept independently for auditability; the main campaign metrics exclude only identified bots.
        $botVisits = MarketingTraffic::bots(MarketingVisit::query())
            ->whereBetween('first_seen_at', [$from, $to])
            ->when($this->source, fn ($q) => $q->where('source', $this->source))
            ->when($this->campaign, fn ($q) => $q->where('utm_campaign', $this->campaign));

        $humanPages = (clone $visits)
            ->selectRaw('landing_path, source, COUNT(*) as visits, COUNT(DISTINCT visitor_id) as unique_visitors, MAX(first_seen_at) as last_visit')
            ->groupBy('landing_path', 'source')
            ->orderByDesc('visits')
            ->limit(150)
            ->get();

        // Exact arrivals, retained individually so fbclid and UTM query strings are not lost
        // by the path-based landing summary above.
        $landingVisitDetails = (clone $visits)
            ->select(['id', 'landing_url', 'landing_path', 'source', 'utm_source',
                'utm_medium', 'utm_campaign', 'utm_content', 'first_seen_at'])
            ->orderByDesc('first_seen_at')
            ->limit(150)
            ->get();

        $pageJourneys = MarketingEvent::query()
            ->join('marketing_visits', 'marketing_visits.id', '=', 'marketing_events.visit_id')
            ->where('marketing_events.event_name', 'PageView')
            ->whereBetween('marketing_events.created_at', [$from, $to])
            ->whereRaw('marketing_visits.user_agent NOT REGEXP ?', [MarketingTraffic::BOT_PATTERN])
            ->when($this->source, fn ($q) => $q->where('marketing_visits.source', $this->source))
            ->when($this->campaign, fn ($q) => $q->where('marketing_visits.utm_campaign', $this->campaign))
            ->selectRaw("COALESCE(JSON_UNQUOTE(JSON_EXTRACT(marketing_events.properties, '$.path')), '/') as page_path, COUNT(*) as views, COUNT(DISTINCT marketing_events.visit_id) as sessions")
            ->groupBy('page_path')
            ->orderByDesc('views')
            ->limit(100)
            ->get();

        // First-party active-time events are recorded only from this release onward.
        // Join a per-visit rollup to avoid multiplying duration by other events.
        $activityRollup = DB::table('marketing_events')
            ->whereBetween('created_at', [$from, $to])
            ->whereIn('event_name', ['ActiveTime','BrowserReady','PageLoadComplete','PageVisible5s','PreviewPlay','SampleRead','BuyIntent','ScrollDepth','OfferExplore','InitiateCheckout','Purchase'])
            ->groupBy('visit_id')
            ->selectRaw("visit_id,
                SUM(CASE WHEN event_name = 'ActiveTime' THEN value ELSE 0 END) AS active_seconds,
                MAX(CASE WHEN event_name = 'BrowserReady' THEN 1 ELSE 0 END) AS browser_ready,
                MAX(CASE WHEN event_name = 'PageLoadComplete' THEN 1 ELSE 0 END) AS page_load_complete,
                MAX(CASE WHEN event_name = 'PageVisible5s' THEN 1 ELSE 0 END) AS page_visible_5s,
                SUM(CASE WHEN event_name = 'PreviewPlay' THEN 1 ELSE 0 END) AS preview_plays,
                SUM(CASE WHEN event_name = 'SampleRead' THEN 1 ELSE 0 END) AS sample_reads,
                SUM(CASE WHEN event_name = 'BuyIntent' THEN 1 ELSE 0 END) AS buy_clicks,
                SUM(CASE WHEN event_name = 'ScrollDepth' THEN 1 ELSE 0 END) AS deep_scrolls,
                SUM(CASE WHEN event_name = 'InitiateCheckout' THEN 1 ELSE 0 END) AS checkout_starts");
        $activityVisits = (clone $visits)->leftJoinSub($activityRollup, 'activity', function ($join) {
            $join->on('activity.visit_id', '=', 'marketing_visits.id');
        });
        $activitySessions = (clone $activityVisits)->where('activity.active_seconds', '>', 0)
            ->selectRaw('marketing_visits.id, marketing_visits.utm_content, activity.active_seconds')
            ->orderByDesc('marketing_visits.first_seen_at')
            ->limit(5000)->get();
        $activeSeconds = $activitySessions->pluck('active_seconds')->map(fn($s) => (int) round($s))->sort()->values();
        $medianActive = $activeSeconds->count() ? (int) round(
            $activeSeconds->count() % 2
                ? $activeSeconds[intdiv($activeSeconds->count(), 2)]
                : ($activeSeconds[intdiv($activeSeconds->count(), 2) - 1] + $activeSeconds[intdiv($activeSeconds->count(), 2)]) / 2
        ) : 0;
        $durationBuckets = [
            'Under 10 sec' => $activeSeconds->filter(fn($s) => $s < 10)->count(),
            '10–30 sec' => $activeSeconds->filter(fn($s) => $s >= 10 && $s < 30)->count(),
            '30–60 sec' => $activeSeconds->filter(fn($s) => $s >= 30 && $s < 60)->count(),
            '1–3 min' => $activeSeconds->filter(fn($s) => $s >= 60 && $s < 180)->count(),
            'Over 3 min' => $activeSeconds->filter(fn($s) => $s >= 180)->count(),
        ];
        $creativeDurations = $activitySessions->groupBy(fn($v) => $v->utm_content ?: '(not tagged)')
            ->map(fn($rows,$key) => [
                'content' => $key,
                'sessions' => $rows->count(),
                'avg_seconds' => (int) round($rows->avg('active_seconds')),
            ])->sortByDesc('sessions')->take(10)->values();
        // Approximate IP geography: counts follow the currently selected period/source/campaign.
        $locationBreakdown = (clone $visits)
            ->selectRaw("COALESCE(NULLIF(country,''), 'Unknown') as country_name, COALESCE(NULLIF(region,''), 'Unknown') as region_name, COALESCE(NULLIF(city,''), 'Unknown') as city_name, COUNT(*) as visits")
            ->groupBy('country_name', 'region_name', 'city_name')
            ->orderByDesc('visits')->limit(40)->get();

        $recentEngagement = (clone $activityVisits)
            ->selectRaw('marketing_visits.id, marketing_visits.first_seen_at, marketing_visits.source, marketing_visits.utm_content, marketing_visits.country, marketing_visits.region, marketing_visits.city, marketing_visits.device_type, marketing_visits.landing_path,
                COALESCE(activity.browser_ready,0) AS browser_ready,
                COALESCE(activity.page_load_complete,0) AS page_load_complete,
                COALESCE(activity.page_visible_5s,0) AS page_visible_5s,
                COALESCE(activity.active_seconds,0) AS active_seconds,
                COALESCE(activity.preview_plays,0) AS preview_plays,
                COALESCE(activity.sample_reads,0) AS sample_reads,
                COALESCE(activity.buy_clicks,0) AS buy_clicks,
                COALESCE(activity.deep_scrolls,0) AS deep_scrolls')
            ->orderByDesc('marketing_visits.first_seen_at')->limit(100)->get();

        $botCount = (clone $botVisits)->count();
        $botBreakdown = (clone $botVisits)
            ->selectRaw('landing_path, user_agent, COUNT(*) as hits, MAX(first_seen_at) as last_hit')
            ->groupBy('landing_path', 'user_agent')
            ->orderByDesc('hits')
            ->limit(150)
            ->get()
            ->map(fn ($row) => [
                'path' => $row->landing_path ?: '/',
                'bot' => MarketingTraffic::botName($row->user_agent),
                'hits' => $row->hits,
                'last_hit' => $row->last_hit,
            ]);

        return [
            'activeSummary' => ['measured_sessions' => $activitySessions->count(), 'median_seconds' => $medianActive,
                'average_seconds' => (int) round($activeSeconds->avg() ?: 0), 'total_seconds' => $activeSeconds->sum()],
            'durationBuckets' => $durationBuckets,
            'creativeDurations' => $creativeDurations,
            'recentEngagement' => $recentEngagement,
            'humanPages' => $humanPages,
            'locationBreakdown' => $locationBreakdown,
            'videoLanguageStats' => $videoLanguageStats,
            'audiobookVideoStats' => $audiobookVideoStats,
            'previewDiagnostics' => $previewDiagnostics,
            'previewErrorDetails' => $previewErrorDetails,
            'landingVisitDetails' => $landingVisitDetails,
            'pageJourneys' => $pageJourneys,
            'browserQuality' => [
                'confirmed' => $browserConfirmedCohort,
                'unverified' => max(0, $visitCount - $browserConfirmedCohort),
                'instagram_browser' => $instagramBrowserArrivals,
                'facebook_browser' => $facebookBrowserArrivals,
                'repeated_fbclid_extra' => $repeatedFbclidExtra,
            ],
            'botCount' => $botCount,
            'botBreakdown' => $botBreakdown,
            'welcomeAudio' => (clone $events)->whereIn('event_name', ['WelcomeAudioPlay','WelcomeAudioQuarter','WelcomeAudioHalf','WelcomeAudioThreeQuarter','WelcomeAudioComplete'])
                ->selectRaw("JSON_UNQUOTE(JSON_EXTRACT(properties, '$.variant')) as variant, event_name, COUNT(*) as total, COUNT(DISTINCT visit_id) as listeners")
                ->groupBy('variant', 'event_name')->get()->groupBy('variant'),
            'welcomePopup' => (clone $events)
                ->whereIn('event_name', ['WelcomePopupShown','WelcomePopupClosed','WelcomePopupPlayClick','WelcomePopupCTA','WelcomePopupExitOpen'])
                ->selectRaw('event_name, COUNT(DISTINCT visit_id) as sessions')
                ->groupBy('event_name')->pluck('sessions', 'event_name'),
            'consentBreakdown' => (clone $visits)->selectRaw("COALESCE(consent_status, 'pending') as status, COUNT(*) as total")
                ->groupBy('consent_status')->pluck('total', 'status'),
            'stats' => [
                'visits' => $visitCount,
                'browser_ready' => $browserReadyCount,
                'page_dom_ready' => $pageDomReadyCount,
                'page_load_delayed_8s' => $pageLoadDelayedCount,
                'page_load_complete' => $pageLoadCompleteCount,
                'page_visible_5s' => $pageVisibleFiveCount,
                'verified_visits' => (clone $events)->whereIn('event_name', ['EngagedVisit', 'ScrollDepth', 'PreviewPlay', 'SampleRead', 'AddToCart', 'InitiateCheckout', 'Purchase', 'WelcomeAudioPlay'])->distinct('visit_id')->count('visit_id'),
                'registrations' => $registrations,
                // A visit can span several pages. Each page can emit an engaged
                // milestone, but the visitor-oriented KPI counts that visit once.
                'engaged' => (clone $events)->where('event_name', 'EngagedVisit')->distinct()->count('visit_id'),
                'exits' => (clone $events)->where('event_name', 'PageExit')->count(),
                'scrolls' => (clone $events)->where('event_name', 'ScrollDepth')->distinct()->count('visit_id'),
                'sample_reads' => (clone $events)->where('event_name', 'SampleRead')->count(),
                'previews' => (clone $events)->where('event_name', 'PreviewPlay')->count(),
                'video_opens' => (clone $events)->where('event_name', 'VideoPreviewOpen')->count(),
                'video_previews_25' => (clone $events)->where('event_name', 'VideoPreviewQuarter')->count(),
                'video_previews_50' => (clone $events)->where('event_name', 'VideoPreviewHalf')->count(),
                'video_previews_75' => (clone $events)->where('event_name', 'VideoPreviewThreeQuarter')->count(),
                'free_trial_clicks' => (clone $events)->where('event_name', 'FreeTrialCtaClick')->count(),
                'video_previews' => (clone $events)->where('event_name', 'VideoPreviewPlay')->count(),
                'audiobook_video_plays' => (clone $audiobookVideoEvents)->where('event_name', 'VideoPreviewPlay')->count(),
                'audiobook_video_pauses' => (clone $audiobookVideoEvents)->where('event_name', 'VideoPreviewPause')->count(),
                'audiobook_video_25' => (clone $audiobookVideoEvents)->where('event_name', 'VideoPreviewQuarter')->count(),
                'audiobook_video_50' => (clone $audiobookVideoEvents)->where('event_name', 'VideoPreviewHalf')->count(),
                'audiobook_video_75' => (clone $audiobookVideoEvents)->where('event_name', 'VideoPreviewThreeQuarter')->count(),
                'audiobook_video_complete' => (clone $audiobookVideoEvents)->where('event_name', 'VideoPreviewComplete')->count(),
                'video_completed' => (clone $events)->where('event_name', 'VideoPreviewComplete')->count(),
                'preview_attempts' => (clone $events)->where('event_name', 'PreviewAttempt')->count(),
                'practice_selections' => (clone $events)->where('event_name', 'PracticeSelection')->count(),
                'buy_intents' => (clone $events)->where('event_name', 'BuyIntent')->count(),
                'offer_explores' => (clone $events)->where('event_name', 'OfferExplore')->count(),
                'add_to_cart' => (clone $events)->where('event_name', 'AddToCart')->count(),
                'product_views' => (clone $events)->where('event_name', 'ViewContent')->count(),
                'checkout_starts' => (clone $events)->where('event_name', 'InitiateCheckout')->count(),
                'purchases' => $purchaseCount,
                'revenue' => (float) (clone $purchases)->sum('value'),
                'conversion' => $visitCount ? round($purchaseCount * 100 / $visitCount, 2) : 0,
            ],
            'breakdown' => $breakdown,
            'sources' => MarketingTraffic::humans(MarketingVisit::query())->where('first_seen_at', '>=', $from)->distinct()->orderBy('source')->pluck('source'),
            'campaigns' => MarketingTraffic::humans(MarketingVisit::query())->where('first_seen_at', '>=', $from)->whereNotNull('utm_campaign')->distinct()->orderBy('utm_campaign')->pluck('utm_campaign'),
            'metaReady' => filled(config('marketing.meta_pixel_id')) && filled(config('marketing.meta_capi_access_token')),
        ];
    }
}
