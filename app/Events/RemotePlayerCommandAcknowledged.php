<?php

namespace App\Events;

use App\Models\RemotePlayerCommand;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RemotePlayerCommandAcknowledged implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public RemotePlayerCommand $command)
    {
        $this->command->loadMissing('targetDevice');
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('remote-player.user.'.$this->command->user_id)];
    }

    public function broadcastAs(): string
    {
        return 'remote-player.command-status';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->command->id,
            'target_device_uuid' => $this->command->targetDevice->device_uuid,
            'status' => $this->command->status,
            'failure_reason' => $this->command->failure_reason,
            'acknowledged_at' => $this->command->acknowledged_at?->toIso8601String(),
        ];
    }
}
