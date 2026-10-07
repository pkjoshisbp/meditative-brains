<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarketingVisit extends Model
{
    protected $guarded = [];

    protected $casts = [
        'first_seen_at' => 'datetime',
        'last_seen_at' => 'datetime',
    ];

    public function events()
    {
        return $this->hasMany(MarketingEvent::class, 'visit_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
