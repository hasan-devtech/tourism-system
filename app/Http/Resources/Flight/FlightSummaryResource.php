<?php

namespace App\Http\Resources\Flight;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FlightSummaryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $roleName = $user->role->name ?? 'User';
        $data = [
            "id" =>$this->id,
            "type"=> "flight",
            'title' => $this->title,
            "special_code" =>$this->special_code,
            'departure_city' => $this->departureCity->name,
            'arrival_city' => $this->arrivalCity->name,
            'departure_country' => $this->departureCity->country->name,
            'arrival_country' => $this->arrivalCity->country->name,  
            "Date Added"=>$this->formatted_date,  
            'flight_images' => MediaResource::collection($this->getMedia('flight_images')),
            'is_available' => $this->isAvailable(),
        ];
        if ($roleName == 'Airlines Admin' || $roleName == 'Super Admin') {
            $data['active'] = $this->active;
        }

        return $data;
    }
}
