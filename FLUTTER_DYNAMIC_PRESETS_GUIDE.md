# Flutter Dynamic Presets Integration Guide

## Overview

This guide explains how the Flutter app should integrate with the backend Dynamic Soundscape Presets system.

> Status: this is an integration guide, not evidence that synthesis is already installed in the production app. `flutter_integration/lib/api/soundscape_api_service.dart` parses generated parameters and exposes custom-preset endpoints. A streaming/native monaural and isochronic generator still needs to be wired into the actual Flutter application.

## Architecture

### Server-Side (Laravel Backend)
- Defines preset parameters (frequencies, durations, curves, volumes)
- Stores presets in `dynamic_soundscape_presets` table
- Exposes presets via `/api/soundscapes/catalog` endpoint
- Validates user custom presets via `/api/custom-presets` endpoints

### Client-Side (Flutter App)
- Fetches preset catalog on app startup
- Parses preset JSON to extract synthesis parameters
- Synthesizes audio locally using platform-specific libraries (e.g., SoLoud for C++)
- Does not download an audio file for a `source: generated` tone (other selected file layers can still be downloaded)

## Data Flow

```
User Opens App
    ↓
Fetch /api/soundscapes/catalog
    ↓
Backend returns presets + dynamic_presets_available flag
    ↓
Parse Dynamic Preset Settings
    ↓
Initialize Local Synthesis Generators
    ↓
User Selects Preset
    ↓
App Synthesizes Audio Locally
    ↓
Audio Plays on Device
```

## Preset Structure

### Fetch Catalog Example

```bash
GET https://api.meditative-brains.com/api/soundscapes/catalog
Authorization: Bearer {sanctum_token}
```

Response:
```json
{
  "data": {
    "version": 1,
    "playback_model": {
      "recommended_mode": "client_side_mix",
      "mixing_location": "flutter_device"
    },
    "presets": [
      {
        "key": "deep-sleep",
        "name": "Deep Sleep",
        "type": "dynamic_preset",
        "suggested_use": "Gradual evening relaxation",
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
          "nature": {
            "enabled": true,
            "track_slug": "water-stream",
            "volume": 0.18
          },
          "voice": {
            "enabled": true,
            "volume": 0.80
          }
        }
      },
      ...
    ],
    "dynamic_presets_available": true
  }
}
```

## Implementation Steps

### 1. Update Soundscape API Service

Parse dynamic presets from the catalog:

```dart
class SoundscapeApiService {
  Future<SoundscapeCatalog> fetchCatalog() async {
    final response = await _request('GET', 'soundscapes/catalog');
    final data = response['data'] as Map<String, dynamic>;
    
    return SoundscapeCatalog(
      presets: (data['presets'] as List)
          .map((p) => SoundscapePreset.fromJson(p))
          .toList(),
      dynamicPresetsAvailable: data['dynamic_presets_available'] ?? false,
    );
  }
}
```

### 2. Create Preset Models

```dart
class SoundscapePreset {
  final String key;
  final String name;
  final String type; // 'preset' or 'dynamic_preset'
  final String? suggestedUse;
  final PresetSettings settings;
  
  // ...
  
  factory SoundscapePreset.fromJson(Map<String, dynamic> json) {
    return SoundscapePreset(
      key: json['key'],
      name: json['name'],
      type: json['type'] ?? 'preset',
      suggestedUse: json['suggested_use'],
      settings: PresetSettings.fromJson(json['settings']),
    );
  }
}

class PresetSettings {
  final MonauralSettings? monaural;
  final IsochronicSettings? isochronic;
  final NatureSettings? nature;
  final VoiceSettings? voice;
  // ...
}

class MonauralSettings {
  final bool enabled;
  final String source; // 'generated' or 'file'
  final double carrierHz;
  final double startHz;
  final double endHz;
  final int durationSeconds;
  final String curve; // 'linear', 'smoothstep', 'oscillating'
  final double? oscillationHz;
  final double oscillationPeriodSeconds;
  final double volume;
}

class IsochronicSettings {
  final bool enabled;
  final String source; // 'generated'
  final double carrierHz;
  final double startHz;
  final double endHz;
  final int durationSeconds;
  final String curve; // 'linear', 'smoothstep', 'oscillating'
  final double? oscillationHz;
  final double oscillationPeriodSeconds;
  final double pulseDepth;
  final String pulseShape; // 'smooth', 'sharp'
  final double volume;
}
```

### 3. Create Synthesis Generators

#### Monaural Beat Generator

Synthesizes two tones and mixes them to create beat frequency:

