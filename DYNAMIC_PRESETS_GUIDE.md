# Dynamic Soundscape Presets System

## Overview

The Dynamic Soundscape Presets system enables administrators to define backend-driven soundscape configurations. Generated tone sections do not need pre-generated audio files; nature/noise/file layers may still be downloaded separately.

> Implementation status: the Laravel admin, API contract, guarded custom-preset API, and Flutter parsing helpers are present in this repository. The production Flutter app must still integrate a real-time audio generator before `source: generated` presets can be heard.

The contract supports:

- **Monaural Beats**: Two-tone mixing to create beat frequencies
- **Isochronic Tones**: Amplitude-modulated pulsing tones
- **Nature Sounds**: Overlay nature tracks (rain, water, forest, etc.)
- **Voice/Narration**: Affirmations, guidance, or other voice content
- **Noise**: White, pink, brown, or colored noise backgrounds

## Features

### Backend-Driven Architecture

Presets are defined in the database with complete parameter specifications. Flutter apps fetch these presets and synthesize them locally on the device, eliminating the need for:
- Server-side audio file storage
- Large binary file downloads
- Audio format conversion
- Cache management

### Safety Guardrails

All user-editable parameters are constrained to conservative product ranges. These are engineering guardrails, not proof of a therapeutic effect:

| Parameter | Range | Notes |
|-----------|-------|-------|
| Beat/Pulse Frequency | 0.5–40 Hz | Covers delta to low gamma bands |
| Carrier Frequency | 120–400 Hz | Conservative audible range |
| Duration | 5–120 minutes | Reasonable session lengths |
| Oscillation Amplitude | ±5 Hz | Smooth, gentle modulation |
| Volume | 0–1 (0–100%) | Conservative defaults used |

### Preset Categories

- **Sleep**: Intended listening context for rest
- **Focus & Productivity**: Alert, active work states
- **Meditation**: Calm, mindful states
- **Relaxation**: Unwinding and stress relief
- **Energy Boost**: Intended listening context for an alert sound experience
- **Custom**: User-defined presets

## Admin Panel Usage

### Creating a Preset

1. Navigate to **Admin > Dynamic Presets**
2. Click **+ New Preset**
3. Fill in:
   - **Name**: Display name (e.g., "Deep Sleep")
   - **Category**: Categorization for UI organization
   - **Suggested Use**: One-line recommendation
   - **Description**: Detailed explanation
   - **Status**: Active/Inactive for availability
   - **Featured**: Whether to highlight in app

### Configuring Monaural Beats

Enable "Monaural Beats" and set:
- **Carrier Frequency**: Base audible tone (default: 180 Hz)
- **Start/End Frequency**: Beat frequency range (0.5–40 Hz)
- **Duration**: Session length in minutes
- **Curve Type**:
  - **Linear**: Direct ramp from start to end
  - **Smoothstep** (recommended): Ease-in/ease-out for comfort
  - **Oscillating**: Continuous oscillation (e.g., focus mode)
- **Oscillation**: For oscillating curves, amplitude in Hz (±5 Hz max)
- **Volume**: 0–1 (recommended: 0.12–0.18)

### Configuring Isochronic Tones

Enable "Isochronic Tones" and set:
- **Carrier Frequency**: Base audible tone (default: 180 Hz)
- **Start/End Pulse Frequency**: Pulses per second (0.5–40 Hz)
- **Duration**: Session length in minutes
- **Curve Type**: Linear, Smoothstep, or Oscillating
- **Oscillation amplitude/cycle**: Optional variation around the center pulse rate
- **Pulse Shape**: Smooth or Sharp pulse envelopes
- **Pulse Depth**: 0–1 (amplitude modulation intensity)
- **Volume**: 0–1 (recommended: 0.10–0.15)

### Adding Nature Sounds

Enable "Nature Track" and:
- Enter the **Track Slug** from your soundscape library (e.g., "water-stream", "rain", "forest-birds")
- Set **Volume** (recommended: 0.15–0.18)

### Voice & Narration Settings

Enable "Voice" and set:
- **Volume**: 0–1 (recommended: 0.70–0.90 for clarity)

Enable "Noise" and set:
- **Color**: White, pink, brown, blue, or violet
- **Volume**: 0–1 (recommended: 0.02–0.05)

## Example Presets

### Deep Sleep
```
Monaural: 5.0 → 0.8 Hz over 45 minutes, carrier 180 Hz
+ Pink noise at 0.03 volume
+ Voice enabled
→ Intended as a gradually slowing sound experience
```

### Focus & Productivity
```
Monaural: centered at 7.8 Hz with ±0.2 Hz oscillation every 16 seconds, 60 minutes
+ Pink noise at 0.02 volume
+ Voice enabled
→ Intended as a gently varying focus sound experience
```

### Meditation
```
Isochronic: 8.0 → 5.0 Hz over 30 minutes
+ Forest birds nature track at 0.12 volume
+ Smooth pulse shape, pulse depth 0.85
→ Intended as a gradually slowing meditation sound experience
```

