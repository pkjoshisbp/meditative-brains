# Daily Nudges API

All endpoints require a Sanctum bearer token. They also accept the standard
`X-Device-UUID` header used by the rest of the mobile API.

## Browse categories

```http
GET /api/daily-nudges/categories?language=en-IN&include_locked=0
```

Each category is an active TTS product/message bank. The response provides a
stable product ID, backend category key, display name, language, message count,
entitlement status, and the existing product-detail URL used to obtain playable
tracks.

Set `include_locked=1` to include categories the user can see but cannot yet
play.

## Daily programs

```http
GET    /api/daily-nudges/programs
POST   /api/daily-nudges/programs
GET    /api/daily-nudges/programs/{id}
PATCH  /api/daily-nudges/programs/{id}
DELETE /api/daily-nudges/programs/{id}
```

Create example:

```json
{
  "name": "My Working Day",
  "timezone": "Asia/Kolkata",
  "starts_at": "08:00",
  "repeat_daily": true,
  "blocks": [
    {
      "tts_audio_product_id": 90,
      "duration_minutes": 240,
      "interval_minutes": 15,
      "playback_order": "shuffled",
      "loop_after_exhaustion": true
    },
    {
      "tts_audio_product_id": 83,
      "duration_minutes": 240,
      "interval_minutes": 30,
      "playback_order": "shuffled",
      "loop_after_exhaustion": true
    }
  ]
}
```

The category format above remains supported for backward compatibility. New
app versions should normally schedule synced Mental Fitness playlists:

```json
{
  "name": "Morning routine",
  "timezone": "Asia/Kolkata",
  "starts_at": "08:00",
  "repeat_daily": true,
  "blocks": [
    {
      "mental_fitness_playlist_id": 42,
      "duration_minutes": 180
    }
  ]
}
```

Each block accepts exactly one of `mental_fitness_playlist_id` or the legacy
`tts_audio_product_id`. Playlist-backed blocks do not accept an additional
Daily Nudge interval or repeat setting: those settings come from the playlist.

## Synced Mental Fitness playlists

```http
GET    /api/mental-fitness/playlists
POST   /api/mental-fitness/playlists
GET    /api/mental-fitness/playlists/{id}
PATCH  /api/mental-fitness/playlists/{id}
DELETE /api/mental-fitness/playlists/{id}
```

These endpoints manage the authenticated user's private playlists. A playlist
contains the complete independent playback configuration and does not modify
the app's default Mental Fitness settings.

```json
{
  "name": "Morning Daily Nudge",
  "description": "My quiet morning configuration",
  "selection_mode": "mixed",
  "product_ids": [83],
  "tts_track_ids": [16, 21, 35],
  "playback_config": {
    "repeat_count": 1,
    "loop_playlist": true,
    "message_interval_seconds": 60,
    "repeat_message_interval_seconds": 2,
    "repeat_interval_seconds": 0,
    "fade_in": false,
    "fade_out": false
  },
  "background_music": {
    "track_id": "calm-piano",
    "volume": 0.4,
    "loop": true
  },
  "voice": {
    "volume": 1.0
  },
  "sound_layers": [
    {
      "track_id": 12,
      "volume": 0.2,
      "enabled": true
    }
  ],
  "daily_nudge_defaults": {
    "duration_minutes": 180
  }
}
```

`product_ids` selects complete legacy products/categories. `tts_track_ids`
selects individual named tracks. Either array can be used alone, or both can be
combined. Send the corresponding `selection_mode`:

- `whole_category`: non-empty `product_ids`, no individual tracks.
- `selected_tracks`: non-empty `tts_track_ids`, no whole categories.
- `mixed`: both arrays are non-empty.

Product order, TTS-track order, and sound-layer order follow their respective
incoming array order. To switch modes during an update, send an empty array for
the relation that should be cleared. Omitting an array leaves that relation
unchanged.

The server validates active product access and category entitlement for every
selected TTS track. Responses return `tts_track_ids` in saved order and expand
`tts_tracks` with position, track name, normalized category, locale, speaker,
message count, access status, and playable audio URLs. Stored signed URLs are
renewed when their encrypted file is locally available. Responses also include
`unavailable_tts_track_ids`; `can_use` is false if any selected product or track
is no longer accessible.

Older product-only playlists remain valid and are returned with
`selection_mode: whole_category`. A playlist used by a Daily Nudge cannot be
deleted until it is removed from that program.

## Admin ready-to-use playlists

Administrators create and publish presets at:

```text
/admin/daily-nudge-playlists
```

The app obtains published presets from:

```http
GET /api/daily-nudges/ready-programs
```

The response uses the same expanded playlist contract. `is_ready_made` is
`true`, `editable` is `false`, and `can_use` reflects the current user's access
to all included TTS products and individual tracks. `daily_nudge_defaults.duration_minutes` provides
the suggested schedule duration for one-tap setup. An admin preset can be used
directly as a Daily Nudge block; it does not need to be copied first.

Rules:

- Blocks are returned in `position` order; the server assigns positions from
  their array order.
- Only one block/category should be active in the app at a time.
- A block lasts for `duration_minutes` and emits a track every
  `interval_minutes`.
- `shuffled` means consume every available track once before reshuffling.
- `loop_after_exhaustion` controls whether playback starts a new shuffled cycle
  if the block still has time remaining.
- The combined block duration cannot exceed 1,440 minutes.
- The user must currently have access to every category added to a program.
- A repeated program requires `starts_at` and uses its saved IANA `timezone`.
- Program responses include current entitlement status and the existing TTS
  `detail_url` for every legacy block. Playlist blocks include the complete
  expanded playlist playback configuration.

Updating `blocks` replaces the complete ordered block list. Omitting `blocks`
updates only program metadata.
