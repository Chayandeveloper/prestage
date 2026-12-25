<?php

namespace App\Models;

class Restaurant extends BaseModel
{
    protected $fillable = [
        'user_id',
        'restaurant_name',
        'description',
        'logo',
        'cover_image',
        'address',
        'location_lat',
        'location_lng',
        'capacity',
        'cuisine',
        'stage_available',
        'budget',
        'contact_details',
        'timing',
        'upi_id',
        'account_holder_name',
        'upi_qr_image',
        'advance_payment_type',
        'advance_amount',
        'advance_percentage',
        'payment_instructions',
        'advance_booking_enabled',
    ];

    protected $casts = [
        'cuisine' => 'array',
        'stage_available' => 'boolean',
        'advance_booking_enabled' => 'boolean',
        'capacity' => 'integer',
        'advance_percentage' => 'integer',
        'advance_amount' => 'float',
    ];

    protected $appends = [
        'restaurantName',
        'location',
        'coverImage',
        'stageAvailable',
        'advanceBookingEnabled',
        'advanceAmount',
        'advancePercentage',
        'advancePaymentType',
        'paymentInstructions',
        'contactDetails',
        'upiId',
        'accountHolderName',
        'upiQrImage',
    ];

    public function getRestaurantNameAttribute()
    {
        return $this->attributes['restaurant_name'] ?? ($this->user?->name ?? '');
    }

    public function getLocationAttribute()
    {
        return $this->attributes['address'] ?? '';
    }

    public function getCoverImageAttribute()
    {
        return $this->attributes['cover_image'] ?? null;
    }

    public function getStageAvailableAttribute()
    {
        return (bool)($this->attributes['stage_available'] ?? false);
    }

    public function getAdvanceBookingEnabledAttribute()
    {
        return (bool)($this->attributes['advance_booking_enabled'] ?? false);
    }

    public function getAdvanceAmountAttribute()
    {
        return isset($this->attributes['advance_amount']) ? (float)$this->attributes['advance_amount'] : null;
    }

    public function getAdvancePercentageAttribute()
    {
        return isset($this->attributes['advance_percentage']) ? (int)$this->attributes['advance_percentage'] : null;
    }

    public function getAdvancePaymentTypeAttribute()
    {
        return $this->attributes['advance_payment_type'] ?? null;
    }

    public function getPaymentInstructionsAttribute()
    {
        return $this->attributes['payment_instructions'] ?? null;
    }

    public function getContactDetailsAttribute()
    {
        return $this->attributes['contact_details'] ?? null;
    }

    public function getUpiIdAttribute()
    {
        return $this->attributes['upi_id'] ?? null;
    }

    public function getAccountHolderNameAttribute()
    {
        return $this->attributes['account_holder_name'] ?? null;
    }

    public function getUpiQrImageAttribute()
    {
        return $this->attributes['upi_qr_image'] ?? null;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function tables()
    {
        return $this->hasMany(RestaurantTable::class, 'restaurant_id');
    }

    public function gigs()
    {
        return $this->hasMany(Gig::class);
    }

    public function events()
    {
        return $this->hasMany(Event::class);
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }
}
