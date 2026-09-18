<?php

return [
    'online_seconds' => (int) env('REMOTE_PLAYER_ONLINE_SECONDS', 45),
    'command_ttl_seconds' => (int) env('REMOTE_PLAYER_COMMAND_TTL_SECONDS', 30),
    'max_payload_bytes' => (int) env('REMOTE_PLAYER_MAX_PAYLOAD_BYTES', 8192),
];
