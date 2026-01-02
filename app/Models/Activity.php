<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Activity extends Model
{
    use HasFactory;
    protected $fillable = ['name'];
    public function setNameAttribute($value){
        $this->attributes["name"]=Str::title($value);
    }
    public function tours()
    {
        return $this->belongsToMany(Tour::class)
                    ->using(ActivityTour::class)
                    ->withPivot('description');
    }
}
