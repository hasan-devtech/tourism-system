<?php

namespace App\Http\Resources\Tour;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TourSummaryResource extends JsonResource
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
        // Find start city
        $startCity = $this->cities->firstWhere('start_city', true);
        $startCityName = $startCity ? $startCity->city->name : 'Unknown';
        $startCountryName = $startCity ? $startCity->city->country->name : 'Unknown';

        // Find end city
        $endCity = $this->cities->firstWhere('end_city', true);
        $endCityName = $endCity ? $endCity->city->name : 'Unknown';
        $endCountryName = $endCity ? $endCity->city->country->name : 'Unknown';
        $data = [
            "id" =>$this->id,
            "type"=> "tour",
            'title' => $this->title,
            'start_city' => $startCityName,
            'end_city' => $endCityName,
            'start_country' => $startCountryName,
            'end_country' => $endCountryName, 
            "Date Added"=>$this->formatted_date,  
            'is_available' => $this->isAvailable(),
        ];
        if ($roleName == 'Tours Admin' || $roleName == 'Super Admin') {
            $data['active'] = $this->active;
        }

        return $data;
    }
}