```dart
class MonauralBeatGenerator {
  final double carrierHz;
  final double beatHz;
  final double volume;
  
  /// Generate monaural beat sample.
  /// Beat frequency = |freq1 - freq2|
  double generateSample(int sampleIndex, double sampleRate) {
    final time = sampleIndex / sampleRate;
    
    // Two tones slightly offset in frequency
    final freq1 = carrierHz;
    final freq2 = carrierHz + beatHz;
    
    final wave1 = sin(2 * pi * freq1 * time);
    final wave2 = sin(2 * pi * freq2 * time);
    
    return (wave1 + wave2) / 2 * volume;
  }
}
```

#### Isochronic Tone Generator

Synthesizes pulsed tones using amplitude modulation:

```dart
class IsochronicToneGenerator {
  final double carrierHz;
  final double pulseHz;
  final double pulseDepth;
  final String pulseShape; // 'smooth' or 'sharp'
  final double volume;
  
  /// Generate isochronic pulse sample.
  double generateSample(int sampleIndex, double sampleRate) {
    final time = sampleIndex / sampleRate;
    
    // Carrier tone
    final carrier = sin(2 * pi * carrierHz * time);
    
    // Pulse envelope
    final pulseEnvelope = _generatePulseEnvelope(time, pulseHz, pulseShape);
    
    return carrier * pulseEnvelope * volume;
  }
  
  double _generatePulseEnvelope(double time, double pulseHz, String shape) {
    final phase = (time * pulseHz) % 1.0;
    
    if (shape == 'sharp') {
      return phase < 0.5 ? (1 - pulseDepth) : 1.0;
    } else {
      // smooth: sinusoidal modulation
      return 1.0 - pulseDepth * 0.5 * (1 - cos(2 * pi * phase));
    }
  }
}
```

#### Dynamic Frequency Ramp

For presets with start_hz → end_hz transitions:

```dart
class FrequencyRamp {
  final double startHz;
  final double endHz;
  final int durationSeconds;
  final String curve; // 'linear', 'smoothstep', 'oscillating'
  final double? oscillationHz;
  final double oscillationPeriodSeconds;
  
  /// Get frequency at time.
  double getFrequency(double elapsedSeconds) {
    double progress = (elapsedSeconds / durationSeconds).clamp(0.0, 1.0);
    double easeProgress = _applyCurve(progress, curve);
    double baseFrequency = lerpDouble(startHz, endHz, easeProgress)!;
    
    if (curve == 'oscillating' && oscillationHz != null) {
      final cycleHz = 1 / oscillationPeriodSeconds;
      final oscillation = sin(2 * pi * cycleHz * elapsedSeconds) * oscillationHz!;
      return baseFrequency + oscillation;
    }
    
    return baseFrequency;
  }
  
  double _applyCurve(double t, String curve) {
    switch (curve) {
      case 'linear':
        return t;
      case 'smoothstep':
        return t * t * (3 - 2 * t); // Smoothstep formula
      case 'oscillating':
        return t;
      default:
        return t;
    }
  }
}
```

### 4. Preset Mixer

Combine monaural, isochronic, nature tracks, and voice:

```dart
class DynamicPresetMixer {
  final PresetSettings settings;
  final AudioPlayer audioPlayer;
  
  Future<void> play() async {
    final mixedBuffer = <double>[];
    final sampleRate = 44100.0;
    final durationSamples = (settings.monaural?.durationSeconds ?? 60) * sampleRate;
    
    for (int i = 0; i < durationSamples; i++) {
      double sample = 0.0;
      
      // Add monaural beat if enabled
      if (settings.monaural?.enabled ?? false) {
        final mono = _generateMonauralSample(i, sampleRate, settings.monaural!);
        sample += mono;
      }
      
      // Add isochronic tone if enabled
      if (settings.isochronic?.enabled ?? false) {
        final iso = _generateIsochronicSample(i, sampleRate, settings.isochronic!);
        sample += iso;
      }
      
      // Clamp to [-1, 1]
      mixedBuffer.add(sample.clamp(-1.0, 1.0));
    }
    
    // Add nature track, voice separately in audio mixer
    await audioPlayer.playMixedAudio(
      beatBuffer: mixedBuffer,
      natureTrack: settings.nature?.enabled ? settings.nature!.trackSlug : null,
      voiceEnabled: settings.voice?.enabled ?? false,
    );
  }
}
```

### 5. User Custom Presets API

Fetch user's saved custom presets:

