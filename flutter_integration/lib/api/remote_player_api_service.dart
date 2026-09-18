import 'dart:convert';

import 'package:http/http.dart' as http;

typedef RemotePlayerTokenProvider = Future<String?> Function();

/// REST client for Remote Player.
///
/// Reverb should be used for immediate delivery; [pendingCommands] is the
/// durable fallback the playback device can poll after reconnecting.
class RemotePlayerApiService {
  RemotePlayerApiService({
    required this.baseUrl,
    required this.tokenProvider,
    http.Client? client,
  }) : _client = client ?? http.Client();

  final String baseUrl;
  final RemotePlayerTokenProvider tokenProvider;
  final http.Client _client;

  Future<RemotePlayerRegistration> registerDevice({
    required String deviceUuid,
    required String name,
    required String platform,
    String? appVersion,
    List<String> capabilities = const [],
    bool? remoteControlEnabled,
  }) async {
    final json = await _request('POST', 'remote-player/devices', body: {
      'device_uuid': deviceUuid,
      'name': name,
      'platform': platform,
      if (appVersion != null) 'app_version': appVersion,
      'capabilities': capabilities,
      if (remoteControlEnabled != null)
        'remote_control_enabled': remoteControlEnabled,
    });
    return RemotePlayerRegistration.fromJson(json);
  }

  Future<List<RemotePlayerDevice>> devices() async {
    final json = await _request('GET', 'remote-player/devices');
    return (json['data'] as List<dynamic>)
        .map((item) => RemotePlayerDevice.fromJson(item as Map<String, dynamic>))
        .toList();
  }

