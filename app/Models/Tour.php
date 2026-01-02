<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Tour extends Model implements HasMedia
{
    use HasFactory , InteractsWithMedia;
    protected $fillable = [
        'title',
        'tourable_type',
        'tourable_id',
        'description',
        'departure_time',
        'arrival_time',
        'active',
        'price',
        'capacity',
        'available_seats',
        'cancellation_fee',
        'contact_info',
    ];
    public function isAvailable()
    {
        return $this->available_seats > 0 && $this->departure_time > Carbon::now();
    }

    public function getCancellationFee()
    {
        return $this->cancellation_fee ?? 0;
    }
    // Accessor to calculate the duration
    public function getDurationAttribute()
    {
        $departureTime = Carbon::parse($this->departure_time);
        $arrivalTime = Carbon::parse($this->arrival_time);
    
        // Ensure arrival time is after departure time
        if ($arrivalTime->greaterThan($departureTime)) {
            $durationInHours = $departureTime->diffInHours($arrivalTime);
            return $durationInHours . ' hours';
        } else {
            return 'Invalid times: Arrival time is before departure time';
        }
    }
    public function getFormattedDateAttribute()
    {
        return date("l jS F Y", strtotime($this->created_at));
    }

    
// public function getDynamicPriceAttribute()
// {
//     $basePrice = $this->price;
//     $today = now();

//     if ($today->diffInDays($this->start_date) > 30) {
//         return $basePrice * 0.9; // 10% discount for early bookings
//     }
//     if ($this->booked_spots >= 10) {
//         // خصم 15% للحجوزات الجماعية التي تزيد عن 10 أشخاص
//         return $basePrice * 0.85;
//     }
//     $highSeasonStart = Carbon::createFromDate(null, 7, 1); // بداية الموسم السياحي العالي في 1 يوليو
//     $highSeasonEnd = Carbon::createFromDate(null, 8, 31); // نهاية الموسم في 31 أغسطس

//     if ($today->between($highSeasonStart, $highSeasonEnd)) {
//     // زيادة السعر بنسبة 20% خلال الموسم السياحي العالي
//         return $basePrice * 1.2;
// }

    // Add more rules as needed

    // return $basePrice;
// }

protected $casts = [
    'start_date' => 'datetime',
    'end_date' => 'datetime',
    'contact_info' => 'array',
];

    public function cities()
    {
        return $this->hasMany(CityTour::class)->with("city");
    }
    public function activities()
    {
        return $this->hasMany(ActivityTour::class)->with("activity");
    }
    public function services()
    {
        return $this->hasMany(ServiceTour::class)->with("service");
    }
    public function favorites()
    {
        return $this->morphMany(Favorite::class, 'favoritable');
    }
    public function comments()
    {
        return $this->morphMany(Comment::class, 'commentable');
    }
    public function reviews()
    {
        return $this->morphToMany(Review::class,"reviewable");
    }
    public function bookings()
    {
        return $this->morphToMany(Booking::class,"bookable");
    }

    public function tourable()
    {
        return $this->morphTo();
    }
}
