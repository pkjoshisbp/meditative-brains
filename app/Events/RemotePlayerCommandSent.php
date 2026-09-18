<?php

namespace App\Events;

use App\Models\RemotePlayerCommand;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RemotePlayerCommandSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public RemotePlayerCommand $command)
    {
        $this->command->loadMissing('targetDevice');
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel(sprintf(
            'remote-player.device.%d.%s',
            $this->command->user_id,
            $this->command->targetDevice->device_uuid,
        ))];
    }

    public function broadcastAs(): string
    {
        return 'remote-player.command';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->command->id,
            'action' => $this->command->action,
            'payload' => $this->command->payload ?? (object) [],
            'controller_device_uuid' => $this->command->controller_device_uuid,
            'created_at' => $this->command->created_at?->toIso8601String(),
            'expires_at' => $this->command->expires_at?->toIso8601String(),
        ];
    }
}
