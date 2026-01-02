<?php

namespace App\Http\Resources\Country;

use App\Http\Resources\City\CityResource;
use App\Traits\Pagination;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
;

class CountryResourceWithCities extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $paginatedCities = $this->cities()->paginate(PAGINATION_COUNT);
        $paginatedCitiesData = Pagination::paginationResources($paginatedCities, CityResource::class);
        return [
            "id"=>$this->id,
            "name"=>$this->name,
            "url name"=>$this->url_name,
            "Date Added"=>$this->formatted_date,
            "cities"=> $paginatedCitiesData
        ];
    }
}
