<?php

namespace App\Http\Resources\Booking;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SummaryBookingResource extends JsonResource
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
            'user_id' => $this->user_id,
            'bookable_id' => $this->bookable_id,
            'bookable_type' => $this->getSimplifiedFavoritableType(),
            'booking_date' => $this->formatted_date,
            'seats_booked' => $this->seats_booked,
            'seat_class' => $this->seat_class ?? null,
            'total_price' => $this->total_price,
            'currency' => $this->currency ?? "USD",
            'status' => $this->status,
        ];
    }
    private function getSimplifiedFavoritableType()
    {
        $types = [
            \App\Models\Flight::class => 'flight',
            \App\Models\Tour::class => 'tour',
        ];

        return $types[$this->bookable_type] ?? 'unknown';
    }
}
