<?php

namespace App\Models;

class RestaurantLikeCode extends BaseModel
{
    protected $casts = [
        'bill_amount' => 'float',
        'likes_awarded' => 'integer',
        'duration_days' => 'integer',
        'redeemed_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function restaurant()
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function restaurantUser()
    {
        return $this->belongsTo(User::class, 'restaurant_user_id');
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }
}
