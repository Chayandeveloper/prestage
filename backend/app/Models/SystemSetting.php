<?php

namespace App\Models;

class SystemSetting extends BaseModel
{
    protected $casts = [
        'max_daily_likes' => 'integer',
        'max_daily_swipes' => 'integer',
        'like_reward_tiers' => 'array',
        'like_packages' => 'array',
    ];
}
