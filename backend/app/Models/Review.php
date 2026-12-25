<?php

namespace App\Models;

class Review extends BaseModel
{
    protected $casts = [
        'rating' => 'integer',
    ];

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function event()
    {
        return $this->belongsTo(Event::class);
    }
}
