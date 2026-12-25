<?php

namespace App\Models;

class PlanReport extends BaseModel
{
    protected $table = 'plan_reports';

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function plan()
    {
        return $this->belongsTo(CustomerPlan::class, 'plan_id');
    }

    public function reporter()
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function reportedUser()
    {
        return $this->belongsTo(User::class, 'reported_user_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
