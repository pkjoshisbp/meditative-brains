<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class CampaignAnalyticsChanged implements ShouldBroadcastNow
{
    use Dispatchable;

    public function broadcastOn(): array
    {
        return [new PrivateChannel('admin.campaign-analytics')];
    }

    public function broadcastAs(): string
    {
        return 'campaign.analytics.changed';
    }

    public function broadcastWith(): array
    {
        return [];
    }
}
