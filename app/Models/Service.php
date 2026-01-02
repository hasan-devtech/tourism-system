<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Service extends Model
{
    use HasFactory;
    protected $fillable=["name","description"];
    public function setNameAttribute($value){
        $this->attributes["name"]=Str::title($value);
    }
    public function tours()
    {
        return $this->belongsToMany(Tour::class)
                    ->using(ServiceTour::class)
                    ->withPivot('included_in_base_price', 'additional_price');
    }
    public function bookings()
    {
        return $this->morphMany(BookingItem::class, 'itemable');
    }
}
