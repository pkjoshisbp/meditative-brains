<?php

namespace App\Events;

use App\Models\RemotePlayerDevice;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RemotePlayerStateUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public RemotePlayerDevice $device) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('remote-player.user.'.$this->device->user_id)];
    }

    public function broadcastAs(): string
    {
        return 'remote-player.state';
    }

    public function broadcastWith(): array
    {
        return [
            'device_uuid' => $this->device->device_uuid,
            'state' => $this->device->player_state ?? (object) [],
            'state_updated_at' => $this->device->state_updated_at?->toIso8601String(),
        ];
    }
}
