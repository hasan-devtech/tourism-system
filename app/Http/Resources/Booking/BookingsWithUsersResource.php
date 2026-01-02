<?php

namespace App\Http\Resources\Booking;

use App\Http\Resources\User\UserForBookingResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingsWithUsersResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $bookable = $this->bookable;
        return [
            'id' => $this->id,
            'bookable_id' => $this->bookable_id,
            'bookable_type' => $this->getSimplifiedBookableType(),
            'booking_date' => $this->formatted_date,
            'seats_booked' => $this->seats_booked,
            'seat_class' => $this->seat_class ?? null,
            'total_price' => $this->total_price,
            'currency' => $this->currency ?? "USD",
            'status' => $this->status,
            'user' => new UserForBookingResource($this->whenLoaded('user')), // Include user information
        ];
    }
    private function getSimplifiedBookableType()
    {
        $types = [
            \App\Models\Flight::class => 'flight',
            \App\Models\Tour::class => 'tour',
        ];

        return $types[$this->bookable_type] ?? 'unknown';
    }
}
