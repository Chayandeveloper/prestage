<?php

namespace App\Models;

class PlanAttendance extends BaseModel
{
    protected $table = 'plan_attendances';

    protected $casts = [
        'confirmed_at' => 'datetime',
    ];

    public function plan()
    {
        return $this->belongsTo(CustomerPlan::class, 'plan_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
