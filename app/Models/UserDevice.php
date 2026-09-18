<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserDevice extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id','device_uuid','platform','model','app_version','last_ip','last_seen_at'
    ];

    protected $casts = [
        'last_seen_at' => 'datetime'
    ];

    public function user(){ return $this->belongsTo(User::class); }

    public function managementPayload(?string $currentDeviceUuid = null): array
    {
        return [
            'device_uuid' => $this->device_uuid,
            'platform' => $this->platform,
            'model' => $this->model,
            'app_version' => $this->app_version,
            'last_seen_at' => $this->last_seen_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'is_current' => $currentDeviceUuid !== null
                && hash_equals($this->device_uuid, $currentDeviceUuid),
        ];
    }
}
