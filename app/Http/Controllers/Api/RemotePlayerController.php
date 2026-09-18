<?php

namespace App\Http\Controllers\Api;

use App\Events\RemotePlayerCommandAcknowledged;
use App\Events\RemotePlayerCommandSent;
use App\Events\RemotePlayerStateUpdated;
use App\Http\Controllers\Controller;
use App\Models\RemotePlayerCommand;
use App\Models\RemotePlayerDevice;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RemotePlayerController extends Controller
{
    private const ACTIONS = [
        'play',
        'pause',
        'stop',
        'next',
        'previous',
        'seek',
        'set_volume',
        'play_item',
        'play_preset',
        'set_sleep_timer',
        'set_audio_settings',
    ];

    public function index(Request $request)
    {
        $devices = RemotePlayerDevice::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('last_seen_at')
            ->get()
            ->map(fn (RemotePlayerDevice $device) => $this->devicePayload($device));

        return response()->json(['data' => $devices]);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'device_uuid' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/'],
            'name' => ['required', 'string', 'max:120'],
            'platform' => ['required', Rule::in(['android', 'ios', 'macos', 'windows', 'linux', 'web'])],
            'app_version' => ['nullable', 'string', 'max:40'],
            'capabilities' => ['sometimes', 'array', 'max:30'],
            'capabilities.*' => ['string', 'max:50'],
            'remote_control_enabled' => ['sometimes', 'boolean'],
        ]);

        $updates = [
            'name' => $data['name'],
            'platform' => $data['platform'],
            'app_version' => $data['app_version'] ?? null,
            'last_seen_at' => now(),
        ];
        if (array_key_exists('capabilities', $data)) {
            $updates['capabilities'] = array_values(array_unique($data['capabilities']));
        }
        if (array_key_exists('remote_control_enabled', $data)) {
            $updates['remote_control_enabled'] = $data['remote_control_enabled'];
        }

        $device = RemotePlayerDevice::query()->updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'device_uuid' => $data['device_uuid'],
            ],
            $updates,
        );

        return response()->json([
            'data' => $this->devicePayload($device),
            'realtime' => $this->realtimePayload($device),
        ], $device->wasRecentlyCreated ? 201 : 200);
    }

    public function heartbeat(Request $request, string $deviceUuid)
    {
        $device = $this->ownedDevice($request, $deviceUuid);
        $data = $request->validate([
            'remote_control_enabled' => ['sometimes', 'boolean'],
            'state' => ['sometimes', 'array'],
        ]);

        $updates = ['last_seen_at' => now()];
        if (array_key_exists('remote_control_enabled', $data)) {
            $updates['remote_control_enabled'] = $data['remote_control_enabled'];
        }
        if (array_key_exists('state', $data)) {
            $this->guardJsonSize($data['state'], 'state');
            $updates['player_state'] = $this->normalizeState($data['state']);
            $updates['state_updated_at'] = now();
        }

        $device->update($updates);
        if (array_key_exists('state', $data)) {
            broadcast(new RemotePlayerStateUpdated($device->fresh()));
        }

        return response()->json(['data' => $this->devicePayload($device->fresh())]);
    }

    public function updateState(Request $request, string $deviceUuid)
    {
        $device = $this->ownedDevice($request, $deviceUuid);
        $data = $request->validate(['state' => ['required', 'array']]);
        $this->guardJsonSize($data['state'], 'state');

        $device->update([
            'player_state' => $this->normalizeState($data['state']),
            'state_updated_at' => now(),
            'last_seen_at' => now(),
        ]);
        $device = $device->fresh();
        broadcast(new RemotePlayerStateUpdated($device));

        return response()->json(['data' => $this->devicePayload($device)]);
    }

    public function sendCommand(Request $request, string $deviceUuid)
    {
        $data = $request->validate([
            'controller_device_uuid' => ['required', 'string', 'max:100'],
            'action' => ['required', Rule::in(self::ACTIONS)],
            'payload' => ['sometimes', 'array'],
        ]);
        $payload = $data['payload'] ?? [];
        $this->guardJsonSize($payload, 'payload');
        $this->validateActionPayload($data['action'], $payload);

        $target = $this->ownedDevice($request, $deviceUuid);
        $controllerExists = RemotePlayerDevice::query()
            ->where('user_id', $request->user()->id)
            ->where('device_uuid', $data['controller_device_uuid'])
            ->exists();
        if (! $controllerExists) {
            return response()->json(['error' => 'controller_device_not_registered'], 409);
        }
        if ($target->device_uuid === $data['controller_device_uuid']) {
            return response()->json(['error' => 'cannot_control_same_device'], 422);
        }
        if (! $target->remote_control_enabled) {
            return response()->json(['error' => 'remote_control_disabled'], 409);
        }

        $command = RemotePlayerCommand::create([
            'user_id' => $request->user()->id,
            'target_device_id' => $target->id,
            'controller_device_uuid' => $data['controller_device_uuid'],
            'action' => $data['action'],
            'payload' => $payload,
            'status' => 'pending',
            'expires_at' => now()->addSeconds(config('remote_player.command_ttl_seconds')),
        ]);
        $command->setRelation('targetDevice', $target);
        broadcast(new RemotePlayerCommandSent($command));

        return response()->json(['data' => $this->commandPayload($command)], 202);
    }

    public function pendingCommands(Request $request, string $deviceUuid)
    {
        $device = $this->ownedDevice($request, $deviceUuid);
        RemotePlayerCommand::query()
            ->where('target_device_id', $device->id)
            ->where('status', 'pending')
            ->where('expires_at', '<=', now())
            ->update(['status' => 'expired']);

        $commands = RemotePlayerCommand::query()
            ->where('target_device_id', $device->id)
            ->where('status', 'pending')
            ->where('expires_at', '>', now())
            ->oldest('created_at')
            ->limit(50)
            ->get()
            ->map(fn (RemotePlayerCommand $command) => $this->commandPayload($command));

        $device->update(['last_seen_at' => now()]);

        return response()->json(['data' => $commands]);
    }

    public function acknowledge(Request $request, RemotePlayerCommand $command)
    {
        abort_unless((int) $command->user_id === (int) $request->user()->id, 404);
        $data = $request->validate([
            'device_uuid' => ['required', 'string', 'max:100'],
            'status' => ['required', Rule::in(['received', 'completed', 'failed'])],
            'failure_reason' => ['nullable', 'string', 'max:255'],
            'state' => ['sometimes', 'array'],
        ]);

        $target = $command->targetDevice;
        abort_unless($target && hash_equals($target->device_uuid, $data['device_uuid']), 404);
        if ($command->status === 'expired') {
            return response()->json(['error' => 'command_expired'], 409);
        }
        if ($data['status'] === 'failed' && empty($data['failure_reason'])) {
            throw ValidationException::withMessages([
                'failure_reason' => ['A failure reason is required when status is failed.'],
            ]);
        }

        $command->update([
            'status' => $data['status'],
            'failure_reason' => $data['status'] === 'failed' ? $data['failure_reason'] : null,
            'acknowledged_at' => now(),
        ]);
        $command = $command->fresh();
        $command->setRelation('targetDevice', $target);
        broadcast(new RemotePlayerCommandAcknowledged($command));

        if (array_key_exists('state', $data)) {
            $this->guardJsonSize($data['state'], 'state');
            $target->update([
                'player_state' => $this->normalizeState($data['state']),
                'state_updated_at' => now(),
                'last_seen_at' => now(),
            ]);
            broadcast(new RemotePlayerStateUpdated($target->fresh()));
        }

        return response()->json(['data' => $this->commandPayload($command)]);
    }

    public function destroy(Request $request, string $deviceUuid)
    {
        $device = $this->ownedDevice($request, $deviceUuid);
        $device->delete();

        return response()->json(['removed' => true]);
    }

    private function ownedDevice(Request $request, string $deviceUuid): RemotePlayerDevice
    {
        return RemotePlayerDevice::query()
            ->where('user_id', $request->user()->id)
            ->where('device_uuid', $deviceUuid)
            ->firstOrFail();
    }

    private function validateActionPayload(string $action, array $payload): void
    {
        $validator = validator(['payload' => $payload], match ($action) {
            'set_volume' => ['payload.value' => ['required', 'numeric', 'between:0,1']],
            'seek' => ['payload.position_ms' => ['required', 'integer', 'min:0']],
            'play_item' => [
                'payload.item_type' => ['required', Rule::in(['product', 'tts_product', 'audiobook', 'soundscape'])],
                'payload.item_id' => ['required', function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! is_string($value) && ! is_int($value)) {
                        $fail('The '.$attribute.' must be a string or integer.');
                    }
                }],
            ],
            'play_preset' => ['payload.preset_id' => ['required', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! is_string($value) && ! is_int($value)) {
                    $fail('The '.$attribute.' must be a string or integer.');
                }
            }]],
            'set_sleep_timer' => ['payload.duration_seconds' => ['required', 'integer', 'between:0,86400']],
            'set_audio_settings' => ['payload.settings' => ['required', 'array', 'max:30']],
            default => [],
        });
        $validator->validate();
    }

    private function normalizeState(array $state): array
    {
        $allowed = Arr::only($state, [
            'playback_status',
            'track',
            'position_ms',
            'duration_ms',
            'volume',
            'repeat_mode',
            'shuffle',
            'audio_settings',
            'sleep_timer',
            'error',
        ]);

        validator($allowed, [
            'playback_status' => ['sometimes', Rule::in(['stopped', 'playing', 'paused', 'buffering', 'error'])],
            'track' => ['nullable', 'array'],
            'position_ms' => ['sometimes', 'integer', 'min:0'],
            'duration_ms' => ['nullable', 'integer', 'min:0'],
            'volume' => ['sometimes', 'numeric', 'between:0,1'],
            'repeat_mode' => ['sometimes', Rule::in(['off', 'one', 'all'])],
            'shuffle' => ['sometimes', 'boolean'],
            'audio_settings' => ['sometimes', 'array'],
            'sleep_timer' => ['nullable', 'array'],
            'error' => ['nullable', 'string', 'max:500'],
        ])->validate();

        return $allowed;
    }

    private function guardJsonSize(array $value, string $field): void
    {
        if (strlen(json_encode($value, JSON_THROW_ON_ERROR)) > config('remote_player.max_payload_bytes')) {
            throw ValidationException::withMessages([
                $field => ['The '.$field.' is too large.'],
            ]);
        }
    }

    private function devicePayload(RemotePlayerDevice $device): array
    {
        $onlineAfter = now()->subSeconds(config('remote_player.online_seconds'));

        return [
            'device_uuid' => $device->device_uuid,
            'name' => $device->name,
            'platform' => $device->platform,
            'app_version' => $device->app_version,
            'capabilities' => $device->capabilities ?? [],
            'remote_control_enabled' => $device->remote_control_enabled,
            'online' => $device->last_seen_at?->greaterThanOrEqualTo($onlineAfter) ?? false,
            'state' => $device->player_state ?? (object) [],
            'state_updated_at' => $device->state_updated_at?->toIso8601String(),
            'last_seen_at' => $device->last_seen_at?->toIso8601String(),
        ];
    }

    private function commandPayload(RemotePlayerCommand $command): array
    {
        return [
            'id' => $command->id,
            'action' => $command->action,
            'payload' => $command->payload ?? (object) [],
            'controller_device_uuid' => $command->controller_device_uuid,
            'status' => $command->status,
            'failure_reason' => $command->failure_reason,
            'created_at' => $command->created_at?->toIso8601String(),
            'expires_at' => $command->expires_at?->toIso8601String(),
            'acknowledged_at' => $command->acknowledged_at?->toIso8601String(),
        ];
    }

    private function realtimePayload(RemotePlayerDevice $device): array
    {
        return [
            'app_key' => config('reverb.apps.apps.0.key'),
            'host' => config('reverb.apps.apps.0.options.host'),
            'port' => (int) config('reverb.apps.apps.0.options.port'),
            'scheme' => config('reverb.apps.apps.0.options.scheme'),
            'auth_endpoint' => url('/broadcasting/auth'),
            'command_channel' => sprintf('private-remote-player.device.%d.%s', $device->user_id, $device->device_uuid),
            'state_channel' => 'private-remote-player.user.'.$device->user_id,
        ];
    }
}
