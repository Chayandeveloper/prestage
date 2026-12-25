<?php

namespace App\Models;

class Reservation extends BaseModel
{
    protected $fillable = [
        'customer_id',
        'restaurant_id',
        'event_id',
        'table_id',
        'guest_count',
        'reservation_date',
        'reservation_time',
        'booking_amount',
        'advance_amount',
        'payment_method',
        'payment_screenshot',
        'transaction_id',
        'payment_status',
        'reservation_status',
        'verification_note',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'guest_count' => 'integer',
        'reservation_date' => 'date',
        'booking_amount' => 'float',
        'advance_amount' => 'float',
        'approved_at' => 'datetime',
    ];

    protected $appends = [
        'reservationStatus',
        'reservationDate',
        'reservationTime',
        'guestCount',
        'bookingAmount',
        'advanceAmount',
        'paymentStatus',
        'paymentMethod',
        'paymentScreenshot',
        'transactionId',
        'verificationNote',
        'approvedAt',
        'createdAt',
        'updatedAt',
    ];

    public function getReservationStatusAttribute()
    {
        return $this->attributes['reservation_status'] ?? 'pending';
    }

    public function getReservationDateAttribute()
    {
        return $this->attributes['reservation_date'] ?? null;
    }

    public function getReservationTimeAttribute()
    {
        return $this->attributes['reservation_time'] ?? null;
    }

    public function getGuestCountAttribute()
    {
        return $this->attributes['guest_count'] ?? 1;
    }

    public function getBookingAmountAttribute()
    {
        return isset($this->attributes['booking_amount']) ? (float)$this->attributes['booking_amount'] : 0.0;
    }

    public function getAdvanceAmountAttribute()
    {
        return isset($this->attributes['advance_amount']) ? (float)$this->attributes['advance_amount'] : 0.0;
    }

    public function getPaymentStatusAttribute()
    {
        return $this->attributes['payment_status'] ?? 'pending';
    }

    public function getPaymentMethodAttribute()
    {
        return $this->attributes['payment_method'] ?? 'UPI';
    }

    public function getPaymentScreenshotAttribute()
    {
        return $this->attributes['payment_screenshot'] ?? null;
    }

    public function getTransactionIdAttribute()
    {
        return $this->attributes['transaction_id'] ?? null;
    }

    public function getVerificationNoteAttribute()
    {
        return $this->attributes['verification_note'] ?? null;
    }

    public function getApprovedAtAttribute()
    {
        return $this->attributes['approved_at'] ?? null;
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

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function restaurant()
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function table()
    {
        return $this->belongsTo(RestaurantTable::class, 'table_id');
    }

    public function approvedByUser()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
