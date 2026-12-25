<?php

namespace App\Models;

class LikePurchase extends BaseModel
{
    protected $casts = [
        'likes_awarded' => 'integer',
        'duration_days' => 'integer',
        'amount_inr' => 'decimal:2',
        'expires_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
