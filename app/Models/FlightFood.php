<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class FlightFood extends Pivot 
{
    protected $table = 'flight_food';
    protected $fillable = [
        'flight_id',
        'food_id',
        'description',
        'price',
    ];
    public function flight()
{
    return $this->belongsTo(Flight::class);
}
public function food()
{
    return $this->belongsTo(Food::class);
}

}
