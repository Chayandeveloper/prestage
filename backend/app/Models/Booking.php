<?php

namespace App\Models;

class Booking extends BaseModel
{
    protected $casts = [
        'seats' => 'integer',
        'total_amount' => 'float',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }
}
