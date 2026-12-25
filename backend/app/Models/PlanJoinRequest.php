<?php

namespace App\Models;

class PlanJoinRequest extends BaseModel
{
    protected $table = 'plan_join_requests';

    protected $casts = [
        'requested_at' => 'datetime',
        'responded_at' => 'datetime',
        'accepted_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'reconfirmed_at' => 'datetime',
    ];

    public function plan()
    {
        return $this->belongsTo(CustomerPlan::class, 'plan_id');
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requester_id');
    }
}
