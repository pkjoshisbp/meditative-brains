<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class RemotePlayerCommand extends Model
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'user_id',
        'target_device_id',
        'controller_device_uuid',
        'action',
        'payload',
        'status',
        'failure_reason',
        'acknowledged_at',
        'expires_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'acknowledged_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function targetDevice()
    {
        return $this->belongsTo(RemotePlayerDevice::class, 'target_device_id');
    }
}
