<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Product;
use App\Models\ProductCategory;

class Homepage extends Component
{
    public function render()
    {
        $featuredProducts = Product::with(['category', 'media'])
            ->where('is_active', true)
            ->where('is_featured', true)
            ->orderBy('sort_order')
            ->limit(8)
            ->get();

        $categories = ProductCategory::where('is_active', true)
            ->withCount('activeProducts')
            ->having('active_products_count', '>', 0)
            ->orderBy('sort_order')
            ->limit(6)
            ->get();

        $newProducts = Product::with(['category', 'media'])
            ->where('is_active', true)
            ->orderBy('created_at', 'desc')
            ->limit(48)
            ->get();

        $campaign = strtolower((string) request()->query('utm_campaign', request()->query('campaign', 'general')));
        $campaign = preg_replace('/[^a-z0-9_-]/', '', $campaign);
        $campaign = match (true) {
            str_contains($campaign, 'happiness') => 'happiness',
            str_contains($campaign, 'confidence') => 'confidence',
            str_contains($campaign, 'calm') || str_contains($campaign, 'peace') => 'calmness',
            str_contains($campaign, 'motivat') || str_contains($campaign, 'success') => 'motivation',
            default => 'general',
        };

        return view('livewire.homepage', [
            'welcomeCampaign' => $campaign,
            'heroBanners' => collect(\App\Http\Controllers\Admin\HomepageBannerController::banners())->filter(fn($b)=>!empty($b['active']))->sortBy('order')->values(),
            'featuredProducts' => $featuredProducts,
            'categories' => $categories,
            'newProducts' => $newProducts,
        ])->layout('layouts.app-frontend', [
            'title' => 'Mental Fitness Store | Meditation, Affirmations & Audiobooks',
            'description' => 'Explore guided affirmations, meditation and sleep audio, plus Practicing Happiness ebooks and audiobooks in English and Hindi. Preview and find your next practice.',
            'keywords' => 'mental fitness, TTS affirmations, sleep music, guided meditation, monaural beats, isochronic tones, solfeggio frequencies, nature sounds, practicing happiness ebook, audiobook, emotional resilience, mindfulness, personal development'
        ]);
    }
}