## API Integration (Flutter)

### Fetch Catalog

```bash
GET /api/soundscapes/catalog
Authorization: Bearer {sanctum_token}
```

Response includes:
```json
{
  "data": {
    "presets": [
      {
        "key": "deep-sleep",
        "name": "Deep Sleep",
        "type": "dynamic_preset",
        "settings": { ... }
      }
    ],
    "dynamic_presets_available": true
  }
}
```

### User Custom Presets

Users can create and manage custom presets with validated settings:

```bash
POST /api/custom-presets
{
  "name": "My Evening Wind-Down",
  "settings": { ... }
}

GET /api/custom-presets
GET /api/custom-presets/{preset}
PUT /api/custom-presets/{preset}
DELETE /api/custom-presets/{preset}
POST /api/custom-presets/{preset}/make-default
POST /api/custom-presets/{preset}/record-usage
```

## Data Structure

### Preset JSON Schema

```json
{
  "key": "deep-sleep",
  "name": "Deep Sleep",
  "suggested_use": "Gradual evening relaxation",
  "category": "sleep",
  "settings": {
    "monaural": {
      "enabled": true,
      "source": "generated",
      "carrier_hz": 180,
      "start_hz": 5.0,
      "end_hz": 0.8,
      "duration_seconds": 2700,
      "curve": "smoothstep",
      "oscillation_hz": 0,
      "oscillation_period_seconds": 16,
      "volume": 0.15
    },
    "isochronic": {
      "enabled": false
    },
    "nature": {
      "enabled": true,
      "track_slug": "water-stream",
      "volume": 0.18
    },
    "noise": {
      "enabled": false
    },
    "voice": {
      "enabled": true,
      "volume": 0.80
    }
  }
}
```

## Database Tables

### dynamic_soundscape_presets
- `id`: Primary key
- `key`: Unique identifier (auto-slugified from name)
- `name`: Display name
- `description`: Full description
- `suggested_use`: One-line recommendation
- `category`: Category slug
- `settings`: JSON configuration object
- `is_active`: Boolean (available to users)
- `is_featured`: Boolean (highlighted in app)
- `sort_order`: Display order
- `created_at`, `updated_at`: Timestamps

### user_custom_presets
- `id`: Primary key
- `user_id`: Foreign key to users table
- `name`: Custom preset name
- `description`: User's description
- `settings`: JSON configuration (validated against guardrails)
- `is_default`: Boolean (user's default preset)
- `last_used_at`: Timestamp
- `created_at`, `updated_at`: Timestamps

## Seeding

Run the included seeder to populate example presets:

```bash
php artisan db:seed --class=DynamicSoundscapePresetSeeder
```

Includes presets for:
1. Deep Sleep (monaural 5→0.8 Hz)
2. Wind Down (monaural 6→3 Hz)
3. Focus & Productivity (monaural oscillating 7.8 Hz)
4. Meditation (isochronic 8→5 Hz)
5. Energy Boost (monaural 10→12 Hz)
6. Quick Nap (isochronic 10→4 Hz)

## User-Defined Ranges

Users with advanced knowledge can create custom presets within guardrails. The system enforces:

- **Conservative carrier range**: 120–400 Hz (tighter than admin range)
- **Standard beat frequencies**: 0.5–40 Hz
- **Duration limits**: 5–120 minutes
- **Volume limits**: 0–1 (0–100%)
- **Smooth ramps**: No abrupt frequency changes

This approach balances scientific caution with user autonomy.

## Safety Disclaimers

All presets are clearly labeled as recommended listening contexts, **not medical treatments**. The app should display:

> "Preset names describe suggested listening contexts only and are not medical or therapeutic claims."

Key references:
- [Systematic Review: Auditory Beat Stimulation](https://pmc.ncbi.nlm.nih.gov/articles/PMC10198548/)
- [WHO Safe Listening Guidance](https://www.who.int/news-room/questions-and-answers/item/deafness-and-hearing-loss-safe-listening)

## Implementation Roadmap

### Phase 1 (Current)
✅ Backend preset database & admin CRUD
✅ API endpoints for catalog & user presets
✅ Validation & guardrails
✅ Seeded example presets

### Phase 2
- [ ] Flutter app parsing of dynamic presets
- [ ] Local synthesis of monaural beats
- [ ] Local synthesis of isochronic tones
- [ ] Preset selection UI in app

### Phase 3
- [ ] Advanced custom preset editor in Flutter
- [ ] User preset synchronization across devices
- [ ] Analytics (usage tracking, popularity)
- [ ] User feedback & ratings

## Troubleshooting

### Preset Not Appearing in App
- Check `is_active` flag in database
- Verify `settings` JSON is valid
- Test API endpoint: `GET /api/soundscapes/catalog`

### Validation Errors
- Ensure frequencies are within allowed ranges
- Check duration is in seconds (not minutes)
- Verify volume is 0–1, not 0–100%

### Custom Preset Creation Fails
- User may be exceeding conservative guardrails
- Check error response for specific validation failure
- Suggest user adjust to recommended ranges
