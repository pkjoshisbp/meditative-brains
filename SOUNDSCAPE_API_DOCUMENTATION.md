# Soundscape Layer API for Flutter

The soundscape system is distribution-only:

- Admin creates or uploads reusable isochronic, monaural, noise, Solfeggio, and nature ambience loop files.
- Laravel returns their metadata and temporary signed download URLs.
- Flutter downloads and caches core files, then mixes every layer locally with independent players and volume controls.
- The mobile API does not generate, mix, or render audio on the server.

Preset names and frequencies describe listening options only. They are not medical or therapeutic claims.

## Why downloadable assets instead of bundling everything

Server-managed downloads are recommended because an administrator can add, disable, or replace a track without releasing a new Android or iOS build. Each catalog item includes a checksum and version timestamp, so Flutter only downloads a file when it is missing or changed.

The generated common library contains 38 mono, 30-second, 64 kbps M4A files and is approximately 9–10 MB. A very small emergency fallback can still be bundled with Flutter, but the server catalog should remain the source of truth.

## Authentication and endpoints

The catalog and profile endpoints require a Sanctum bearer token:

```http
Authorization: Bearer <token>
Accept: application/json
```

| Method | Endpoint | Purpose |
|---|---|---|
| `GET` | `/api/soundscapes/catalog` | Presets, background music, layer assets, checksums, and download policy |
| `GET` | `/api/soundscapes/profiles` | User's saved soundscape/playlist profiles |
| `POST` | `/api/soundscapes/profiles` | Save a preset or custom settings under a user-defined name |
| `GET` | `/api/soundscapes/profiles/{id}` | Get an owned profile |
| `PATCH` | `/api/soundscapes/profiles/{id}` | Partially update an owned profile |
| `DELETE` | `/api/soundscapes/profiles/{id}` | Delete an owned profile |
| `GET` | `/api/soundscapes/layers/{id}/download?...` | Temporary signed private M4A download |

There are no render or processing endpoints for the Flutter app.

## Catalog synchronization

```http
GET /api/soundscapes/catalog
```

Relevant response fields:

```json
{
  "data": {
    "playback_model": {
      "recommended_mode": "client_side_mix",
      "server_rendering_available": false,
      "mixing_location": "flutter_device",
      "layer_assets_download_once": true
    },
    "core_download": {
      "policy": "download_and_cache_on_catalog_sync",
      "track_count": 38,
      "total_size_bytes": 9712345
    },
    "layer_tracks": [
      {
        "id": 1,
        "slug": "isochronic-8hz",
        "type": "isochronic",
        "name": "Isochronic 8 Hz",
        "parameters": {
          "beat_hz": 8,
          "carrier_hz": 200,
          "frequency_hz": null,
          "noise_color": null
        },
        "default_volume": 0.08,
        "loop": true,
        "is_core": true,
        "format": "m4a",
        "mime_type": "audio/mp4",
        "duration_ms": 30000,
        "size_bytes": 243000,
        "sha256": "...",
        "version": 1786990000,
        "download_url": "https://mentalfitness.store/api/soundscapes/layers/1/download?..."
      }
    ]
  }
}
```

Flutter synchronization algorithm:

1. Fetch the catalog after login and periodically afterward.
2. For each active `is_core` track, look up the cached record by `slug`.
3. If the local SHA-256 equals `sha256`, keep the existing file.
4. Otherwise download `download_url`, verify its SHA-256, and atomically replace the cache file.
5. Optional non-core tracks are downloaded when selected.
6. Remove or ignore cached files no longer returned as active.

Signed download URLs expire after 60 minutes. Refresh the catalog when a URL expires.

## Local playback model

Use one looping player for each enabled layer:

```text
Background music player ── volume 0.60 ┐
Isochronic player ──────── volume 0.08 │
Noise player ───────────── volume 0.05 ├─ device audio output
Nature ambience player ─── volume 0.15 │
Solfeggio player ───────── volume 0.04 │
Voice player ───────────── volume 0.80 ┘
```

Changing frequency means switching to another cached file. Changing intensity only changes that player's volume. The background track and voice playback continue without server calls.

The included Flutter mixer uses the existing `just_audio` dependency with `LoopMode.one`, which is preferable to storing much larger WAV files. If device testing reveals an audible codec boundary on a specific platform, increase that track's loop length before considering WAV.

## Built-in common library

The admin/CLI generator creates:

- Isochronic: 1, 2, 3, 4, 5, 6, 7, 8, 10, 12, 14, 18, 20, 25, 30, and 40 Hz
- Monaural beats: 2, 3, 4, 6, 8, 10, 12, 14, and 20 Hz using a 200 Hz carrier
- Solfeggio/selectable pure tones: 174, 285, 396, 417, 432, 528, 639, 741, 852, and 963 Hz
- Noise: white, pink, and brown

Generate missing defaults from the command line:

```bash
php artisan soundscapes:generate-common
```

Or use **Admin → Sound Layer Library → Generate Missing Library**.

## Adding new tracks from admin

At `/admin/soundscape-layers`, an administrator can:

- generate an isochronic track from beat/carrier frequency;
- generate a monaural beat from beat/carrier frequency;
- generate a pure/Solfeggio frequency;
- generate a supported noise color;
- upload a custom MP3, AAC, M4A, WAV, or OGG loop;
- classify environmental recordings such as water streams, birds, rain, forests, and ocean waves as `nature` layers;
- choose whether Flutter downloads it automatically (`Core`);
- set default volume, description, ordering, and active status;
- preview or delete the asset.

Generated and uploaded files are normalized to mono 44.1 kHz, 64 kbps M4A and stored privately under `storage/app/soundscapes/layers/`.

## Save As profiles

Built-in presets stay read-only. Flutter can save edited settings under a new name:

```http
POST /api/soundscapes/profiles
Content-Type: application/json

{
  "name": "My Night Relaxation",
  "preset_key": "sleep",
  "settings": {
    "background_music": { "track_id": "deep-sleep" },
    "isochronic": { "beat_hz": 4, "volume": 0.07 },
    "noise": { "enabled": true, "color": "pink", "volume": 0.10 }
  }
}
```

Flutter integration files:

- `flutter/lib/mental_fitness/services/soundscape_layer_cache.dart` performs automatic post-login/startup synchronization with checksum verification.
- `flutter/lib/mental_fitness/services/soundscape_mixer_service.dart` plays cached layers simultaneously and controls their volumes locally.
- `flutter_integration/lib/api/soundscape_api_service.dart` is a standalone API reference client.
