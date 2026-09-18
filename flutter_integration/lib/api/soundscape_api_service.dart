import 'dart:convert';

import 'package:http/http.dart' as http;

typedef TokenProvider = Future<String?> Function();

/// Minimal client for the Laravel soundscape API.
///
/// [baseUrl] may be either `https://example.com` or
/// `https://example.com/api`; the service normalizes both forms.
class SoundscapeApiService {
  SoundscapeApiService({
    required this.baseUrl,
    required this.tokenProvider,
    http.Client? client,
  }) : _client = client ?? http.Client();

  final String baseUrl;
  final TokenProvider tokenProvider;
  final http.Client _client;

  Future<SoundscapeCatalog> fetchCatalog() async {
    final json = await _request('GET', 'soundscapes/catalog');
    return SoundscapeCatalog.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<List<SoundscapeProfile>> fetchProfiles() async {
    final json = await _request('GET', 'soundscapes/profiles');
    return (json['data'] as List<dynamic>)
        .map((item) => SoundscapeProfile.fromJson(item as Map<String, dynamic>))
        .toList();
  }

  /// Built-in presets are immutable. Pass their key here to implement Save As.
  Future<SoundscapeProfile> saveAs({
    required String name,
    String? presetKey,
    Map<String, dynamic> settings = const {},
  }) async {
    final json = await _request(
      'POST',
      'soundscapes/profiles',
      body: {
        'name': name,
        if (presetKey != null) 'preset_key': presetKey,
        'settings': settings,
      },
    );
    return SoundscapeProfile.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<SoundscapeProfile> updateProfile(
    int id, {
    String? name,
    Map<String, dynamic>? settings,
  }) async {
    final json = await _request(
      'PATCH',
      'soundscapes/profiles/$id',
      body: {
        if (name != null) 'name': name,
        if (settings != null) 'settings': settings,
      },
    );
    return SoundscapeProfile.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<void> deleteProfile(int id) async {
    await _request('DELETE', 'soundscapes/profiles/$id', allowEmpty: true);
  }

  Future<List<UserCustomPreset>> fetchCustomPresets() async {
    final json = await _request('GET', 'custom-presets');
    return (json['data'] as List<dynamic>)
        .map((item) => UserCustomPreset.fromJson(item as Map<String, dynamic>))
        .toList();
  }

  Future<UserCustomPreset> createCustomPreset({
    required String name,
    String? description,
    required Map<String, dynamic> settings,
    bool isDefault = false,
  }) async {
    final json = await _request('POST', 'custom-presets', body: {
      'name': name,
      if (description != null) 'description': description,
      'settings': settings,
      'is_default': isDefault,
    });
    return UserCustomPreset.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<UserCustomPreset> updateCustomPreset(
    int id, {
    String? name,
    String? description,
    Map<String, dynamic>? settings,
    bool? isDefault,
  }) async {
    final json = await _request('PATCH', 'custom-presets/$id', body: {
      if (name != null) 'name': name,
      if (description != null) 'description': description,
      if (settings != null) 'settings': settings,
      if (isDefault != null) 'is_default': isDefault,
    });
    return UserCustomPreset.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<void> deleteCustomPreset(int id) async {
    await _request('DELETE', 'custom-presets/$id', allowEmpty: true);
  }

  /// Fetch a layer file from its signed URL. Persist the bytes using the
  /// track's slug/version and compare [SoundscapeLayerTrack.sha256] before
  /// replacing an existing cache entry.
  Future<List<int>> downloadLayer(SoundscapeLayerTrack track) async {
    final response = await _client.get(Uri.parse(track.downloadUrl));
    if (response.statusCode != 200) {
      throw SoundscapeApiException(
        response.statusCode,
        'Layer download failed for ${track.name}.',
      );
    }
    return response.bodyBytes;
  }

  Future<Map<String, dynamic>> _request(
    String method,
    String path, {
    Map<String, dynamic>? body,
    bool allowEmpty = false,
  }) async {
    final token = await tokenProvider();
    if (token == null || token.isEmpty) {
      throw const SoundscapeApiException(401, 'Authentication is required.');
    }

    final headers = <String, String>{
      'Accept': 'application/json',
      'Content-Type': 'application/json',
      'Authorization': 'Bearer $token',
    };
    final uri = _uri(path);
    late http.Response response;

    switch (method) {
      case 'GET':
        response = await _client.get(uri, headers: headers);
        break;
      case 'POST':
        response = await _client.post(
          uri,
          headers: headers,
          body: jsonEncode(body ?? const <String, dynamic>{}),
        );
        break;
      case 'PATCH':
        response = await _client.patch(
          uri,
          headers: headers,
          body: jsonEncode(body ?? const <String, dynamic>{}),
        );
        break;
      case 'DELETE':
        response = await _client.delete(uri, headers: headers);
        break;
      default:
        throw ArgumentError.value(method, 'method');
    }

    if (response.statusCode >= 200 && response.statusCode < 300) {
      if (response.body.isEmpty && allowEmpty) return const {};
      return jsonDecode(response.body) as Map<String, dynamic>;
    }

    String message = 'Soundscape request failed.';
    Map<String, dynamic>? errors;
    try {
      final decoded = jsonDecode(response.body) as Map<String, dynamic>;
      message = (decoded['message'] ?? decoded['error'] ?? message).toString();
      errors = (decoded['errors'] as Map?)?.cast<String, dynamic>();
    } catch (_) {}

    throw SoundscapeApiException(response.statusCode, message, errors: errors);
  }

  Uri _uri(String path) {
    final root = baseUrl.replaceFirst(RegExp(r'/+$'), '');
    final apiRoot = root.endsWith('/api') ? root : '$root/api';
    return Uri.parse('$apiRoot/${path.replaceFirst(RegExp(r'^/+'), '')}');
  }

  void close() => _client.close();
}

class SoundscapeCatalog {
  const SoundscapeCatalog({
    required this.presets,
    required this.backgroundMusicTracks,
    required this.options,
    required this.defaultSettings,
    required this.layerTracks,
    required this.coreDownloadSizeBytes,
  });

  final List<SoundscapePreset> presets;
  final List<Map<String, dynamic>> backgroundMusicTracks;
  final Map<String, dynamic> options;
  final Map<String, dynamic> defaultSettings;
  final List<SoundscapeLayerTrack> layerTracks;
  final int coreDownloadSizeBytes;

  List<SoundscapeLayerTrack> get coreTracks =>
      layerTracks.where((track) => track.isCore).toList();

  factory SoundscapeCatalog.fromJson(Map<String, dynamic> json) {
    return SoundscapeCatalog(
      presets: (json['presets'] as List<dynamic>? ?? const [])
          .map((item) => SoundscapePreset.fromJson(item as Map<String, dynamic>))
          .toList(),
      backgroundMusicTracks: (json['background_music_tracks'] as List<dynamic>? ?? const [])
          .map((item) => (item as Map).cast<String, dynamic>())
          .toList(),
      options: (json['options'] as Map? ?? const {}).cast<String, dynamic>(),
      defaultSettings:
          (json['default_settings'] as Map? ?? const {}).cast<String, dynamic>(),
      layerTracks: (json['layer_tracks'] as List<dynamic>? ?? const [])
          .map((item) =>
              SoundscapeLayerTrack.fromJson(item as Map<String, dynamic>))
          .toList(),
      coreDownloadSizeBytes:
          ((json['core_download'] as Map?)?['total_size_bytes'] as num?)
                  ?.toInt() ??
              0,
    );
  }
}

class SoundscapePreset {
  const SoundscapePreset({
    required this.key,
    required this.name,
    required this.suggestedUse,
    required this.description,
    required this.category,
    required this.type,
    required this.isFeatured,
    required this.settings,
  });

  final String key;
  final String name;
  final String? suggestedUse;
  final String? description;
  final String? category;
  final String type;
  final bool isFeatured;
  final Map<String, dynamic> settings;

  GeneratedToneSettings? get generatedMonaural =>
      GeneratedToneSettings.fromSection(settings['monaural']);

  GeneratedToneSettings? get generatedIsochronic =>
      GeneratedToneSettings.fromSection(settings['isochronic']);

  factory SoundscapePreset.fromJson(Map<String, dynamic> json) => SoundscapePreset(
        key: json['key'] as String,
        name: json['name'] as String,
        suggestedUse: json['suggested_use'] as String?,
        description: json['description'] as String?,
        category: json['category'] as String?,
        type: json['type'] as String? ?? 'preset',
        isFeatured: json['is_featured'] == true,
        settings: (json['settings'] as Map).cast<String, dynamic>(),
      );
}

/// Parameters consumed by the app's local audio synthesizer. A non-null
/// instance means the section is enabled and explicitly backend-generated.
class GeneratedToneSettings {
  const GeneratedToneSettings({
    required this.carrierHz,
    required this.startHz,
    required this.endHz,
    required this.durationSeconds,
    required this.curve,
    required this.oscillationHz,
    required this.oscillationPeriodSeconds,
    required this.volume,
    this.pulseDepth,
    this.pulseShape,
  });

  final double carrierHz;
  final double startHz;
  final double endHz;
  final int durationSeconds;
  final String curve;
  final double oscillationHz;
  final double oscillationPeriodSeconds;
  final double volume;
  final double? pulseDepth;
  final String? pulseShape;

  static GeneratedToneSettings? fromSection(dynamic value) {
    if (value is! Map || value['enabled'] != true || value['source'] != 'generated') {
      return null;
    }
    return GeneratedToneSettings(
      carrierHz: (value['carrier_hz'] as num).toDouble(),
      startHz: (value['start_hz'] as num).toDouble(),
      endHz: (value['end_hz'] as num).toDouble(),
      durationSeconds: (value['duration_seconds'] as num).toInt(),
      curve: value['curve'] as String? ?? 'smoothstep',
      // Despite the legacy field name, oscillation_hz is the +/- range.
      oscillationHz: (value['oscillation_hz'] as num?)?.toDouble() ?? 0,
      oscillationPeriodSeconds:
          (value['oscillation_period_seconds'] as num?)?.toDouble() ?? 16,
      volume: (value['volume'] as num).toDouble(),
      pulseDepth: (value['pulse_depth'] as num?)?.toDouble(),
      pulseShape: value['pulse_shape'] as String?,
    );
  }
}

class UserCustomPreset {
  const UserCustomPreset({
    required this.id,
    required this.name,
    required this.description,
    required this.settings,
    required this.isDefault,
  });

  final int id;
  final String name;
  final String? description;
  final Map<String, dynamic> settings;
  final bool isDefault;

  factory UserCustomPreset.fromJson(Map<String, dynamic> json) =>
      UserCustomPreset(
        id: (json['id'] as num).toInt(),
        name: json['name'] as String,
        description: json['description'] as String?,
        settings: (json['settings'] as Map).cast<String, dynamic>(),
        isDefault: json['is_default'] == true,
      );
}

class SoundscapeProfile {
  const SoundscapeProfile({
    required this.id,
    required this.name,
    required this.sourcePresetKey,
    required this.settings,
  });

  final int id;
  final String name;
  final String? sourcePresetKey;
  final Map<String, dynamic> settings;

  factory SoundscapeProfile.fromJson(Map<String, dynamic> json) =>
      SoundscapeProfile(
        id: (json['id'] as num).toInt(),
        name: json['name'] as String,
        sourcePresetKey: json['source_preset_key'] as String?,
        settings: (json['settings'] as Map).cast<String, dynamic>(),
      );
}

class SoundscapeLayerTrack {
  const SoundscapeLayerTrack({
    required this.id,
    required this.slug,
    required this.type,
    required this.name,
    required this.downloadUrl,
    required this.sha256,
    required this.version,
    required this.sizeBytes,
    required this.durationMs,
    required this.defaultVolume,
    required this.isCore,
    required this.parameters,
  });

  final int id;
  final String slug;
  final String type;
  final String name;
  final String downloadUrl;
  final String sha256;
  final int version;
  final int sizeBytes;
  final int durationMs;
  final double defaultVolume;
  final bool isCore;
  final Map<String, dynamic> parameters;

  factory SoundscapeLayerTrack.fromJson(Map<String, dynamic> json) =>
      SoundscapeLayerTrack(
        id: (json['id'] as num).toInt(),
        slug: json['slug'] as String,
        type: json['type'] as String,
        name: json['name'] as String,
        downloadUrl: json['download_url'] as String,
        sha256: json['sha256'] as String,
        version: (json['version'] as num).toInt(),
        sizeBytes: (json['size_bytes'] as num).toInt(),
        durationMs: (json['duration_ms'] as num).toInt(),
        defaultVolume: (json['default_volume'] as num).toDouble(),
        isCore: json['is_core'] == true,
        parameters: (json['parameters'] as Map).cast<String, dynamic>(),
      );
}

class SoundscapeApiException implements Exception {
  const SoundscapeApiException(this.statusCode, this.message, {this.errors});

  final int statusCode;
  final String message;
  final Map<String, dynamic>? errors;

  @override
  String toString() => 'SoundscapeApiException($statusCode): $message';
}
