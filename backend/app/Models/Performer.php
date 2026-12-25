<?php

namespace App\Models;

class Performer extends BaseModel
{
    protected $fillable = [
        'user_id',
        'display_name',
        'bio',
        'category',
        'skills',
        'genres',
        'languages',
        'experience',
        'city',
        'location_lat',
        'location_lng',
        'availability',
        'pricing',
        'portfolio_videos',
        'images',
        'social_links',
        'profile_picture',
        'total_gigs',
        'last_performed',
        'tickets_sold',
    ];

    protected $casts = [
        'skills' => 'array',
        'genres' => 'array',
        'languages' => 'array',
        'portfolio_videos' => 'array',
        'images' => 'array',
        'social_links' => 'array',
        'total_gigs' => 'integer',
        'tickets_sold' => 'integer',
    ];

    protected $appends = [
        'displayName',
        'portfolioVideos',
        'socialLinks',
        'profilePicture',
        'totalGigs',
        'lastPerformed',
        'ticketsSold',
    ];

    public function getDisplayNameAttribute()
    {
        return $this->attributes['display_name'] ?? ($this->user?->name ?? '');
    }

    public function getPortfolioVideosAttribute()
    {
        return $this->attributes['portfolio_videos'] ?? [];
    }

    public function getSocialLinksAttribute()
    {
        return $this->attributes['social_links'] ?? null;
    }

    public function getProfilePictureAttribute()
    {
        return $this->attributes['profile_picture'] ?? null;
    }

    public function getTotalGigsAttribute()
    {
        return isset($this->attributes['total_gigs']) ? (int)$this->attributes['total_gigs'] : 0;
    }

    public function getLastPerformedAttribute()
    {
        return $this->attributes['last_performed'] ?? null;
    }

    public function getTicketsSoldAttribute()
    {
        return isset($this->attributes['tickets_sold']) ? (int)$this->attributes['tickets_sold'] : 0;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function events()
    {
        return $this->hasMany(Event::class);
    }

    public function applications()
    {
        return $this->hasMany(Application::class);
    }
}