  Future<RemotePlayerDevice> heartbeat(
    String deviceUuid, {
    bool? remoteControlEnabled,
    Map<String, dynamic>? state,
  }) async {
    final json = await _request(
      'POST',
      'remote-player/devices/$deviceUuid/heartbeat',
      body: {
        if (remoteControlEnabled != null)
          'remote_control_enabled': remoteControlEnabled,
        if (state != null) 'state': state,
      },
    );
    return RemotePlayerDevice.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<RemotePlayerDevice> publishState(
    String deviceUuid,
    Map<String, dynamic> state,
  ) async {
    final json = await _request(
      'PUT',
      'remote-player/devices/$deviceUuid/state',
      body: {'state': state},
    );
    return RemotePlayerDevice.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<RemotePlayerCommand> sendCommand({
    required String targetDeviceUuid,
    required String controllerDeviceUuid,
    required String action,
    Map<String, dynamic> payload = const {},
  }) async {
    final json = await _request(
      'POST',
      'remote-player/devices/$targetDeviceUuid/commands',
      body: {
        'controller_device_uuid': controllerDeviceUuid,
        'action': action,
        'payload': payload,
      },
    );
    return RemotePlayerCommand.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<List<RemotePlayerCommand>> pendingCommands(String deviceUuid) async {
    final json = await _request(
      'GET',
      'remote-player/devices/$deviceUuid/commands',
    );
    return (json['data'] as List<dynamic>)
        .map((item) => RemotePlayerCommand.fromJson(item as Map<String, dynamic>))
        .toList();
  }

  Future<RemotePlayerCommand> acknowledge({
    required String commandId,
    required String deviceUuid,
    required String status,
    String? failureReason,
    Map<String, dynamic>? state,
  }) async {
    final json = await _request(
      'POST',
      'remote-player/commands/$commandId/acknowledge',
      body: {
        'device_uuid': deviceUuid,
        'status': status,
        if (failureReason != null) 'failure_reason': failureReason,
        if (state != null) 'state': state,
      },
    );
    return RemotePlayerCommand.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<Map<String, dynamic>> _request(
    String method,
    String path, {
    Map<String, dynamic>? body,
  }) async {
    final token = await tokenProvider();
    if (token == null || token.isEmpty) {
      throw const RemotePlayerApiException(401, 'Authentication is required.');
    }
    final headers = <String, String>{
      'Accept': 'application/json',
      'Content-Type': 'application/json',
      'Authorization': 'Bearer $token',
    };
    final uri = _uri(path);
    late http.Response response;
    final encodedBody = jsonEncode(body ?? const <String, dynamic>{});

    switch (method) {
      case 'GET':
        response = await _client.get(uri, headers: headers);
        break;
      case 'POST':
        response = await _client.post(uri, headers: headers, body: encodedBody);
        break;
      case 'PUT':
        response = await _client.put(uri, headers: headers, body: encodedBody);
        break;
      default:
        throw ArgumentError.value(method, 'method');
    }

    Map<String, dynamic> decoded = const {};
    if (response.body.isNotEmpty) {
      decoded = jsonDecode(response.body) as Map<String, dynamic>;
    }
    if (response.statusCode < 200 || response.statusCode >= 300) {
      throw RemotePlayerApiException(
        response.statusCode,
        (decoded['message'] ?? decoded['error'] ?? 'Remote Player request failed.')
            .toString(),
        errors: (decoded['errors'] as Map?)?.cast<String, dynamic>(),
      );
    }
    return decoded;
  }

  Uri _uri(String path) {
    final root = baseUrl.replaceFirst(RegExp(r'/+$'), '');
    final apiRoot = root.endsWith('/api') ? root : '$root/api';
    return Uri.parse('$apiRoot/${path.replaceFirst(RegExp(r'^/+'), '')}');
  }

  void close() => _client.close();
}

class RemotePlayerRegistration {
  const RemotePlayerRegistration({required this.device, required this.realtime});

  final RemotePlayerDevice device;
  final RemotePlayerRealtimeConfig realtime;

  factory RemotePlayerRegistration.fromJson(Map<String, dynamic> json) {
    return RemotePlayerRegistration(
      device: RemotePlayerDevice.fromJson(json['data'] as Map<String, dynamic>),
      realtime: RemotePlayerRealtimeConfig.fromJson(
        json['realtime'] as Map<String, dynamic>,
      ),
    );
  }
}

class RemotePlayerDevice {
  const RemotePlayerDevice({
    required this.deviceUuid,
    required this.name,
    required this.platform,
    required this.capabilities,
    required this.remoteControlEnabled,
    required this.online,
    required this.state,
    this.appVersion,
    this.lastSeenAt,
  });

  final String deviceUuid;
  final String name;
  final String platform;
  final String? appVersion;
  final List<String> capabilities;
  final bool remoteControlEnabled;
  final bool online;
  final Map<String, dynamic> state;
  final DateTime? lastSeenAt;

  factory RemotePlayerDevice.fromJson(Map<String, dynamic> json) {
    return RemotePlayerDevice(
      deviceUuid: json['device_uuid'] as String,
      name: json['name'] as String,
      platform: json['platform'] as String,
      appVersion: json['app_version'] as String?,
      capabilities: (json['capabilities'] as List<dynamic>? ?? const [])
          .map((value) => value.toString())
          .toList(),
      remoteControlEnabled: json['remote_control_enabled'] as bool? ?? false,
      online: json['online'] as bool? ?? false,
      state: (json['state'] as Map?)?.cast<String, dynamic>() ?? const {},
      lastSeenAt: DateTime.tryParse(json['last_seen_at']?.toString() ?? ''),
    );
  }
}

class RemotePlayerCommand {
  const RemotePlayerCommand({
    required this.id,
    required this.action,
    required this.payload,
    required this.status,
    this.failureReason,
  });

  final String id;
  final String action;
  final Map<String, dynamic> payload;
  final String status;
  final String? failureReason;

  factory RemotePlayerCommand.fromJson(Map<String, dynamic> json) {
    return RemotePlayerCommand(
      id: json['id'] as String,
      action: json['action'] as String,
      payload: (json['payload'] as Map?)?.cast<String, dynamic>() ?? const {},
      status: json['status'] as String,
      failureReason: json['failure_reason'] as String?,
    );
  }
}

class RemotePlayerRealtimeConfig {
  const RemotePlayerRealtimeConfig({
    required this.appKey,
    required this.host,
    required this.port,
    required this.scheme,
    required this.authEndpoint,
    required this.commandChannel,
    required this.stateChannel,
  });

  final String appKey;
  final String host;
  final int port;
  final String scheme;
  final String authEndpoint;
  final String commandChannel;
  final String stateChannel;

  factory RemotePlayerRealtimeConfig.fromJson(Map<String, dynamic> json) {
    return RemotePlayerRealtimeConfig(
      appKey: json['app_key'] as String,
      host: json['host'] as String,
      port: json['port'] as int,
      scheme: json['scheme'] as String,
      authEndpoint: json['auth_endpoint'] as String,
      commandChannel: json['command_channel'] as String,
      stateChannel: json['state_channel'] as String,
    );
  }
}

class RemotePlayerApiException implements Exception {
  const RemotePlayerApiException(this.statusCode, this.message, {this.errors});

  final int statusCode;
  final String message;
  final Map<String, dynamic>? errors;

  @override
  String toString() => 'RemotePlayerApiException($statusCode): $message';
}
