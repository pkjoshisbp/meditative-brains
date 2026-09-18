<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RemotePlayerDevice extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'device_uuid',
        'name',
        'platform',
        'app_version',
        'capabilities',
        'player_state',
        'remote_control_enabled',
        'state_updated_at',
        'last_seen_at',
    ];

    protected $casts = [
        'capabilities' => 'array',
        'player_state' => 'array',
        'remote_control_enabled' => 'boolean',
        'state_updated_at' => 'datetime',
        'last_seen_at' => 'datetime',
    ];

    public function commands()
    {
        return $this->hasMany(RemotePlayerCommand::class, 'target_device_id');
    }
}
