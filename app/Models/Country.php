<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Country extends Model
{
    use HasFactory;
    protected $fillable = ["name","url_name"];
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



    public function cities(){
        return $this->hasMany(City::class);
    }
    public function companies(){
        return $this->hasMany(Company::class);
    }
}
