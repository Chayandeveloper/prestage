<?php

namespace App\Models;

class MeetupVerification extends BaseModel
{
    protected $casts = [
        'expires_at' => 'datetime',
        'scanned_at' => 'datetime',
        'confirmed_at' => 'datetime',
    ];

    public function meetup()
    {
        return $this->belongsTo(Meetup::class);
    }

    public function generatedBy()
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function scannedBy()
    {
        return $this->belongsTo(User::class, 'scanned_by');
    }
}
