<?php

namespace App\Http\Resources\Tour;

use App\Services\ExchangeRateService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TourResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    protected $exchangeRateService;

    public function __construct($resource)
    {
        parent::__construct($resource);
        $this->exchangeRateService = app(ExchangeRateService::class);
    }
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $preferredCurrency = $user->preferred_currency ?? 'USD';
        $convertedPrice = $this->exchangeRateService->convertPrice($this->price, 'USD', $preferredCurrency);
        return [
            'id' => $this->id,
            'title' => $this->title,
            'tourable_type' => "tour",
            'tourable_id' => $this->tourable_id,
            'description' => $this->description,
            'start_date' => $this->departure_time,
            'end_date' => $this->arrival_time,
            "duration_of_tour"=>$this->duration,
            'price' => number_format($convertedPrice,2),
            "currency" => $preferredCurrency,
            'capacity' => $this->capacity,
            'available_seats' => $this->available_seats,
            'cancellation_fee' => $this->cancellation_fee,
            'contact_info' => $this->contact_info,
            "Date Added"=>$this->formatted_date,
            'cities' => CityTourResource::collection($this->whenLoaded('cities')),
            'services' => ServiceTourResource::collection($this->services->map(function($service) {
                return new ServiceTourResource($service, $this->exchangeRateService);
            })),
            'activities' => ActivityTourResource::collection($this->whenLoaded('activities')),
            'is_available' => $this->isAvailable(),
            'active' => $this->active,
        ];
    }
}
