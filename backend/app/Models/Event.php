<?php

namespace App\Models;

class Event extends BaseModel
{
    protected $fillable = [
        'restaurant_id',
        'performer_id',
        'gig_id',
        'title',
        'description',
        'date',
        'time',
        'cover_image',
        'category',
        'ticket_price',
        'total_seats',
        'booked_seats',
        'status',
        'interested_count',
        'enable_reservation',
        'enable_advance_payment',
        'reservation_limit',
        'reservation_closing_time',
    ];

    protected $casts = [
        'date' => 'date',
        'ticket_price' => 'float',
        'total_seats' => 'integer',
        'booked_seats' => 'integer',
        'interested_count' => 'integer',
        'enable_reservation' => 'boolean',
        'enable_advance_payment' => 'boolean',
        'reservation_limit' => 'integer',
    ];

    protected $appends = [
        'coverImage',
        'ticketPrice',
        'totalSeats',
        'bookedSeats',
        'enableReservation',
        'enableAdvancePayment',
        'reservationLimit',
        'reservationClosingTime',
    ];

    public function getCoverImageAttribute()
    {
        return $this->attributes['cover_image'] ?? null;
    }

    public function getTicketPriceAttribute()
    {
        return isset($this->attributes['ticket_price']) ? (float)$this->attributes['ticket_price'] : 0.0;
    }

    public function getTotalSeatsAttribute()
    {
        return isset($this->attributes['total_seats']) ? (int)$this->attributes['total_seats'] : null;
    }

    public function getBookedSeatsAttribute()
    {
        return isset($this->attributes['booked_seats']) ? (int)$this->attributes['booked_seats'] : 0;
    }

    public function getEnableReservationAttribute()
    {
        return (bool)($this->attributes['enable_reservation'] ?? false);
    }

    public function getEnableAdvancePaymentAttribute()
    {
        return (bool)($this->attributes['enable_advance_payment'] ?? false);
    }

    public function getReservationLimitAttribute()
    {
        return isset($this->attributes['reservation_limit']) ? (int)$this->attributes['reservation_limit'] : null;
    }

    public function getReservationClosingTimeAttribute()
    {
        return $this->attributes['reservation_closing_time'] ?? null;
    }

    public function restaurant()
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function performer()
    {
        return $this->belongsTo(Performer::class);
    }

    public function gig()
    {
        return $this->belongsTo(Gig::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function savedByUsers()
    {
        return $this->belongsToMany(User::class, 'saved_events', 'event_id', 'user_id');
    }
}
