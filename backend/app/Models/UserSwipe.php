<?php

namespace App\Models;

class UserSwipe extends BaseModel
{
    public function swiper()
    {
        return $this->belongsTo(User::class, 'swiper_id');
    }

    public function target()
    {
        return $this->belongsTo(User::class, 'target_id');
    }
}
