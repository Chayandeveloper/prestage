<?php

namespace App\Models;

class UserEngagement extends BaseModel
{
    protected $casts = [
        'level' => 'integer',
        'xp' => 'integer',
        'daily_missions' => 'array',
        'is_private' => 'boolean',
        'last_mission_date' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
