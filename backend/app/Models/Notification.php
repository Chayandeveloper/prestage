<?php

namespace App\Models;

class Notification extends BaseModel
{
    protected $casts = [
        'read' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
