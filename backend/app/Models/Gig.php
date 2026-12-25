<?php

namespace App\Models;

class Gig extends BaseModel
{
    protected $fillable = [
        'restaurant_id',
        'title',
        'description',
        'budget',
        'date',
        'time',
        'duration',
        'required_skill',
        'required_experience',
        'audience_size',
        'status',
    ];

    protected $casts = [
        'date' => 'date',
        'audience_size' => 'integer',
    ];

    protected $appends = [
        'requiredSkill',
        'requiredExperience',
        'audienceSize',
    ];

    public function getRequiredSkillAttribute()
    {
        return $this->attributes['required_skill'] ?? null;
    }

    public function getRequiredExperienceAttribute()
    {
        return $this->attributes['required_experience'] ?? null;
    }

    public function getAudienceSizeAttribute()
    {
        return isset($this->attributes['audience_size']) ? (int)$this->attributes['audience_size'] : null;
    }

    public function restaurant()
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function applications()
    {
        return $this->hasMany(Application::class);
    }
}
