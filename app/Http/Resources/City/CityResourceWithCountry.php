<?php

namespace App\Http\Resources\City;

use App\Http\Resources\Country\CountryResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CityResourceWithCountry extends JsonResource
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
            'name' => $this->name,
            'url_name' => $this->url_name,
            "Date Added"=>$this->formatted_date,
            "country_name"=> $this->country->name,
        ];
    }
}
