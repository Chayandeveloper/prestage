<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $guarded = [];

    protected $hidden = [
        'password',
        'remember_token',
        'email_otp',
        'reset_password_otp',
    ];

    public function toArray(): array
    {
        $array = parent::toArray();
        if (isset($this->attributes['id'])) {
            $array['_id'] = (string) $this->attributes['id'];
        }
        if (isset($this->attributes['looking_for']) || array_key_exists('looking_for', $array)) {
            $array['lookingFor'] = $this->looking_for ?? [];
        }
        return $array;
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'email_otp_expires_at' => 'datetime',
            'reset_password_otp_expires_at' => 'datetime',
            'password' => 'hashed',
            'profile_completed' => 'boolean',
            'is_email_verified' => 'boolean',
            'interests' => 'array',
            'looking_for' => 'array',
            'fcm_tokens' => 'array',
        ];
    }

    public function performer()
    {
        return $this->hasOne(Performer::class);
    }

    public function restaurant()
    {
        return $this->hasOne(Restaurant::class);
    }

    public function engagement()
    {
        return $this->hasOne(UserEngagement::class);
    }

    public function savedEvents()
    {
        return $this->belongsToMany(Event::class, 'saved_events', 'user_id', 'event_id');
    }

    public function badges()
    {
        return $this->belongsToMany(Badge::class, 'user_badges', 'user_id', 'badge_id')->withPivot('earned_at');
    }
}
