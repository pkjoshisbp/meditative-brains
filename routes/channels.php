<?php

use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('remote-player.user.{userId}', function ($user, $userId) {
    return (int) $user->id === (int) $userId;
});

Broadcast::channel('remote-player.device.{userId}.{deviceUuid}', function ($user, $userId, $deviceUuid) {
    if ((int) $user->id !== (int) $userId) {
        return false;
    }

    return \App\Models\RemotePlayerDevice::query()
        ->where('user_id', $user->id)
        ->where('device_uuid', $deviceUuid)
        ->exists();
});

Broadcast::channel('admin.campaign-analytics', fn ($user) => $user->isAdmin());
