<?php

namespace App\Models;

class CustomerPlan extends BaseModel
{
    public const CATEGORIES = [
        'Coffee',
        'Food outing',
        'Live music',
        'Movie',
        'Shopping',
        'Sports',
        'Gaming',
        'Photography',
        'Travel',
        'Bike ride',
        'Study meetup',
        'Other',
    ];

    protected $table = 'customer_plans';

    protected $casts = [
        'scheduled_at' => 'datetime',
        'details_updated_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'completed_at' => 'datetime',
        'requires_reconfirmation' => 'boolean',
        'max_guests' => 'integer',
        'estimated_budget_min' => 'integer',
        'estimated_budget_max' => 'integer',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function linkedEvent()
    {
        return $this->belongsTo(Event::class, 'linked_event_id');
    }

    public function conversation()
    {
        return $this->belongsTo(Conversation::class, 'conversation_id');
    }

    public function requests()
    {
        return $this->hasMany(PlanJoinRequest::class, 'plan_id');
    }

    public function acceptedRequests()
    {
        return $this->hasMany(PlanJoinRequest::class, 'plan_id')->where('status', 'accepted');
    }

    public function attendances()
    {
        return $this->hasMany(PlanAttendance::class, 'plan_id');
    }

    public function reports()
    {
        return $this->hasMany(PlanReport::class, 'plan_id');
    }
}
