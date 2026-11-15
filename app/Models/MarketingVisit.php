<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarketingVisit extends Model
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
        static::created($notify);
        static::updated($notify);
    }


    protected $casts = [
        'first_seen_at' => 'datetime',
        'last_seen_at' => 'datetime',
    ];

    public function events()
    {
        return $this->hasMany(MarketingEvent::class, 'visit_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
