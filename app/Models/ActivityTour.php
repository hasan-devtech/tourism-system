<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;

class ActivityTour extends Pivot
{
    protected $table = 'activity_tours'; // Adjust if your table name is different

    protected $fillable = ['tour_id', 'activity_id', 'description'];

    // Define the relationship back to Tour
    public function tour()
    {
        return $this->belongsTo(Tour::class, 'tour_id');
    }

    // Define the relationship back to Activity
    public function activity()
    {
        return $this->belongsTo(Activity::class, 'activity_id');
    }
}

