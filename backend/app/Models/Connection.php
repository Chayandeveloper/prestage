<?php

namespace App\Models;

class Connection extends BaseModel
{
    protected $casts = [
        'connected_at' => 'datetime',
    ];

    public function user1()
    {
        return $this->belongsTo(User::class, 'user1_id');
    }

    public function user2()
    {
        return $this->belongsTo(User::class, 'user2_id');
    }
}
