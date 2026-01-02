<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class City extends Model
{
    use HasFactory;

    protected $fillable = ["name","country_id","url_name"];
    protected $appends = ['formatted_date'];

    public function getFormattedDateAttribute()
    {
        return date("l jS F Y", strtotime($this->created_at));
    }
    public function setNameAttribute($value){
        $this->attributes["name"]=Str::title($value);
    }
    public function setUrlNameAttribute($value){
        $this->attributes["url_name"]=Str::slug($value);
    }

    public function tours()
    {
        return $this->belongsToMany(Tour::class)->using(CityTour::class)->withPivot('order', 'start_city', 'end_city', 'addresses');
    }

    public function country(){
        return $this->belongsTo(Country::class);
    }

    public function departureFlights()
    {
        return $this->hasMany(Flight::class, 'departure_city_id');
    }

    public function arrivalFlights()
    {
        return $this->hasMany(Flight::class, 'arrival_city_id');
    }

}
