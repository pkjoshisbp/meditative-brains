<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyNudgeProgram extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'timezone',
        'starts_at',
        'repeat_daily',
        'is_enabled',
    ];

    protected $casts = [
        'repeat_daily' => 'boolean',
        'is_enabled' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function blocks()
    {
        return $this->hasMany(DailyNudgeProgramBlock::class)
            ->orderBy('position');
    }
}
