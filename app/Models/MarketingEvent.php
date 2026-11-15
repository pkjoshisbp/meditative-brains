<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarketingEvent extends Model
{
    protected $guarded = [];

    protected static function booted(): void
    {
        $notify = static function (): void {
            try {
                \App\Events\CampaignAnalyticsChanged::dispatch();
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Analytics realtime broadcast failed', ['error' => $e->getMessage()]);
            }
        };
        // Frequent timing heartbeats should not broadcast an admin refresh every 15 seconds.
        static::created(fn (self $event) => $event->event_name === 'ActiveTime' ? null : $notify());
        static::updated(fn (self $event) => $event->event_name === 'ActiveTime' ? null : $notify());
    }


    protected $casts = [
        'properties' => 'array',
        'value' => 'decimal:2',
        'meta_sent_at' => 'datetime',
    ];

    public function visit()
    {
        return $this->belongsTo(MarketingVisit::class, 'visit_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
