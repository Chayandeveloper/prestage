<?php

namespace App\Models;

class PlanAdminLog extends BaseModel
{
    protected $table = 'plan_admin_logs';

    protected $casts = [
        'details' => 'array',
    ];

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
