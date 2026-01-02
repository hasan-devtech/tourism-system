<?php

namespace App\Http\Resources\Booking;

use App\Http\Resources\Food\FoodResource;
use App\Http\Resources\Service\ServiceResource;
use App\Models\Food;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $itemableResource = null;

        if ($this->itemable_type === Food::class) {
            $itemableResource = new FoodResource($this->itemable);
        } elseif ($this->itemable_type === Service::class) {
            $itemableResource = new ServiceResource($this->itemable);
        }

        return [
            'id' => $this->id,
            'itemable' => $itemableResource,
        ];

    }
}
