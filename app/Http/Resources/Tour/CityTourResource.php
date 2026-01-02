<?php

namespace App\Http\Resources\Tour;

use App\Http\Resources\City\CityResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CityTourResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tour_id' => $this->tour_id,
            'city_id' => $this->city_id,
            'order' => $this->order,
            'start_city' =>(bool) $this->start_city,
            'end_city' => (bool) $this->end_city,
            'addresses' => json_decode($this->addresses),
            'city' => new CityResource($this->whenLoaded('city')),
        ];
    }
}
