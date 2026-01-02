<?php

namespace App\Http\Resources\Booking;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $bookable = $this->bookable;
        $cancellationFee = $bookable ? $bookable->getCancellationFee() : 0;
        $refundAmount = $this->status === 'cancelled' ? $this->total_price - $cancellationFee : null;
        $refund = $this->total_price - $cancellationFee;
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'bookable_id' => $this->bookable_id,
            'bookable_type' => $this->getSimplifiedFavoritableType(),
            'booking_date' => $this->formatted_date,
            'seats_booked' => $this->seats_booked,
            'seat_class' => $this->seat_class ?? null,
            'total_price' => $this->total_price,
            "refund_amount(if you cancelled)" =>$refund,
            'refund_amount(after-cancelled) is :' => $refundAmount,
            'currency' => $this->currency ?? "USD",
            'status' => $this->status,
            "important-note" =>"If you cancel the booking and its status is pending, it will be deleted. If it is confirmed, you will receive a refund, provided the cancellation is not within the last three days before departure. ",
            'items' => BookingItemResource::collection($this->items),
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
