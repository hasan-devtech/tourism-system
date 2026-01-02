<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;

class CityTour extends Pivot
{
    protected $table = 'city_tours'; 

    protected $fillable = ['order', 'start_city', 'end_city', 'addresses',"city_id","tour_id"];

    protected $casts = [
        'addresses' => 'array',
        // other casts...
    ];
    public function tour()  
    {
        return $this->belongsTo(Tour::class,"tour_id");
    }

    public function city()
    {
        return $this->belongsTo(City::class,"city_id");
    }
}
