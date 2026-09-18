# Device Management API

All endpoints require `Authorization: Bearer <token>`. Send the current device ID in
`X-Device-UUID`. Device-management endpoints intentionally do not use the
`device.limit` middleware, so a newly blocked device can log out an old one.

Password login, registration, and OTP verification should also send
`device_uuid`. Tokens issued by those endpoints are scoped to that device, so a
remote logout invalidates only the selected device instead of every session.

## List devices

`GET /api/devices`

Returns `device_limit`, `device_count`, `current_device_uuid`, and a `devices`
array. Each device includes `device_uuid`, `platform`, `model`, `app_version`,
`last_seen_at`, and `is_current`.

## Register the current device

`POST /api/devices/register`

```json
{
  "device_uuid": "stable-installation-id",
  "platform": "android",
  "model": "Samsung SM-S928B",
  "app_version": "1.0.0"
}
```

When the account is full, the API returns HTTP `409` with
`error: "device_limit_reached"`, the limit/count, and the same device list used
by the management screen.

## Log out a device

`DELETE /api/devices/{device_uuid}`

Deletes the registration and its device-scoped Sanctum token. The device must
sign in again before it can access protected content.

## Heartbeat

`POST /api/devices/heartbeat` with `{ "device_uuid": "..." }` updates the
device's last-active timestamp.
