<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
class Flight extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    protected $fillable = [
        "flightable_id",
        'flightable_type',
        'departure_city_id',
        'arrival_city_id',
        'departure_time',
        'arrival_time',
        'capacity',
        'available_seats',
        "contact_info",
        'cancellation_fee',
        "active",
        'special_code',
        "title"
    ];

    protected $casts = [
        'contact_info' => 'array',
        // other casts...
    ];
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('flight_food_images');
        // ->withResponsiveImages();
        $this->addMediaCollection('flight_images');
        // ->withResponsiveImages();
    }
    public function getCancellationFee()
    {
        return $this->cancellation_fee ?? 0;
    }

    public function isAvailable()
    {
        return $this->available_seats > 0 && $this->departure_time > Carbon::now();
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

    public static function boot()
    {
        parent::boot();
        static::creating(function ($flight) {
            $flight->special_code = self::generateUniqueSpecialCode();
        });
    }

    public static function generateUniqueSpecialCode()
    {
        $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        do {
            $special_code = '';
            for ($i = 0; $i < 8; $i++) {
                $special_code .= $characters[rand(0, strlen($characters) - 1)];
            }
        } while (self::where('special_code', $special_code)->exists());
        return $special_code;
    }
    public function getFormattedDateAttribute()
    {
        return date("l jS F Y", strtotime($this->created_at));
    }

    public function foods()
    {
        return $this->hasMany(FlightFood::class)->with("food");
    }

    public function favoredByUsers()
    {
        return $this->morphToMany(User::class,"favoritable");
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

    public function flightable()
    {
        return $this->morphTo();
    }

    public function departureCity()
    {
        return $this->belongsTo(City::class, 'departure_city_id');
    }

    public function arrivalCity()
    {
        return $this->belongsTo(City::class, 'arrival_city_id');
    }

    public function seats()
    {
        return $this->hasMany(Seat::class);
    }
}
