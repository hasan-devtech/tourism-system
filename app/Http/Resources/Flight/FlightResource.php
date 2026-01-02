<?php

namespace App\Http\Resources\Flight;

use App\Services\ExchangeRateService;
use App\Services\PriceConversionService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FlightResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */


         // Group seats by class
        protected $exchangeRateService;

        public function __construct($resource)
        {
            parent::__construct($resource);
            $this->exchangeRateService = app(ExchangeRateService::class);
        }
        public function toArray($request)
        {
            $user = $request->user();
            $preferredCurrency = $user->preferred_currency ?? 'USD';
    
            $seatsGroupedByClass = $this->seats->groupBy('class')->map(function ($seats) use ($preferredCurrency) {
                return [
                    'class' => $seats->first()->class,
                    'price' => number_format($this->exchangeRateService->convertPrice($seats->first()->price, 'USD', $preferredCurrency), 2),
                    'total_seats' => $seats->count(),
                    'available_seats' => $seats->where('is_booked', false)->count(),
                ];
            })->values();
        return [
            'id' => $this->id,
            "type"=> "flight",
            "title" =>$this->title,
            'special_code' => $this->special_code,
            'departure_city' => $this->departureCity->name,
            'arrival_city' => $this->arrivalCity->name,
            'departure_country' => $this->departureCity->country->name,
            'arrival_country' => $this->arrivalCity->country->name,
            'departure_time' => $this->departure_time,
            'arrival_time' => $this->arrival_time,
            'capacity' => $this->capacity,
            'available_seats' => $this->available_seats,
            "currency" => $preferredCurrency,
            'cancellation_fee' => number_format($this->exchangeRateService->convertPrice($this->cancellation_fee, 'USD', $preferredCurrency), 2),
            "duration_of_flight"=>$this->duration,
            "active" => $this->active,
            'seats' => $seatsGroupedByClass,
            'foods' => FlightFoodResource::collection($this->foods->map(function($food) {
                return new FlightFoodResource($food, $this->exchangeRateService);
            })),
            'flight_images' => $this->getMediaUrls('flight_images'),
            'food_images' => $this->getMediaUrls('flight_food_images'),
            'contact_info' => $this->contact_info,
            'is_available' => $this->isAvailable(),
            // Include any other relevant data or relationships
        ];
    }
    private function getMediaUrls($collectionName)
    {
        $media = $this->getMedia($collectionName);
        
        if ($media->isEmpty()) {
            return []; // Return an empty array if no media found
        }
    
        return $media->map(function ($mediaItem) {
            return [
                'id' => $mediaItem->id,
                'url' => $mediaItem->getUrl(),
                'mime_type' => $mediaItem->mime_type,
                'size' => $mediaItem->size,
            ];
        });
    }
}
