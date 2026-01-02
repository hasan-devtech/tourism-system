<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Seat extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;
    protected $fillable = [
        'flight_id',
        'class',
        'is_booked',
        'price',
    ];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('flight_seat_images');
        // ->useDisk('media')
        // ->withResponsiveImages();
    }
    public function flight()
    {
        return $this->belongsTo(Flight::class);
    }
}
