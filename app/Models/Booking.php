<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use HasFactory;
    protected $fillable = [
        'user_id',
        'bookable_id',
        'bookable_type',
        'booking_date',
        'seats_booked',
        'seat_class',
        'total_price',
        'status',
    ];

    public function getFormattedDateAttribute()
    {
        return date("l jS F Y", strtotime($this->created_at));
    }

    public function items()
    {
        return $this->hasMany(BookingItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function bookable(){
        return $this->morphTo();
    }

}
