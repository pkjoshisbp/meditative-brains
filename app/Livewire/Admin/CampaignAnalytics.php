<?php

namespace App\Livewire\Admin;

use App\Livewire\AdminComponent;
use App\Models\MarketingEvent;
use App\Models\MarketingVisit;
use Illuminate\Support\Facades\DB;

class CampaignAnalytics extends AdminComponent
{
    public int $days = 30;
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
        $from = now()->subDays($this->days)->startOfDay();
        $visits = MarketingVisit::query()
            ->where('first_seen_at', '>=', $from)
            ->when($this->source, fn ($q) => $q->where('source', $this->source))
            ->when($this->campaign, fn ($q) => $q->where('utm_campaign', $this->campaign));

        $visitIds = (clone $visits)->pluck('id');
        $events = MarketingEvent::whereIn('visit_id', $visitIds);

        $purchases = (clone $events)->where('event_name', 'Purchase');
        $purchaseCount = $purchases->count();
        $visitCount = (clone $visits)->count();
        $registrations = (clone $events)->where('event_name', 'CompleteRegistration')->count();

        $breakdown = MarketingVisit::query()
            ->leftJoin('marketing_events', 'marketing_visits.id', '=', 'marketing_events.visit_id')
            ->where('marketing_visits.first_seen_at', '>=', $from)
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

        return [
            'stats' => [
                'visits' => $visitCount,
                'registrations' => $registrations,
                'purchases' => $purchaseCount,
                'revenue' => (float) (clone $purchases)->sum('value'),
                'conversion' => $visitCount ? round($purchaseCount * 100 / $visitCount, 2) : 0,
            ],
            'breakdown' => $breakdown,
            'sources' => MarketingVisit::where('first_seen_at', '>=', $from)->distinct()->orderBy('source')->pluck('source'),
            'campaigns' => MarketingVisit::where('first_seen_at', '>=', $from)->whereNotNull('utm_campaign')->distinct()->orderBy('utm_campaign')->pluck('utm_campaign'),
            'metaReady' => filled(config('marketing.meta_pixel_id')) && filled(config('marketing.meta_capi_access_token')),
        ];
    }
}
