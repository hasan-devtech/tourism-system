<?php

namespace App\Http\Resources\Flight;

use App\Http\Resources\Food\FoodResource;
use App\Services\ExchangeRateService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FlightFoodResource extends JsonResource
{
    protected $exchangeRateService;

    public function __construct($resource, ExchangeRateService $exchangeRateService)
    {
        parent::__construct($resource);
        $this->exchangeRateService = $exchangeRateService;
    }
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray($request)
    {
        $user = $request->user();
        $preferredCurrency = $user->preferred_currency ?? 'USD';
        $convertedPrice = $this->exchangeRateService->convertPrice($this->price, 'USD', $preferredCurrency);

        return [
            'id' => $this->id,
            'food_id' => $this->food_id,
            'description' => $this->description,
            'price' => number_format($convertedPrice,2),
            'food_details' => new FoodResource($this->whenLoaded('food')),
            // Add any other fields you want to expose from the FlightFood model
        ];
    }
}
