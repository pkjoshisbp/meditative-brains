<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContentAnnouncement extends Model
{
    protected $fillable = [
        'section','title','description','action_url','badge','available_on','is_active','sort_order',
    ];

    protected $casts = [
        'available_on' => 'date',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
