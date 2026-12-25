<?php

namespace App\Models;

class Ad extends BaseModel
{
    protected $casts = [
        'targets' => 'array',
        'duration_ms' => 'integer',
        'is_active' => 'boolean',
    ];
}
