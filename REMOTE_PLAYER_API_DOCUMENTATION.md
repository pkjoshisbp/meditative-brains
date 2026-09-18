# Remote Player API

Remote Player lets one signed-in Mental Fitness device control playback on
another. Audio is loaded and played by the target Windows/macOS app; the
backend carries only small commands and player-state updates.

## Transport model

- REST base: `/api/remote-player`
- Authentication: Laravel Sanctum bearer token
- Realtime: Laravel Reverb (Pusher protocol), using private channels
- Reliability fallback: the target polls its pending-command endpoint after
  connecting/reconnecting
- Default presence window: 45 seconds
- Default command expiry: 30 seconds

The first release mirrors *player state and controls*, not the desktop screen
or an audio stream.

## Typical flow

1. The desktop registers with `remote_control_enabled: true`, subscribes to
   the returned `command_channel`, and sends a heartbeat every 15–20 seconds.
2. The phone registers as a controller and lists the account's devices.
3. The phone posts a command to the chosen desktop.
4. The backend persists the command and emits `remote-player.command`.
5. The desktop executes it locally and acknowledges it with its latest state.
6. The backend emits `remote-player.state` to the account's state channel, so
   the phone UI reflects the real player.

After any socket reconnect, the desktop calls `GET /devices/{uuid}/commands`
before resuming normal realtime handling. Command IDs are UUIDs and should be
deduplicated by the target.

## Endpoints

All bodies are JSON and all routes require `Authorization: Bearer <token>`.

| Method | Path | Purpose |
| --- | --- | --- |
| `GET` | `/devices` | List this account's Remote Player devices and state |
| `POST` | `/devices` | Idempotently register/update a device |
| `POST` | `/devices/{uuid}/heartbeat` | Refresh presence, permission, and optional state |
| `PUT` | `/devices/{uuid}/state` | Publish the playback device's authoritative state |
| `POST` | `/devices/{uuid}/commands` | Send a command to a playback device |
| `GET` | `/devices/{uuid}/commands` | Fetch unexpired pending commands (fallback) |
| `POST` | `/commands/{id}/acknowledge` | Mark received/completed/failed, optionally with state |
| `DELETE` | `/devices/{uuid}` | Remove a Remote Player registration |

### Register a playback device

```json
POST /api/remote-player/devices
{
  "device_uuid": "bedroom-mac",
  "name": "Bedroom MacBook",
  "platform": "macos",
  "app_version": "1.0.0",
  "capabilities": ["playback", "volume", "seek", "soundscape"],
  "remote_control_enabled": true
}
```

The response includes non-secret Reverb connection metadata:

```json
{
  "data": {
    "device_uuid": "bedroom-mac",
    "online": true,
    "remote_control_enabled": true,
    "state": {}
  },
  "realtime": {
    "app_key": "...",
    "host": "mentalfitness.store",
    "port": 443,
    "scheme": "https",
    "auth_endpoint": "https://mentalfitness.store/broadcasting/auth",
    "command_channel": "private-remote-player.device.42.bedroom-mac",
    "state_channel": "private-remote-player.user.42"
  }
}
```

Authenticate the private-channel request with the same Sanctum bearer token.

### Send a command

```json
POST /api/remote-player/devices/bedroom-mac/commands
{
  "controller_device_uuid": "pawan-phone",
  "action": "set_volume",
  "payload": {"value": 0.45}
}
```

Returns HTTP `202`. Reverb sends the target:

```json
{
  "id": "0198d5d1-5e62-7a93-a6dc-231d65e191d0",
  "action": "set_volume",
  "payload": {"value": 0.45},
  "controller_device_uuid": "pawan-phone",
  "created_at": "2026-08-23T12:00:00+00:00",
  "expires_at": "2026-08-23T12:00:30+00:00"
}
```

Supported actions and required payloads:

| Action | Payload |
| --- | --- |
| `play`, `pause`, `stop`, `next`, `previous` | `{}` |
| `set_volume` | `{"value": 0.0..1.0}` |
| `seek` | `{"position_ms": 312000}` |
| `play_item` | `{"item_type":"product|tts_product|audiobook|soundscape","item_id":182}` |
| `play_preset` | `{"preset_id":42}` |
| `set_sleep_timer` | `{"duration_seconds":1500}`; zero cancels |
| `set_audio_settings` | `{"settings":{...}}` |

### Acknowledge and publish state

The desktop should apply the command through its local audio controller and
then acknowledge `completed` with the resulting state:

```json
POST /api/remote-player/commands/{command-id}/acknowledge
{
  "device_uuid": "bedroom-mac",
  "status": "completed",
  "state": {
    "playback_status": "playing",
    "track": {"id": 182, "title": "Deep Relaxation"},
    "position_ms": 312000,
    "duration_ms": 1200000,
    "volume": 0.45,
    "repeat_mode": "off",
    "shuffle": false
  }
}
```

Valid acknowledgement statuses are `received`, `completed`, and `failed`.
`failed` requires `failure_reason`. Valid playback statuses are `stopped`,
`playing`, `paused`, `buffering`, and `error`.

The `remote-player.state` event contains `device_uuid`, `state`, and
`state_updated_at`. The target should also publish state whenever playback is
changed locally, so the phone remains an accurate mirror.

The same user channel also emits `remote-player.command-status` with the
command `id`, `target_device_uuid`, `status`, `failure_reason`, and
`acknowledged_at`. The controller can use this to stop a loading indicator or
show why a desktop rejected a command.

## Flutter integration

[`flutter_integration/lib/api/remote_player_api_service.dart`](flutter_integration/lib/api/remote_player_api_service.dart)
contains typed REST methods and models. Instantiate it with the Laravel base
URL and the existing token provider. Use a Flutter Pusher/Reverb-compatible
client for realtime delivery, configured from `RemotePlayerRegistration.realtime`.
Keep REST polling enabled on the receiver as reconnect recovery even after the
socket client is wired in.

Suggested desktop loop:

```dart
final registration = await remotePlayer.registerDevice(
  deviceUuid: deviceUuid,
  name: deviceName,
  platform: 'windows',
  capabilities: const ['playback', 'volume', 'seek'],
  remoteControlEnabled: true,
);

// Subscribe to registration.realtime.commandChannel.
// For every command: execute locally, then acknowledge with current state.
// Every 15–20 seconds: heartbeat(deviceUuid, state: currentPlayerState).
// On reconnect: pendingCommands(deviceUuid).
```

## Deployment

1. Run `php artisan migrate`.
2. Set `BROADCAST_CONNECTION=pusher` and production `REVERB_*` values.
3. Run Reverb (`php artisan reverb:start`) under the process supervisor.
4. Proxy secure WebSocket traffic to Reverb and ensure
   `/broadcasting/auth` reaches Laravel with the `Authorization` header.
5. Keep the Reverb secret server-side; clients receive only the app key.

Optional tuning variables are documented in `.env.example`:
`REMOTE_PLAYER_ONLINE_SECONDS`, `REMOTE_PLAYER_COMMAND_TTL_SECONDS`, and
`REMOTE_PLAYER_MAX_PAYLOAD_BYTES`.
