<?php

namespace App\Models;

class Badge extends BaseModel
{
    protected $casts = [
        'requirement_value' => 'integer',
    ];

    public function users()
    {
        return $this->belongsToMany(User::class, 'user_badges')->withPivot('earned_at');
    }
}
