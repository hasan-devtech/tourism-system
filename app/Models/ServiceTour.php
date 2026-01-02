<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;

class ServiceTour extends Pivot
{
    protected $table = 'service_tours'; // Adjust if your table name is different

    protected $fillable = ['included_in_base_price', 'additional_price',"tour_id","service_id"];

    // Define the relationship back to Tour
    public function tour()
    {
        return $this->belongsTo(Tour::class, 'tour_id');
    }

    // Define the relationship back to Service
    public function service()
    {
        return $this->belongsTo(Service::class, 'service_id');
    }
}

