<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\HasApiTokens;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;


class User extends Authenticatable implements HasMedia
{
    use HasApiTokens,HasFactory, Notifiable,InteractsWithMedia;

    protected $fillable = [
        "name",
        'email',
        "gender",
        "birth_date",
        "email_verified_at",
        'password',
        "social_id",
        "preferred_currency",
        "wallet"
    ];
    public function getAgeAttribute()
    {
        if (!is_null($this->attributes['birth_date'])) {
            return Carbon::parse($this->attributes['birth_date'])->age;
        }
        return null;
    }

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function setPasswordAttribute($value){
        $this->attributes["password"]=Hash::make($value);
    }
    public function favorites()
    {
        return $this->hasMany(Favorite::class);
    }
    public function setPreferredCurrency($currency)
    {
        $this->update(['preferred_currency' => $currency]);
    }

    public function registerMediaCollections(): void
    {
        $this
            ->addMediaCollection('avatar')
            ->singleFile();
    }
    public function comments()
    {
        return $this->hasMany(Comment::class);
    }
    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

}