```dart
class CustomPresetApiService {
  Future<List<CustomPreset>> fetchUserPresets() async {
    final response = await _request('GET', 'custom-presets');
    return (response['data'] as List)
        .map((p) => CustomPreset.fromJson(p))
        .toList();
  }
  
  Future<CustomPreset> createCustomPreset({
    required String name,
    String? description,
    required PresetSettings settings,
    bool isDefault = false,
  }) async {
    final response = await _request('POST', 'custom-presets', {
      'name': name,
      'description': description,
      'settings': _serializeSettings(settings),
      'is_default': isDefault,
    });
    
    return CustomPreset.fromJson(response['data']);
  }
  
  Future<void> recordPresetUsage(int presetId) async {
    await _request('POST', 'custom-presets/$presetId/record-usage');
  }
}
```

### 6. Advanced Preset Editor UI

Optional UI for users to create/edit custom presets with guardrails:

```dart
class CustomPresetEditor extends StatefulWidget {
  @override
  _CustomPresetEditorState createState() => _CustomPresetEditorState();
}

class _CustomPresetEditorState extends State<CustomPresetEditor> {
  late TextEditingController nameController;
  double monauralStartHz = 5.0;
  double monauralEndHz = 0.8;
  int durationMinutes = 45;
  
  @override
  Widget build(BuildContext context) {
    return Form(
      child: Column(
        children: [
          TextFormField(
            controller: nameController,
            decoration: InputDecoration(labelText: 'Preset Name'),
          ),
          
          // Monaural section
          CheckboxListTile(
            title: Text('Enable Monaural Beats'),
            value: true,
            onChanged: (value) { /* ... */ },
          ),
          
          // Start frequency slider (0.5–40 Hz)
          Slider(
            label: 'Start: ${monauralStartHz.toStringAsFixed(1)} Hz',
            value: monauralStartHz,
            min: 0.5,
            max: 40.0,
            onChanged: (value) => setState(() => monauralStartHz = value),
          ),
          
          // End frequency slider
          Slider(
            label: 'End: ${monauralEndHz.toStringAsFixed(1)} Hz',
            value: monauralEndHz,
            min: 0.5,
            max: 40.0,
            onChanged: (value) => setState(() => monauralEndHz = value),
          ),
          
          // Duration slider (5–120 minutes)
          Slider(
            label: 'Duration: ${durationMinutes} minutes',
            value: durationMinutes.toDouble(),
            min: 5,
            max: 120,
            onChanged: (value) => setState(() => durationMinutes = value.toInt()),
          ),
          
          ElevatedButton(
            onPressed: _saveCustomPreset,
            child: Text('Save Preset'),
          ),
        ],
      ),
    );
  }
  
  Future<void> _saveCustomPreset() async {
    // Validate and save
    final preset = await customPresetService.createCustomPreset(
      name: nameController.text,
      settings: PresetSettings(
        monaural: MonauralSettings(
          enabled: true,
          source: 'generated',
          carrierHz: 180,
          startHz: monauralStartHz,
          endHz: monauralEndHz,
          durationSeconds: durationMinutes * 60,
          curve: 'smoothstep',
          volume: 0.15,
        ),
      ),
    );
    
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text('Preset "${preset.name}" saved!')),
    );
  }
}
```

## Key Considerations

### Performance
- Synthesis is real-time on device; no network latency
- Buffer pre-computed samples if possible
- Use platform-specific libraries (SoLoud, Oboe, etc.) for efficiency

### Memory
- Long sessions (120 minutes) may consume significant buffer memory
- Consider streaming synthesis instead of pre-buffering entire sessions
- Use float32 samples for reasonable quality/size tradeoff

### Accuracy
- Match backend frequency calculations precisely
- Test frequency sweep accuracy against a frequency analyzer
- Validate pulse timing for isochronic tones

### User Experience
- Show preset preview/demo before full session
- Allow pause/resume during sessions
- Display current frequency in real-time (especially for ramps)
- Let users adjust volume before/during playback
- Save playback position for long sessions

### Safety
- Display medical disclaimer prominently
- Warn about safe listening levels (WHO <60% volume guidance)
- Provide warnings if user attempts extreme settings
- Allow easy access to preset details and rationale

## Testing

1. **Frequency Accuracy**: Use frequency analyzer app to verify Hz output
2. **Beat Detection**: Use spectral analysis to confirm beat frequencies match expected values
3. **Timing**: Verify preset duration matches specified duration_seconds
4. **Audio Quality**: Check for artifacts, clicks, or distortion
5. **Memory**: Monitor RAM usage during long sessions
6. **CPU**: Check CPU usage; synthesis should not block UI thread

## Future Enhancements

- [ ] Preset sharing between users
- [ ] Community preset library
- [ ] A/B testing different preset versions
- [ ] Analytics on preset popularity and effectiveness
- [ ] Integration with wearable health data
- [ ] Adaptive presets that adjust based on user feedback
