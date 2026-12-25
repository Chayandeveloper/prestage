<?php

namespace App\Models;

class ConnectionRequest extends BaseModel
{
    protected $casts = [
        'is_viewed' => 'boolean',
        'viewed_at' => 'datetime',
    ];

    protected $appends = [
        'isViewed',
        'viewedAt',
    ];

    public function getIsViewedAttribute()
    {
        return (bool) ($this->attributes['is_viewed'] ?? false);
    }

    public function getViewedAtAttribute()
    {
        return $this->attributes['viewed_at'] ?? null;
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function recipient()
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }
}
