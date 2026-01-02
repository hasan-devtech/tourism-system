<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Food extends Model
{
    use HasFactory;

    protected $table = 'foods';
    protected $fillable = [
        'name',
        'category',
        'type',
    ];

    public function setNameAttribute($value){
        $this->attributes["name"]=Str::title($value);
    }

    public function flights()
    {
        return $this->belongsToMany(Flight::class)->using(FlightFood::class)->withPivot('description', 'price');
    }

    public function bookings()
    {
        return $this->morphMany(BookingItem::class, 'itemable');
    }
}
