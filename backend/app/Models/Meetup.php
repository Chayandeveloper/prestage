<?php

namespace App\Models;

class Meetup extends BaseModel
{
    protected $casts = [
        'date_time' => 'datetime',
        'verification_started_at' => 'datetime',
        'verification_completed_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function venue()
    {
        return $this->belongsTo(Restaurant::class, 'venue_id');
    }

    public function participants()
    {
        return $this->belongsToMany(User::class, 'meetup_participants')->withPivot('confirmed_met');
    }

    public function verifications()
    {
        return $this->hasMany(MeetupVerification::class);
    }
}
