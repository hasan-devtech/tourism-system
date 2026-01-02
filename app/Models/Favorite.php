<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Favorite extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'favoritable_id', 'favoritable_type'];

    /**
     * Get the owning favoritable model.
     */
    public function favoritable()
    {
        return $this->morphTo();
    }
    public function getFormattedDateAttribute()
    {
        return date("l jS F Y", strtotime($this->created_at));
    }
}
