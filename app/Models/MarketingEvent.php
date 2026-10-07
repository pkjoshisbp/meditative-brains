<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarketingEvent extends Model
{
    protected $guarded = [];

    protected $casts = [
        'properties' => 'array',
        'value' => 'decimal:2',
        'meta_sent_at' => 'datetime',
    ];

    public function visit()
    {
        return $this->belongsTo(MarketingVisit::class, 'visit_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
