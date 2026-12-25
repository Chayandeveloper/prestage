<?php

namespace App\Models;

class Application extends BaseModel
{
    protected $fillable = [
        'performer_id',
        'restaurant_id',
        'gig_id',
        'initiator',
        'cover_note',
        'expected_price',
        'proposed_date',
        'proposed_time',
        'proposed_title',
        'status',
        'message',
        'compensation',
    ];

    protected $casts = [
        'proposed_date' => 'date',
    ];

    protected $appends = [
        'coverNote',
        'expectedPrice',
        'proposedDate',
        'proposedTime',
        'proposedTitle',
        'createdAt',
        'updatedAt',
    ];

    public function getCoverNoteAttribute()
    {
        return $this->attributes['cover_note'] ?? $this->attributes['message'] ?? null;
    }

    public function getExpectedPriceAttribute()
    {
        return $this->attributes['expected_price'] ?? $this->attributes['compensation'] ?? null;
    }

    public function getProposedTimeAttribute()
    {
        return $this->attributes['proposed_time'] ?? null;
    }

    public function getProposedTitleAttribute()
    {
        return $this->attributes['proposed_title'] ?? null;
    }

    public function getProposedDateAttribute()
    {
        return $this->attributes['proposed_date'] ?? null;
    }

    public function getCreatedAtAttribute()
    {
        return isset($this->attributes['created_at']) && $this->attributes['created_at']
            ? (is_string($this->attributes['created_at']) ? $this->attributes['created_at'] : $this->asDateTime($this->attributes['created_at'])->toISOString())
            : null;
    }

    public function getUpdatedAtAttribute()
    {
        return isset($this->attributes['updated_at']) && $this->attributes['updated_at']
            ? (is_string($this->attributes['updated_at']) ? $this->attributes['updated_at'] : $this->asDateTime($this->attributes['updated_at'])->toISOString())
            : null;
    }

    public function gig()
    {
        return $this->belongsTo(Gig::class);
    }

    public function restaurant()
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function performer()
    {
        return $this->belongsTo(Performer::class);
    }
}
