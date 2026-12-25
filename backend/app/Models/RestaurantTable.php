<?php

namespace App\Models;

class RestaurantTable extends BaseModel
{
    protected $table = 'restaurant_tables';
 
    protected $fillable = [
        'restaurant_id',
        'table_number',
        'capacity',
        'table_type',
        'status',
    ];

    protected $casts = [
        'capacity' => 'integer',
    ];

    protected $appends = [
        'tableNumber',
        'tableType',
    ];

    public function getTableNumberAttribute()
    {
        return $this->attributes['table_number'] ?? '';
    }

    public function getTableTypeAttribute()
    {
        return $this->attributes['table_type'] ?? 'Standard';
    }

    public function restaurant()
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class, 'table_id');
    }
}
