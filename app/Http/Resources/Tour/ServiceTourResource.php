<?php

namespace App\Http\Resources\Tour;

use App\Http\Resources\Service\ServiceResource;
use App\Services\ExchangeRateService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceTourResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    protected $exchangeRateService;

    public function __construct($resource, ExchangeRateService $exchangeRateService)
    {
        parent::__construct($resource);
        $this->exchangeRateService = $exchangeRateService;
    }
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $preferredCurrency = $user->preferred_currency ?? 'USD';
        $convertedPrice = $this->exchangeRateService->convertPrice($this->additional_price, 'USD', $preferredCurrency);
        return [
            'id' => $this->id,
            'tour_id' => $this->tour_id,
            'service_id' => $this->service_id,
            'included_in_base_price' => (bool) $this->included_in_base_price,
            'additional_price' => number_format($convertedPrice,2),
            'service' => new ServiceResource($this->whenLoaded('service')),
        ];
    }
}
